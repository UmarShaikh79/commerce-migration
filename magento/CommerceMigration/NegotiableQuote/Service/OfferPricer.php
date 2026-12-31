<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * Puts the offered prices on the lines of a quote, or takes them off again.
 */
class OfferPricer
{
    /** @var PriceCalculator */
    private PriceCalculator $calculator;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /**
     * Constructor.
     *
     * @param PriceCalculator $calculator
     * @param Quotes $quotes
     * @param CartRepositoryInterface $carts
     */
    public function __construct(
        PriceCalculator $calculator,
        Quotes $quotes,
        CartRepositoryInterface $carts
    ) {
        $this->calculator = $calculator;
        $this->quotes = $quotes;
        $this->carts = $carts;
    }

    /**
     * Price the lines from their list prices and the offer, and save the cart.
     *
     * @param Quote $cart
     * @param int $type Zero takes the offer off.
     * @param float $value
     * @return array{original: float, negotiated: float, base_original: float, base_negotiated: float}
     * @throws QuoteException
     */
    public function price(Quote $cart, int $type, float $value): array
    {
        $prices = $this->quotes->originalPrices((int) $cart->getId());
        $total = 0.0;
        foreach ($cart->getAllVisibleItems() as $item) {
            $total += ($prices[(int) $item->getId()] ?? 0.0) * (float) $item->getQty();
        }

        $factor = $type === 0 ? 1.0 : $this->calculator->factor($type, $value, $total);
        foreach ($cart->getAllVisibleItems() as $item) {
            $list = $prices[(int) $item->getId()] ?? null;
            $price = $type === 0 || $list === null ? null : round($list * $factor, 4);
            $item->setCustomPrice($price);
            $item->setOriginalCustomPrice($price);
            // a price worked out earlier in this request would be used again instead of the new one
            $item->setData('calculation_price', null);
            $item->setData('base_calculation_price', null);
            $item->getProduct()->setIsSuperMode(true);
        }

        $cart->setTotalsCollectedFlag(false)->collectTotals();
        $this->carts->save($cart);
        $rate = (float) ($cart->getBaseToQuoteRate() ?: 1);
        $negotiated = (float) $cart->getSubtotal();

        return [
            'original' => round($total, 4),
            'negotiated' => $negotiated,
            'base_original' => round($total / $rate, 4),
            'base_negotiated' => (float) $cart->getBaseSubtotal(),
        ];
    }
}
