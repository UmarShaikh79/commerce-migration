<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Plugin;

use CommerceMigration\SharedCatalog\Service\AccessService;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;

/**
 * A category counts the catalog's products only.
 */
class CountProducts
{
    /** @var AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param AccessService $access
     */
    public function __construct(
        AccessService $access
    ) {
        $this->access = $access;
    }

    /**
     * Runs after getProductCount().
     *
     * @param CategoryResource $subject
     * @param int|string $result
     * @param Category $category
     * @return int|string
     */
    public function afterGetProductCount(CategoryResource $subject, $result, $category)
    {
        $count = $this->access->countInCategory((int) $category->getId());

        return $count ?? $result;
    }
}
