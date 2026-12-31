<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Test\Unit\Service;

use CommerceMigration\StoreCredit\Exception\BalanceException;
use CommerceMigration\StoreCredit\Mapper\BalanceMapper;
use CommerceMigration\StoreCredit\Model\ResourceModel\Balance;
use CommerceMigration\StoreCredit\Service\BalanceService;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\Website;
use PHPUnit\Framework\TestCase;

/**
 * A balance never goes below zero and every change is recorded.
 */
class BalanceServiceTest extends TestCase
{
    public function testSpendingIsRecorded(): void
    {
        $resource = $this->resource();
        $resource->expects(self::once())->method('writeAmount')->with(5, '0.0000');
        $resource->expects(self::once())->method('addHistory')->with(self::callback(
            static fn (array $row): bool => $row['balance_delta'] === '-10.0000' && $row['action'] === 3
        ));
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('commit');

        $this->service($resource, $connection)->change(7, 1, -10.0, BalanceService::USED, '');
    }

    public function testOverspendingChangesNothing(): void
    {
        $resource = $this->resource();
        $resource->expects(self::never())->method('writeAmount');
        $resource->expects(self::never())->method('addHistory');
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('rollBack');

        $this->expectException(BalanceException::class);
        $this->service($resource, $connection)->change(7, 1, -10.01, BalanceService::USED, '');
    }

    public function testNothingToChangeWritesNothing(): void
    {
        $resource = $this->resource();
        $resource->expects(self::never())->method('ensure');

        $this->service($resource, $this->createMock(AdapterInterface::class))
            ->change(7, 1, 0.0, BalanceService::UPDATED, '');
    }

    private function resource(): Balance
    {
        $resource = $this->createMock(Balance::class);
        $resource->method('find')->willReturn(['balance_id' => '5', 'amount' => '10.0000']);

        return $resource;
    }

    private function service(Balance $resource, AdapterInterface $connection): BalanceService
    {
        $connections = $this->createMock(ResourceConnection::class);
        $connections->method('getConnection')->willReturn($connection);
        $website = $this->createMock(Website::class);
        $website->method('getBaseCurrencyCode')->willReturn('USD');
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getWebsite')->willReturn($website);

        return new BalanceService(
            $resource,
            new BalanceMapper(),
            $connections,
            $stores,
            $this->createMock(DateTime::class)
        );
    }
}
