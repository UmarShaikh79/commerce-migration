<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Plugin;

use CommerceMigration\SharedCatalog\Service\AccessService;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;

/**
 * A product the visitor may not buy cannot enter a cart.
 */
class GuardCart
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
     * Refuse the product.
     *
     * @param Quote $subject
     * @param Product $product
     * @param mixed $request
     * @param mixed $processMode
     * @return null
     * @throws LocalizedException
     */
    public function beforeAddProduct(Quote $subject, Product $product, $request = null, $processMode = 'full')
    {
        if (!$this->access->canBuy(
            (int) $product->getId(),
            (int) $subject->getCustomerGroupId(),
            (int) $subject->getStoreId()
        )) {
            throw new LocalizedException(__('This product is not available to you.'));
        }

        return null;
    }
}
