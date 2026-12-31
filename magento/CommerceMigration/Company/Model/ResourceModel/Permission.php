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
 * Reads one user's roles only, never all the rows of a company.
 */
class Permission
{
    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        ResourceConnection $resourceConnection
    ) {
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * Get role ids.
     *
     * @param int $customerId
     * @param int $companyId
     * @return int[] Roles given to the user in that company.
     */
    public function getRoleIds(int $customerId, int $companyId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(['u' => $this->resourceConnection->getTableName('company_user_roles')], ['role_id'])
            ->join(['r' => $this->resourceConnection->getTableName('company_roles')], 'r.role_id = u.role_id', [])
            ->where('u.user_id = ?', $customerId)
            ->where('r.company_id = ?', $companyId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Get role ids by name.
     *
     * @param int $companyId
     * @param string $roleName
     * @return int[]
     */
    public function getRoleIdsByName(int $companyId, string $roleName): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('company_roles'), ['role_id'])
            ->where('company_id = ?', $companyId)
            ->where('role_name = ?', $roleName);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Is allowed.
     *
     * @param int[] $roleIds
     * @param string $resourceId
     * @return bool
     */
    public function isAllowed(array $roleIds, string $resourceId): bool
    {
        if ($roleIds === []) {
            return false;
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('company_permissions'), ['permission_id'])
            ->where('role_id IN (?)', $roleIds)
            ->where('resource_id = ?', $resourceId)
            ->where('permission = ?', 'allow')
            ->limit(1);

        return (bool) $connection->fetchOne($select);
    }
}
