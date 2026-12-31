<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\CategoryPermissions\Model\CacheCleaner;
use CommerceMigration\SharedCatalog\Exception\CatalogException;
use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;

/**
 * Which products a catalog holds.
 */
class ProductService
{
    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var ProductItems */
    private ProductItems $items;

    /** @var CategoryAccess */
    private CategoryAccess $access;

    /** @var PermissionSync */
    private PermissionSync $sync;

    /** @var PriceService */
    private PriceService $prices;

    /** @var CacheCleaner */
    private CacheCleaner $cache;

    /**
     * Constructor.
     *
     * @param CatalogFinder $finder
     * @param ProductItems $items
     * @param CategoryAccess $access
     * @param PermissionSync $sync
     * @param PriceService $prices
     * @param CacheCleaner $cache
     */
    public function __construct(
        CatalogFinder $finder,
        ProductItems $items,
        CategoryAccess $access,
        PermissionSync $sync,
        PriceService $prices,
        CacheCleaner $cache
    ) {
        $this->finder = $finder;
        $this->items = $items;
        $this->access = $access;
        $this->sync = $sync;
        $this->prices = $prices;
        $this->cache = $cache;
    }

    /**
     * Skus the product service.
     *
     * @param int $catalogId
     * @return string[]
     */
    public function skus(int $catalogId): array
    {
        return $this->items->skus((int) $this->finder->get($catalogId)['customer_group_id']);
    }

    /**
     * Adds products, and opens the categories they sit in.
     *
     * @param int $catalogId
     * @param string[] $skus
     * @return void
     * @throws CatalogException
     */
    public function assign(int $catalogId, array $skus): void
    {
        $catalog = $this->finder->get($catalogId);
        $skus = $this->existing($skus);
        if ($skus === []) {
            return;
        }
        $groups = $this->finder->groups($catalog);
        $categories = array_merge([], ...array_values($this->items->categoriesOf($skus)));
        $closed = array_diff(array_unique($categories), $this->access->allowed($groups[0]));
        $this->sync->state(array_values($closed), $groups, CategoryAccess::ALLOW);
        foreach ($groups as $groupId) {
            $this->items->add($groupId, $skus);
        }
        $this->cache->clean();
    }

    /**
     * Takes products out, and with them the catalog's price for one unit.
     *
     * @param int $catalogId
     * @param string[] $skus
     * @return void
     */
    public function unassign(int $catalogId, array $skus): void
    {
        $skus = $this->existing($skus);
        if ($skus === []) {
            return;
        }
        $groups = $this->finder->groups($this->finder->get($catalogId));
        $this->prices->remove($groups, $skus);
        foreach ($groups as $groupId) {
            $this->items->remove($groupId, $skus);
        }
        $this->cache->clean();
    }

    /**
     * Makes the catalog hold exactly these products.
     *
     * @param int $catalogId
     * @param string[] $skus
     * @return void
     */
    public function replace(int $catalogId, array $skus): void
    {
        $skus = $this->existing($skus);
        $current = $this->skus($catalogId);
        $lower = static fn (array $list) => array_map('mb_strtolower', $list);
        $leaving = array_diff($lower($current), $lower($skus));
        $this->unassign($catalogId, array_values(array_intersect_key($current, $leaving)));
        $this->assign($catalogId, $skus);
    }

    /**
     * The SKUs as the products carry them.
     *
     * @param string[] $skus
     * @return string[]
     * @throws CatalogException
     */
    private function existing(array $skus): array
    {
        $skus = array_values(array_unique(array_filter(array_map('trim', $skus), 'strlen')));
        if ($skus === []) {
            return [];
        }
        $known = $this->items->known($skus);
        $missing = array_diff(array_map('mb_strtolower', $skus), array_map('mb_strtolower', $known));
        if ($missing !== []) {
            throw new CatalogException(__(
                'Requested product doesn\'t exist: %1.',
                implode(', ', array_intersect_key($skus, $missing))
            ));
        }

        return $known;
    }
}
