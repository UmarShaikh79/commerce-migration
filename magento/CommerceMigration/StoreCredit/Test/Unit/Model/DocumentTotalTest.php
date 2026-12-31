<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Test\Unit\Model;

use CommerceMigration\StoreCredit\Model\Creditmemo\Total\StoreCredit as CreditmemoTotal;
use CommerceMigration\StoreCredit\Model\Invoice\Total\StoreCredit as InvoiceTotal;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Invoice;
use PHPUnit\Framework\TestCase;

/**
 * Invoices and credit memos never take or return more credit than is left.
 */
class DocumentTotalTest extends TestCase
{
    public function testInvoiceTakesWhatIsLeft(): void
    {
        $invoice = $this->document(Invoice::class, [
            'base_customer_balance_amount' => 30, 'customer_balance_amount' => 30,
            'base_customer_balance_invoiced' => 20, 'customer_balance_invoiced' => 20,
        ], 50.0);
        $invoice->expects(self::once())->method('setBaseGrandTotal')->with(40.0);

        (new InvoiceTotal())->collect($invoice);
    }

    public function testCreditMemoReturnsNoMoreThanWasInvoiced(): void
    {
        $creditmemo = $this->document(Creditmemo::class, [
            'base_customer_balance_invoiced' => 30, 'customer_balance_invoiced' => 30,
        ], 20.0);
        $creditmemo->expects(self::once())->method('setBaseGrandTotal')->with(0.0);

        (new CreditmemoTotal())->collect($creditmemo);

        self::assertTrue($creditmemo->getData('allow_zero_grand_total'));
    }

    private function document(string $class, array $orderData, float $total)
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnCallback(static fn (string $key) => $orderData[$key] ?? null);
        $document = $this->getMockBuilder($class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getOrder', 'getBaseGrandTotal', 'getGrandTotal', 'setBaseGrandTotal', 'setGrandTotal'])
            ->getMock();
        $document->method('getOrder')->willReturn($order);
        $document->method('getBaseGrandTotal')->willReturn($total);
        $document->method('getGrandTotal')->willReturn($total);

        return $document;
    }
}
