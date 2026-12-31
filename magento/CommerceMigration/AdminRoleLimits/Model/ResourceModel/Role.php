<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The limit columns of admin roles.
 */
class Role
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
     * The role an admin user belongs to.
     *
     * @param int $userId
     * @return array<string, mixed>
     */
    public function ofUser(int $userId): array
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('authorization_role');
        $select = $connection->select()
            ->from(['u' => $table], [])
            ->join(['r' => $table], 'r.role_id = u.parent_id', ['gws_is_all', 'gws_websites', 'gws_store_groups'])
            ->where('u.role_type = ?', 'U')
            ->where('u.user_type = ?', '2')
            ->where('u.user_id = ?', $userId);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * All admin roles.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('authorization_role'))
            ->where('role_type = ?', 'G')
            ->where('user_type = ?', '2')
            ->order('role_name');

        return $connection->fetchAll($select);
    }

    /**
     * Save a role's limit. No websites means no limit.
     *
     * @param int $roleId
     * @param int[] $websiteIds
     * @return void
     */
    public function save(int $roleId, array $websiteIds = []): void
    {
        $values = [
            'gws_is_all' => $websiteIds === [] ? 1 : 0,
            'gws_websites' => $websiteIds === [] ? null : implode(',', $websiteIds),
            'gws_store_groups' => null,
        ];
        $where = ['role_id = ?' => $roleId, 'role_type = ?' => 'G'];
        $this->resource->getConnection()->update($this->resource->getTableName('authorization_role'), $values, $where);
    }
}
