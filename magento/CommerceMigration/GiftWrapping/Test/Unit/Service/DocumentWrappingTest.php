<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Test\Unit\Service;

use CommerceMigration\GiftWrapping\Service\DocumentWrapping;
use Magento\Framework\DataObject;
use Magento\Framework\Model\AbstractModel;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;

class DocumentWrappingTest extends TestCase
{
    /**
     * A line pays per unit on every invoice; order wrapping only on the first.
     *
     * @return void
     */
    public function testInvoicedInTwoParts(): void
    {
        $item = new DataObject(['gw_id' => 1, 'gw_base_price' => 5, 'gw_price' => 5]);
        $data = ['gw_base_price' => 8, 'gw_price' => 8];
        $order = $this->order($data);
        $service = new DocumentWrapping();

        $first = $service->apply($this->document($item, 1), $order, DocumentWrapping::INVOICE, false);
        $second = $service->apply($this->document($item, 1), $order, DocumentWrapping::INVOICE, false);

        self::assertSame([13.0, 13.0], $first);
        self::assertSame([5.0, 5.0], $second);
        self::assertSame(10.0, $data['gw_items_base_price_invoiced']);
        self::assertSame(8.0, $data['gw_base_price_invoiced']);
    }

    /**
     * Only what was invoiced is refunded, and the card's tax uses Commerce's column names.
     *
     * @return void
     */
    public function testRefundTax(): void
    {
        $item = new DataObject(['gw_id' => 1, 'gw_base_tax_amount' => 0.5, 'gw_tax_amount' => 0.5]);
        $data = ['gw_card_base_tax_invoiced' => 0.2, 'gw_card_tax_invoiced' => 0.2];
        $order = $this->order($data);

        $sum = (new DocumentWrapping())->apply($this->document($item, 1), $order, DocumentWrapping::REFUND, true);

        self::assertSame([0.2, 0.2], $sum);
        self::assertSame(0.2, $data['gw_card_base_tax_refunded']);
    }

    /**
     * An order over a plain array.
     *
     * @param array<string,mixed> $data
     * @return Order
     */
    private function order(array &$data): Order
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnCallback(function (string $key) use (&$data) {
            return $data[$key] ?? null;
        });
        $order->method('setData')->willReturnCallback(function (string $key, $value) use (&$data, $order) {
            $data[$key] = $value;

            return $order;
        });

        return $order;
    }

    /**
     * An invoice or credit memo with one line.
     *
     * @param DataObject $orderItem
     * @param float $qty
     * @return AbstractModel
     */
    private function document(DataObject $orderItem, float $qty): AbstractModel
    {
        $line = new DataObject(['order_item' => $orderItem, 'qty' => $qty]);
        $document = $this->getMockBuilder(\Magento\Sales\Model\Order\Invoice::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getAllItems'])
            ->getMock();
        $document->method('getAllItems')->willReturn([$line]);

        return $document;
    }
}
