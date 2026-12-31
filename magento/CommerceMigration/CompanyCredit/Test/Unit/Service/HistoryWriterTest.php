<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Test\Unit\Service;

use CommerceMigration\CompanyCredit\Data\Credit;
use CommerceMigration\CompanyCredit\Data\Operation;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use CommerceMigration\CompanyCredit\Service\ExchangeRate;
use CommerceMigration\CompanyCredit\Service\HistoryWriter;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class HistoryWriterTest extends TestCase
{
    public function testAnOrderChargedAndShownInOneCurrencyStoresTheRateFromTheCreditCurrency(): void
    {
        $row = $this->written('USD', 'USD');

        self::assertSame('USD', $row['currency_operation']);
        self::assertSame('1.250000000000', $row['rate']);
        self::assertArrayNotHasKey('rate_credit', $row);
    }

    public function testAnOrderShownInAnotherCurrencyStoresBothRates(): void
    {
        $row = $this->written('USD', 'GBP');

        self::assertSame('GBP', $row['currency_operation']);
        self::assertSame('0.700000000000', $row['rate']);
        self::assertSame('0.800000000000', $row['rate_credit']);
    }

    /**
     * The row written for an order, with a company whose credit is in EUR.
     *
     * @param string $base
     * @param string $shown
     * @return array
     */
    private function written(string $base, string $shown): array
    {
        $rates = $this->createMock(ExchangeRate::class);
        $rates->method('find')->willReturnMap([['EUR', 'USD', 1.25], ['USD', 'GBP', 0.7], ['USD', 'EUR', 0.8]]);
        $row = [];
        $resource = $this->createMock(CreditResource::class);
        $resource->method('addHistory')->willReturnCallback(
            function (array $written) use (&$row): int {
                $row = $written;

                return 1;
            }
        );
        $credit = $this->createMock(Credit::class);
        $credit->method('getCurrency')->willReturn('EUR');
        $operation = $this->createMock(Operation::class);
        $operation->method('getCurrency')->willReturn($base);
        $operation->method('getOrderCurrency')->willReturn($shown);
        $operation->method('getComment')->willReturn([]);
        $operation->method('getReference')->willReturn('');

        $writer = new HistoryWriter($resource, $rates, $this->createMock(UserContextInterface::class), new Json());
        $writer->write($credit, $operation);

        return $row;
    }
}
