<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Test\Unit\Service;

use CommerceMigration\Company\Api\PermissionCheckerInterface;
use CommerceMigration\Company\Service\SubtreeService;
use CommerceMigration\NegotiableQuote\Data\Member;
use CommerceMigration\NegotiableQuote\Model\Config;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\CompanyUsers;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Members;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Service\AccessService;
use PHPUnit\Framework\TestCase;

/**
 * Who sees whose quotes.
 */
class AccessServiceTest extends TestCase
{
    public function testAnAdministratorSeesTheCompanyAndASupervisorOnlyTheirTeam(): void
    {
        self::assertSame([1, 2, 3], $this->service(true, true)->visibleCustomerIds(1));
        self::assertSame([1, 2], $this->service(false, true)->visibleCustomerIds(1));
        self::assertSame([1], $this->service(false, false)->visibleCustomerIds(1));
    }

    private function service(bool $admin, bool $subordinates): AccessService
    {
        $members = $this->createStub(Members::class);
        $members->method('of')->willReturn(new Member(1, 7, 0, $admin, 0));
        $users = $this->createStub(CompanyUsers::class);
        $users->method('ids')->willReturn([1, 2, 3]);
        $permissions = $this->createStub(PermissionCheckerInterface::class);
        $permissions->method('isAllowed')->willReturnCallback(
            fn ($customerId, $resource) => $subordinates || $resource !== AccessService::VIEW_SUBORDINATES
        );
        $subtree = $this->createStub(SubtreeService::class);
        $subtree->method('userIds')->willReturn([1, 2]);

        return new AccessService(
            $this->createStub(Config::class),
            $this->createStub(Quotes::class),
            $members,
            $users,
            $permissions,
            $subtree
        );
    }
}
