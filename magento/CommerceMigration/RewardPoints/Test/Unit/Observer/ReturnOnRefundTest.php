<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Test\Unit\Observer;

use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Observer\ReturnOnRefund;
use CommerceMigration\RewardPoints\Service\OrderService;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A refund nobody chose points for, as through the API, returns all that was spent.
 */
class ReturnOnRefundTest extends TestCase
{
    /**
     * @return void
     */
    public function testWithoutAChoiceAllSpentPointsReturn(): void
    {
        $order = $this->createStub(Order::class);
        $creditmemo = new DataObject([
            'order' => $order,
            'base_reward_currency_amount' => 10,
            'reward_points_balance' => 100,
        ]);
        $orders = $this->createMock(OrderService::class);
        $orders->expects($this->once())->method('giveBack')->with($order, 100);
        $store = $this->createStub(StoreInterface::class);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);
        $observer = new ReturnOnRefund($orders, $this->createStub(Config::class), $stores);

        $observer->execute(new Observer(['event' => new Event(['creditmemo' => $creditmemo])]));
    }
}
