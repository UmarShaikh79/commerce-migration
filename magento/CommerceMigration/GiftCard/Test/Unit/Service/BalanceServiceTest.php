<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Model\ResourceModel\Account;
use CommerceMigration\GiftCard\Model\ResourceModel\History;
use CommerceMigration\GiftCard\Service\BalanceService;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\TestCase;

/**
 * A balance never goes below zero and every change is recorded.
 */
class BalanceServiceTest extends TestCase
{
    public function testSpendingAllMarksTheCardUsed(): void
    {
        $account = $this->account();
        $account->expects(self::once())->method('writeBalance')->with(5, '0.0000', 1);
        $history = $this->createMock(History::class);
        $history->expects(self::once())->method('add')->with(self::callback(
            static fn (array $row): bool => $row['balance_delta'] === '-10.0000'
        ));
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('commit');

        $this->service($account, $history, $connection)->change(5, -10.0, BalanceService::USED, '');
    }

    public function testOverspendingChangesNothing(): void
    {
        $account = $this->account();
        $account->expects(self::never())->method('writeBalance');
        $history = $this->createMock(History::class);
        $history->expects(self::never())->method('add');
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('rollBack');

        $this->expectException(BalanceException::class);
        $this->service($account, $history, $connection)->change(5, -10.01, BalanceService::USED, '');
    }

    public function testSameBalanceIsNotRecorded(): void
    {
        $history = $this->createMock(History::class);
        $history->expects(self::never())->method('add');

        $this->service($this->account(), $history, $this->createMock(AdapterInterface::class))->set(5, 10.0, '');
    }

    public function testRedeemingEmptiesTheCardAndMarksItRedeemed(): void
    {
        $account = $this->account();
        $account->expects(self::once())->method('writeBalance')->with(5, '0.0000', 2);

        $history = $this->createMock(History::class);
        $service = $this->service($account, $history, $this->createMock(AdapterInterface::class));

        self::assertSame(10.0, $service->redeem(5, ''));
    }

    private function account(): Account
    {
        $account = $this->createMock(Account::class);
        $account->method('lock')->willReturn(['giftcardaccount_id' => '5', 'balance' => '10.0000', 'state' => '0']);

        return $account;
    }

    private function service(Account $account, History $history, AdapterInterface $connection): BalanceService
    {
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);

        return new BalanceService($account, $history, $resource, $this->createMock(DateTime::class));
    }
}
