<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Test\Unit\Observer;

use CommerceMigration\StoreCredit\Observer\AllowStoreCreditRefund;
use CommerceMigration\StoreCredit\Observer\RefundToCredit;
use CommerceMigration\StoreCredit\Service\RedemptionService;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RefundChoiceTest extends TestCase
{
    /**
     * @return array<string, array{0: float|null, 1: float}>
     */
    public static function amounts(): array
    {
        return [
            'no amount means all of it' => [null, 85.0],
            'less than the used credit adds nothing' => [10.0, 0.0],
            'the used credit counts inside the amount' => [50.0, 20.0],
            'never more than the money refunded' => [1000.0, 85.0],
        ];
    }

    #[DataProvider('amounts')]
    public function testTheTypedAmountIsTheTotalForStoreCredit(?float $typed, float $added): void
    {
        $order = $this->createStub(Order::class);
        $order->method('getCustomerId')->willReturn(5);
        $order->method('getBaseToOrderRate')->willReturn(1.0);
        $data = ['commerce_refund_to_credit' => true, 'commerce_store_credit_amount' => $typed,
            'base_customer_balance_amount' => 30.0];
        $creditmemo = $this->createStub(Creditmemo::class);
        $creditmemo->method('getData')->willReturnCallback(static fn ($key) => $data[$key] ?? null);
        $creditmemo->method('getOrder')->willReturn($order);
        $creditmemo->method('getBaseGrandTotal')->willReturn(85.0);
        $creditmemo->method('getGrandTotal')->willReturn(85.0);
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->expects($added > 0 ? self::once() : self::never())->method('giveBack')
            ->with($order, $added);

        (new RefundToCredit($redemption))->execute($this->event(['creditmemo' => $creditmemo]));
    }

    public function testAnOrderPaidByStoreCreditCanBeRefunded(): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnMap([
            ['customer_balance_invoiced', null, 115.0],
            ['customer_balance_refunded', null, 0.0],
        ]);
        $order->expects(self::once())->method('setData')->with('forced_can_creditmemo', true);

        (new AllowStoreCreditRefund())->execute($this->event(['order' => $order]));
    }

    public function testNothingLeftToGiveBackForcesNothing(): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturn(115.0);
        $order->expects(self::never())->method('setData');

        (new AllowStoreCreditRefund())->execute($this->event(['order' => $order]));
    }

    /**
     * @param array<string,object> $data
     * @return Observer
     */
    private function event(array $data): Observer
    {
        return new Observer(['event' => new Event($data)]);
    }
}
