<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Data\QuoteEdit;
use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\Config;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Members;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * What a company member does with a quote.
 */
class BuyerService
{
    /** @var AccessService */
    private AccessService $access;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var Members */
    private Members $members;

    /** @var Status */
    private Status $status;

    /** @var Config */
    private Config $config;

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

    /** @var AddressRepositoryInterface */
    private AddressRepositoryInterface $addresses;

    /**
     * Constructor.
     *
     * @param AccessService $access
     * @param Quotes $quotes
     * @param Members $members
     * @param Status $status
     * @param Config $config
     * @param ItemEditor $editor
     * @param OfferPricer $pricer
     * @param AttachmentService $attachments
     * @param ExpirationService $expiration
     * @param Mailer $mailer
     * @param CartRepositoryInterface $carts
     * @param AddressRepositoryInterface $addresses
     */
    public function __construct(
        AccessService $access,
        Quotes $quotes,
        Members $members,
        Status $status,
        Config $config,
        ItemEditor $editor,
        OfferPricer $pricer,
        AttachmentService $attachments,
        ExpirationService $expiration,
        Mailer $mailer,
        CartRepositoryInterface $carts,
        AddressRepositoryInterface $addresses
    ) {
        $this->access = $access;
        $this->quotes = $quotes;
        $this->members = $members;
        $this->status = $status;
        $this->config = $config;
        $this->editor = $editor;
        $this->pricer = $pricer;
        $this->attachments = $attachments;
        $this->expiration = $expiration;
        $this->mailer = $mailer;
        $this->carts = $carts;
        $this->addresses = $addresses;
    }

    /**
     * Turn the cart into a quote.
     *
     * @param Quote $cart
     * @param string $name
     * @param QuoteEdit $edit The message and files.
     * @return int The quote id.
     * @throws QuoteException
     */
    public function request(Quote $cart, string $name, QuoteEdit $edit): int
    {
        $this->assertCanBeQuoted($cart, $name);
        $this->attachments->assertAllowed($edit->getFiles());
        $customerId = (int) $cart->getCustomerId();
        $quoteId = (int) $cart->getId();
        $member = $this->members->of($customerId);
        $storeId = (int) $cart->getStoreId();
        $person = $this->quotes->salesRepresentative($member->getCompanyId());
        $this->quotes->create(
            [
                'quote_id' => $quoteId,
                'status' => Status::CREATED,
                'quote_name' => trim($name),
                'creator_id' => $customerId,
                'creator_type' => Status::BY_BUYER,
                'expiration_period' => $this->expiration->defaultDate($storeId),
                'original_total_price' => (float) $cart->getSubtotal(),
                'base_original_total_price' => (float) $cart->getBaseSubtotal(),
            ],
            [
                'entity_id' => $quoteId,
                'quote_name' => trim($name),
                'created_at' => gmdate('Y-m-d H:i:s'),
                'updated_at' => gmdate('Y-m-d H:i:s'),
                'company_id' => $member->getCompanyId(),
                'company_name' => $this->members->companyName($member->getCompanyId()),
                'customer_id' => $customerId,
                'submitted_by' => trim($cart->getCustomerFirstname() . ' ' . $cart->getCustomerLastname()),
                'sales_rep_id' => $person['id'] ?? null,
                'sales_rep' => $person['name'] ?? null,
                'grand_total' => (float) $cart->getSubtotal(),
                'base_grand_total' => (float) $cart->getBaseSubtotal(),
                'status' => Status::CREATED,
                'store_id' => $storeId,
                'base_currency_code' => (string) $cart->getBaseCurrencyCode(),
                'quote_currency_code' => (string) $cart->getQuoteCurrencyCode(),
            ]
        );
        $this->quotes->keepOriginalPrices($this->editor->prices($cart));
        $this->quotes->addHistory($quoteId, Status::CREATED, $customerId, false);
        $this->message($quoteId, $customerId, $edit);
        $cart->setIsActive(false);
        $this->carts->save($cart);
        $this->mailer->toSeller($this->quotes->find($quoteId), 'new_seller_template', (string) __('New quote request'));

        return $quoteId;
    }

    /**
     * Save the buyer's changes, and hand the quote back to the store when asked.
     *
     * @param int $quoteId
     * @param int $customerId
     * @param QuoteEdit $edit
     * @param bool $send
     * @return void
     * @throws QuoteException
     */
    public function save(int $quoteId, int $customerId, QuoteEdit $edit, bool $send): void
    {
        $quote = $this->actionable($quoteId, $customerId, Status::SEND, AccessService::MANAGE);
        $this->attachments->assertAllowed($edit->getFiles());
        $cart = $this->cart($quoteId);
        $cart->setIsActive(false);
        $this->carts->save($cart);
        $values = [];
        $lapsed = in_array($quote['status'], [Status::EXPIRED, Status::DECLINED], true);
        $changed = $this->editor->apply($cart, $edit);
        if ($changed) {
            $this->quotes->keepOriginalPrices(array_diff_key(
                $this->editor->prices($cart),
                $this->quotes->originalPrices($quoteId)
            ));
        }

        $stale = $changed ?: $lapsed;
        if ($stale) {
            $type = $lapsed ? 0 : (int) $quote['negotiated_price_type'];
            $totals = $this->pricer->price($cart, $type, (float) $quote['negotiated_price_value']);
            $values = $this->totals($totals, $type);
        }

        $this->changeAddress($cart, $edit->getAddressId(), $customerId);
        $status = $send ? Status::RETURNED : Status::PROCESSING_BY_CUSTOMER;
        $values['status'] = $status;
        if ($lapsed) {
            $values['expiration_period'] = $this->expiration->defaultDate((int) $quote['store_id']);
            $values['status_email_notification'] = 0;
        }

        $this->quotes->update($quoteId, $values, $this->grid($values));
        if (!$send) {
            return;
        }

        $this->quotes->addHistory($quoteId, $status, $customerId, false);
        $this->message($quoteId, $customerId, $edit);
        $this->mailer->toSeller(
            $this->quotes->find($quoteId),
            'updated_seller_template',
            (string) __('A quote was updated')
        );
    }

    /**
     * Close the buyer service.
     *
     * @param int $quoteId
     * @param int $customerId
     * @return void
     * @throws QuoteException
     */
    public function close(int $quoteId, int $customerId): void
    {
        $this->actionable($quoteId, $customerId, Status::CLOSE, AccessService::MANAGE);
        $this->setAside($quoteId, $customerId);
        $this->quotes->update($quoteId, ['status' => Status::CLOSED]);
        $this->quotes->addHistory($quoteId, Status::CLOSED, $customerId, false);
    }

    /**
     * Remove the quote and its cart.
     *
     * @param int $quoteId
     * @param int $customerId
     * @return void
     * @throws QuoteException
     */
    public function delete(int $quoteId, int $customerId): void
    {
        $this->actionable($quoteId, $customerId, Status::DELETE, AccessService::MANAGE);
        $cart = $this->cart($quoteId);
        $this->quotes->delete($quoteId);
        $this->carts->delete($cart);
    }

    /**
     * Make the quote the active cart, to order it.
     *
     * @param int $quoteId
     * @param int $customerId
     * @return Quote
     * @throws QuoteException
     */
    public function checkout(int $quoteId, int $customerId): Quote
    {
        $quote = $this->actionable($quoteId, $customerId, Status::CHECKOUT, AccessService::CHECKOUT);
        $cart = $this->cart($quoteId);
        $lapsed = $quote['status'] !== Status::OFFERED || $this->expiration->isExpired($quote);
        $this->quotes->deactivateOtherCarts($customerId, $quoteId);
        $cart->setIsActive(true);
        if ($lapsed) {
            $values = $this->totals($this->pricer->price($cart, 0, 0.0), 0);
            $values['status'] = $quote['status'] === Status::DECLINED ? Status::DECLINED : Status::EXPIRED;
            $values['shipping_price'] = null;
            $this->quotes->update($quoteId, $values, $this->grid($values));
        }

        if (!$lapsed) {
            $this->carts->save($cart);
        }

        $snapshot = json_encode(['quantities' => $this->editor->quantities($cart)]);
        $this->quotes->update($quoteId, ['snapshot' => $snapshot]);

        return $cart;
    }

    /**
     * Put the quote cart away, so the buyer can shop again.
     *
     * @param int $quoteId
     * @param int $customerId
     * @return void
     * @throws QuoteException
     */
    public function setAside(int $quoteId, int $customerId): void
    {
        $quote = $this->access->visibleQuote($quoteId, $customerId);
        if ((int) $quote['customer_id'] !== $customerId) {
            throw new QuoteException(__('You are not allowed to do this.'));
        }

        $cart = $this->cart($quoteId);
        $cart->setIsActive(false);
        $this->carts->save($cart);
    }

    /**
     * A quote on which the buyer may do this now.
     *
     * @param int $quoteId
     * @param int $customerId
     * @param string $action
     * @param string $resource
     * @return array<string, mixed>
     * @throws QuoteException
     */
    private function actionable(int $quoteId, int $customerId, string $action, string $resource): array
    {
        $quote = $this->access->visibleQuote($quoteId, $customerId);
        if (!$this->access->mayAct($quote, $customerId, $resource)) {
            throw new QuoteException(__('You are not allowed to do this.'));
        }

        if (!$this->status->buyerMay($action, (string) $quote['status'])) {
            throw new QuoteException(__('This cannot be done while the quote is in this status.'));
        }

        return $quote;
    }

    /**
     * Assert can be quoted.
     *
     * @param Quote $cart
     * @param string $name
     * @return void
     * @throws QuoteException
     */
    private function assertCanBeQuoted(Quote $cart, string $name): void
    {
        $storeId = (int) $cart->getStoreId();
        if (!$this->access->mayRequest((int) $cart->getCustomerId(), $storeId)) {
            throw new QuoteException(__('Quotes are not available to you.'));
        }

        if (!$cart->getId()) {
            throw new QuoteException(__('Name the quote and put something in the cart.'));
        }

        if (!$cart->getAllVisibleItems()) {
            throw new QuoteException(__('Name the quote and put something in the cart.'));
        }

        if (trim($name) === '') {
            throw new QuoteException(__('Name the quote and put something in the cart.'));
        }

        if ($this->quotes->find((int) $cart->getId()) !== []) {
            throw new QuoteException(__('This cart is already a quote.'));
        }

        if ((float) $cart->getBaseSubtotalWithDiscount() >= $this->config->minimumAmount($storeId)) {
            return;
        }

        $message = $this->config->minimumMessage($storeId);
        throw new QuoteException(
            $message !== '' ? __($message) : __('The cart is below the minimum amount for a quote.')
        );
    }

    /**
     * Cart the buyer service.
     *
     * @param int $quoteId
     * @return Quote
     */
    private function cart(int $quoteId): Quote
    {
        return $this->carts->get($quoteId);
    }

    /**
     * Ship to another address of the buyer's address book.
     *
     * @param Quote $cart
     * @param int $addressId
     * @param int $customerId
     * @return void
     * @throws QuoteException
     */
    private function changeAddress(Quote $cart, int $addressId, int $customerId): void
    {
        if ($addressId === 0) {
            return;
        }

        if ($cart->isVirtual()) {
            return;
        }

        $address = $this->addresses->getById($addressId);
        if ((int) $address->getCustomerId() !== $customerId) {
            throw new QuoteException(__('This is not one of your addresses.'));
        }

        $cart->getShippingAddress()->importCustomerAddressData($address)->setCollectShippingRates(true);
        $cart->setTotalsCollectedFlag(false)->collectTotals();
        $this->carts->save($cart);
    }

    /**
     * Message the buyer service.
     *
     * @param int $quoteId
     * @param int $customerId
     * @param QuoteEdit $edit
     * @return void
     */
    private function message(int $quoteId, int $customerId, QuoteEdit $edit): void
    {
        if (trim($edit->getComment()) === '') {
            if ($edit->getFiles() === []) {
                return;
            }
        }

        $commentId = $this->quotes->addComment($quoteId, Status::BY_BUYER, $customerId, trim($edit->getComment()));
        $this->attachments->store($commentId, $edit->getFiles());
    }

    /**
     * Column values for the totals of a repriced quote.
     *
     * @param array{original:float,negotiated:float,base_original:float,base_negotiated:float} $totals
     * @param int $type
     * @return array<string, mixed>
     */
    private function totals(array $totals, int $type): array
    {
        return [
            'original_total_price' => $totals['original'],
            'base_original_total_price' => $totals['base_original'],
            'negotiated_total_price' => $type ? $totals['negotiated'] : null,
            'base_negotiated_total_price' => $type ? $totals['base_negotiated'] : null,
            'negotiated_price_type' => $type ?: null,
        ];
    }

    /**
     * The grid columns that follow the quote's.
     *
     * @param array<string,mixed> $values
     * @return array<string, mixed>
     */
    private function grid(array $values): array
    {
        if (!array_key_exists('original_total_price', $values)) {
            return [];
        }

        return [
            'grand_total' => $values['original_total_price'],
            'base_grand_total' => $values['base_original_total_price'],
            'negotiated_grand_total' => $values['negotiated_total_price'],
            'base_negotiated_grand_total' => $values['base_negotiated_total_price'],
        ];
    }
}
