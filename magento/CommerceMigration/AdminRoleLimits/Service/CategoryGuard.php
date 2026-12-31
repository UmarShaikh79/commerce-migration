<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Service;

use CommerceMigration\AdminRoleLimits\Data\Scope;
use CommerceMigration\AdminRoleLimits\Exception\ScopeException;
use CommerceMigration\AdminRoleLimits\Service\CatalogScope;
use Magento\Catalog\Model\Category;

/**
 * Keeps a limited admin's category changes inside their stores.
 */
class CategoryGuard
{
    /** @var CatalogScope */
    private CatalogScope $catalog;

    /**
     * Constructor.
     *
     * @param CatalogScope $catalog
     */
    public function __construct(
        CatalogScope $catalog
    ) {
        $this->catalog = $catalog;
    }

    /**
     * Runs before save().
     *
     * @param Scope $scope
     * @param Category $category
     * @return void
     * @throws ScopeException
     */
    public function beforeSave(Scope $scope, Category $category): void
    {
        if (!$scope->isLimited()) {
            return;
        }

        $categoryId = (int) $category->getId();
        $reference = $categoryId ?: (int) $category->getParentId();
        if (!$this->catalog->seesCategory($scope, $reference)) {
            throw new ScopeException(__('This category is not used by your stores.'));
        }

        if ($this->catalog->ownsCategory($scope, $reference)) {
            return;
        }

        $storeId = (int) $category->getStoreId();
        if ($categoryId === 0) {
            throw new ScopeException(
                __('Other websites use this category too. Choose one of your store views to change it.')
            );
        }

        if ($storeId === 0) {
            throw new ScopeException(
                __('Other websites use this category too. Choose one of your store views to change it.')
            );
        }

        if (!$scope->hasStore($storeId)) {
            throw new ScopeException(
                __('Other websites use this category too. Choose one of your store views to change it.')
            );
        }

        $this->keepSharedValues($category);
    }

    /**
     * Deleting and moving need a tree nobody else uses.
     *
     * @param Scope $scope
     * @param int $categoryId
     * @return void
     * @throws ScopeException
     */
    public function beforeRemove(Scope $scope, int $categoryId): void
    {
        if (!$scope->isLimited()) {
            return;
        }

        if ($this->catalog->ownsCategory($scope, $categoryId)) {
            return;
        }

        throw new ScopeException(__('Other websites use this category, so your role cannot move or delete it.'));
    }

    /**
     * Keep shared values.
     *
     * @param Category $category
     * @return void
     */
    private function keepSharedValues(Category $category): void
    {
        foreach ($category->getAttributes() as $attribute) {
            $code = $attribute->getAttributeCode();
            if (!$attribute->isScopeGlobal()) {
                continue;
            }

            if ($category->getOrigData($code) === null) {
                continue;
            }

            $category->setData($code, $category->getOrigData($code));
        }
    }
}
