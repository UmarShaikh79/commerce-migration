<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Test\Unit\Service;

use CommerceMigration\PurchaseOrder\Data\Member;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Members;
use CommerceMigration\PurchaseOrder\Service\ApproverService;
use PHPUnit\Framework\TestCase;

/**
 * Who may approve.
 */
class ApproverServiceTest extends TestCase
{
    public function testTheAdministratorDoesNotAskThemself(): void
    {
        $service = new ApproverService($this->createStub(Members::class));
        $rows = [['requires_admin_approval' => 1, 'requires_manager_approval' => 0, 'role_id' => null]];

        self::assertSame([], $service->required($rows, new Member(1, 5, 0, true)));
        self::assertCount(1, $service->required($rows, new Member(2, 5)));
    }

    public function testNobodyApprovesTheirOwnOrAnotherCompanysOrder(): void
    {
        $service = new ApproverService($this->createStub(Members::class));
        $approval = ['status' => 0, 'approver_type' => 'admin', 'role_id' => null];
        $order = ['company_id' => 5, 'creator_id' => 2];

        self::assertTrue($service->mayGive($approval, new Member(1, 5, 0, true), $order));
        self::assertFalse($service->mayGive($approval, new Member(2, 5, 0, true), $order));
        self::assertFalse($service->mayGive($approval, new Member(3, 6, 0, true), $order));
    }
}
