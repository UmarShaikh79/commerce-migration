<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Block;

use CommerceMigration\TargetRules\Model\Rule;

/**
 * Related products on the product page.
 */
class Related extends ProductPageList
{
    protected const PREFIX = 'related';

    /**
     * Which list this is.
     *
     * @return int
     */
    public function getProductListType(): int
    {
        return Rule::RELATED;
    }

    /**
     * Whether any product can be ticked and added to the cart with this one.
     *
     * @return bool
     */
    public function canItemsAddToCart()
    {
        foreach ($this->getItemCollection() as $item) {
            if ($item->isComposite()) {
                continue;
            }

            if (!$item->isSaleable()) {
                continue;
            }

            if ($item->getRequiredOptions()) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * Hand picked related products.
     *
     * @return \Magento\Catalog\Model\ResourceModel\Product\Link\Product\Collection
     */
    protected function links()
    {
        return $this->getProduct()->getRelatedProductCollection();
    }
}
