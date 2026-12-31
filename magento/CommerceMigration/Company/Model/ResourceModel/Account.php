<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The users, roles and method choices of one company.
 */
class Account
{
    /** @var \Magento\Framework\App\ResourceConnection */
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
     * Users the account.
     *
     * @param int $companyId
     * @param int[] $userIds Only these members.
     * @param int $page
     * @param int $size
     * @return array<int, array<string, mixed>> Members with their name, email and role.
     */
    public function users(int $companyId, array $userIds, int $page = 1, int $size = 50): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['m' => $this->table('company_advanced_customer_entity')], [
                'customer_id', 'job_title', 'status', 'telephone',
            ])
            ->join(['c' => $this->table('customer_entity')], 'c.entity_id = m.customer_id', [
                'firstname', 'lastname', 'email',
            ])
            ->joinLeft(['u' => $this->table('company_user_roles')], 'u.user_id = m.customer_id', ['role_id'])
            ->where('m.company_id = ?', $companyId)
            ->where('m.customer_id IN (?)', $userIds ?: [0])
            ->order('c.lastname')
            ->limitPage($page, $size);

        return $connection->fetchAll($select);
    }

    /**
     * Set active.
     *
     * @param int $customerId
     * @param bool $active
     * @return void
     */
    public function setActive(int $customerId, bool $active): void
    {
        $this->resource->getConnection()->update(
            $this->table('company_advanced_customer_entity'),
            ['status' => (int) $active],
            ['customer_id = ?' => $customerId]
        );
    }

    /**
     * Roles the account.
     *
     * @param int $companyId
     * @return array<int, array<string, mixed>>
     */
    public function roles(int $companyId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('company_roles'), ['role_id', 'role_name'])
            ->where('company_id = ?', $companyId)
            ->order('sort_order');

        return $connection->fetchAll($select);
    }

    /**
     * Allowed the account.
     *
     * @param int $roleId
     * @return string[] The resources the role allows.
     */
    public function allowed(int $roleId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('company_permissions'), ['resource_id'])
            ->where('role_id = ?', $roleId)
            ->where('permission = ?', 'allow');

        return $connection->fetchCol($select);
    }

    /**
     * Create or rename a role and replace the answers for the given resources.
     *
     * @param int $companyId
     * @param int $roleId 0 for a new role.
     * @param string $name
     * @param array<string,bool> $answers Allowed or not, per resource.
     * @return int
     */
    public function saveRole(int $companyId, int $roleId, string $name, array $answers): int
    {
        $connection = $this->resource->getConnection();
        $roleId = $this->storeRole($companyId, $roleId, $name);

        $permissions = $this->table('company_permissions');
        $connection->delete($permissions, [
            'role_id = ?' => $roleId,
            'resource_id IN (?)' => array_keys($answers),
        ]);
        foreach ($answers as $resourceId => $allowed) {
            $connection->insert($permissions, [
                'role_id' => $roleId,
                'resource_id' => $resourceId,
                'permission' => $allowed ? 'allow' : 'deny',
            ]);
        }

        return $roleId;
    }

    /**
     * Tells whether it is role used.
     *
     * @param int $roleId
     * @return bool Whether anybody has the role.
     */
    public function isRoleUsed(int $roleId): bool
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('company_user_roles'), ['role_id'])
            ->where('role_id = ?', $roleId)
            ->limit(1);

        return (bool) $connection->fetchOne($select);
    }

    /**
     * Delete role.
     *
     * @param int $roleId
     * @return void
     */
    public function deleteRole(int $roleId): void
    {
        $connection = $this->resource->getConnection();
        $connection->delete($this->table('company_permissions'), ['role_id = ?' => $roleId]);
        $connection->delete($this->table('company_roles'), ['role_id = ?' => $roleId]);
    }

    /**
     * Set user role.
     *
     * @param int $customerId
     * @param int $roleId 0 to take the role away.
     * @return void
     */
    public function setUserRole(int $customerId, int $roleId): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->table('company_user_roles');
        $connection->delete($table, ['user_id = ?' => $customerId]);
        if ($roleId !== 0) {
            $connection->insert($table, ['user_id' => $customerId, 'role_id' => $roleId]);
        }
    }

    /**
     * The company structure, parents before their children.
     *
     * @param int $companyId
     * @return array<int, array<string, mixed>>
     */
    public function tree(int $companyId): array
    {
        $connection = $this->resource->getConnection();
        $root = $connection->select()
            ->from(['s' => $this->table('company_structure')], ['structure_id'])
            ->join(['c' => $this->table('company')], 'c.super_user_id = s.entity_id', [])
            ->where('s.entity_type = ?', 0)
            ->where('c.entity_id = ?', $companyId);
        $rootId = (int) $connection->fetchOne($root);
        if ($rootId === 0) {
            return [];
        }

        $select = $connection->select()
            ->from(['s' => $this->table('company_structure')])
            ->joinLeft(['c' => $this->table('customer_entity')], 's.entity_type = 0 AND c.entity_id = s.entity_id', [
                'firstname', 'lastname',
            ])
            ->joinLeft(['t' => $this->table('company_team')], 's.entity_type = 1 AND t.team_id = s.entity_id', ['name'])
            ->where('s.structure_id = ' . $rootId . ' OR s.path LIKE ?', $rootId . '/%')
            ->order('s.path')
            ->limit(500);

        return $connection->fetchAll($select);
    }

    /**
     * The method choice stored for a company.
     *
     * @param string $kind payment or shipping.
     * @param int $companyId
     * @return array<string, mixed>
     */
    public function methods(string $kind, int $companyId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('company_' . $kind))
            ->where('company_id = ?', $companyId);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * Link order.
     *
     * @param int $orderId
     * @param int $companyId
     * @param string $companyName
     * @return void
     */
    public function linkOrder(int $orderId, int $companyId, string $companyName): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->table('company_order_entity'),
            ['order_id' => $orderId, 'company_id' => $companyId, 'company_name' => $companyName],
            ['company_id', 'company_name']
        );
    }

    /**
     * Remove companies with their memberships, structure and roles. Customer accounts and orders stay.
     *
     * @param int[] $companyIds
     * @return int How many companies were removed.
     */
    public function deleteCompanies(array $companyIds): int
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('company_advanced_customer_entity'), ['customer_id'])
            ->where('company_id IN (?)', $companyIds);
        $customerIds = $connection->fetchCol($select);

        // Read before the users leave the tree: the teams are found below them.
        $teams = $this->teamsBelow($customerIds);
        $connection->beginTransaction();
        try {
            if ($teams !== []) {
                $connection->delete($this->table('company_structure'), [
                    'structure_id IN (?)' => array_keys($teams),
                ]);
                $connection->delete($this->table('company_team'), ['team_id IN (?)' => array_values($teams)]);
            }

            if ($customerIds !== []) {
                $connection->delete($this->table('company_structure'), [
                    'entity_type = ?' => 0,
                    'entity_id IN (?)' => $customerIds,
                ]);
                $connection->delete($this->table('company_user_roles'), ['user_id IN (?)' => $customerIds]);
                $connection->delete($this->table('company_advanced_customer_entity'), [
                    'customer_id IN (?)' => $customerIds,
                ]);
            }

            $roles = $connection->select()
                ->from($this->table('company_roles'), ['role_id'])
                ->where('company_id IN (?)', $companyIds);
            $roleIds = $connection->fetchCol($roles);
            if ($roleIds !== []) {
                $connection->delete($this->table('company_permissions'), ['role_id IN (?)' => $roleIds]);
                $connection->delete($this->table('company_roles'), ['role_id IN (?)' => $roleIds]);
            }

            $count = $connection->delete($this->table('company'), ['entity_id IN (?)' => $companyIds]);
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();

            throw $exception;
        }

        return $count;
    }

    /**
     * Role the account.
     *
     * @param int $roleId
     * @return array<string, mixed>|null
     */
    public function role(int $roleId): ?array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table('company_roles'))->where('role_id = ?', $roleId);

        return $connection->fetchRow($select) ?: null;
    }

    /**
     * Role user ids.
     *
     * @param int $roleId
     * @return int[]
     */
    public function roleUserIds(int $roleId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('company_user_roles'), ['user_id'])
            ->where('role_id = ?', $roleId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Teams below.
     *
     * @param array $customerIds
     * @return array<int, int> Team id by its place in the tree.
     */
    private function teamsBelow(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->distinct()
            ->from(['team' => $this->table('company_structure')], ['structure_id', 'entity_id'])
            ->join(
                ['user' => $this->table('company_structure')],
                "team.path LIKE CONCAT(user.path, '/%')",
                []
            )
            ->where('team.entity_type = ?', 1)
            ->where('user.entity_type = ?', 0)
            ->where('user.entity_id IN (?)', $customerIds);

        return array_map('intval', $connection->fetchPairs($select));
    }

    /**
     * Table the account.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    /**
     * Creates or renames the role and gives its id.
     *
     * @param int $companyId
     * @param int $roleId 0 for a new role.
     * @param string $name
     * @return int
     */
    private function storeRole(int $companyId, int $roleId, string $name): int
    {
        $connection = $this->resource->getConnection();
        $roles = $this->table('company_roles');
        if ($roleId === 0) {
            $connection->insert($roles, ['company_id' => $companyId, 'role_name' => $name, 'sort_order' => 0]);

            return (int) $connection->lastInsertId($roles);
        }

        $connection->update($roles, ['role_name' => $name], ['role_id = ?' => $roleId]);

        return $roleId;
    }
}
