# Gift registry

Module `CommerceMigration_GiftRegistry`, folder `magento/CommerceMigration/GiftRegistry/`. Design page: `docs/areas/30-events-registry-wrapping.md`.

Customers keep registries that others buy from.

**Look here for business logic about:** registry types and who may buy from a registry.

## Where to change things

| To change | Go to |
|---|---|
| Owner actions | Service/RegistryService.php |
| Buying | Service/GiftCart.php, Service/Purchases.php |

## Rules to keep

- A buyer must never see the registry owner's address: Service/RegistryAddress.php.

## Facts from the code

- Tables: `magento_giftregistry_type`, `magento_giftregistry_type_info`, `magento_giftregistry_label`, `magento_giftregistry_entity`, `magento_giftregistry_data`, `magento_giftregistry_item`, `magento_giftregistry_item_option`, `magento_giftregistry_person`, `quote_item`, `quote_address`, `sales_order_item`, `sales_order_address`
- Settings groups: `magento_giftregistry/general`, `magento_giftregistry/owner_email`, `magento_giftregistry/sharing_email`, `magento_giftregistry/update_email`
- Admin address: `registryadmin/`
- Storefront address: `giftregistry/`
- Tests: 3 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/GiftCart.php`
A visitor buying from a registry. Each cart line remembers the wish it is for.
- `add(Quote $quote, Registry $registry, array $quantities): array`

### `Service/ItemService.php`
The products of a registry the caller has already proved to be the customer's.
- `all(Registry $registry): array`
- `product(Item $item): ?Product`
- `add(Registry $registry, int $productId, float $qty, array $request=…): void`
- `addSku(Registry $registry, string $sku, float $qty): void`
- `update(Registry $registry, array $rows): void`

### `Service/Mailer.php`
The three registry emails: created, invitation and bought.
- `link(Registry $registry): string`
- `created(Registry $registry): void`
- `share(Registry $registry, array $recipients, string $senderName, string $message): int`
- `bought(Registry $registry, string $bought): void`

### `Service/Purchases.php`
Counts what an order bought from registries and tells their owners.
- `record(Order $order): void`

### `Service/Regions.php`
Turns the typed state or province into the shop's region, which shipping needs.
- `apply(array $address): array`

### `Service/RegistryAddress.php`
Lets a buyer send a gift to the registry's address without seeing it. Checkout gets a stand-in with only what shipping rates need; the real address is filled in on the server when it is saved.
- `standIns(Quote $quote): array`
- `resolve(Address $address): void`
- `assertOwnBilling(Quote $quote): void`

### `Service/RegistryBuilder.php`
Fills a registry from the submitted form and says what is missing.
- `fill(Registry $registry, Type $type, array $form): Registry`

### `Service/RegistryService.php`
A customer's own registries: only the owner may change one.
- `listedTypes(): array`
- `types(): array`
- `ofCustomer(int $customerId): array`
- `own(int $customerId, int $registryId): Registry`
- `save(int $customerId, int $registryId, array $form): int`
- `delete(int $customerId, int $registryId): void`

## What it hooks into

- event `sales_order_place_after` → `Observer\RecordPurchases`
- event `catalog_product_delete_after` → `Observer\ForgetProduct`
- event `sales_quote_address_save_before` → `Observer\ResolveAddress`
- event `sales_model_service_quote_submit_before` → `Observer\CopyToOrder`
- event `customer_address_format` → `Observer\HideAddress`
