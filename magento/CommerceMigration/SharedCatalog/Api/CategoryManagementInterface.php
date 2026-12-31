<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Api;

/**
 * The categories of a catalog.
 */
interface CategoryManagementInterface
{
    /**
     * Get categories.
     *
     * @param int $id
     * @return int[]
     */
    public function getCategories($id);

    /**
     * Assign categories.
     *
     * @param int $id
     * @param \Magento\Catalog\Api\Data\CategoryInterface[] $categories
     * @return bool
     */
    public function assignCategories($id, array $categories);

    /**
     * Unassign categories.
     *
     * @param int $id
     * @param \Magento\Catalog\Api\Data\CategoryInterface[] $categories
     * @return bool
     */
    public function unassignCategories($id, array $categories);
}
