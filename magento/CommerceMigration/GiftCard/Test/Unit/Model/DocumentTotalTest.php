<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Model;

use CommerceMigration\GiftCard\Model\Creditmemo\Total\GiftCard as CreditmemoTotal;
use CommerceMigration\GiftCard\Model\Invoice\Total\GiftCard as InvoiceTotal;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Invoice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Invoices and credit memos take only what is left of the gift card payment.
 */
class DocumentTotalTest extends TestCase
{
    /**
     * Cases.
     *
     * @return array<string, array{string, string, array<string, float>, float}>
     */
    public static function documentCases(): array
    {
        $order = ['base_gift_cards_amount' => 30.0, 'gift_cards_amount' => 30.0, 'base_gift_cards_invoiced' => 10.0,
            'gift_cards_invoiced' => 10.0, 'base_gift_cards_refunded' => 4.0, 'gift_cards_refunded' => 4.0];

        return [
            'invoice' => [InvoiceTotal::class, Invoice::class, $order, 20.0],
            'credit memo' => [CreditmemoTotal::class, Creditmemo::class, $order, 6.0],
        ];
    }

    #[DataProvider('documentCases')]
    public function testTakesWhatIsLeft(string $total, string $type, array $values, float $expected): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnCallback(static fn (string $key) => $values[$key]);
        $document = $this->getMockBuilder($type)
            ->disableOriginalConstructor()
            ->onlyMethods(['getOrder'])
            ->getMock();
        $document->method('getOrder')->willReturn($order);
        $document->setBaseGrandTotal(100.0)->setGrandTotal(100.0);

        (new $total())->collect($document);

        self::assertEquals($expected, $document->getData('base_gift_cards_amount'));
        self::assertEquals(100.0 - $expected, $document->getGrandTotal());
    }
}
