<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Api;

/**
 * The products of a catalog.
 */
interface ProductManagementInterface
{
    /**
     * Get products.
     *
     * @param int $id
     * @return string[]
     */
    public function getProducts($id);

    /**
     * Assign products.
     *
     * @param int $id
     * @param \Magento\Catalog\Api\Data\ProductInterface[] $products
     * @return bool
     */
    public function assignProducts($id, array $products);

    /**
     * Unassign products.
     *
     * @param int $id
     * @param \Magento\Catalog\Api\Data\ProductInterface[] $products
     * @return bool
     */
    public function unassignProducts($id, array $products);
}
