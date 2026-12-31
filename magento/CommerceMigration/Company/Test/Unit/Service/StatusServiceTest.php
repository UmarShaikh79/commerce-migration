<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Model\ResourceModel\Company;
use CommerceMigration\Company\Model\StatusPool;
use CommerceMigration\Company\Service\StatusService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\TestCase;

/**
 * What changes with a status.
 */
class StatusServiceTest extends TestCase
{
    public function testRejectionIsDatedAndCleared(): void
    {
        $service = $this->service($this->createMock(Company::class));

        self::assertSame(['status' => 2, 'rejected_at' => '2026-01-01 00:00:00'], $service->values(2));
        self::assertSame(['status' => 1, 'rejected_at' => null, 'reject_reason' => null], $service->values(1));
    }

    public function testUnknownStatusChangesNothing(): void
    {
        $resource = $this->createMock(Company::class);
        $resource->expects(self::never())->method('updateMany');
        $this->expectException(LocalizedException::class);

        $this->service($resource)->changeMany([1], 77);
    }

    private function service(Company $resource): StatusService
    {
        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtDate')->willReturn('2026-01-01 00:00:00');
        $pool = new StatusPool($this->createMock(Config::class), [1 => [], 2 => []]);

        return new StatusService($pool, $resource, $dateTime);
    }
}
