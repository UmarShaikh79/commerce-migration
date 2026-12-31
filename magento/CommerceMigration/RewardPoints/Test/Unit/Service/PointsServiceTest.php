<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Test\Unit\Service;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Exception\BalanceException;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use CommerceMigration\RewardPoints\Service\PointsService;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\Website;
use PHPUnit\Framework\TestCase;

/**
 * A balance never goes below zero, spending uses the oldest points, and earning stops at the maximum.
 */
class PointsServiceTest extends TestCase
{
    public function testSpendingConsumesAndRecords(): void
    {
        $resource = $this->resource();
        $resource->expects(self::once())->method('consume')->with(5, 40);
        $resource->expects(self::once())->method('writeBalance')->with(5, 60);
        $resource->expects(self::once())->method('addHistory');

        self::assertSame(-40, $this->service($resource)->change(7, 1, new Change(-40, PointsService::SPENT)));
    }

    public function testOverspendingChangesNothing(): void
    {
        $resource = $this->resource();
        $resource->expects(self::never())->method('writeBalance');

        $this->expectException(BalanceException::class);
        $this->service($resource)->change(7, 1, new Change(-101, PointsService::SPENT));
    }

    public function testEarningStopsAtTheMaximum(): void
    {
        $resource = $this->resource();
        $resource->expects(self::once())->method('writeBalance')->with(5, 120);

        self::assertSame(20, $this->service($resource, 120)->change(7, 1, new Change(50, PointsService::ORDER)));
    }

    private function resource(): Points
    {
        $resource = $this->createMock(Points::class);
        $resource->method('find')->willReturn(
            ['reward_id' => '5', 'points_balance' => '100', 'website_currency_code' => 'USD']
        );

        return $resource;
    }

    private function service(Points $resource, int $maximum = 0): PointsService
    {
        $config = $this->createMock(Config::class);
        $config->method('number')->willReturnCallback(
            static fn (string $path): int => $path === 'general/max_points_balance' ? $maximum : 0
        );
        $connections = $this->createMock(ResourceConnection::class);
        $connections->method('getConnection')->willReturn($this->createMock(AdapterInterface::class));
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getWebsite')->willReturn($this->createMock(Website::class));

        return new PointsService($resource, $config, $connections, $stores, $this->createMock(DateTime::class));
    }
}
