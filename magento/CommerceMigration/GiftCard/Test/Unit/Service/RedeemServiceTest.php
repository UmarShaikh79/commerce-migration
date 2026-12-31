<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\BalanceService;
use CommerceMigration\GiftCard\Service\RedeemService;
use CommerceMigration\GiftCard\Service\StoreCreditGateway;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Module\Manager;
use PHPUnit\Framework\TestCase;

class RedeemServiceTest extends TestCase
{
    public function testTheBalanceBecomesStoreCredit(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('commit');

        self::assertSame(12.0, $this->service($connection, true, true)->redeem('ABC', 4, 1));
    }

    public function testNothingChangesWhenStoreCreditDoesNotTakeIt(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('rollBack');

        $this->expectException(BalanceException::class);
        $this->service($connection, true, false)->redeem('ABC', 4, 1);
    }

    public function testACardThatIsNotRedeemableIsRefused(): void
    {
        $this->expectException(BalanceException::class);
        $this->service($this->createMock(AdapterInterface::class), false, true)->redeem('ABC', 4, 1);
    }

    private function service(AdapterInterface $connection, bool $redeemable, bool $taken): RedeemService
    {
        $account = $this->createMock(Account::class);
        $account->method('getData')->willReturn($redeemable);
        $account->method('getCode')->willReturn('ABC');
        $reader = $this->createMock(AccountReader::class);
        $reader->method('findByCode')->willReturn($account);
        $reader->method('problem')->willReturn('');
        $balance = $this->createMock(BalanceService::class);
        $balance->method('redeem')->willReturn(12.0);
        $gateway = $this->createMock(StoreCreditGateway::class);
        $gateway->method('credit')->willReturn($taken);
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturn(true);
        $modules = $this->createMock(Manager::class);
        $modules->method('isEnabled')->willReturn(true);

        return new RedeemService($reader, $balance, $gateway, $resource, $config, $modules);
    }
}
