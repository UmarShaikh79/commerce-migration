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
 * Up-sell products on the product page.
 */
class Upsell extends ProductPageList
{
    protected const PREFIX = 'upsell';

    /**
     * Which list this is.
     *
     * @return int
     */
    public function getProductListType(): int
    {
        return Rule::UPSELL;
    }

    /**
     * Hand picked up-sell products.
     *
     * @return \Magento\Catalog\Model\ResourceModel\Product\Link\Product\Collection
     */
    protected function links()
    {
        return $this->getProduct()->getUpSellProductCollection();
    }
}
