<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Plugin;

use Magento\Sales\Block\Adminhtml\Order\Create\Sidebar\Wishlist;
use Magento\Wishlist\Model\ResourceModel\Item\CollectionFactory;

/**
 * Order creation in the admin offers the items of every list, not of the default one only.
 */
class OrderSidebarAllLists
{
    private CollectionFactory $items;

    public function __construct(CollectionFactory $items)
    {
        $this->items = $items;
    }

    /**
     * @param Wishlist $subject
     * @param mixed $result The default list's items, or false when there is no list.
     * @return mixed
     */
    public function afterGetItemCollection(Wishlist $subject, $result)
    {
        if (!$result) {
            return $result;
        }

        $customerId = (int) $subject->getCustomerId();
        if ($customerId === 0) {
            return $result;
        }

        $collection = $this->items->create()
            ->addCustomerIdFilter($customerId)
            ->addStoreFilter($subject->getQuote()->getStore()->getWebsite()->getStoreIds())
            ->setVisibilityFilter()
            ->load();
        $transferred = $subject->getCreateOrderModel()->getSession()->getTransferredItems() ?? [];
        foreach ($transferred[$subject->getDataId()] ?? [] as $itemId) {
            $collection->removeItemByKey($itemId);
        }

        return $collection;
    }
}
