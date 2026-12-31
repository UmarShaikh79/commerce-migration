# Gift wrapping and printed cards

Module `CommerceMigration_GiftWrapping`, folder `magento/CommerceMigration/GiftWrapping/`. Design page: `docs/areas/30-events-registry-wrapping.md`.

Wrapping and card options with their prices, taxes and totals.

**Look here for business logic about:** what wrapping costs and where it is offered.

## Where to change things

| To change | Go to |
|---|---|
| What is offered | Service/ProductWrapping.php, Service/ChoiceSaver.php |
| Totals | Service/TotalLines.php, Service/DocumentWrapping.php |

## Facts from the code

- Tables: `magento_giftwrapping`, `magento_giftwrapping_store_attributes`, `magento_giftwrapping_website`, `quote`, `quote_address`, `sales_order`, `quote_item`, `sales_order_item`, `sales_invoice`, `sales_creditmemo`
- Settings groups: `sales/gift_options`, `tax/cart_display`, `tax/classes`, `tax/sales_display`
- Admin address: `wrappingadmin/`
- Storefront address: `giftwrapping/`
- Tests: 3 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/ChoiceSaver.php`
Puts the shopper's choice on the cart, taking only what the shop offers.
- `offered(Quote $quote): array`
- `lines(Quote $quote): array`
- `save(Quote $quote, Choice $choice): void`

### `Service/DocumentWrapping.php`
Wrapping on invoices and credit memos: that of the order and the card go once, that of a line goes with each of its units. (Commerce bills the units of a line's first invoice only and loses the rest.)
- `apply(AbstractModel $document, Order $order, array $stage, bool $tax): array`

### `Service/Media.php`
Wrapping pictures, kept where Commerce keeps them.
- `upload(string $fileId): string`
- `url(string $image): string`

### `Service/ProductWrapping.php`
What a product says about its own wrapping.
- `isAllowed(Product $product): bool`
- `price(Product $product): ?float`

### `Service/TotalLines.php`
The total rows of wrapping and card, with or without tax as the settings say.
- `cart(DataObject $source, int $storeId): array`
- `rows(DataObject $source, string $place, int $storeId): array`

### `Service/WrappingEditor.php`
What the admin may do with a wrapping design.
- `save(Wrapping $wrapping, array $names, array $websiteIds): int`
- `delete(int $wrappingId): void`

## What it hooks into

- event `sales_convert_order_item_to_quote_item` → `Observer\CopyToCartItem`
- event `payment_cart_collect_items_and_amounts` → `Observer\AddPaymentLine`
- event `sales_model_service_quote_submit_before` → `Observer\CopyToOrder`
