<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Plugin;

use CommerceMigration\SharedCatalog\Service\AccessService;
use Magento\Catalog\Helper\Product;
use Magento\Catalog\Model\Product as ProductModel;

/**
 * A product the visitor may not see has no page.
 */
class GuardProductPage
{
    /** @var \CommerceMigration\SharedCatalog\Service\AccessService */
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
     * Hide the page.
     *
     * @param Product $subject
     * @param bool $result
     * @param mixed $product
     * @return bool
     */
    public function afterCanShow(Product $subject, $result, $product = null)
    {
        if (!$result) {
            return false;
        }

        $productId = $product instanceof ProductModel ? (int) $product->getId() : (int) $product;

        return $this->access->canView($productId);
    }
}
