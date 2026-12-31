<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Reads of the wish list table that Open Source, knowing one list per customer, does not offer.
 */
class Lists
{
    private ResourceConnection $resource;

    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * The lists of one customer, the default one first.
     *
     * @param int $customerId
     * @return array<int, array<string, mixed>> Keyed by list id.
     */
    public function ofCustomer(int $customerId): array
    {
        $select = $this->resource->getConnection()->select()
            ->from($this->resource->getTableName('wishlist'), ['wishlist_id', 'name', 'visibility', 'customer_id'])
            ->where('customer_id = ?', $customerId)
            ->order('wishlist_id ASC');
        $lists = [];
        foreach ($this->resource->getConnection()->fetchAll($select) as $row) {
            $lists[(int) $row['wishlist_id']] = $row;
        }

        return $lists;
    }

    /**
     * The list an item is on, with its owner and visibility.
     *
     * @param int $itemId
     * @return array<string, mixed> Empty when there is no such item.
     */
    public function ofItem(int $itemId): array
    {
        $select = $this->resource->getConnection()->select()
            ->from(['i' => $this->resource->getTableName('wishlist_item')], [])
            ->join(
                ['w' => $this->resource->getTableName('wishlist')],
                'w.wishlist_id = i.wishlist_id',
                ['wishlist_id', 'customer_id', 'visibility']
            )
            ->where('i.wishlist_item_id = ?', $itemId);

        return $this->resource->getConnection()->fetchRow($select) ?: [];
    }

    /**
     * Public lists of customers of one website whose names contain both parts.
     *
     * @param string $firstName
     * @param string $lastName
     * @param int $websiteId
     * @return array<int, array<string, mixed>>
     */
    public function publicByName(string $firstName, string $lastName, int $websiteId): array
    {
        $select = $this->publicLists($websiteId)
            ->where('c.firstname LIKE ?', '%' . addcslashes($firstName, '%_\\') . '%')
            ->where('c.lastname LIKE ?', '%' . addcslashes($lastName, '%_\\') . '%');

        return $this->resource->getConnection()->fetchAll($select);
    }

    /**
     * Public lists of the customer of one website with this email.
     *
     * @param string $email
     * @param int $websiteId
     * @return array<int, array<string, mixed>>
     */
    public function publicByEmail(string $email, int $websiteId): array
    {
        $select = $this->publicLists($websiteId)->where('c.email = ?', $email);

        return $this->resource->getConnection()->fetchAll($select);
    }

    /**
     * One public list of this website.
     *
     * @param int $wishlistId
     * @param int $websiteId
     * @return array<string, mixed> Empty when it is not public.
     */
    public function publicList(int $wishlistId, int $websiteId): array
    {
        $select = $this->publicLists($websiteId)->where('w.wishlist_id = ?', $wishlistId);

        return $this->resource->getConnection()->fetchRow($select) ?: [];
    }

    private function publicLists(int $websiteId): \Magento\Framework\DB\Select
    {
        return $this->resource->getConnection()->select()
            ->from(
                ['w' => $this->resource->getTableName('wishlist')],
                ['wishlist_id', 'name', 'sharing_code', 'updated_at']
            )
            ->join(
                ['c' => $this->resource->getTableName('customer_entity')],
                'c.entity_id = w.customer_id',
                ['firstname', 'lastname']
            )
            ->where('w.visibility = ?', 1)
            ->where('c.website_id = ?', $websiteId)
            ->order('w.wishlist_id ASC')
            ->limit(200);
    }
}
