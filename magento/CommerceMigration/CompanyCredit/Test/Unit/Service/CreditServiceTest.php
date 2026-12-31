<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Test\Unit\Service;

use CommerceMigration\CompanyCredit\Data\Operation;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Mapper\CreditMapper;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit;
use CommerceMigration\CompanyCredit\Service\CreditNotifier;
use CommerceMigration\CompanyCredit\Service\CreditService;
use CommerceMigration\CompanyCredit\Service\ExchangeRate;
use CommerceMigration\CompanyCredit\Service\HistoryWriter;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

/**
 * A purchase must fit within the limit unless the company may exceed it, and every change is recorded.
 */
class CreditServiceTest extends TestCase
{
    public function testPurchaseWithinTheLimit(): void
    {
        $resource = $this->resource(0);
        $resource->expects(self::once())->method('write')->with(9, ['balance' => '-100.0000'])->willReturn(9);
        $resource->expects(self::once())->method('addHistory')->with(self::callback(
            static fn (array $row): bool => $row['amount'] === '-60.0000' && $row['available_credit'] === '0.0000'
        ));

        $this->service($resource)->apply(3, new Operation(-60.0, CreditService::PURCHASE, 'USD'));
    }

    public function testPurchaseOverTheLimitChangesNothing(): void
    {
        $resource = $this->resource(0);
        $resource->expects(self::never())->method('write');

        $this->expectException(CreditException::class);
        $this->service($resource)->apply(3, new Operation(-60.01, CreditService::PURCHASE, 'USD'));
    }

    public function testCompanyAllowedToExceed(): void
    {
        $resource = $this->resource(1);
        $resource->expects(self::once())->method('write')->willReturn(9);

        $this->service($resource)->apply(3, new Operation(-500.0, CreditService::PURCHASE, 'USD'));
    }

    private function resource(int $exceed): Credit
    {
        $resource = $this->createMock(Credit::class);
        $resource->method('lockCompany')->willReturn(true);
        $resource->method('find')->willReturn([
            'entity_id' => '9', 'credit_limit' => '100.0000', 'balance' => '-40.0000',
            'currency_code' => 'USD', 'exceed_limit' => (string) $exceed,
        ]);

        return $resource;
    }

    private function service(Credit $resource): CreditService
    {
        $connections = $this->createMock(ResourceConnection::class);
        $rates = $this->createMock(ExchangeRate::class);
        $rates->method('get')->willReturn(1.0);
        $user = $this->createMock(UserContextInterface::class);
        $connections->method('getConnection')->willReturn($this->createMock(AdapterInterface::class));

        return new CreditService(
            $resource,
            new CreditMapper(),
            $connections,
            $rates,
            new HistoryWriter($resource, $rates, $user, new Json()),
            $this->createMock(CreditNotifier::class),
            $this->createMock(StoreManagerInterface::class)
        );
    }
}
