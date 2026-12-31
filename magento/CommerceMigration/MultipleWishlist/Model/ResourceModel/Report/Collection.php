<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Model\ResourceModel\Report;

use Magento\Wishlist\Model\ResourceModel\Item\Collection as ItemCollection;

/**
 * Every item of every list, with the list's name, its owner and the product.
 */
class Collection extends ItemCollection
{
    /**
     * @return $this
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $this->getSelect()->join(
            ['list' => $this->getTable('wishlist')],
            'list.wishlist_id = main_table.wishlist_id',
            ['list_name' => 'name', 'visibility']
        )->join(
            ['customer' => $this->getTable('customer_entity')],
            'customer.entity_id = list.customer_id',
            ['email', 'firstname', 'lastname']
        )->join(
            ['product' => $this->getTable('catalog_product_entity')],
            'product.entity_id = main_table.product_id',
            ['sku']
        );
        $this->addFilterToMap('list_name', 'list.name');

        return $this;
    }

    /**
     * Keeps the item rows as they are: the report does not load products.
     *
     * @return $this
     */
    protected function _afterLoad()
    {
        return $this;
    }
}
