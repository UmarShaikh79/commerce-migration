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
 * Positions and stock of the products of a category.
 */
class Merchandise
{
    private ResourceConnection $resource;

    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * @param int[] $productIds
     * @return array "qty" and "in_stock" by product number.
     */
    public function stock(array $productIds): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('cataloginventory_stock_item'), [
                'product_id', 'qty', 'in_stock' => 'is_in_stock',
            ])
            ->where('product_id IN (?)', $productIds);

        return array_column($connection->fetchAll($select), null, 'product_id');
    }

    /**
     * @param int $categoryId
     * @param array $positions Position by product number; products not yet in the category are added.
     * @return void
     */
    public function place(int $categoryId, array $positions): void
    {
        $rows = [];
        foreach ($positions as $productId => $position) {
            $rows[] = ['category_id' => $categoryId, 'product_id' => (int) $productId, 'position' => (int) $position];
        }

        if ($rows === []) {
            return;
        }

        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName('catalog_category_product'),
            $rows,
            ['position']
        );
    }
}
