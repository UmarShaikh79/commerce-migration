<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Data\CompanyInput;
use CommerceMigration\Company\Model\Company;
use CommerceMigration\Company\Model\CompanyFactory;
use CommerceMigration\Company\Model\ResourceModel\CustomerAccount;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\AdministratorService;
use CommerceMigration\Company\Service\CompanySaveService;
use CommerceMigration\Company\Service\StatusService;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Saving a company moves all its users to a group only when the group changed.
 */
class CompanySaveServiceTest extends TestCase
{
    /**
     * Cases.
     *
     * @return array<string, array{int, int}>
     */
    public static function groupCases(): array
    {
        return [
            'group unchanged' => [1, 0],
            'group changed' => [2, 1],
        ];
    }

    #[DataProvider('groupCases')]
    public function testGroupOfUsers(int $newGroup, int $times): void
    {
        $company = $this->createMock(Company::class);
        $company->method('getId')->willReturn(4);
        $company->method('getStatus')->willReturn(1);
        $company->method('getAdministratorId')->willReturn(10);
        $company->method('getCustomerGroupId')->willReturnOnConsecutiveCalls(1, $newGroup);
        $repository = $this->createMock(CompanyRepositoryInterface::class);
        $repository->method('get')->willReturn($company);
        $member = $this->createMock(Member::class);
        $member->expects(self::exactly($times))->method('applyCustomerGroup');
        $member->expects(self::never())->method('setCustomerGroup');
        $connection = $this->createMock(ResourceConnection::class);
        $connection->method('getConnection')->willReturn($this->createMock(AdapterInterface::class));
        $input = new CompanyInput(['company_id' => 4, 'fields' => ['status' => 1]]);
        $service = new CompanySaveService(
            $repository,
            $this->getMockBuilder(CompanyFactory::class)->disableOriginalConstructor()->getMock(),
            $this->createMock(StatusService::class),
            $this->createMock(AdministratorService::class),
            $member,
            $this->createMock(CustomerAccount::class),
            $connection
        );

        self::assertSame(4, $service->save($input));
    }
}
