<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Service;

use Magento\Framework\Model\AbstractModel;
use Magento\Sales\Model\Order;

/**
 * Wrapping on invoices and credit memos: that of the order and the card go once, that of a line goes with
 * each of its units. (Commerce bills the units of a line's first invoice only and loses the rest.)
 */
class DocumentWrapping
{
    /** Stages: what is billed now, what it is marked as, and what it comes from. */
    public const INVOICE = ['mark' => '_invoiced', 'from' => ''];

    public const REFUND = ['mark' => '_refunded', 'from' => '_invoiced'];

    /** Amounts of the order that are billed once. */
    private const ONCE = ['gw', 'gw_card'];

    /**
     * Fills a document's wrapping amounts and marks them on the order.
     *
     * @param AbstractModel $document An invoice or credit memo.
     * @param Order $order
     * @param array{mark:string,from:string} $stage
     * @param bool $tax Whether to take the tax amounts rather than the prices.
     * @return array{0: float, 1: float} Sum added, in the order's currency and in the base one.
     */
    public function apply(AbstractModel $document, Order $order, array $stage, bool $tax): array
    {
        $names = $tax ? ['base_tax_amount', 'tax_amount'] : ['base_price', 'price'];
        $sums = $this->items($document, $stage, $names);
        if ($sums[0] > 0) {
            $this->addTo($order, $this->itemsColumn('base_', $tax, $stage['mark']), $sums[0]);
            $this->addTo($order, $this->itemsColumn('', $tax, $stage['mark']), $sums[1]);
            $document->setData('gw_items_' . $names[0], $sums[0]);
            $document->setData('gw_items_' . $names[1], $sums[1]);
        }

        $total = [$sums[1], $sums[0]];
        foreach (self::ONCE as $prefix) {
            $amounts = $this->once($order, $prefix, $stage, $tax);
            if ($amounts === null) {
                continue;
            }

            $document->setData($prefix . '_' . $names[0], $amounts[0]);
            $document->setData($prefix . '_' . $names[1], $amounts[1]);
            $total = [$total[0] + $amounts[1], $total[1] + $amounts[0]];
        }

        return $total;
    }

    /**
     * Sum of the wrapped lines on the document.
     *
     * @param AbstractModel $document
     * @param array{mark:string,from:string} $stage
     * @param string[] $names
     * @return float[] Base and order currency.
     */
    private function items(AbstractModel $document, array $stage, array $names): array
    {
        $sums = [0.0, 0.0];
        foreach ($document->getAllItems() as $documentItem) {
            $item = $documentItem->getOrderItem();
            $qty = (float) $documentItem->getQty();
            $base = (float) $item->getData('gw_' . $names[0] . $stage['from']);
            if ($qty <= 0) {
                continue;
            }

            if (!$item->getData('gw_id')) {
                continue;
            }

            if ($base <= 0) {
                continue;
            }

            $price = (float) $item->getData('gw_' . $names[1] . $stage['from']);
            $item->setData('gw_' . $names[0] . $stage['mark'], $base);
            $item->setData('gw_' . $names[1] . $stage['mark'], $price);
            $sums = [$sums[0] + $base * $qty, $sums[1] + $price * $qty];
        }

        return $sums;
    }

    /**
     * The order wrapping or card amount, if this document is the first to take it.
     *
     * @param Order $order
     * @param string $prefix
     * @param array{mark:string,from:string} $stage
     * @param bool $tax
     * @return float[]|null Base and order currency.
     */
    private function once(Order $order, string $prefix, array $stage, bool $tax): ?array
    {
        $column = function (string $base, string $suffix) use ($prefix, $tax): string {
            if ($suffix === '') {
                return $prefix . '_' . $base . ($tax ? 'tax_amount' : 'price');
            }

            // Commerce names the card's tax columns without "amount".
            if ($tax) {
                if ($prefix === 'gw_card') {
                    return $prefix . '_' . $base . 'tax' . $suffix;
                }
            }

            return $prefix . '_' . $base . ($tax ? 'tax_amount' : 'price') . $suffix;
        };
        $amount = (float) $order->getData($column('base_', $stage['from']));
        if ($amount <= 0) {
            return null;
        }

        if ($amount === (float) $order->getData($column('base_', $stage['mark']))) {
            return null;
        }

        $price = (float) $order->getData($column('', $stage['from']));
        $order->setData($column('base_', $stage['mark']), $amount);
        $order->setData($column('', $stage['mark']), $price);

        return [$amount, $price];
    }

    /**
     * Name of an order column that sums the wrapped lines.
     *
     * @param string $base
     * @param bool $tax
     * @param string $mark
     * @return string
     */
    private function itemsColumn(string $base, bool $tax, string $mark): string
    {
        return 'gw_items_' . $base . ($tax ? 'tax' : 'price') . $mark;
    }

    /**
     * Adds to an amount of the order.
     *
     * @param Order $order
     * @param string $column
     * @param float $amount
     * @return void
     */
    private function addTo(Order $order, string $column, float $amount): void
    {
        $order->setData($column, (float) $order->getData($column) + $amount);
    }
}
