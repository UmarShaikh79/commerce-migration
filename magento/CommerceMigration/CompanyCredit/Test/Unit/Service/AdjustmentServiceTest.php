<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Test\Unit\Service;

use CommerceMigration\CompanyCredit\Data\Credit;
use CommerceMigration\CompanyCredit\Data\LimitChange;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use CommerceMigration\CompanyCredit\Service\AdjustmentService;
use CommerceMigration\CompanyCredit\Service\CreditService;
use CommerceMigration\CompanyCredit\Service\LimitService;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class AdjustmentServiceTest extends TestCase
{
    public function testConvertMovesEveryCompanyOfTheCurrencyWithTheRate(): void
    {
        $account = $this->createMock(Credit::class);
        $account->method('isExceedAllowed')->willReturn(true);
        $credits = $this->createMock(CreditService::class);
        $credits->method('get')->willReturn($account);
        $resource = $this->createMock(CreditResource::class);
        $resource->method('companiesIn')->with('USD')->willReturn([4, 9]);
        $changed = [];
        $limits = $this->createMock(LimitService::class);
        $limits->method('change')->willReturnCallback(
            function (int $companyId, LimitChange $change) use (&$changed): void {
                $changed[] = $companyId;
            }
        );
        $service = new AdjustmentService($credits, $limits, $resource, new Json());

        self::assertSame(2, $service->convert('USD', 'EUR', '0.9'));
        self::assertSame([4, 9], $changed);
    }

    public function testConvertNeedsARateAboveZero(): void
    {
        $service = new AdjustmentService(
            $this->createMock(CreditService::class),
            $this->createMock(LimitService::class),
            $this->createMock(CreditResource::class),
            new Json()
        );

        $this->expectException(CreditException::class);
        $service->convert('USD', 'EUR', '0');
    }
}
