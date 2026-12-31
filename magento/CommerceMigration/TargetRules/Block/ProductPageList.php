<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Block;

use CommerceMigration\TargetRules\Model\Config;

/**
 * A list on the product page. A product can have its own number and choice of products.
 */
abstract class ProductPageList extends AbstractList
{
    /** Start of the names of the product's own settings. */
    protected const PREFIX = '';

    /**
     * The product of the page.
     *
     * @return \Magento\Catalog\Model\Product|null
     */
    public function getProduct()
    {
        return $this->_coreRegistry->registry('product');
    }

    /**
     * How many products are shown.
     *
     * @return int
     */
    public function getPositionLimit(): int
    {
        $own = $this->getProduct()->getData(static::PREFIX . '_tgtr_position_limit');
        if (in_array($own, [null, ''], true)) {
            return $this->config->limit($this->getProductListType());
        }

        return $this->config->capped((int) $own);
    }

    /**
     * The products of the list, by id.
     *
     * @return \Magento\Catalog\Model\Product[]
     */
    public function getItemCollection()
    {
        if ($this->items !== null) {
            return $this->items;
        }

        $product = $this->getProduct();
        if (!$product) {
            return $this->items = [];
        }

        $behaviour = $this->behaviour();
        $items = $behaviour === Config::RULES_ONLY ? [] : $this->selected();
        if ($behaviour !== Config::SELECTED_ONLY) {
            $priorities = $this->ruleProducts->find(
                (int) $product->getId(),
                $this->getProductListType(),
                Config::MAX_PRODUCTS,
                array_merge(array_keys($items), [(int) $product->getId()])
            );
            $items += $this->load($priorities, Config::MAX_PRODUCTS - count($items));
        }

        return $this->items = $this->cut($items);
    }

    /**
     * The hand picked links of this list.
     *
     * @return \Magento\Catalog\Model\ResourceModel\Product\Link\Product\Collection
     */
    abstract protected function links();

    /**
     * Which products are shown.
     *
     * @return int
     */
    private function behaviour(): int
    {
        $own = $this->getProduct()->getData(static::PREFIX . '_tgtr_position_behavior');
        if (in_array($own, [null, ''], true)) {
            return $this->config->behaviour($this->getProductListType());
        }

        return (int) $own;
    }

    /**
     * Hand picked products by id.
     *
     * @return \Magento\Catalog\Model\Product[]
     */
    private function selected(): array
    {
        $collection = $this->links();
        $this->_addProductAttributesAndPrices($collection);
        $collection->setPageSize(Config::MAX_PRODUCTS)
            ->setVisibility($this->visibility->getVisibleInCatalogIds())
            ->setFlag('do_not_use_category_id', true);
        $collection->addAttributeToFilter('entity_id', ['nin' => [(int) $this->getProduct()->getId()]]);
        if (!$this->isShuffled()) {
            $collection->setPositionOrder();
        }

        $items = [];
        foreach ($collection as $item) {
            $items[(int) $item->getId()] = $item;
        }

        if (!$this->isShuffled()) {
            return $items;
        }

        $ids = array_keys($items);
        shuffle($ids);

        return array_replace(array_flip($ids), $items);
    }
}
