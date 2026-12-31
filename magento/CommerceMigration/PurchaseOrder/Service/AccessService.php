<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\Company\Api\PermissionCheckerInterface;
use CommerceMigration\Company\Service\SubtreeService;
use CommerceMigration\PurchaseOrder\Data\Member;
use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Members;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use CommerceMigration\PurchaseOrder\Model\Status;
use CommerceMigration\PurchaseOrder\Service\ApproverService;

/**
 * Which purchase orders and rules a customer may see and act on.
 */
class AccessService
{
    /** @var PermissionCheckerInterface */
    private PermissionCheckerInterface $permissions;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /** @var Members */
    private Members $members;

    /** @var Orders */
    private Orders $orders;

    /** @var ApproverService */
    private ApproverService $approvers;

    /**
     * Constructor.
     *
     * @param PermissionCheckerInterface $permissions
     * @param SubtreeService $subtree
     * @param Members $members
     * @param Orders $orders
     * @param ApproverService $approvers
     */
    public function __construct(
        PermissionCheckerInterface $permissions,
        SubtreeService $subtree,
        Members $members,
        Orders $orders,
        ApproverService $approvers
    ) {
        $this->permissions = $permissions;
        $this->subtree = $subtree;
        $this->members = $members;
        $this->orders = $orders;
        $this->approvers = $approvers;
    }

    /**
     * May the access service.
     *
     * @param int $customerId
     * @param string $resource
     * @return bool
     */
    public function may(int $customerId, string $resource): bool
    {
        return $this->permissions->isAllowed($customerId, $resource);
    }

    /**
     * Visible the access service.
     *
     * @param int $entityId
     * @param int $customerId
     * @return array<string, mixed>
     * @throws PurchaseOrderException
     */
    public function visible(int $entityId, int $customerId): array
    {
        $order = $this->orders->find($entityId);
        $member = $this->members->of($customerId);
        if ($order === []) {
            throw new PurchaseOrderException(__('There is no such purchase order.'));
        }

        if ($member->getCompanyId() === 0) {
            throw new PurchaseOrderException(__('There is no such purchase order.'));
        }

        if ($member->getCompanyId() !== (int) $order['company_id']) {
            throw new PurchaseOrderException(__('There is no such purchase order.'));
        }

        $sees = in_array((int) $order['creator_id'], $this->creators($member), true);
        if ($sees) {
            return $order;
        }

        if ($this->isApprover($order, $member)) {
            return $order;
        }

        throw new PurchaseOrderException(__('There is no such purchase order.'));
    }

    /**
     * The orders of the three tabs of the account page.
     *
     * @param int $customerId
     * @return array{mine: array<int, array<string, mixed>>, approval: array<int, array<string, mixed>>,
     *     company: array<int, array<string, mixed>>}
     */
    public function lists(int $customerId): array
    {
        $member = $this->members->of($customerId);
        $lists = ['mine' => [], 'approval' => [], 'company' => []];
        if ($member->getCompanyId() === 0) {
            return $lists;
        }

        $creators = $this->creators($member);
        foreach ($this->orders->ofCompany($member->getCompanyId()) as $order) {
            if ((int) $order['creator_id'] === $customerId) {
                $lists['mine'][] = $order;
            }

            if ($this->canDecide($order, $customerId)) {
                $lists['approval'][] = $order;
            }

            if (in_array((int) $order['creator_id'], $creators, true)) {
                $lists['company'][] = $order;
            }
        }

        return $lists;
    }

    /**
     * Tells whether it can decide.
     *
     * @param array<string,mixed> $order
     * @param int $customerId
     * @return bool
     */
    public function canDecide(array $order, int $customerId): bool
    {
        if ($order['status'] !== Status::APPROVAL_REQUIRED) {
            return false;
        }

        $member = $this->members->of($customerId);

        return $this->openApprovals($order, $member) !== [] || $this->isSuperApprover($order, $member);
    }

    /**
     * Tells whether it is super approver.
     *
     * @param array<string,mixed> $order
     * @param Member $member
     * @return bool
     */
    public function isSuperApprover(array $order, Member $member): bool
    {
        if ($member->getCompanyId() !== (int) $order['company_id']) {
            return false;
        }

        if ($member->getCustomerId() === (int) $order['creator_id']) {
            return false;
        }

        return $this->may($member->getCustomerId(), 'Magento_PurchaseOrderRule::super_approve_purchase_order');
    }

    /**
     * The approvals this person can still give.
     *
     * @param array<string,mixed> $order
     * @param Member $member
     * @return array<int, array<string, mixed>>
     */
    public function openApprovals(array $order, Member $member): array
    {
        $approvals = $this->orders->approvals((int) $order['entity_id']);

        return array_filter($approvals, fn (array $row) => $this->approvers->mayGive($row, $member, $order));
    }

    /**
     * Whose orders this person sees without being asked to approve them.
     *
     * @param Member $member
     * @return int[]
     */
    private function creators(Member $member): array
    {
        $customerId = $member->getCustomerId();
        $creators = [];
        if ($member->isAdmin()) {
            foreach ($this->orders->ofCompany($member->getCompanyId()) as $order) {
                $creators[] = (int) $order['creator_id'];
            }

            return array_values(array_unique($creators));
        }

        if ($this->may($customerId, 'Magento_PurchaseOrder::view_purchase_orders_for_company')) {
            foreach ($this->orders->ofCompany($member->getCompanyId()) as $order) {
                $creators[] = (int) $order['creator_id'];
            }

            return array_values(array_unique($creators));
        }

        if (!$this->may($customerId, 'Magento_PurchaseOrder::view_purchase_orders')) {
            return [];
        }

        if (!$this->may($customerId, 'Magento_PurchaseOrder::view_purchase_orders_for_subordinates')) {
            return [$customerId];
        }

        return array_values(array_unique(array_merge([$customerId], $this->subtree->userIds($customerId))));
    }

    /**
     * Whether the person has approved this order or still can.
     *
     * @param array<string,mixed> $order
     * @param Member $member
     * @return bool
     */
    private function isApprover(array $order, Member $member): bool
    {
        foreach ($this->orders->approvals((int) $order['entity_id']) as $approval) {
            if ((int) $approval['customer_id'] === $member->getCustomerId()) {
                return true;
            }
        }

        return $this->openApprovals($order, $member) !== [] || $this->isSuperApprover($order, $member);
    }
}
