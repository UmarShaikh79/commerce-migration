<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Mapper;

use CommerceMigration\PurchaseOrder\Data\Cart;
use Magento\Quote\Model\Quote;

/**
 * Reads a quote.
 */
class CartMapper
{
    /**
     * The figures of a cart.
     *
     * @param Quote $quote
     * @return Cart
     */
    public function map(Quote $quote): Cart
    {
        $skus = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            $skus[$item->getSku()] = true;
        }

        $shipping = (float) $quote->getShippingAddress()->getShippingAmount();

        $total = (float) $quote->getGrandTotal();

        return new Cart($total, count($skus), $shipping, (string) $quote->getQuoteCurrencyCode());
    }

    /**
     * The lines of a cart, kept with the order for the approver to read.
     *
     * @param Quote $quote
     * @return array<int, array<string, mixed>>
     */
    public function lines(Quote $quote): array
    {
        $lines = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            $lines[] = [
                'sku' => (string) $item->getSku(),
                'name' => (string) $item->getName(),
                'qty' => (float) $item->getQty(),
                'row_total' => (float) $item->getRowTotalInclTax(),
            ];
        }

        return $lines;
    }
}
