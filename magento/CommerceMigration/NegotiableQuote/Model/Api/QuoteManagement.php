<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\Api;

use CommerceMigration\NegotiableQuote\Api\NegotiableQuoteManagementInterface;
use CommerceMigration\NegotiableQuote\Data\QuoteEdit;
use CommerceMigration\NegotiableQuote\Data\Terms;
use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Service\BuyerService;
use CommerceMigration\NegotiableQuote\Service\SellerService;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * The quote calls of the REST API.
 */
class QuoteManagement implements NegotiableQuoteManagementInterface
{
    /** @var BuyerService */
    private BuyerService $buyer;

    /** @var SellerService */
    private SellerService $seller;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /**
     * Constructor.
     *
     * @param BuyerService $buyer
     * @param SellerService $seller
     * @param Quotes $quotes
     * @param CartRepositoryInterface $carts
     */
    public function __construct(
        BuyerService $buyer,
        SellerService $seller,
        Quotes $quotes,
        CartRepositoryInterface $carts
    ) {
        $this->buyer = $buyer;
        $this->seller = $seller;
        $this->quotes = $quotes;
        $this->carts = $carts;
    }

    /**
     * Create the quote management.
     *
     * @param int $quoteId
     * @param string $quoteName
     * @param string $comment
     * @param \CommerceMigration\NegotiableQuote\Api\Data\AttachmentInterface[] $files
     * @return bool
     */
    public function create($quoteId, $quoteName, $comment = '', array $files = [])
    {
        $this->buyer->request($this->carts->get((int) $quoteId), (string) $quoteName, $this->edit($comment, $files));

        return true;
    }

    /**
     * Admin send.
     *
     * @param int $quoteId
     * @param string $comment
     * @param \CommerceMigration\NegotiableQuote\Api\Data\AttachmentInterface[] $files
     * @return bool
     * @throws QuoteException
     */
    public function adminSend($quoteId, $comment = '', array $files = [])
    {
        $quote = $this->quotes->find((int) $quoteId);
        if ($quote === []) {
            throw new QuoteException(__('There is no such quote.'));
        }

        $shipping = $quote['shipping_price'] === null ? null : (float) $quote['shipping_price'];
        $terms = new Terms(
            (int) $quote['negotiated_price_type'],
            (float) $quote['negotiated_price_value'],
            (string) $quote['expiration_period'] >= gmdate('Y-m-d') ? (string) $quote['expiration_period'] : '',
            $shipping
        );
        $this->seller->save((int) $quoteId, 0, $terms, $this->edit($comment, $files), true);

        return true;
    }

    /**
     * Decline the quote management.
     *
     * @param int $quoteId
     * @param string $reason
     * @return bool
     */
    public function decline($quoteId, $reason)
    {
        $this->seller->decline((int) $quoteId, 0, $this->edit($reason, []));

        return true;
    }

    /**
     * Edit the quote management.
     *
     * @param string $comment
     * @param \CommerceMigration\NegotiableQuote\Api\Data\AttachmentInterface[] $files
     * @return QuoteEdit
     */
    private function edit($comment, array $files): QuoteEdit
    {
        $decoded = [];
        foreach ($files as $file) {
            // the API sends files base64 encoded
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            $content = (string) base64_decode($file->getBase64EncodedData(), true);
            $decoded[] = [
                'name' => $file->getName(),
                'content' => $content,
            ];
        }

        return new QuoteEdit([], [], '', 0.0, (string) $comment, $decoded);
    }
}
