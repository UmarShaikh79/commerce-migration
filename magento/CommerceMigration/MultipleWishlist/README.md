# Multiple wish lists

Module `CommerceMigration_MultipleWishlist`, folder `magento/CommerceMigration/MultipleWishlist/`. Design page: `docs/areas/35-multiple-wishlists.md`.

Several named wish lists per customer, public lists, search, move and copy.

**Look here for business logic about:** how many wish lists a customer may have, public or private.

## Where to change things

| To change | Go to |
|---|---|
| Create, rename, delete | Service/ListService.php |
| Move and copy | Service/ItemTransfer.php |
| Public search | Service/SearchService.php |

## Rules to keep

- The limit and on/off switch are store settings, not code.

## Facts from the code

- Tables: `wishlist`
- Settings groups: `wishlist/general`
- Admin address: `multiplewishlist/`
- Storefront address: `wishlists/`
- Tests: 5 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/ItemTransfer.php`
Copies and moves items between lists, with a quantity.
- `copy(int $customerId, int $itemId, int $targetId, float $qty=…): string`
- `move(int $customerId, int $itemId, int $targetId, float $qty=…): string`

### `Service/ListService.php`
Creates, renames and deletes a customer's wish lists.
- `create(int $customerId, string $name, bool $public): int`
- `update(int $customerId, int $wishlistId, string $name, bool $public): void`
- `delete(int $customerId, int $wishlistId): void`

### `Service/SearchService.php`
Finds the public lists of this website by their owner.
- `search(array $params): array`
- `publicList(int $wishlistId): array`

## What it hooks into

- `Magento\Sales\Block\Adminhtml\Order\Create\Sidebar\Wishlist` → `Plugin\OrderSidebarAllLists` (adminhtml)
- `Magento\Wishlist\Model\Rss\Wishlist` → `Plugin\FeedTitle`
- `Magento\Wishlist\Helper\Data` → `Plugin\CountAllLists` (frontend)
- `Magento\Wishlist\Controller\Index\Add` → `Plugin\AddToNewList` (frontend)
- `Magento\Wishlist\Controller\Index\Fromcart` → `Plugin\AddToNewList` (frontend)
