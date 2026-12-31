<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Model\Company;
use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourceModel\Permission;
use CommerceMigration\Company\Model\ResourcePool;
use CommerceMigration\Company\Model\StatusPool;
use CommerceMigration\Company\Service\PermissionChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Who may do what.
 */
class PermissionCheckerTest extends TestCase
{
    /**
     * Cases.
     *
     * @return array<string, array{int, int, int, bool, bool}>
     */
    public static function cases(): array
    {
        return [
            'administrator' => [10, 1, 1, false, true],
            'role allows' => [11, 1, 1, true, true],
            'role refuses' => [11, 1, 1, false, false],
            'inactive member' => [11, 0, 1, true, false],
            'company may not log in' => [10, 1, 2, true, false],
        ];
    }

    #[DataProvider('cases')]
    public function testIsAllowed(int $customerId, int $memberStatus, int $status, bool $role, bool $expected): void
    {
        $member = $this->createMock(Member::class);
        $member->method('find')->willReturn(['company_id' => 1, 'status' => $memberStatus]);
        $company = $this->createMock(Company::class);
        $company->method('getStatus')->willReturn($status);
        $company->method('getAdministratorId')->willReturn(10);
        $repository = $this->createMock(CompanyRepositoryInterface::class);
        $repository->method('get')->willReturn($company);
        $permission = $this->createMock(Permission::class);
        $permission->method('getRoleIds')->willReturn([5]);
        $permission->method('isAllowed')->willReturn($role);
        $config = $this->createMock(Config::class);
        $config->method('isActive')->willReturn(true);
        $checker = new PermissionChecker(
            $member,
            $repository,
            new StatusPool($config, [1 => ['can_login' => true], 2 => ['can_login' => false]]),
            new ResourcePool(['a' => 'A::a']),
            $permission,
            $config
        );

        self::assertSame($expected, $checker->isAllowed($customerId, 'A::a'));
        self::assertFalse($checker->isAllowed($customerId, 'A::unknown'));
    }
}
