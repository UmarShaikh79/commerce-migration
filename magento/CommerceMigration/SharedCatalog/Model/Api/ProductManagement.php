<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\Api;

use CommerceMigration\SharedCatalog\Api\ProductManagementInterface;
use CommerceMigration\SharedCatalog\Service\ProductService;

/**
 * A catalog's products for REST.
 */
class ProductManagement implements ProductManagementInterface
{
    /** @var ProductService */
    private ProductService $service;

    /**
     * Constructor.
     *
     * @param ProductService $service
     */
    public function __construct(
        ProductService $service
    ) {
        $this->service = $service;
    }

    /**
     * @inheritdoc
     */
    public function getProducts($id)
    {
        return $this->service->skus((int) $id);
    }

    /**
     * @inheritdoc
     */
    public function assignProducts($id, array $products)
    {
        $this->service->assign((int) $id, $this->skus($products));

        return true;
    }

    /**
     * @inheritdoc
     */
    public function unassignProducts($id, array $products)
    {
        $this->service->unassign((int) $id, $this->skus($products));

        return true;
    }

    /**
     * Skus the product management.
     *
     * @param \Magento\Catalog\Api\Data\ProductInterface[] $products
     * @return string[]
     */
    private function skus(array $products): array
    {
        return array_map(static fn ($product) => (string) $product->getSku(), $products);
    }
}
