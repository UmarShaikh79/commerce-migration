<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Service;

use CommerceMigration\AdminRoleLimits\Data\Scope;
use CommerceMigration\AdminRoleLimits\Model\ResourceModel\Record;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Which products and categories a limited admin reaches, and which they own alone.
 */
class CatalogScope
{
    /** @var Record */
    private Record $records;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Record $records
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Record $records,
        StoreManagerInterface $storeManager
    ) {
        $this->records = $records;
        $this->storeManager = $storeManager;
    }

    /**
     * The product is sold on a website of the role.
     *
     * @param Scope $scope
     * @param int $productId
     * @return bool
     */
    public function seesProduct(Scope $scope, int $productId): bool
    {
        return array_intersect($this->records->productWebsites($productId), $scope->getWebsiteIds()) !== [];
    }

    /**
     * The product is sold only on websites of the role, so its values for all stores may be changed.
     *
     * @param Scope $scope
     * @param int $productId
     * @return bool
     */
    public function ownsProduct(Scope $scope, int $productId): bool
    {
        $websites = $this->records->productWebsites($productId);

        return $websites !== [] && array_diff($websites, $scope->getWebsiteIds()) === [];
    }

    /**
     * The category is below a root category used by the role's stores.
     *
     * @param Scope $scope
     * @param int $categoryId
     * @return bool
     */
    public function seesCategory(Scope $scope, int $categoryId): bool
    {
        return in_array($this->rootOf($categoryId), $this->roots($scope), true);
    }

    /**
     * No store outside the role uses the category's root.
     *
     * @param Scope $scope
     * @param int $categoryId
     * @return bool
     */
    public function ownsCategory(Scope $scope, int $categoryId): bool
    {
        $root = $this->rootOf($categoryId);

        return in_array($root, $this->roots($scope), true) && !in_array($root, $this->foreignRoots($scope), true);
    }

    /**
     * Roots the catalog scope.
     *
     * @param Scope $scope
     * @return int[]
     */
    public function roots(Scope $scope): array
    {
        return $this->rootsWhere($scope, true);
    }

    /**
     * Foreign roots.
     *
     * @param Scope $scope
     * @return int[]
     */
    private function foreignRoots(Scope $scope): array
    {
        return $this->rootsWhere($scope, false);
    }

    /**
     * Roots where.
     *
     * @param Scope $scope
     * @param bool $inside
     * @return int[]
     */
    private function rootsWhere(Scope $scope, bool $inside): array
    {
        $roots = [];
        foreach ($this->storeManager->getStores() as $store) {
            if ($scope->hasStore((int) $store->getId()) !== $inside) {
                continue;
            }

            $roots[] = (int) $this->storeManager->getGroup($store->getStoreGroupId())->getRootCategoryId();
        }

        return array_values(array_unique($roots));
    }

    /**
     * Root of.
     *
     * @param int $categoryId
     * @return int
     */
    private function rootOf(int $categoryId): int
    {
        return $this->records->categoryPath($categoryId)[1] ?? 0;
    }
}
