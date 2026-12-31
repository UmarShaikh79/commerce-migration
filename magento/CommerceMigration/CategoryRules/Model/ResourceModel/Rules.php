<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Rules and category assignments.
 */
class Rules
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
     * All the rules.
     *
     * @param bool $activeOnly
     * @return array<int, array<string, mixed>>
     */
    public function all(bool $activeOnly = false): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table('visual_merchandiser_rule'))->order('category_id');
        if ($activeOnly) {
            $select->where('is_active = ?', 1);
        }

        return $connection->fetchAll($select);
    }

    /**
     * Save the rules.
     *
     * @param int $categoryId
     * @param string $conditions
     * @return void
     */
    public function save(int $categoryId, string $conditions): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->table('visual_merchandiser_rule');
        $where = ['category_id = ?' => $categoryId, 'store_id = ?' => 0];
        $connection->delete($table, $where);
        $connection->insert($table, [
            'category_id' => $categoryId,
            'store_id' => 0,
            'is_active' => 1,
            'conditions_serialized' => $conditions,
        ]);
    }

    /**
     * Delete the rules.
     *
     * @param int $ruleId
     * @return void
     */
    public function delete(int $ruleId): void
    {
        $connection = $this->resource->getConnection();
        $connection->delete($this->table('visual_merchandiser_rule'), ['rule_id = ?' => $ruleId]);
    }

    /**
     * Assigned the rules.
     *
     * @param int $categoryId
     * @return array<int, int> Position per product id.
     */
    public function assigned(int $categoryId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('catalog_category_product'), ['product_id', 'position'])
            ->where('category_id = ?', $categoryId);

        return array_map('intval', $connection->fetchPairs($select));
    }

    /**
     * Change the rules.
     *
     * @param int $categoryId
     * @param int[] $add
     * @param int[] $remove
     * @param int $position Where the added products start.
     * @return void
     */
    public function change(int $categoryId, array $add, array $remove, int $position): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->table('catalog_category_product');
        if ($remove !== []) {
            $connection->delete($table, ['category_id = ?' => $categoryId, 'product_id IN (?)' => $remove]);
        }

        $rows = [];
        foreach ($add as $productId) {
            $rows[] = ['category_id' => $categoryId, 'product_id' => $productId, 'position' => ++$position];
        }

        if ($rows !== []) {
            $connection->insertMultiple($table, $rows);
        }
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
}
