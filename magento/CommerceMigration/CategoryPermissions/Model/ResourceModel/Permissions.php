<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Model\ResourceModel;

use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * The permission rows and the category tree.
 */
class Permissions
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var TableMaintainer */
    private TableMaintainer $indexTables;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param TableMaintainer $indexTables
     */
    public function __construct(
        ResourceConnection $resource,
        TableMaintainer $indexTables
    ) {
        $this->resource = $resource;
        $this->indexTables = $indexTables;
    }

    /**
     * The rows of a website and group, in the order the rules read them: general rows first.
     *
     * @param int $websiteId
     * @param int $groupId
     * @return array<int, array<string, mixed>>
     */
    public function rows(int $websiteId, int $groupId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_catalogpermissions'))
            ->where('website_id = ? OR website_id IS NULL', $websiteId)
            ->where('customer_group_id = ? OR customer_group_id IS NULL', $groupId)
            ->order(['category_id', 'website_id', 'customer_group_id']);

        return $connection->fetchAll($select);
    }

    /**
     * Category id to its path of ids.
     *
     * @return array<int, int[]>
     */
    public function paths(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table('catalog_category_entity'), ['entity_id', 'path']);
        $paths = [];
        foreach ($connection->fetchPairs($select) as $categoryId => $path) {
            $paths[(int) $categoryId] = array_map('intval', explode('/', (string) $path));
        }

        return $paths;
    }

    /**
     * Limits a product select to what may be shown.
     *
     * Products with an open category, and, when the store setting allows browsing, products none of
     * whose categories has a rule.
     *
     * @param Select $select
     * @param int $storeId
     * @param int[] $open Categories with a rule or default that allows browsing.
     * @param int[] $ruled Categories that have a rule.
     * @param bool $default
     * @return void
     */
    public function restrict(Select $select, int $storeId, array $open, array $ruled, bool $default): void
    {
        $shown = $this->shown($storeId, $open, $ruled, $default);
        $select->join(['commerce_open' => $shown], 'commerce_open.entity_id = e.entity_id', []);
    }

    /**
     * The products that must not be shown.
     *
     * @param int $storeId
     * @param int[] $open
     * @param int[] $ruled
     * @param bool $default
     * @return int[]
     */
    public function hiddenProducts(int $storeId, array $open, array $ruled, bool $default): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('catalog_product_entity'), ['entity_id'])
            ->where('entity_id NOT IN (?)', $this->shown($storeId, $open, $ruled, $default));

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * The categories a product counts in: its own and the anchors above them.
     *
     * @param int $productId
     * @param int $storeId
     * @return int[]
     */
    public function categoriesOf(int $productId, int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->indexTables->getMainTable($storeId), ['category_id'])
            ->where('product_id = ?', $productId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * The select of the products that may be shown.
     *
     * @param int $storeId
     * @param int[] $open
     * @param int[] $ruled
     * @param bool $default
     * @return Select
     */
    private function shown(int $storeId, array $open, array $ruled, bool $default): Select
    {
        $connection = $this->resource->getConnection();
        $inCategories = fn (array $ids) => $connection->select()
            ->from($this->indexTables->getMainTable($storeId), ['product_id'])
            ->where('category_id IN (?)', $ids ?: [0]);
        $where = 'p.entity_id IN (' . $inCategories($open) . ')';
        if ($default) {
            $where .= ' OR p.entity_id NOT IN (' . $inCategories($ruled) . ')';
        }

        return $connection->select()
            ->from(['p' => $this->table('catalog_product_entity')], ['entity_id'])
            ->where($where);
    }

    /**
     * Every stored row, for the admin screen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table('magento_catalogpermissions'))->order('category_id');

        return $connection->fetchAll($select);
    }

    /**
     * Add or replace the row of a category, website and group.
     *
     * @param array<string,int|null> $row
     * @return void
     */
    public function save(array $row): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->table('magento_catalogpermissions');
        $where = ['category_id = ?' => $row['category_id']];
        foreach (['website_id', 'customer_group_id'] as $column) {
            $row[$column] === null
                ? $where[] = $column . ' IS NULL'
                : $where[$column . ' = ?'] = $row[$column];
        }

        $connection->delete($table, $where);
        $connection->insert($table, $row);
    }

    /**
     * Remove a row.
     *
     * @param int $permissionId
     * @return void
     */
    public function delete(int $permissionId): void
    {
        $where = ['permission_id = ?' => $permissionId];
        $this->resource->getConnection()->delete($this->table('magento_catalogpermissions'), $where);
    }

    /**
     * Table name with the store's prefix.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    /**
     * The rows of one category.
     *
     * @param int $categoryId
     * @return array<int, array<string, mixed>>
     */
    public function ofCategory(int $categoryId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_catalogpermissions'))
            ->where('category_id = ?', $categoryId)
            ->order('permission_id');

        return $connection->fetchAll($select);
    }

    /**
     * Puts these rows in place of the category's rows.
     *
     * @param int $categoryId
     * @param array<int,array<string,mixed>> $rows
     * @return void
     */
    public function replaceCategory(int $categoryId, array $rows): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->table('magento_catalogpermissions');
        $connection->beginTransaction();
        try {
            $connection->delete($table, ['category_id = ?' => $categoryId]);
            foreach ($rows as $row) {
                $connection->insert($table, ['category_id' => $categoryId] + $row);
            }
        } catch (\Exception $exception) {
            $connection->rollBack();

            throw $exception;
        }

        $connection->commit();
    }
}
