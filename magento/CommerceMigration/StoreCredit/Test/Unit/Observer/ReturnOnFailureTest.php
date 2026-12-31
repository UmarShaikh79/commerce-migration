<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Test\Unit\Observer;

use CommerceMigration\StoreCredit\Observer\ReturnOnFailure;
use CommerceMigration\StoreCredit\Service\RedemptionService;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ReturnOnFailureTest extends TestCase
{
    public function testOnlyTheOrdersThatWereNeverStoredGiveCreditBack(): void
    {
        $lost = $this->order(null);
        $redemption = $this->createMock(RedemptionService::class);
        $redemption->expects(self::once())->method('giveBack')->with($lost, 20.0);
        $observer = new ReturnOnFailure($redemption, $this->createStub(LoggerInterface::class));

        $observer->execute(new Observer(['event' => new Event(['orders' => [$lost, $this->order(7)]])]));
    }

    /**
     * @param int|null $id
     * @return Order
     */
    private function order(?int $id): Order
    {
        $order = $this->createStub(Order::class);
        $order->method('getId')->willReturn($id);
        $order->method('getData')->willReturnMap([
            ['customer_balance_taken', null, true],
            ['base_customer_balance_amount', null, 20.0],
        ]);

        return $order;
    }
}
