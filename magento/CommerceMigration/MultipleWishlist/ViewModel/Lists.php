<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\ViewModel;

use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Model\ResourceModel\Lists as ListsResource;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Wishlist\Model\WishlistFactory;

/**
 * What the account page shows about the customer's lists.
 */
class Lists implements ArgumentInterface
{
    private Config $config;

    private ListsResource $lists;

    private Session $customerSession;

    private RequestInterface $request;

    private WishlistFactory $wishlistFactory;

    public function __construct(
        Config $config,
        ListsResource $lists,
        Session $customerSession,
        RequestInterface $request,
        WishlistFactory $wishlistFactory
    ) {
        $this->config = $config;
        $this->lists = $lists;
        $this->customerSession = $customerSession;
        $this->request = $request;
        $this->wishlistFactory = $wishlistFactory;
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    /**
     * @return array<int, array<string, mixed>> The customer's lists, the default one first.
     */
    public function all(): array
    {
        return $this->lists->ofCustomer((int) $this->customerSession->getCustomerId());
    }

    /**
     * The list on the page: the one asked for when it is the customer's, else the default one.
     */
    public function currentId(): int
    {
        $lists = $this->all();
        $asked = (int) $this->request->getParam('wishlist_id');
        if (isset($lists[$asked])) {
            return $asked;
        }

        return (int) array_key_first($lists);
    }

    public function mayCreate(): bool
    {
        return count($this->all()) < $this->config->limit();
    }

    /**
     * @return \Magento\Wishlist\Model\Item[] Items of the list on the page.
     */
    public function items(): array
    {
        $id = $this->currentId();
        if ($id === 0) {
            return [];
        }

        return $this->wishlistFactory->create()->load($id)->getItemCollection()->getItems();
    }
}
