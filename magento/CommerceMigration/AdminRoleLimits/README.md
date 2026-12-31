# Admin roles limited to websites or stores

Module `CommerceMigration_AdminRoleLimits`, folder `magento/CommerceMigration/AdminRoleLimits/`. Design page: `docs/areas/23-admin-role-limits.md`.

Keeps limited admin roles inside their websites and store views.

**Look here for business logic about:** which admin may see or change which website; which admin pages a limited role may open.

## Where to change things

| To change | Go to |
|---|---|
| Allow another admin page | Service/AccessRule.php (anything not listed is refused) |
| Product or category limits | Service/ProductGuard.php, Service/CategoryGuard.php |

## Rules to keep

- Refusing is the default. Never open a page without a scope check.

## Facts from the code

- Tables: `authorization_role`
- Admin address: `rolelimits/`
- Tests: 2 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AccessRule.php`
Which admin pages a limited admin may open. Anything not listed here is refused.
- `isOpen(string $action, string $listing=…): bool`
- `recordParam(string $action): string`
- `isProduct(string $action): bool`
- `isCategory(string $action): bool`
- `isReport(string $action): bool`

### `Service/CatalogScope.php`
Which products and categories a limited admin reaches, and which they own alone.
- `seesProduct(Scope $scope, int $productId): bool`
- `ownsProduct(Scope $scope, int $productId): bool`
- `seesCategory(Scope $scope, int $categoryId): bool`
- `ownsCategory(Scope $scope, int $categoryId): bool`
- `roots(Scope $scope): array`

### `Service/CategoryGuard.php`
Keeps a limited admin's category changes inside their stores.
- `beforeSave(Scope $scope, Category $category): void`
- `beforeRemove(Scope $scope, int $categoryId): void`

### `Service/CurrentScope.php`
The limit of the admin who is signed in.
- `get(): Scope`

### `Service/Guard.php`
Decides whether one request of a limited admin goes through.
- `allows(Scope $scope, string $action, array $params=…): bool`

### `Service/ProductGuard.php`
Keeps a limited admin's product changes inside their websites.
- `beforeSave(Scope $scope, Product $product): void`
- `beforeDelete(Scope $scope, int $productId): void`

### `Service/ScopeService.php`
Reads an admin user's limit and turns it into websites and store views.
- `forUser(int $userId): Scope`

## What it hooks into

- `Magento\Framework\App\ActionInterface` → `Plugin\GuardActions` (adminhtml)
- `Magento\Framework\View\Element\UiComponent\DataProvider\CollectionFactory` → `Plugin\FilterGrids` (adminhtml)
- `Magento\Catalog\Ui\DataProvider\Product\ProductDataProvider` → `Plugin\FilterProductGrid` (adminhtml)
- `Magento\Framework\Authorization` → `Plugin\GuardApi` (webapi_rest)
- `Magento\Framework\Authorization` → `Plugin\GuardApi` (webapi_soap)
- event `catalog_product_save_before` → `Observer\SaveProduct` (adminhtml)
- event `catalog_product_delete_before` → `Observer\DeleteProduct` (adminhtml)
- event `catalog_category_save_before` → `Observer\SaveCategory` (adminhtml)
- event `catalog_category_delete_before` → `Observer\DeleteCategory` (adminhtml)
- event `catalog_category_move_before` → `Observer\MoveCategory` (adminhtml)
