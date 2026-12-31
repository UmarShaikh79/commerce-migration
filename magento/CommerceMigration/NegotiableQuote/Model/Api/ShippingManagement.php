<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\Api;

use CommerceMigration\NegotiableQuote\Api\NegotiableQuoteShippingManagementInterface;
use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * The shipping method of a quote.
 */
class ShippingManagement implements NegotiableQuoteShippingManagementInterface
{
    /** @var Quotes */
    private Quotes $quotes;

    /** @var Status */
    private Status $status;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     * @param Status $status
     * @param CartRepositoryInterface $carts
     */
    public function __construct(
        Quotes $quotes,
        Status $status,
        CartRepositoryInterface $carts
    ) {
        $this->quotes = $quotes;
        $this->status = $status;
        $this->carts = $carts;
    }

    /**
     * Set shipping method.
     *
     * @param int $quoteId
     * @param string $shippingMethod
     * @return bool
     * @throws QuoteException
     */
    public function setShippingMethod($quoteId, $shippingMethod)
    {
        $quote = $this->quotes->find((int) $quoteId);
        if ($quote === []) {
            throw new QuoteException(__('This quote cannot be changed.'));
        }

        if (!$this->status->sellerMay(Status::SEND, (string) $quote['status'])) {
            throw new QuoteException(__('This quote cannot be changed.'));
        }

        $cart = $this->carts->get((int) $quoteId);
        $address = $cart->getShippingAddress();
        $address->setCollectShippingRates(true)->collectShippingRates();
        if (!$address->getShippingRateByCode((string) $shippingMethod)) {
            throw new QuoteException(__('The shipping method %1 is not offered for this quote.', $shippingMethod));
        }

        $address->setShippingMethod((string) $shippingMethod);
        $cart->setIsActive(false);
        $cart->setTotalsCollectedFlag(false)->collectTotals();
        $this->carts->save($cart);

        return true;
    }
}
