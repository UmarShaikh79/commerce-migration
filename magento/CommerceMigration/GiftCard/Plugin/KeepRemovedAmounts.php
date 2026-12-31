<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Plugin;

use Magento\Catalog\Controller\Adminhtml\Product\Initialization\Helper;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\RequestInterface;

/**
 * A form with every amount row removed posts nothing for them; say so, or the old amounts would stay.
 */
class KeepRemovedAmounts
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     */
    public function __construct(RequestInterface $request)
    {
        $this->request = $request;
    }

    /**
     * Runs after initialize().
     *
     * @param Helper $subject
     * @param Product $product
     * @return Product
     */
    public function afterInitialize(Helper $subject, Product $product)
    {
        $posted = (array) $this->request->getParam('product', []);
        if (isset($posted['giftcard_type'])) {
            if (!isset($posted['giftcard_amounts'])) {
                $product->setData('giftcard_amounts', []);
            }
        }

        return $product;
    }
}
