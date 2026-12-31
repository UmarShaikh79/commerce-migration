<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\PurchaseOrder\Data\Member;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Members;

/**
 * Who has to approve, and whether a member may give an approval.
 */
class ApproverService
{
    /** @var \CommerceMigration\PurchaseOrder\Model\ResourceModel\Members */
    private Members $members;

    /**
     * Constructor.
     *
     * @param Members $members
     */
    public function __construct(
        Members $members
    ) {
        $this->members = $members;
    }

    /**
     * The approvals a rule asks of a creator. The creator's own say is not asked again.
     *
     * @param array<int,array<string,mixed>> $approvers Rows of the rule.
     * @param Member $creator
     * @return array<int, array<string, mixed>>
     */
    public function required(array $approvers, Member $creator): array
    {
        $required = [];
        foreach ($approvers as $approver) {
            if ((int) $approver['requires_admin_approval'] === 1) {
                if (!$creator->isAdmin()) {
                    $required[] = ['approver_type' => 'admin', 'role_id' => null];
                }
            }

            $asksManager = (int) $approver['requires_manager_approval'] === 1 && !$creator->isAdmin();
            if ($asksManager) {
                if ($creator->getManagerId() > 0) {
                    $required[] = ['approver_type' => 'manager', 'role_id' => null];
                }
            }

            $roleId = (int) $approver['role_id'];
            if ($roleId <= 0) {
                continue;
            }

            if ($roleId === $creator->getRoleId()) {
                continue;
            }

            $required[] = ['approver_type' => 'role', 'role_id' => $roleId];
        }

        return $required;
    }

    /**
     * Whether a member may give one approval of an order.
     *
     * @param array<string,mixed> $approval
     * @param Member $member
     * @param array<string,mixed> $order
     * @return bool
     */
    public function mayGive(array $approval, Member $member, array $order): bool
    {
        if ((int) $approval['status'] !== 0) {
            return false;
        }

        if ($member->getCompanyId() !== (int) $order['company_id']) {
            return false;
        }

        if ($member->getCustomerId() === (int) $order['creator_id']) {
            return false;
        }

        if ($approval['approver_type'] === 'admin') {
            return $member->isAdmin();
        }

        if ($approval['approver_type'] === 'manager') {
            return $this->members->of((int) $order['creator_id'])->getManagerId() === $member->getCustomerId();
        }

        return $member->getRoleId() === (int) $approval['role_id'];
    }
}
