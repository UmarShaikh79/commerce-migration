<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Service;

use CommerceMigration\MultipleWishlist\Exception\WishlistException;
use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Model\ResourceModel\Lists;
use Magento\Wishlist\Model\Wishlist;
use Magento\Wishlist\Model\WishlistFactory;

/**
 * Creates, renames and deletes a customer's wish lists.
 */
class ListService
{
    private Lists $lists;

    private WishlistFactory $wishlistFactory;

    private Config $config;

    public function __construct(Lists $lists, WishlistFactory $wishlistFactory, Config $config)
    {
        $this->lists = $lists;
        $this->wishlistFactory = $wishlistFactory;
        $this->config = $config;
    }

    /**
     * Creates a list.
     *
     * @param int $customerId
     * @param string $name
     * @param bool $public
     * @return int Id of the new list.
     * @throws WishlistException
     */
    public function create(int $customerId, string $name, bool $public): int
    {
        $owned = $this->lists->ofCustomer($customerId);
        if (count($owned) >= $this->config->limit()) {
            throw new WishlistException(__('Only %1 wish list(s) can be created.', $this->config->limit()));
        }

        $name = $this->freeName($owned, $name, 0);
        $wishlist = $this->wishlistFactory->create();
        $wishlist->setCustomerId($customerId);
        $wishlist->generateSharingCode();
        $this->store($wishlist, $name, $public);

        return (int) $wishlist->getId();
    }

    /**
     * Renames a list and sets whether others may find it.
     *
     * @param int $customerId
     * @param int $wishlistId
     * @param string $name
     * @param bool $public
     * @return void
     * @throws WishlistException
     */
    public function update(int $customerId, int $wishlistId, string $name, bool $public): void
    {
        $owned = $this->owned($customerId, $wishlistId);
        $name = $this->freeName($owned, $name, $wishlistId);
        $this->store($this->wishlistFactory->create()->load($wishlistId), $name, $public);
    }

    /**
     * Deletes a list with its items. The default list, the first one, stays.
     *
     * @param int $customerId
     * @param int $wishlistId
     * @return void
     * @throws WishlistException
     */
    public function delete(int $customerId, int $wishlistId): void
    {
        $owned = $this->owned($customerId, $wishlistId);
        if (array_key_first($owned) === $wishlistId) {
            throw new WishlistException(__("The default wish list can't be deleted."));
        }

        $this->wishlistFactory->create()->load($wishlistId)->delete();
    }

    /**
     * The customer's lists, after making sure this one is among them.
     *
     * @return array<int, array<string, mixed>>
     * @throws WishlistException
     */
    private function owned(int $customerId, int $wishlistId): array
    {
        $owned = $this->lists->ofCustomer($customerId);
        if (!isset($owned[$wishlistId])) {
            throw new WishlistException(__('The wish list is not assigned to your account.'));
        }

        return $owned;
    }

    /**
     * @param array<int, array<string, mixed>> $owned
     * @throws WishlistException
     */
    private function freeName(array $owned, string $name, int $self): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new WishlistException(__('Provide the wish list name.'));
        }

        unset($owned[$self]);
        foreach ($owned as $list) {
            if (mb_strtolower((string) $list['name']) === mb_strtolower($name)) {
                throw new WishlistException(__('Wish list "%1" already exists.', $name));
            }
        }

        return $name;
    }

    private function store(Wishlist $wishlist, string $name, bool $public): void
    {
        $wishlist->setData('name', mb_substr($name, 0, 255));
        $wishlist->setData('visibility', (int) $public);
        $wishlist->save();
    }
}
