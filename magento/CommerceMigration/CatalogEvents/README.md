# Sale events on categories

Module `CommerceMigration_CatalogEvents`, folder `magento/CommerceMigration/CatalogEvents/`. Design page: `docs/areas/30-events-registry-wrapping.md`.

Time limited sales: products of an event category can be bought only while it is open.

**Look here for business logic about:** when a category is open for sale; what the shopper sees before and after a sale.

## Where to change things

| To change | Go to |
|---|---|
| Which event applies | Service/EventResolver.php |
| Open / closed timing | Service/EventClock.php |

## Rules to keep

- Order lines keep the event they were bought in.

## Facts from the code

- Tables: `magento_catalogevent_event`, `magento_catalogevent_event_image`, `quote_item`, `sales_order_item`
- Settings groups: `catalog/magento_catalogevent`
- Admin address: `eventsadmin/`
- Cron `commerce_catalog_event_status`: `Cron\RefreshStatus`
- Tests: 2 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/CacheCleaner.php`
Pages that show a sale or its buy buttons must be built again when a sale changes.
- `clean(): void`

### `Service/EventClock.php`
The status follows from the dates, so it is right even before the cron has stored it.
- `status(string $start, string $end): int`

### `Service/EventImage.php`
Event pictures, kept where Commerce keeps them.
- `upload(string $fileId, int $eventId, int $storeId): void`
- `remove(int $eventId, int $storeId): void`
- `url(string $image): string`

### `Service/EventResolver.php`
Which event rules a category or a product. An event covers its category and everything below it.
- `forPath(string $path): ?Event`
- `forCategories(array $categoryIds): ?Event`

### `Service/EventSaver.php`
What the admin may do with a sale event. Times are typed in the store's time zone.
- `save(int $eventId, int $categoryId, string $start, string $end, int $display, int $sortOrder): int`
- `delete(int $eventId): void`

## What it hooks into

- event `catalog_product_is_salable_after` → `Observer\Salable` (frontend)
- event `sales_quote_product_add_after` → `Observer\MarkCartItem` (frontend)
- event `sales_quote_item_qty_set_after` → `Observer\CheckCartItem` (frontend)
