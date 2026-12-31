<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Observer;

use CommerceMigration\GiftCard\Observer\AllowCardRefund;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;

class AllowCardRefundTest extends TestCase
{
    public function testAnOrderPaidByCardCanBeRefunded(): void
    {
        $this->load(30.0, 10.0, self::once());
    }

    public function testNothingChangesOnceAllIsRefunded(): void
    {
        $this->load(30.0, 30.0, self::never());
    }

    private function load(float $invoiced, float $refunded, $calls): void
    {
        $data = ['gift_cards_invoiced' => $invoiced, 'gift_cards_refunded' => $refunded];
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnCallback(static fn ($key) => $data[$key] ?? null);
        $order->expects($calls)->method('setData')->with('forced_can_creditmemo', true);

        (new AllowCardRefund())->execute(new Observer(['event' => new Event(['order' => $order])]));
    }
}
