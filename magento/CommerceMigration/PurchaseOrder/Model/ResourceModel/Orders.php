<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Purchase orders, their approvals, comments and history.
 */
class Orders
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param Json $json
     */
    public function __construct(
        ResourceConnection $resource,
        Json $json
    ) {
        $this->resource = $resource;
        $this->json = $json;
    }

    /**
     * Tells whether it is company enabled.
     *
     * @param int $companyId
     * @return bool
     */
    public function isCompanyEnabled(int $companyId): bool
    {
        $select = $this->db()->select()
            ->from($this->table('purchase_order_company_config'), ['is_purchase_order_enabled'])
            ->where('company_entity_id = ?', $companyId);

        return (int) $this->db()->fetchOne($select) === 1;
    }

    /**
     * Enable company.
     *
     * @param int $companyId
     * @param bool $enabled
     * @return bool False when there is no such company.
     */
    public function enableCompany(int $companyId, bool $enabled): bool
    {
        $select = $this->db()->select()
            ->from($this->table('company'), ['entity_id'])
            ->where('entity_id = ?', $companyId);
        if ($this->db()->fetchOne($select) === false) {
            return false;
        }

        $row = ['company_entity_id' => $companyId, 'is_purchase_order_enabled' => (int) $enabled];
        $this->db()->insertOnDuplicate(
            $this->table('purchase_order_company_config'),
            $row,
            ['is_purchase_order_enabled']
        );

        return true;
    }

    /**
     * Find the orders.
     *
     * @param int $entityId
     * @return array<string, mixed>
     */
    public function find(int $entityId): array
    {
        return $this->one('entity_id = ?', $entityId);
    }

    /**
     * The purchase order made from a cart.
     *
     * @param int $quoteId
     * @return array<string, mixed>
     */
    public function ofQuote(int $quoteId): array
    {
        return $this->one('quote_id = ?', $quoteId);
    }

    /**
     * Of company.
     *
     * @param int $companyId
     * @return array<int, array<string, mixed>>
     */
    public function ofCompany(int $companyId): array
    {
        $select = $this->db()->select()
            ->from($this->table('purchase_order'))
            ->where('company_id = ?', $companyId)
            ->order('entity_id DESC')
            ->limit(500);

        return $this->db()->fetchAll($select);
    }

    /**
     * The newest ones of the whole store, for the admin page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latest(): array
    {
        $select = $this->db()->select()->from($this->table('purchase_order'))->order('entity_id DESC')->limit(100);

        return $this->db()->fetchAll($select);
    }

    /**
     * Keep a purchase order for a cart, replacing the earlier one and its approvals.
     *
     * @param array<string,mixed> $row
     * @param array<int,array<int,array<string,mixed>>> $rules Approvals needed, by rule id.
     * @return int
     */
    public function store(array $row, array $rules = []): int
    {
        $table = $this->table('purchase_order');
        $entityId = (int) ($this->ofQuote((int) $row['quote_id'])['entity_id'] ?? 0);
        if ($entityId === 0) {
            $this->db()->insert($table, $row);
            $entityId = (int) $this->db()->lastInsertId($table);
            $row['increment_id'] = sprintf('%09d', $entityId);
        }

        $this->db()->update($table, $row, ['entity_id = ?' => $entityId]);
        $this->db()->delete($this->table('purchase_order_applied_rule'), ['purchase_order_id = ?' => $entityId]);
        $this->db()->delete($this->table('purchase_order_approved_by'), ['purchase_order_id = ?' => $entityId]);
        foreach ($rules as $ruleId => $approvers) {
            $applied = ['purchase_order_id' => $entityId, 'rule_id' => $ruleId];
            $this->db()->insert($this->table('purchase_order_applied_rule'), $applied);
            $appliedId = (int) $this->db()->lastInsertId($this->table('purchase_order_applied_rule'));
            foreach ($approvers as $approver) {
                $approver['applied_rule_id'] = $appliedId;
                $this->db()->insert($this->table('purchase_order_applied_rule_approver'), $approver);
            }
        }

        return $entityId;
    }

    /**
     * Update the orders.
     *
     * @param int $entityId
     * @param array<string,mixed> $values
     * @return void
     */
    public function update(int $entityId, array $values): void
    {
        $values['updated_at'] = gmdate('Y-m-d H:i:s');
        $this->db()->update($this->table('purchase_order'), $values, ['entity_id = ?' => $entityId]);
    }

    /**
     * Who has to approve this order.
     *
     * @param int $entityId
     * @return array<int, array<string, mixed>>
     */
    public function approvals(int $entityId): array
    {
        $select = $this->db()->select()
            ->from(['a' => $this->table('purchase_order_applied_rule_approver')])
            ->join(['r' => $this->table('purchase_order_applied_rule')], 'r.applied_rule_id = a.applied_rule_id', [])
            ->where('r.purchase_order_id = ?', $entityId);

        return $this->db()->fetchAll($select);
    }

    /**
     * Decide the orders.
     *
     * @param int $approvalId
     * @param int $entityId
     * @param int $customerId
     * @param int $status One approved, two rejected.
     * @return void
     */
    public function decide(int $approvalId, int $entityId, int $customerId, int $status): void
    {
        $values = ['status' => $status, 'customer_id' => $customerId, 'updated_at' => gmdate('Y-m-d H:i:s')];
        $where = ['applied_rule_approver_id = ?' => $approvalId];
        $this->db()->update($this->table('purchase_order_applied_rule_approver'), $values, $where);
        if ($status === 1) {
            $this->approvedBy($entityId, $customerId);
        }
    }

    /**
     * Approved by.
     *
     * @param int $entityId
     * @param int $customerId
     * @return void
     */
    public function approvedBy(int $entityId, int $customerId): void
    {
        $row = ['purchase_order_id' => $entityId, 'customer_id' => $customerId];
        $this->db()->insertOnDuplicate($this->table('purchase_order_approved_by'), $row, ['customer_id']);
    }

    /**
     * Add a line to the history, in Commerce's format.
     *
     * @param int $entityId
     * @param string $activity
     * @param int $customerId Zero for the store itself.
     * @param array<string,mixed> $params
     * @return void
     */
    public function log(int $entityId, string $activity, int $customerId, array $params = []): void
    {
        $params += ['increment_id' => (string) ($this->find($entityId)['increment_id'] ?? '')];
        $this->db()->insert($this->table('purchase_order_log'), [
            'request_id' => $entityId,
            'request_log' => $this->json->serialize(['action' => $activity, 'params' => $params]),
            'activity_type' => $activity,
            'owner_id' => $customerId ?: null,
        ]);
    }

    /**
     * Logs the orders.
     *
     * @param int $entityId
     * @return array<int, array<string, mixed>>
     */
    public function logs(int $entityId): array
    {
        $select = $this->db()->select()
            ->from($this->table('purchase_order_log'))
            ->where('request_id = ?', $entityId)
            ->order('id');

        return $this->db()->fetchAll($select);
    }

    /**
     * Add comment.
     *
     * @param int $entityId
     * @param int $customerId
     * @param string $comment
     * @return void
     */
    public function addComment(int $entityId, int $customerId, string $comment): void
    {
        $row = ['purchase_order_id' => $entityId, 'creator_id' => $customerId, 'comment' => $comment];
        $this->db()->insert($this->table('purchase_order_comment'), $row);
    }

    /**
     * Comments the orders.
     *
     * @param int $entityId
     * @return array<int, array<string, mixed>>
     */
    public function comments(int $entityId): array
    {
        $select = $this->db()->select()
            ->from($this->table('purchase_order_comment'))
            ->where('purchase_order_id = ?', $entityId)
            ->order('entity_id');

        return $this->db()->fetchAll($select);
    }

    /**
     * Put away the buyer's other carts, so this one is the cart.
     *
     * @param int $customerId
     * @param int $quoteId
     * @return void
     */
    public function deactivateOtherCarts(int $customerId, int $quoteId): void
    {
        $where = ['customer_id = ?' => $customerId, 'entity_id <> ?' => $quoteId, 'is_active = ?' => 1];
        $this->db()->update($this->table('quote'), ['is_active' => 0], $where);
    }

    /**
     * One the orders.
     *
     * @param string $where
     * @param int $value
     * @return array<string, mixed>
     */
    private function one(string $where, int $value): array
    {
        $select = $this->db()->select()->from($this->table('purchase_order'))->where($where, $value);

        return $this->db()->fetchRow($select) ?: [];
    }

    /**
     * Db the orders.
     *
     * @return \Magento\Framework\DB\Adapter\AdapterInterface
     */
    private function db()
    {
        return $this->resource->getConnection();
    }

    /**
     * Table the orders.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
