# Requisition lists and quick order

Module `CommerceMigration_RequisitionList`, folder `magento/CommerceMigration/RequisitionList/`. Design page: `docs/areas/18-requisition-lists-and-quick-order.md`.

Saved shopping lists and ordering by SKU.

**Look here for business logic about:** reorder lists and ordering by SKU.

## Where to change things

| To change | Go to |
|---|---|
| Lists | Service/ListService.php |
| Add by SKU | Service/SkuService.php |
| Which products may be bought | Service/ProductService.php |

## Rules to keep

- Every method takes the customer and touches only their lists.

## Facts from the code

- Tables: `requisition_list`, `requisition_list_item`
- Settings groups: `btob/website_configuration`, `requisitionlist/general`
- Storefront address: `requisition_list/`
- Storefront address: `quickorder/`
- Storefront address: `customer_order/`
- REST: 3 routes in `etc/webapi.xml`
- GraphQL: `etc/schema.graphqls`
- Tests: 3 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AddService.php`
Puts a product chosen on the product page, or a cart line, into a list.
- `add(int $customerId, int $listId, Product $product, array $request=…): void`
- `completed(Product $candidate, array $request): array`

### `Service/CartService.php`
Puts lines into the shopping cart. One line that cannot be added does not stop the others.
- `add(array $lines=…): array`

### `Service/ListService.php`
Keeps a customer's lists. Every method takes the customer, and touches only that customer's lists.
- `save(int $customerId, int $listId, string $name, string $description): int`
- `get(int $customerId, int $listId): array`
- `delete(int $customerId, int $listId): void`
- `addItem(int $customerId, int $listId, int $productId, Line $line): void`
- `updateItems(int $customerId, int $listId, array $quantities=…): void`
- `removeItem(int $customerId, int $listId, int $itemId): void`
- `lines(int $customerId, int $listId): array`
- `replaceItem(int $customerId, int $listId, int $itemId, int $productId, Line $line): void`
- `line(int $customerId, int $listId, int $itemId): Line`

### `Service/ProductService.php`
Finds the products a customer of this website may buy, and checks the choices made on them.
- `get(string $sku): Product`
- `prepare(Product $product, array $request=…): array`

### `Service/SkuService.php`
Puts a product on a list by its SKU.
- `add(int $customerId, int $listId, string $sku, float $qty): void`

### `Service/TransferService.php`
Fills a list from another list or from an order of the same customer.
- `transfer(int $customerId, int $fromId, int $toId, array $itemIds, bool $move): int`
- `addOrder(int $customerId, int $orderId, int $listId): int`
