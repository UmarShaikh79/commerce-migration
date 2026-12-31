<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\Company;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourceModel\Structure;
use CommerceMigration\Company\Service\MemberService;
use CommerceMigration\Company\Service\StructureService;
use PHPUnit\Framework\TestCase;

/**
 * One company per user, and the administrator stays until replaced.
 */
class MemberServiceTest extends TestCase
{
    public function testRefusesASecondCompany(): void
    {
        $member = $this->createMock(Member::class);
        $member->method('find')->willReturn(['company_id' => 1]);
        $member->expects(self::never())->method('insert');

        $this->expectException(MembershipException::class);
        $this->service($member)->add(11, 2);
    }

    public function testKeepsTheAdministrator(): void
    {
        $member = $this->createMock(Member::class);
        $member->method('find')->willReturn(['company_id' => 1]);
        $member->expects(self::never())->method('delete');

        $this->expectException(MembershipException::class);
        $this->service($member)->remove(10);
    }

    private function service(Member $member): MemberService
    {
        $company = $this->createMock(Company::class);
        $company->method('getAdministratorId')->willReturn(10);
        $repository = $this->createMock(CompanyRepositoryInterface::class);
        $repository->method('get')->willReturn($company);
        $structure = $this->createMock(Structure::class);
        $structureService = $this->createMock(StructureService::class);
        $service = new MemberService($member, $repository, $structure, $structureService);

        return $service;
    }
}
