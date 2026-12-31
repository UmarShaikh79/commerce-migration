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
use CommerceMigration\Company\Service\AdministratorService;
use PHPUnit\Framework\TestCase;

/**
 * The administrator is the root of the structure.
 */
class AdministratorServiceTest extends TestCase
{
    public function testRefusesAUserOfAnotherCompany(): void
    {
        $member = $this->createMock(Member::class);
        $member->method('find')->willReturn(['company_id' => 2]);
        $structure = $this->createMock(Structure::class);
        $structure->expects(self::never())->method('insert');
        $this->expectException(MembershipException::class);

        $this->service($this->company(0), $member, $structure)->assign(1, 5);
    }

    public function testFirstAdministratorBecomesTheRoot(): void
    {
        $member = $this->createMock(Member::class);
        $member->expects(self::once())->method('insert')->with(5, 1, '');
        $structure = $this->createMock(Structure::class);
        $structure->expects(self::once())->method('insert')
            ->with(['parent_id' => 0, 'entity_id' => 5, 'entity_type' => 0, 'level' => 0], '');
        $company = $this->company(0);
        $company->expects(self::once())->method('setAdministratorId')->with(5);

        $this->service($company, $member, $structure)->assign(1, 5);
    }

    public function testUsersSwapPlacesInTheTree(): void
    {
        $member = $this->createMock(Member::class);
        $member->method('find')->willReturn(['company_id' => 1]);
        $structure = $this->createMock(Structure::class);
        $structure->method('findByCustomer')->willReturnMap([
            [3, ['structure_id' => 10, 'level' => 0, 'path' => '10']],
            [5, ['structure_id' => 11, 'level' => 1, 'path' => '10/11']],
        ]);
        $moved = [];
        $structure->method('setCustomer')->willReturnCallback(
            static function (int $node, int $customer) use (&$moved): void {
                $moved[$node] = $customer;
            }
        );

        $this->service($this->company(3), $member, $structure)->assign(1, 5);

        self::assertSame([10 => 5, 11 => 3], $moved);
    }

    private function company(int $administrator): Company
    {
        $company = $this->createMock(Company::class);
        $company->method('getAdministratorId')->willReturn($administrator);

        return $company;
    }

    private function service(Company $company, Member $member, Structure $structure): AdministratorService
    {
        $repository = $this->createMock(CompanyRepositoryInterface::class);
        $repository->method('get')->willReturn($company);

        return new AdministratorService($repository, $member, $structure);
    }
}
