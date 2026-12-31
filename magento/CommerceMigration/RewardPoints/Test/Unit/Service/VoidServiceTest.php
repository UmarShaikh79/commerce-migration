<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Test\Unit\Service;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use CommerceMigration\RewardPoints\Service\PointsService;
use CommerceMigration\RewardPoints\Service\VoidService;
use Magento\Sales\Model\Order;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A refund takes back the points of the money that left the store.
 */
class VoidServiceTest extends TestCase
{
    /**
     * @return void
     */
    public function testHalfRefundedTakesHalf(): void
    {
        $this->assertSame([-50], $this->voided(50.0, 0.0));
    }

    /**
     * @return void
     */
    public function testRefundToStoreCreditTakesNothing(): void
    {
        $this->assertSame([], $this->voided(50.0, 50.0));
    }

    /**
     * @param float $refunded
     * @param float $toCredit
     * @return int[] Changes made to the balance.
     */
    private function voided(float $refunded, float $toCredit): array
    {
        $order = $this->createStub(Order::class);
        $order->method('getCustomerId')->willReturn(7);
        $order->method('getBaseGrandTotal')->willReturn(100.0);
        $order->method('getBaseTotalRefunded')->willReturn($refunded);
        $order->method('getData')->willReturn($toCredit);
        $store = $this->createStub(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn(1);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);
        $config = $this->createStub(Config::class);
        $config->method('number')->willReturn(1);
        $resource = $this->createStub(Points::class);
        $resource->method('entryFor')->willReturn([
            'history_id' => 3,
            'points_delta' => 100,
            'points_voided' => 0,
            'additional_data' => '{"rate":{"points":1,"currency_amount":1}}',
        ]);
        $changes = [];
        $points = $this->createStub(PointsService::class);
        $points->method('balance')->willReturn(500);
        $points->method('change')->willReturnCallback(
            function (int $customerId, int $websiteId, Change $change) use (&$changes): int {
                $changes[] = $change->getDelta();

                return $change->getDelta();
            }
        );

        (new VoidService($config, $resource, $points, $stores))->purchase($order);

        return $changes;
    }
}
