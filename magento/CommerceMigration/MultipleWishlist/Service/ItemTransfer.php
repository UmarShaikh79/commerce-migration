<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Service;

use CommerceMigration\MultipleWishlist\Exception\WishlistException;
use CommerceMigration\MultipleWishlist\Model\ResourceModel\Lists;
use Magento\Wishlist\Model\ItemFactory;
use Magento\Wishlist\Model\WishlistFactory;

/**
 * Copies and moves items between lists, with a quantity.
 */
class ItemTransfer
{
    private Lists $lists;

    private WishlistFactory $wishlistFactory;

    private ItemFactory $itemFactory;

    public function __construct(Lists $lists, WishlistFactory $wishlistFactory, ItemFactory $itemFactory)
    {
        $this->lists = $lists;
        $this->wishlistFactory = $wishlistFactory;
        $this->itemFactory = $itemFactory;
    }

    /**
     * Copies an item of an own list or a public one to an own list.
     *
     * @param int $customerId
     * @param int $itemId
     * @param int $targetId
     * @param float $qty Zero for the item's quantity.
     * @return string Name of the product.
     * @throws WishlistException
     */
    public function copy(int $customerId, int $itemId, int $targetId, float $qty = 0): string
    {
        $from = $this->lists->ofItem($itemId);
        if ($from === []) {
            throw new WishlistException(__("We can't find the item."));
        }

        if ((int) $from['customer_id'] !== $customerId) {
            $this->assertPublic($from);
        }

        return $this->add($customerId, $itemId, (int) $from['wishlist_id'], $targetId, $qty);
    }

    /**
     * Moves an item, or a part of its quantity, to another own list.
     *
     * @param int $customerId
     * @param int $itemId
     * @param int $targetId
     * @param float $qty Zero for all of it.
     * @return string Name of the product.
     * @throws WishlistException
     */
    public function move(int $customerId, int $itemId, int $targetId, float $qty = 0): string
    {
        $from = $this->lists->ofItem($itemId);
        if ((int) ($from['customer_id'] ?? 0) !== $customerId) {
            throw new WishlistException(__("We can't find the item."));
        }

        $item = $this->itemFactory->create()->load($itemId);
        // No more than the item holds can be moved.
        $moved = min($qty > 0 ? $qty : (float) $item->getQty(), (float) $item->getQty());
        $name = $this->add($customerId, $itemId, (int) $from['wishlist_id'], $targetId, $moved);
        $left = (float) $item->getQty() - $moved;
        if ($left > 0) {
            $item->setQty($left)->save();

            return $name;
        }

        $item->delete();

        return $name;
    }

    private function add(int $customerId, int $itemId, int $sourceId, int $targetId, float $qty): string
    {
        if (!isset($this->lists->ofCustomer($customerId)[$targetId])) {
            throw new WishlistException(__('The wish list is not assigned to your account.'));
        }

        $item = $this->itemFactory->create()->loadWithOptions($itemId);
        $name = (string) $item->getProduct()->getName();
        if ($sourceId === $targetId) {
            throw new WishlistException(__('"%1" is already on that wish list.', $name));
        }

        $request = $item->getBuyRequest();
        $request->setQty($qty > 0 ? $qty : $item->getQty());
        $target = $this->wishlistFactory->create()->load($targetId);
        $added = $target->addNewItem($item->getProduct(), $request);
        if (is_string($added)) {
            throw new WishlistException(__($added));
        }

        $target->save();

        return $name;
    }

    /**
     * @param array<string, mixed> $list
     * @throws WishlistException
     */
    private function assertPublic(array $list): void
    {
        if ((int) $list['visibility'] !== 1) {
            throw new WishlistException(__("We can't find the item."));
        }
    }
}
