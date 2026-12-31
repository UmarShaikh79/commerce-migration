<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * The shared_catalog_product_item table: which SKUs each customer group gets.
 */
class ProductItems
{
    private const BATCH = 1000;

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
     * The SKUs of a group.
     *
     * @param int $groupId
     * @return string[]
     */
    public function skus(int $groupId): array
    {
        $select = $this->connection()->select()
            ->distinct()
            ->from($this->table(), ['sku'])
            ->where('customer_group_id = ?', $groupId)
            ->order('sku');

        return array_map('strval', $this->connection()->fetchCol($select));
    }

    /**
     * The same SKUs as the products carry them; a SKU no product has is left out.
     *
     * @param string[] $skus
     * @return string[]
     */
    public function known(array $skus): array
    {
        $found = [];
        foreach (array_chunk($skus, self::BATCH) as $batch) {
            $select = $this->connection()->select()
                ->from($this->resource->getTableName('catalog_product_entity'), ['sku'])
                ->where('sku IN (?)', $batch);
            array_push($found, ...array_map('strval', $this->connection()->fetchCol($select)));
        }

        return $found;
    }

    /**
     * Gives a group the SKUs it does not have yet.
     *
     * @param int $groupId
     * @param string[] $skus
     * @return void
     */
    public function add(int $groupId, array $skus): void
    {
        $have = array_flip(array_map('mb_strtolower', $this->skus($groupId)));
        $rows = [];
        foreach ($skus as $sku) {
            if (!isset($have[mb_strtolower($sku)])) {
                $rows[] = ['customer_group_id' => $groupId, 'sku' => $sku];
            }
        }
        foreach (array_chunk($rows, self::BATCH) as $batch) {
            $this->connection()->insertMultiple($this->table(), $batch);
        }
    }

    /**
     * Takes SKUs from a group.
     *
     * @param int $groupId
     * @param string[] $skus
     * @return void
     */
    public function remove(int $groupId, array $skus): void
    {
        foreach (array_chunk($skus, self::BATCH) as $batch) {
            $this->connection()->delete(
                $this->table(),
                [
                    'customer_group_id = ?' => $groupId,
                    $this->connection()->quoteInto('sku IN (?)', $batch),
                ]
            );
        }
    }

    /**
     * Follows a product whose SKU changed.
     *
     * @param string $from
     * @param string $to
     * @return void
     */
    public function rename(string $from, string $to): void
    {
        $this->connection()->update($this->table(), ['sku' => $to], ['sku = ?' => $from]);
    }

    /**
     * Forgets a product that is gone.
     *
     * @param string $sku
     * @return void
     */
    public function forget(string $sku): void
    {
        $this->connection()->delete($this->table(), ['sku = ?' => $sku]);
    }

    /**
     * The groups that have a SKU.
     *
     * @param string $sku
     * @return int[]
     */
    public function groupsHolding(string $sku): array
    {
        $select = $this->connection()->select()
            ->distinct()
            ->from($this->table(), ['customer_group_id'])
            ->where('sku = ?', $sku);

        return array_map('intval', $this->connection()->fetchCol($select));
    }

    /**
     * Whether a group has a product.
     *
     * @param int $groupId
     * @param int $productId
     * @return bool
     */
    public function holds(int $groupId, int $productId): bool
    {
        $select = $this->productSelect($groupId)->where('p.entity_id = ?', $productId);

        return $this->connection()->fetchOne($select) !== false;
    }

    /**
     * The ids of the products a group has.
     *
     * @param int $groupId
     * @return int[]
     */
    public function productIds(int $groupId): array
    {
        return array_map('intval', $this->connection()->fetchCol($this->productSelect($groupId)));
    }

    /**
     * Keeps a product query to the group's products.
     *
     * @param Select $select
     * @param int $groupId
     * @return void
     */
    public function restrict(Select $select, int $groupId): void
    {
        $listed = $this->connection()->select()
            ->distinct()
            ->from($this->table(), ['sku'])
            ->where('customer_group_id = ?', $groupId);
        $select->join(['commerce_listed' => $listed], 'commerce_listed.sku = e.sku', []);
    }

    /**
     * Adds to a product query whether the group has each product, as "listed".
     *
     * @param Select $select
     * @param int $groupId
     * @return void
     */
    public function markListed(Select $select, int $groupId): void
    {
        $listed = $this->connection()->select()
            ->distinct()
            ->from($this->table(), ['sku'])
            ->where('customer_group_id = ?', $groupId);
        $select->joinLeft(
            ['commerce_listed' => $listed],
            'commerce_listed.sku = e.sku',
            ['listed' => new \Zend_Db_Expr('IF(commerce_listed.sku IS NULL, 0, 1)')]
        );
    }

    /**
     * Keeps a query that was marked to the listed products, or to the others.
     *
     * @param Select $select
     * @param bool $listed
     * @return void
     */
    public function onlyListed(Select $select, bool $listed): void
    {
        $select->where($listed ? 'commerce_listed.sku IS NOT NULL' : 'commerce_listed.sku IS NULL');
    }

    /**
     * The SKUs of these products.
     *
     * @param int[] $productIds
     * @return string[]
     */
    public function skusOf(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }
        $select = $this->connection()->select()
            ->from($this->resource->getTableName('catalog_product_entity'), ['sku'])
            ->where('entity_id IN (?)', $productIds, \Zend_Db::INT_TYPE);

        return array_map('strval', $this->connection()->fetchCol($select));
    }

    /**
     * How many products of a category the group has.
     *
     * @param int $categoryId
     * @param int $groupId
     * @return int
     */
    public function countInCategory(int $categoryId, int $groupId): int
    {
        $select = $this->productSelect($groupId)
            ->join(
                ['c' => $this->resource->getTableName('catalog_category_product')],
                'c.product_id = p.entity_id',
                []
            )
            ->where('c.category_id = ?', $categoryId)
            ->reset(Select::COLUMNS)
            ->columns('COUNT(DISTINCT p.entity_id)');

        return (int) $this->connection()->fetchOne($select);
    }

    /**
     * The categories each of these products sits in.
     *
     * @param string[] $skus
     * @return array<string, int[]> SKU => category ids.
     */
    public function categoriesOf(array $skus): array
    {
        $categories = [];
        foreach (array_chunk($skus, self::BATCH) as $batch) {
            $select = $this->connection()->select()
                ->from(['p' => $this->resource->getTableName('catalog_product_entity')], ['sku'])
                ->join(
                    ['c' => $this->resource->getTableName('catalog_category_product')],
                    'c.product_id = p.entity_id',
                    ['category_id']
                )
                ->where('p.sku IN (?)', $batch);
            foreach ($this->connection()->fetchAll($select) as $row) {
                $categories[(string) $row['sku']][] = (int) $row['category_id'];
            }
        }

        return $categories;
    }

    /**
     * The product ids listed for a group.
     *
     * @param int $groupId
     * @return Select
     */
    private function productSelect(int $groupId): Select
    {
        return $this->connection()->select()
            ->from(['p' => $this->resource->getTableName('catalog_product_entity')], ['entity_id'])
            ->join(['i' => $this->table()], 'i.sku = p.sku', [])
            ->where('i.customer_group_id = ?', $groupId);
    }

    /**
     * Connection the product items.
     *
     * @return \Magento\Framework\DB\Adapter\AdapterInterface
     */
    private function connection()
    {
        return $this->resource->getConnection();
    }

    /**
     * Table the product items.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName('shared_catalog_product_item');
    }
}
