<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The categories each catalog group may open, and the category permission rows that follow from them.
 */
class CategoryAccess
{
    public const ALLOW = -1;
    public const DENY = -2;

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * What is stated for one category and group, null when nothing is.
     *
     * @param int $categoryId
     * @param int $groupId
     * @return int|null
     */
    public function permission(int $categoryId, int $groupId): ?int
    {
        $select = $this->connection()->select()
            ->from($this->table('sharedcatalog_category_permissions'), ['permission'])
            ->where('category_id = ?', $categoryId)
            ->where('customer_group_id = ?', $groupId)
            ->order(new \Zend_Db_Expr('website_id IS NULL ASC'));
        $value = $this->connection()->fetchOne($select);

        return $value === false ? null : (int) $value;
    }

    /**
     * States the permission of one category and group for every website.
     *
     * @param int $categoryId
     * @param int $groupId
     * @param int $permission
     * @return void
     */
    public function set(int $categoryId, int $groupId, int $permission): void
    {
        $table = $this->table('sharedcatalog_category_permissions');
        $this->connection()->delete($table, $this->where($categoryId, $groupId));
        $this->connection()->insert(
            $table,
            ['category_id' => $categoryId, 'customer_group_id' => $groupId, 'permission' => $permission]
        );
    }

    /**
     * The categories the group may open.
     *
     * @param int $groupId
     * @return int[]
     */
    public function allowed(int $groupId): array
    {
        $select = $this->connection()->select()
            ->distinct()
            ->from($this->table('sharedcatalog_category_permissions'), ['category_id'])
            ->where('customer_group_id = ?', $groupId)
            ->where('permission = ?', self::ALLOW);

        return array_map('intval', $this->connection()->fetchCol($select));
    }

    /**
     * Forgets a group.
     *
     * @param int $groupId
     * @return void
     */
    public function forgetGroup(int $groupId): void
    {
        $where = ['customer_group_id = ?' => $groupId];
        $this->connection()->delete($this->table('sharedcatalog_category_permissions'), $where);
    }

    /**
     * Forgets a category.
     *
     * @param int $categoryId
     * @return void
     */
    public function forgetCategory(int $categoryId): void
    {
        $where = ['category_id = ?' => $categoryId];
        $this->connection()->delete($this->table('sharedcatalog_category_permissions'), $where);
    }

    /**
     * Writes the category permission rows of one category and group, one for each website given.
     *
     * @param int $categoryId
     * @param int $groupId
     * @param array<int,int|null> $websiteIds Null stands for every website; none removes the rows.
     * @param array<string,int> $grants
     * @return void
     */
    public function publish(int $categoryId, int $groupId, array $websiteIds, array $grants): void
    {
        $table = $this->table('magento_catalogpermissions');
        $this->connection()->delete($table, $this->where($categoryId, $groupId));
        foreach ($websiteIds as $websiteId) {
            $this->connection()->insert(
                $table,
                ['category_id' => $categoryId, 'customer_group_id' => $groupId, 'website_id' => $websiteId]
                + $grants
            );
        }
    }

    /**
     * What the category permission rows say a group may do in a category, null when there is no row.
     *
     * @param int $categoryId
     * @param int $groupId
     * @return int|null
     */
    public function published(int $categoryId, int $groupId): ?int
    {
        $select = $this->connection()->select()
            ->from($this->table('magento_catalogpermissions'), ['grant_catalog_category_view'])
            ->where('category_id = ?', $categoryId)
            ->where('customer_group_id = ?', $groupId);
        $value = $this->connection()->fetchOne($select);

        return $value === false ? null : (int) $value;
    }

    /**
     * The categories of a store group, or every category without one. The tree's own root is never included.
     *
     * @param int|null $storeGroupId
     * @return int[]
     */
    public function categoryIds(?int $storeGroupId): array
    {
        $select = $this->connection()->select()
            ->from(['c' => $this->table('catalog_category_entity')], ['entity_id'])
            ->where('c.level > 0');
        if ($storeGroupId) {
            $root = (int) $this->connection()->fetchOne(
                $this->connection()->select()
                    ->from($this->table('store_group'), ['root_category_id'])
                    ->where('group_id = ?', $storeGroupId)
            );
            $select->where("c.path = '1/$root' OR c.path LIKE '1/$root/%'");
        }

        return array_map('intval', $this->connection()->fetchCol($select));
    }

    /**
     * The rows of one category and group.
     *
     * @param int $categoryId
     * @param int $groupId
     * @return array<string, int>
     */
    private function where(int $categoryId, int $groupId): array
    {
        return ['category_id = ?' => $categoryId, 'customer_group_id = ?' => $groupId];
    }

    /**
     * Connection the category access.
     *
     * @return \Magento\Framework\DB\Adapter\AdapterInterface
     */
    private function connection()
    {
        return $this->resource->getConnection();
    }

    /**
     * Table the category access.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
