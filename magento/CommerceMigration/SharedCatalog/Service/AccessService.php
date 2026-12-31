<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\SharedCatalog\Model\Config;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use Magento\Catalog\Model\ResourceModel\Product\Collection;

/**
 * What the signed-in customer, or a guest, may see and buy.
 */
class AccessService
{
    /** @var Config */
    private Config $config;

    /** @var Catalog */
    private Catalog $catalogs;

    /** @var ProductItems */
    private ProductItems $items;

    /** @var GroupResolver */
    private GroupResolver $groups;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Catalog $catalogs
     * @param ProductItems $items
     * @param GroupResolver $groups
     */
    public function __construct(
        Config $config,
        Catalog $catalogs,
        ProductItems $items,
        GroupResolver $groups
    ) {
        $this->config = $config;
        $this->catalogs = $catalogs;
        $this->items = $items;
        $this->groups = $groups;
    }

    /**
     * Tells whether it can view.
     *
     * @param int $productId
     * @return bool
     */
    public function canView(int $productId): bool
    {
        $group = $this->limit();

        return $group === null || $this->items->holds($group, $productId);
    }

    /**
     * Tells whether it can buy.
     *
     * @param int $productId
     * @param int $groupId
     * @param int $storeId
     * @return bool
     */
    public function canBuy(int $productId, int $groupId, int $storeId): bool
    {
        if (!$this->config->isActive($storeId)) {
            return true;
        }

        if (!$this->isLimited($groupId)) {
            return true;
        }

        return $this->items->holds($groupId, $productId);
    }

    /**
     * Keeps a product list to the products of the catalog.
     *
     * @param Collection $collection
     * @return void
     */
    public function filter(Collection $collection): void
    {
        $group = $this->limit();
        if ($group === null) {
            return;
        }
        $this->items->restrict($collection->getSelect(), $group);
    }

    /**
     * The products a search may find, null when it may find them all.
     *
     * @return int[]|null
     */
    public function searchableIds(): ?array
    {
        $group = $this->limit();

        return $group === null ? null : $this->items->productIds($group);
    }

    /**
     * How many products of a category are in the catalog, null when the count needs no change.
     *
     * @param int $categoryId
     * @return int|null
     */
    public function countInCategory(int $categoryId): ?int
    {
        $group = $this->limit();

        return $group === null ? null : $this->items->countInCategory($categoryId, $group);
    }

    /**
     * The group whose product list applies to this visit, null when nothing is restricted.
     *
     * @return int|null
     */
    private function limit(): ?int
    {
        if (!$this->config->isActive()) {
            return null;
        }

        if ($this->groups->isStaff()) {
            return null;
        }
        $group = $this->groups->get();

        return $this->isLimited($group) ? $group : null;
    }

    /**
     * A group with a catalog is limited to it; guests are limited once there is a public catalog.
     *
     * @param int $groupId
     * @return bool
     */
    private function isLimited(int $groupId): bool
    {
        if ($groupId === CatalogFinder::GUESTS) {
            return $this->catalogs->publicCatalog() !== [];
        }

        return $this->catalogs->ofGroup($groupId) !== [];
    }
}
