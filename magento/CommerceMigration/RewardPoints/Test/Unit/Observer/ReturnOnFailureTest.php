<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Test\Unit\Observer;

use CommerceMigration\RewardPoints\Observer\ReturnOnFailure;
use CommerceMigration\RewardPoints\Service\OrderService;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * A several address checkout that fails returns the points of the orders that were not saved.
 */
class ReturnOnFailureTest extends TestCase
{
    /**
     * @return void
     */
    public function testOnlyUnsavedOrdersGetPointsBack(): void
    {
        $lost = $this->order(0);
        $saved = $this->order(12);
        $orders = $this->createMock(OrderService::class);
        $orders->expects($this->once())->method('giveBack')->with($lost, 50);
        $observer = new ReturnOnFailure($orders, $this->createStub(LoggerInterface::class));

        $observer->execute(new Observer(['event' => new Event(['orders' => [$lost, $saved]])]));
    }

    /**
     * @param int $id
     * @return Order
     */
    private function order(int $id): Order
    {
        $order = $this->createStub(Order::class);
        $order->method('getId')->willReturn($id);
        $order->method('getData')->willReturnMap([
            ['reward_points_taken', null, true],
            ['reward_points_balance', null, 50],
        ]);

        return $order;
    }
}
