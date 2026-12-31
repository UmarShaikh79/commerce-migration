<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Model\Source;

use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use CommerceMigration\Company\Model\Source\Status;
use CommerceMigration\Company\Model\StatusPool;
use PHPUnit\Framework\TestCase;

class StatusTest extends TestCase
{
    public function testAStatusInUseButNotDeclaredStaysSelectable(): void
    {
        $pool = $this->createMock(StatusPool::class);
        $pool->method('getLabels')->willReturn([1 => 'Active']);
        $pool->method('isKnown')->willReturnCallback(static fn (int $status): bool => $status === 1);
        $resource = $this->createMock(CompanyResource::class);
        $resource->method('getUsedStatuses')->willReturn([1, 8]);

        $options = (new Status($pool, $resource))->toOptionArray();

        $this->assertSame(['1', '8'], array_column($options, 'value'));
    }
}
