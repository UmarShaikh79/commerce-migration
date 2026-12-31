<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Test\Unit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\CompanyCredit\Data\Credit;
use CommerceMigration\CompanyCredit\Data\LimitChange;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use CommerceMigration\CompanyCredit\Service\ActorName;
use CommerceMigration\CompanyCredit\Service\CreditCurrency;
use CommerceMigration\CompanyCredit\Service\CreditNotifier;
use CommerceMigration\CompanyCredit\Service\CreditService;
use CommerceMigration\CompanyCredit\Service\HistoryWriter;
use CommerceMigration\CompanyCredit\Service\LimitService;
use PHPUnit\Framework\TestCase;

class LimitServiceTest extends TestCase
{
    public function testFirstLimitIsRecordedAsAllocation(): void
    {
        $types = $this->change(new Credit(9, null, 0.0, 'USD'), new LimitChange(100.0, false));

        self::assertSame([CreditService::ALLOCATE], $types);
    }

    public function testSavingWithoutAChangeRecordsNothing(): void
    {
        self::assertSame([], $this->change(new Credit(9, 100.0, 0.0, 'USD'), new LimitChange(100.0, false)));
        self::assertSame([], $this->change(new Credit(9, null, 0.0, 'USD'), new LimitChange(0.0, false)));
    }

    public function testNewLimitIsRecordedAsUpdate(): void
    {
        $types = $this->change(new Credit(9, 100.0, 0.0, 'USD'), new LimitChange(200.0, false));

        self::assertSame([CreditService::UPDATE], $types);
    }

    private function change(Credit $before, LimitChange $change): array
    {
        $types = [];
        $credits = $this->createMock(CreditService::class);
        $credits->method('inTransaction')->willReturnCallback(
            static fn (int $companyId, callable $work) => $work($before)
        );
        $history = $this->createMock(HistoryWriter::class);
        $history->method('write')->willReturnCallback(
            static function (Credit $after, $operation) use (&$types): int {
                $types[] = $operation->getType();

                return count($types);
            }
        );
        $service = new LimitService(
            $credits,
            $this->createMock(CreditResource::class),
            $history,
            $this->createMock(CreditNotifier::class),
            $this->createMock(CompanyRepositoryInterface::class),
            $this->createMock(ActorName::class),
            $this->createMock(CreditCurrency::class)
        );
        $service->change(3, $change);

        return $types;
    }
}
