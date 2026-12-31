<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Data\QuoteEdit;
use CommerceMigration\NegotiableQuote\Data\Terms;
use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * What the store does with a quote.
 */
class SellerService
{
    /** @var Quotes */
    private Quotes $quotes;

    /** @var Status */
    private Status $status;

    /** @var ItemEditor */
    private ItemEditor $editor;

    /** @var OfferPricer */
    private OfferPricer $pricer;

    /** @var AttachmentService */
    private AttachmentService $attachments;

    /** @var ExpirationService */
    private ExpirationService $expiration;

    /** @var Mailer */
    private Mailer $mailer;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     * @param Status $status
     * @param ItemEditor $editor
     * @param OfferPricer $pricer
     * @param AttachmentService $attachments
     * @param ExpirationService $expiration
     * @param Mailer $mailer
     * @param CartRepositoryInterface $carts
     */
    public function __construct(
        Quotes $quotes,
        Status $status,
        ItemEditor $editor,
        OfferPricer $pricer,
        AttachmentService $attachments,
        ExpirationService $expiration,
        Mailer $mailer,
        CartRepositoryInterface $carts
    ) {
        $this->quotes = $quotes;
        $this->status = $status;
        $this->editor = $editor;
        $this->pricer = $pricer;
        $this->attachments = $attachments;
        $this->expiration = $expiration;
        $this->mailer = $mailer;
        $this->carts = $carts;
    }

    /**
     * The store looked at a new or returned quote.
     *
     * @param int $quoteId
     * @param int $adminId
     * @return void
     */
    public function open(int $quoteId, int $adminId): void
    {
        $quote = $this->quotes->find($quoteId);
        if (!in_array($quote['status'] ?? '', [Status::CREATED, Status::RETURNED], true)) {
            return;
        }

        $this->quotes->update($quoteId, ['status' => Status::PROCESSING_BY_ADMIN]);
        $this->quotes->addHistory($quoteId, Status::PROCESSING_BY_ADMIN, $adminId, true);
    }

    /**
     * Keep the offer as a draft, or send it to the buyer.
     *
     * @param int $quoteId
     * @param int $adminId
     * @param Terms $terms
     * @param QuoteEdit $edit
     * @param bool $send
     * @return void
     * @throws QuoteException
     */
    public function save(int $quoteId, int $adminId, Terms $terms, QuoteEdit $edit, bool $send): void
    {
        $quote = $this->actionable($quoteId, Status::SEND);
        $this->assertTerms($terms);
        $this->attachments->assertAllowed($edit->getFiles());
        $cart = $this->cart($quoteId);
        if ($this->editor->apply($cart, $edit)) {
            $this->quotes->keepOriginalPrices(array_diff_key(
                $this->editor->prices($cart),
                $this->quotes->originalPrices($quoteId)
            ));
        }

        $totals = $this->pricer->price($cart, $terms->getType(), $terms->getValue());
        $status = $send ? Status::OFFERED : Status::PROCESSING_BY_ADMIN;
        $negotiated = $terms->getType() ? $totals['negotiated'] : null;
        $baseNegotiated = $terms->getType() ? $totals['base_negotiated'] : null;
        $values = [
            'status' => $status,
            'negotiated_price_type' => $terms->getType() ?: null,
            'negotiated_price_value' => $terms->getType() ? $terms->getValue() : null,
            'expiration_period' => $terms->getExpires() ?: null,
            'shipping_price' => $terms->getShipping(),
            'original_total_price' => $totals['original'],
            'base_original_total_price' => $totals['base_original'],
            'negotiated_total_price' => $negotiated,
            'base_negotiated_total_price' => $baseNegotiated,
            'status_email_notification' => 0,
        ];
        if ($send) {
            $values['snapshot'] = json_encode(['quantities' => $this->editor->quantities($cart)]);
        }

        $this->quotes->update($quoteId, $values, [
            'grand_total' => $totals['original'],
            'base_grand_total' => $totals['base_original'],
            'negotiated_grand_total' => $negotiated,
            'base_negotiated_grand_total' => $baseNegotiated,
        ]);
        if (!$send) {
            return;
        }

        $this->quotes->addHistory($quoteId, $status, $adminId, true);
        $this->message($quoteId, $adminId, $edit);
        $this->mailer->toBuyer(
            $this->quotes->find($quoteId),
            'updated_buyer_template',
            (string) __('Your quote has an offer')
        );
    }

    /**
     * Decline the seller service.
     *
     * @param int $quoteId
     * @param int $adminId
     * @param QuoteEdit $edit The reason and files.
     * @return void
     * @throws QuoteException
     */
    public function decline(int $quoteId, int $adminId, QuoteEdit $edit): void
    {
        $quote = $this->actionable($quoteId, Status::DECLINE);
        $this->attachments->assertAllowed($edit->getFiles());
        $cart = $this->cart($quoteId);
        $cart->setIsActive(false);
        $totals = $this->pricer->price($cart, 0, 0.0);
        $this->quotes->update(
            $quoteId,
            [
                'status' => Status::DECLINED,
                'negotiated_price_type' => null,
                'negotiated_price_value' => null,
                'negotiated_total_price' => null,
                'base_negotiated_total_price' => null,
                'shipping_price' => null,
            ],
            [
                'grand_total' => $totals['original'],
                'base_grand_total' => $totals['base_original'],
                'negotiated_grand_total' => null,
                'base_negotiated_grand_total' => null,
            ]
        );
        $this->quotes->addHistory((int) $quote['quote_id'], Status::DECLINED, $adminId, true);
        $this->message($quoteId, $adminId, $edit);
        $this->mailer->toBuyer(
            $this->quotes->find($quoteId),
            'declined_buyer_template',
            (string) __('Your quote was declined')
        );
    }

    /**
     * Actionable the seller service.
     *
     * @param int $quoteId
     * @param string $action
     * @return array<string, mixed>
     * @throws QuoteException
     */
    private function actionable(int $quoteId, string $action): array
    {
        $quote = $this->quotes->find($quoteId);
        if ($quote === []) {
            throw new QuoteException(__('This quote cannot be changed.'));
        }

        if (!$this->status->sellerMay($action, (string) $quote['status'])) {
            throw new QuoteException(__('This quote cannot be changed.'));
        }

        return $quote;
    }

    /**
     * Assert terms.
     *
     * @param Terms $terms
     * @return void
     * @throws QuoteException
     */
    private function assertTerms(Terms $terms): void
    {
        $date = $terms->getExpires();
        if ($date !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new QuoteException(__('Enter an expiry date from today on.'));
            }

            if ($date < gmdate('Y-m-d')) {
                throw new QuoteException(__('Enter an expiry date from today on.'));
            }
        }

        if ($terms->getShipping() === null) {
            return;
        }

        if ($terms->getShipping() >= 0) {
            return;
        }

        throw new QuoteException(__('The shipping price cannot be below zero.'));
    }

    /**
     * The quote cart, kept out of the buyer's way while the store works on it.
     *
     * @param int $quoteId
     * @return Quote
     */
    private function cart(int $quoteId): Quote
    {
        $cart = $this->carts->get($quoteId);
        $cart->setIsActive(false);

        return $cart;
    }

    /**
     * Message the seller service.
     *
     * @param int $quoteId
     * @param int $adminId
     * @param QuoteEdit $edit
     * @return void
     */
    private function message(int $quoteId, int $adminId, QuoteEdit $edit): void
    {
        if (trim($edit->getComment()) === '') {
            if ($edit->getFiles() === []) {
                return;
            }
        }

        $commentId = $this->quotes->addComment($quoteId, Status::BY_STORE, $adminId, trim($edit->getComment()));
        $this->attachments->store($commentId, $edit->getFiles());
    }
}
