<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Plugin;

use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Copier;

/**
 * A duplicated product is in the same catalogs as the one it was copied from.
 */
class CopyAssignments
{
    /** @var ProductItems */
    private ProductItems $items;

    /**
     * Constructor.
     *
     * @param ProductItems $items
     */
    public function __construct(
        ProductItems $items
    ) {
        $this->items = $items;
    }

    /**
     * Runs after copy().
     *
     * @param Copier $subject
     * @param Product $result
     * @param Product $product
     * @return Product
     */
    public function afterCopy(Copier $subject, $result, $product)
    {
        foreach ($this->items->groupsHolding((string) $product->getSku()) as $groupId) {
            $this->items->add($groupId, [(string) $result->getSku()]);
        }

        return $result;
    }
}
