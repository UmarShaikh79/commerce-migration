<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\SharedCatalog\Exception\CatalogException;
use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;

/**
 * Which categories a catalog opens.
 */
class CategoryService
{
    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var CategoryAccess */
    private CategoryAccess $access;

    /** @var ProductItems */
    private ProductItems $items;

    /** @var PermissionSync */
    private PermissionSync $sync;

    /** @var ProductService */
    private ProductService $products;

    /**
     * Constructor.
     *
     * @param CatalogFinder $finder
     * @param CategoryAccess $access
     * @param ProductItems $items
     * @param PermissionSync $sync
     * @param ProductService $products
     */
    public function __construct(
        CatalogFinder $finder,
        CategoryAccess $access,
        ProductItems $items,
        PermissionSync $sync,
        ProductService $products
    ) {
        $this->finder = $finder;
        $this->access = $access;
        $this->items = $items;
        $this->sync = $sync;
        $this->products = $products;
    }

    /**
     * Assigned the category service.
     *
     * @param int $catalogId
     * @return int[]
     */
    public function assigned(int $catalogId): array
    {
        $catalog = $this->finder->get($catalogId);
        $all = $this->access->categoryIds((int) ($catalog['store_id'] ?? 0) ?: null);
        $allowed = $this->access->allowed((int) $catalog['customer_group_id']);

        return array_values(array_intersect($all, $allowed));
    }

    /**
     * Assign the category service.
     *
     * @param int $catalogId
     * @param int[] $categoryIds
     * @return void
     */
    public function assign(int $catalogId, array $categoryIds): void
    {
        $groups = $this->finder->groups($this->finder->get($catalogId));
        $this->sync->state($this->existing($categoryIds), $groups, CategoryAccess::ALLOW);
    }

    /**
     * Closes categories, and takes out the products that are in no other open category.
     *
     * @param int $catalogId
     * @param int[] $categoryIds
     * @return void
     */
    public function unassign(int $catalogId, array $categoryIds): void
    {
        $catalog = $this->finder->get($catalogId);
        $categoryIds = $this->existing($categoryIds);
        $this->sync->state($categoryIds, $this->finder->groups($catalog), CategoryAccess::DENY);
        $open = $this->assigned($catalogId);
        $skus = $this->items->skus((int) $catalog['customer_group_id']);
        $orphans = [];
        foreach ($this->items->categoriesOf($skus) as $sku => $categories) {
            if (!array_intersect($categories, $categoryIds)) {
                continue;
            }

            if (array_intersect($categories, $open)) {
                continue;
            }

            $orphans[] = (string) $sku;
        }
        $this->products->unassign($catalogId, $orphans);
    }

    /**
     * Makes the catalog open exactly these categories.
     *
     * @param int $catalogId
     * @param int[] $categoryIds
     * @return void
     */
    public function replace(int $catalogId, array $categoryIds): void
    {
        $current = $this->assigned($catalogId);
        $added = array_values(array_diff($categoryIds, $current));
        $removed = array_values(array_diff($current, $categoryIds));
        if ($added !== []) {
            $this->assign($catalogId, $added);
        }
        if ($removed !== []) {
            $this->unassign($catalogId, $removed);
        }
    }

    /**
     * Existing the category service.
     *
     * @param int[] $categoryIds
     * @return int[]
     * @throws CatalogException
     */
    private function existing(array $categoryIds): array
    {
        $categoryIds = array_values(array_unique(array_map('intval', $categoryIds)));
        $missing = array_diff($categoryIds, $this->access->categoryIds(null));
        if ($missing !== []) {
            throw new CatalogException(__('Requested categories don\'t exist: %1.', implode(', ', $missing)));
        }

        return $categoryIds;
    }
}
