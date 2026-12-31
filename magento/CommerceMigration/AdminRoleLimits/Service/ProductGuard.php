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
use CommerceMigration\AdminRoleLimits\Model\ResourceModel\Record;
use CommerceMigration\AdminRoleLimits\Service\CatalogScope;
use Magento\Catalog\Model\Product;

/**
 * Keeps a limited admin's product changes inside their websites.
 */
class ProductGuard
{
    /** @var CatalogScope */
    private CatalogScope $catalog;

    /** @var Record */
    private Record $records;

    /**
     * Constructor.
     *
     * @param CatalogScope $catalog
     * @param Record $records
     */
    public function __construct(
        CatalogScope $catalog,
        Record $records
    ) {
        $this->catalog = $catalog;
        $this->records = $records;
    }

    /**
     * A product shared with other websites keeps its values for all stores; only the chosen store view changes.
     *
     * @param Scope $scope
     * @param Product $product
     * @return void
     * @throws ScopeException
     */
    public function beforeSave(Scope $scope, Product $product): void
    {
        if (!$scope->isLimited()) {
            return;
        }

        $productId = (int) $product->getId();
        $current = $productId === 0 ? [] : $this->records->productWebsites($productId);
        $chosen = array_map('intval', (array) $product->getWebsiteIds());
        $outside = array_diff($current, $scope->getWebsiteIds());
        $websites = array_values(array_unique(
            array_merge(array_intersect($chosen, $scope->getWebsiteIds()), $outside)
        ));
        if ($outside === []) {
            if (array_intersect($websites, $scope->getWebsiteIds()) === []) {
                throw new ScopeException(__('Choose at least one of your websites for the product.'));
            }

            $product->setWebsiteIds($websites);

            return;
        }

        $this->assertStoreView($scope, $productId, (int) $product->getStoreId());
        $product->setWebsiteIds($websites);
        $this->keepSharedValues($product);
    }

    /**
     * Runs before delete().
     *
     * @param Scope $scope
     * @param int $productId
     * @return void
     * @throws ScopeException
     */
    public function beforeDelete(Scope $scope, int $productId): void
    {
        if (!$scope->isLimited()) {
            return;
        }

        if ($this->catalog->ownsProduct($scope, $productId)) {
            return;
        }

        throw new ScopeException(__('This product is also sold on other websites, so your role cannot delete it.'));
    }

    /**
     * Assert store view.
     *
     * @param Scope $scope
     * @param int $productId
     * @param int $storeId
     * @return void
     * @throws ScopeException
     */
    private function assertStoreView(Scope $scope, int $productId, int $storeId): void
    {
        if ($storeId === 0) {
            throw new ScopeException(
                __('This product is also sold on other websites. Choose one of your store views to change it.')
            );
        }

        if (!$scope->hasStore($storeId)) {
            throw new ScopeException(
                __('This product is also sold on other websites. Choose one of your store views to change it.')
            );
        }

        if (!$this->catalog->seesProduct($scope, $productId)) {
            throw new ScopeException(
                __('This product is also sold on other websites. Choose one of your store views to change it.')
            );
        }
    }

    /**
     * Keep shared values.
     *
     * @param Product $product
     * @return void
     */
    private function keepSharedValues(Product $product): void
    {
        foreach ($product->getAttributes() as $attribute) {
            $code = $attribute->getAttributeCode();
            if (!$attribute->isScopeGlobal()) {
                continue;
            }

            if ($product->getOrigData($code) === null) {
                continue;
            }

            $product->setData($code, $product->getOrigData($code));
        }
    }
}
