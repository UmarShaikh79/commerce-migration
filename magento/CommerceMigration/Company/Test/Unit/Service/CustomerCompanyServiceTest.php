<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\CustomerCompanyService;
use CommerceMigration\Company\Service\MemberService;
use PHPUnit\Framework\TestCase;

/**
 * Changing the company on the customer page.
 */
class CustomerCompanyServiceTest extends TestCase
{
    public function testSameCompanyChangesNothing(): void
    {
        $members = $this->createMock(MemberService::class);
        $members->expects(self::never())->method('remove');
        $members->expects(self::never())->method('add');

        $this->service(['company_id' => 3], $members)->change(5, 3);
    }

    public function testMovingLeavesTheFormerCompanyFirst(): void
    {
        $members = $this->createMock(MemberService::class);
        $members->expects(self::once())->method('remove')->with(5);
        $members->expects(self::once())->method('add')->with(5, 4);

        $this->service(['company_id' => 3], $members)->change(5, 4);
    }

    public function testClearingOnlyRemoves(): void
    {
        $members = $this->createMock(MemberService::class);
        $members->expects(self::once())->method('remove')->with(5);
        $members->expects(self::never())->method('add');

        $this->service(['company_id' => 3], $members)->change(5, 0);
    }

    private function service(?array $member, MemberService $members): CustomerCompanyService
    {
        $resource = $this->createMock(Member::class);
        $resource->method('find')->willReturn($member);

        return new CustomerCompanyService($resource, $members, $this->createMock(CompanyRepositoryInterface::class));
    }
}
