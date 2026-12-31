<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Service;

use CommerceMigration\CategoryRules\Exception\RuleException;
use CommerceMigration\CategoryRules\Model\ResourceModel\Merchandise;
use CommerceMigration\CategoryRules\Model\ResourceModel\Rules;
use CommerceMigration\CategoryRules\Model\Sorter;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Indexer\IndexerRegistry;

/**
 * Picks the products of a category and puts them in order.
 */
class MerchandiserService
{
    private Rules $rules;

    private Merchandise $merchandise;

    private Sorter $sorter;

    private CollectionFactory $collections;

    private IndexerRegistry $indexers;

    public function __construct(
        Rules $rules,
        Merchandise $merchandise,
        Sorter $sorter,
        CollectionFactory $collections,
        IndexerRegistry $indexers
    ) {
        $this->rules = $rules;
        $this->merchandise = $merchandise;
        $this->sorter = $sorter;
        $this->collections = $collections;
        $this->indexers = $indexers;
    }

    /**
     * @param int $categoryId
     * @return array Its products in order: id, position, name, sku, price, created_at, qty, in_stock.
     */
    public function products(int $categoryId): array
    {
        $positions = $this->rules->assigned($categoryId);
        if ($positions === []) {
            return [];
        }

        $rows = $this->describe(array_keys($positions));
        foreach ($rows as &$row) {
            $row['position'] = $positions[$row['id']];
        }

        unset($row);
        usort($rows, static fn (array $a, array $b): int => [$a['position'], $a['id']] <=> [$b['position'], $b['id']]);

        return $rows;
    }

    /**
     * @param string $text Part of a name or SKU.
     * @return array Up to 50 products that fit.
     */
    public function search(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($text)) . '%';
        $collection = $this->collections->create();
        $collection->addAttributeToFilter(
            [['attribute' => 'name', 'like' => $like], ['attribute' => 'sku', 'like' => $like]]
        );
        $collection->setPageSize(50);
        $ids = array_map(static fn ($product) => (int) $product->getId(), array_values($collection->getItems()));

        return $ids === [] ? [] : $this->describe($ids);
    }

    /**
     * New products go to the end of the category.
     *
     * @param int $categoryId
     * @param int[] $productIds
     * @param string $skus More products, by SKU.
     * @return int How many were added.
     * @throws RuleException
     */
    public function add(int $categoryId, array $productIds, string $skus): int
    {
        $this->assertCategory($categoryId);
        $wanted = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $skus) ?: []), 'strlen');
        if ($wanted !== []) {
            $collection = $this->collections->create()->addAttributeToFilter('sku', ['in' => $wanted]);
            $productIds = array_merge($productIds, $collection->getAllIds());
        }

        $assigned = $this->rules->assigned($categoryId);
        $new = array_diff(array_unique(array_map('intval', $productIds)), array_keys($assigned));
        $position = $assigned === [] ? 0 : max($assigned);
        $positions = [];
        foreach ($new as $productId) {
            $positions[$productId] = ++$position;
        }

        $this->save($categoryId, $positions);

        return count($positions);
    }

    /**
     * @param int $categoryId
     * @param int[] $productIds
     * @return void
     * @throws RuleException
     */
    public function remove(int $categoryId, array $productIds): void
    {
        $this->assertCategory($categoryId);
        if ($productIds === []) {
            return;
        }

        $this->rules->change($categoryId, [], array_map('intval', $productIds), 0);
        $this->indexers->get('catalog_category_product')->invalidate();
    }

    /**
     * @param int $categoryId
     * @param array $positions Position by product number; only products of the category are moved.
     * @return void
     * @throws RuleException
     */
    public function move(int $categoryId, array $positions): void
    {
        $this->assertCategory($categoryId);
        $this->save($categoryId, array_intersect_key($positions, $this->rules->assigned($categoryId)));
    }

    /**
     * @param int $categoryId
     * @param string $order One of Sorter::ORDERS.
     * @return void
     * @throws RuleException
     */
    public function sort(int $categoryId, string $order): void
    {
        $this->assertCategory($categoryId);
        if (!isset(Sorter::ORDERS[$order])) {
            throw new RuleException(__('Choose how to sort.'));
        }

        $positions = [];
        foreach ($this->sorter->sort($this->products($categoryId), $order) as $index => $productId) {
            $positions[$productId] = $index + 1;
        }

        $this->save($categoryId, $positions);
    }

    private function assertCategory(int $categoryId): void
    {
        if ($categoryId < 2) {
            throw new RuleException(__('Choose a category.'));
        }
    }

    private function save(int $categoryId, array $positions): void
    {
        if ($positions === []) {
            return;
        }

        $this->merchandise->place($categoryId, $positions);
        $this->indexers->get('catalog_category_product')->invalidate();
    }

    private function describe(array $productIds): array
    {
        $collection = $this->collections->create();
        $collection->addAttributeToSelect(['name', 'price'])->addIdFilter($productIds);
        $stock = $this->merchandise->stock($productIds);
        $rows = [];
        foreach ($collection as $product) {
            $id = (int) $product->getId();
            $rows[] = [
                'id' => $id,
                'position' => 0,
                'name' => (string) $product->getName(),
                'sku' => (string) $product->getSku(),
                'price' => (float) $product->getData('price'),
                'created_at' => (string) $product->getCreatedAt(),
                'qty' => (float) ($stock[$id]['qty'] ?? 0),
                'in_stock' => (int) ($stock[$id]['in_stock'] ?? 0),
            ];
        }

        return $rows;
    }
}
