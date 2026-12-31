# Returns (RMA)

Module `CommerceMigration_Returns`, folder `magento/CommerceMigration/Returns/`. Design page: `docs/areas/27-returns.md`.

Customers and guests request returns; the store processes them.

**Look here for business logic about:** what may be returned and the return steps.

## Where to change things

| To change | Go to |
|---|---|
| What can be returned | Service/ReturnableItems.php |
| Opening a return | Service/RequestService.php |
| Processing | Service/HandlingService.php |

## Rules to keep

- Prove the order belongs to the visitor first: Service/Access.php.
- Uploads stay outside the web folder.

## Facts from the code

- Tables: `magento_rma`, `magento_rma_grid`, `magento_rma_item_entity`, `magento_rma_item_entity_datetime`, `magento_rma_item_entity_decimal`, `magento_rma_item_entity_int`, `magento_rma_item_entity_text`, `magento_rma_item_entity_varchar`, `magento_rma_item_eav_attribute`, `magento_rma_item_eav_attribute_website`, `magento_rma_item_form_attribute`, `magento_rma_shipping_label`, `magento_rma_status_history`, `sales_order_item`
- Settings groups: `carriers/dhl`, `carriers/fedex`, `carriers/ups`, `carriers/usps`, `sales/magento_rma`, `sales_email/magento_rma`, `sales_email/magento_rma_auth`, `sales_email/magento_rma_comment`, `sales_email/magento_rma_customer_comment`
- Admin address: `returnsadmin/`
- Storefront address: `returns/`
- Storefront address: `rma/`
- REST: 15 routes in `etc/webapi.xml`
- GraphQL: `etc/schema.graphqls`
- Tests: 6 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/Access.php`
Which order and which returns the visitor may see: a signed-in customer their own, a guest those of the order they proved to be theirs.
- `isGuest(): bool`
- `order(int $orderId): ?OrderInterface`
- `rma(int $returnId): ?Rma`
- `listed(): array`

### `Service/AttributeEditor.php`
Changes the fields of a return line from the admin form.
- `save(array $form): void`

### `Service/HandlingService.php`
What happens to a return after it was opened.
- `update(int $returnId, array $lines): Rma`
- `close(int $returnId): void`
- `comment(int $returnId, string $comment, bool $visible, bool $notify): void`
- `customerComment(Rma $rma, string $comment): void`
- `acceptsTracking(Rma $rma): bool`
- `addTrack(Rma $rma, string $carrier, string $number, bool $byAdmin): void`

### `Service/ItemValues.php`
Checks what was filled in for one line of a return.
- `fields(): array`
- `check(array $input, $line): array`
- `save(int $itemId, array $values): void`
- `shown(int $itemId): array`

### `Service/Mailer.php`
The four emails of a return, with Commerce's settings. A mail that fails never stops the change.
- `placed(Rma $rma): bool`
- `authorized(Rma $rma): bool`
- `storeComment(Rma $rma, string $comment): bool`
- `customerComment(Rma $rma, string $comment): bool`

### `Service/RequestService.php`
Opens a return for an order the caller has already proved to be theirs.
- `create(OrderInterface $order, array $lines, string $comment, string $customEmail=…, bool $byAdmin=…): Rma`

### `Service/ReturnAddress.php`
Where the goods are to be sent: the returns address of the settings, or the shop's origin.
- `lines(int $storeId): array`

### `Service/ReturnableItems.php`
What of an order can still be returned: shipped, less what is approved back, refunded or in a return that is not closed, of products that allow returns.
- `of(OrderInterface $order): array`

### `Service/Uploads.php`
Pictures and papers sent with a return, served to the admin only. New ones are kept under var/, outside the web root; files of a converted store are read from media, where Commerce kept them.
- `store(string $code, $line): string`
- `read(string $path): ?string`
