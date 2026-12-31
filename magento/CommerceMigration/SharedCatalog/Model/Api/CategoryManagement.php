<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\Api;

use CommerceMigration\SharedCatalog\Api\CategoryManagementInterface;
use CommerceMigration\SharedCatalog\Service\CategoryService;

/**
 * A catalog's categories for REST.
 */
class CategoryManagement implements CategoryManagementInterface
{
    /** @var CategoryService */
    private CategoryService $service;

    /**
     * Constructor.
     *
     * @param CategoryService $service
     */
    public function __construct(
        CategoryService $service
    ) {
        $this->service = $service;
    }

    /**
     * @inheritdoc
     */
    public function getCategories($id)
    {
        return $this->service->assigned((int) $id);
    }

    /**
     * @inheritdoc
     */
    public function assignCategories($id, array $categories)
    {
        $this->service->assign((int) $id, $this->ids($categories));

        return true;
    }

    /**
     * @inheritdoc
     */
    public function unassignCategories($id, array $categories)
    {
        $this->service->unassign((int) $id, $this->ids($categories));

        return true;
    }

    /**
     * Ids the category management.
     *
     * @param \Magento\Catalog\Api\Data\CategoryInterface[] $categories
     * @return int[]
     */
    private function ids(array $categories): array
    {
        return array_map(static fn ($category) => (int) $category->getId(), $categories);
    }
}
