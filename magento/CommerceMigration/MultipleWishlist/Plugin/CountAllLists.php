<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Plugin;

use CommerceMigration\MultipleWishlist\Model\Config;
use Magento\Customer\Model\Session;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Wishlist\Helper\Data;
use Magento\Wishlist\Model\ResourceModel\Item\Collection;
use Magento\Wishlist\Model\ResourceModel\Item\CollectionFactory;

/**
 * The header and sidebar count the items of every list on this website, not of the default one only.
 */
class CountAllLists
{
    private Config $config;

    private Session $customerSession;

    private StoreManagerInterface $storeManager;

    private CollectionFactory $items;

    private ?Collection $allLists = null;

    public function __construct(
        Config $config,
        Session $customerSession,
        StoreManagerInterface $storeManager,
        CollectionFactory $items
    ) {
        $this->config = $config;
        $this->customerSession = $customerSession;
        $this->storeManager = $storeManager;
        $this->items = $items;
    }

    /**
     * The helper keeps one collection and reuses it, so this does the same.
     *
     * @param Data $subject
     * @param Collection $result The default list's items.
     * @return Collection
     */
    public function afterGetWishlistItemCollection(Data $subject, $result)
    {
        if (!$this->config->isEnabled()) {
            return $result;
        }

        $customerId = (int) $this->customerSession->getCustomerId();
        if ($customerId === 0) {
            return $result;
        }

        if ($this->allLists === null) {
            $this->allLists = $this->items->create()
                ->addCustomerIdFilter($customerId)
                ->addStoreFilter($this->storeManager->getWebsite()->getStoreIds())
                ->setVisibilityFilter();
        }

        return $this->allLists;
    }
}
