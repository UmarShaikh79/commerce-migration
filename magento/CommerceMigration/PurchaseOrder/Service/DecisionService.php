<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Members;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use CommerceMigration\PurchaseOrder\Model\Status;
use CommerceMigration\PurchaseOrder\Service\AccessService;
use CommerceMigration\PurchaseOrder\Service\Mailer;
use CommerceMigration\PurchaseOrder\Service\PlacementService;

/**
 * Approve, reject, cancel and comment.
 */
class DecisionService
{
    /** @var Orders */
    private Orders $orders;

    /** @var Members */
    private Members $members;

    /** @var AccessService */
    private AccessService $access;

    /** @var PlacementService */
    private PlacementService $placement;

    /** @var Mailer */
    private Mailer $mailer;

    /**
     * Constructor.
     *
     * @param Orders $orders
     * @param Members $members
     * @param AccessService $access
     * @param PlacementService $placement
     * @param Mailer $mailer
     */
    public function __construct(
        Orders $orders,
        Members $members,
        AccessService $access,
        PlacementService $placement,
        Mailer $mailer
    ) {
        $this->orders = $orders;
        $this->members = $members;
        $this->access = $access;
        $this->placement = $placement;
        $this->mailer = $mailer;
    }

    /**
     * Approve the decision service.
     *
     * @param int $entityId
     * @param int $customerId
     * @return void
     * @throws PurchaseOrderException
     */
    public function approve(int $entityId, int $customerId): void
    {
        $order = $this->decidable($entityId, $customerId);
        $member = $this->members->of($customerId);
        foreach ($this->access->openApprovals($order, $member) as $approval) {
            $this->orders->decide((int) $approval['applied_rule_approver_id'], $entityId, $customerId, 1);
        }

        $waiting = array_filter($this->orders->approvals($entityId), fn (array $row) => (int) $row['status'] === 0);
        $this->orders->log($entityId, 'approve', $customerId);
        if ($waiting !== []) {
            if (!$this->access->isSuperApprover($order, $member)) {
                return;
            }
        }

        $this->orders->approvedBy($entityId, $customerId);
        $this->placement->approved($entityId, $customerId);
    }

    /**
     * Reject the decision service.
     *
     * @param int $entityId
     * @param int $customerId
     * @return void
     * @throws PurchaseOrderException
     */
    public function reject(int $entityId, int $customerId): void
    {
        $order = $this->decidable($entityId, $customerId);
        foreach ($this->access->openApprovals($order, $this->members->of($customerId)) as $approval) {
            $this->orders->decide((int) $approval['applied_rule_approver_id'], $entityId, $customerId, 2);
        }

        $this->orders->update($entityId, ['status' => Status::REJECTED]);
        $this->orders->log($entityId, 'reject', $customerId);
        $this->mailer->toBuyer($entityId, 'purchase_order_rejected');
    }

    /**
     * Cancel the decision service.
     *
     * @param int $entityId
     * @param int $customerId
     * @return void
     * @throws PurchaseOrderException
     */
    public function cancel(int $entityId, int $customerId): void
    {
        $order = $this->access->visible($entityId, $customerId);
        if (!$this->canCancel($order, $customerId)) {
            throw new PurchaseOrderException(__('This purchase order cannot be canceled.'));
        }

        $this->orders->update($entityId, ['status' => Status::CANCELED]);
        $this->orders->log($entityId, 'cancel', $customerId);
    }

    /**
     * Tells whether it can cancel.
     *
     * @param array<string,mixed> $order
     * @param int $customerId
     * @return bool
     */
    public function canCancel(array $order, int $customerId): bool
    {
        $open = [Status::PENDING, Status::APPROVAL_REQUIRED, Status::APPROVED, Status::PAYMENT_DUE, Status::FAILED];

        return (int) $order['creator_id'] === $customerId && in_array($order['status'], $open, true);
    }

    /**
     * Comment the decision service.
     *
     * @param int $entityId
     * @param int $customerId
     * @param string $comment
     * @return void
     * @throws PurchaseOrderException
     */
    public function comment(int $entityId, int $customerId, string $comment): void
    {
        $order = $this->access->visible($entityId, $customerId);
        $comment = trim($comment);
        if ($comment === '') {
            throw new PurchaseOrderException(__('Enter a comment.'));
        }

        $this->orders->addComment($entityId, $customerId, mb_substr($comment, 0, 2000));
        if ((int) $order['creator_id'] !== $customerId) {
            $this->mailer->toBuyer($entityId, 'purchase_order_comment_added');
        }
    }

    /**
     * Decidable the decision service.
     *
     * @param int $entityId
     * @param int $customerId
     * @return array<string, mixed>
     * @throws PurchaseOrderException
     */
    private function decidable(int $entityId, int $customerId): array
    {
        $order = $this->access->visible($entityId, $customerId);
        if (!$this->access->canDecide($order, $customerId)) {
            throw new PurchaseOrderException(__('You have nothing to approve here.'));
        }

        return $order;
    }
}
