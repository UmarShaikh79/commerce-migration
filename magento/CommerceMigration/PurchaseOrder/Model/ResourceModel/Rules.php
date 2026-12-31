<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Approval rules of companies.
 */
class Rules
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(
        ResourceConnection $resource
    ) {
        $this->resource = $resource;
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
            ->from($this->table('purchase_order_rule'))
            ->where('company_id = ?', $companyId)
            ->order('name');

        return $this->db()->fetchAll($select);
    }

    /**
     * Find the rules.
     *
     * @param int $ruleId
     * @param int $companyId
     * @return array<string, mixed>
     */
    public function find(int $ruleId, int $companyId): array
    {
        $select = $this->db()->select()
            ->from($this->table('purchase_order_rule'))
            ->where('rule_id = ?', $ruleId)
            ->where('company_id = ?', $companyId);

        return $this->db()->fetchRow($select) ?: [];
    }

    /**
     * The active rules that apply to a role.
     *
     * @param int $companyId
     * @param int $roleId
     * @return array<int, array<string, mixed>>
     */
    public function applyingTo(int $companyId, int $roleId): array
    {
        $rules = [];
        foreach ($this->ofCompany($companyId) as $rule) {
            if (!(int) $rule['is_active']) {
                continue;
            }

            if ($this->covers($rule, $roleId)) {
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    /**
     * The roles a rule is limited to.
     *
     * @param int $ruleId
     * @return int[]
     */
    public function roles(int $ruleId): array
    {
        $select = $this->db()->select()
            ->from($this->table('purchase_order_rule_applies_to'), ['role_id'])
            ->where('rule_id = ?', $ruleId);

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Approvers the rules.
     *
     * @param int $ruleId
     * @return array<int, array<string, mixed>>
     */
    public function approvers(int $ruleId): array
    {
        $select = $this->db()->select()
            ->from($this->table('purchase_order_rule_approver'))
            ->where('rule_id = ?', $ruleId);

        return $this->db()->fetchAll($select);
    }

    /**
     * Add or change a rule with its approvers and roles.
     *
     * @param int $ruleId Zero for a new rule.
     * @param array<string,mixed> $rule
     * @param array<int,array<string,mixed>> $approvers
     * @param int[] $roleIds
     * @return int
     */
    public function save(int $ruleId, array $rule, array $approvers, array $roleIds): int
    {
        $table = $this->table('purchase_order_rule');
        if ($ruleId === 0) {
            $this->db()->insert($table, $rule);
            $ruleId = (int) $this->db()->lastInsertId($table);
        }

        $rule['updated_at'] = gmdate('Y-m-d H:i:s');
        $this->db()->update($table, $rule, ['rule_id = ?' => $ruleId]);
        $this->db()->delete($this->table('purchase_order_rule_approver'), ['rule_id = ?' => $ruleId]);
        foreach ($approvers as $approver) {
            $approver['rule_id'] = $ruleId;
            $this->db()->insert($this->table('purchase_order_rule_approver'), $approver);
        }

        $this->db()->delete($this->table('purchase_order_rule_applies_to'), ['rule_id = ?' => $ruleId]);
        foreach ($roleIds as $roleId) {
            $row = ['rule_id' => $ruleId, 'role_id' => $roleId];
            $this->db()->insert($this->table('purchase_order_rule_applies_to'), $row);
        }

        return $ruleId;
    }

    /**
     * Delete the rules.
     *
     * @param int $ruleId
     * @param int $companyId
     * @return void
     */
    public function delete(int $ruleId, int $companyId): void
    {
        $where = ['rule_id = ?' => $ruleId, 'company_id = ?' => $companyId];
        $this->db()->delete($this->table('purchase_order_rule'), $where);
    }

    /**
     * Db the rules.
     *
     * @return \Magento\Framework\DB\Adapter\AdapterInterface
     */
    private function db()
    {
        return $this->resource->getConnection();
    }

    /**
     * Table the rules.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    /**
     * Is the rule for everyone, or for this role.
     *
     * @param array<string,mixed> $rule
     * @param int $roleId
     * @return bool
     */
    private function covers(array $rule, int $roleId): bool
    {
        if ((int) $rule['applies_to_all']) {
            return true;
        }

        return in_array($roleId, $this->roles((int) $rule['rule_id']), true);
    }
}
