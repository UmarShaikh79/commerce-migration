# Shared catalogs (B2B)

Module `CommerceMigration_SharedCatalog`, folder `magento/CommerceMigration/SharedCatalog/`. Design page: `docs/areas/20-shared-catalogs.md`.

Which products, categories and prices each company sees. Needs Company and CategoryPermissions.

**Look here for business logic about:** which company sees which products and prices.

## Where to change things

| To change | Go to |
|---|---|
| Catalogs | Service/CatalogService.php |
| Products and prices | Service/ProductService.php, Service/PriceService.php |
| Visibility | Service/AccessService.php |

## Rules to keep

- A catalog is a customer group. Companies join it by being in that group.

## Facts from the code

- Needs: CommerceMigration_Company, CommerceMigration_CategoryPermissions
- Tables: `shared_catalog`, `shared_catalog_product_item`, `sharedcatalog_category_permissions`
- Settings groups: `btob/website_configuration`
- Admin address: `sharedcatalogs/`
- REST: 14 routes in `etc/webapi.xml`
- Tests: 5 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AccessService.php`
What the signed-in customer, or a guest, may see and buy.
- `canView(int $productId): bool`
- `canBuy(int $productId, int $groupId, int $storeId): bool`
- `filter(Collection $collection): void`
- `searchableIds(): ?array`
- `countInCategory(int $categoryId): ?int`

### `Service/CatalogFinder.php`
Reads catalogs and says which customer groups each one serves.
- `get(int $catalogId): array`
- `groups(array $catalog): array`
- `limitedGroups(): array`

### `Service/CatalogService.php`
Creating, changing, copying and removing shared catalogs.
- `save(SharedCatalogInterface $data): int`
- `delete(int $catalogId): void`
- `duplicate(int $sourceId, SharedCatalogInterface $data): int`

### `Service/CategoryService.php`
Which categories a catalog opens.
- `assigned(int $catalogId): array`
- `assign(int $catalogId, array $categoryIds): void`
- `unassign(int $catalogId, array $categoryIds): void`
- `replace(int $catalogId, array $categoryIds): void`

### `Service/CompanyAssignService.php`
Which companies buy from a catalog. A company is in a catalog by being in its customer group.
- `assigned(int $catalogId): array`
- `assign(int $catalogId, array $companyIds): void`
- `unassign(int $catalogId, array $companyIds): void`
- `move(array $companyIds, int $groupId): void`

### `Service/CustomerGroupService.php`
The customer group behind a catalog. It carries the catalog's name and tax class.
- `create(string $name, int $taxClassId): int`
- `update(int $groupId, string $name, ?int $taxClassId): void`
- `code(int $groupId): string`
- `taxClassOf(int $groupId): int`
- `makeDefault(int $groupId): void`
- `assertCustomerTaxClass(int $taxClassId): void`

### `Service/FeatureService.php`
What follows from switching shared catalogs on or off.
- `apply(): void`

### `Service/GroupResolver.php`
The customer group of the visitor, on pages and in the web API.
- `get(): int`
- `isStaff(): bool`

### `Service/PermissionSync.php`
Keeps the category permissions in step with what each catalog group may open.
- `state(array $categoryIds, array $groupIds, int $permission): void`
- `publish(array $categoryIds, array $groupIds): void`
- `withdraw(array $categoryIds, array $groupIds): void`

### `Service/PriceService.php`
A catalog's own prices, kept as tier prices of its customer group.
- `import(int $catalogId, string $text): int`
- `remove(array $groupIds, array $skus, bool $singleUnitOnly=…): void`
- `copy(int $fromGroup, array $toGroups, array $skus): void`

### `Service/ProductService.php`
Which products a catalog holds.
- `skus(int $catalogId): array`
- `assign(int $catalogId, array $skus): void`
- `unassign(int $catalogId, array $skus): void`
- `replace(int $catalogId, array $skus): void`

## What it hooks into

- `Magento\Customer\Api\GroupRepositoryInterface` → `Plugin\KeepGroup`
- `Magento\Catalog\Model\Product\Copier` → `Plugin\CopyAssignments`
- `CategoryPermissions\Service\CategoryRows` → `Plugin\FollowCategoryRows`
- `Magento\Catalog\Helper\Product` → `Plugin\GuardProductPage` (frontend)
- `Magento\Catalog\Model\ResourceModel\Product\Collection` → `Plugin\FilterProducts` (frontend)
- `Magento\Catalog\Model\ResourceModel\Category` → `Plugin\CountProducts` (frontend)
- `Magento\Quote\Model\Quote` → `Plugin\GuardCart` (frontend)
- `Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper` → `Plugin\FilterSearch` (frontend)
- `Smile\ElasticsuiteCore\Search\Adapter\Elasticsuite\Request\Mapper` → `Plugin\FilterSearch` (frontend)
- `Magento\Catalog\Helper\Product` → `Plugin\GuardProductPage` (graphql)
- `Magento\Catalog\Model\ResourceModel\Product\Collection` → `Plugin\FilterProducts` (graphql)
- `Magento\Catalog\Model\ResourceModel\Category` → `Plugin\CountProducts` (graphql)
- `Magento\Quote\Model\Quote` → `Plugin\GuardCart` (graphql)
- `Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper` → `Plugin\FilterSearch` (graphql)
- `Smile\ElasticsuiteCore\Search\Adapter\Elasticsuite\Request\Mapper` → `Plugin\FilterSearch` (graphql)
- `Magento\Catalog\Helper\Product` → `Plugin\GuardProductPage` (webapi_rest)
- `Magento\Catalog\Model\ResourceModel\Product\Collection` → `Plugin\FilterProducts` (webapi_rest)
- `Magento\Catalog\Model\ResourceModel\Category` → `Plugin\CountProducts` (webapi_rest)
- `Magento\Quote\Model\Quote` → `Plugin\GuardCart` (webapi_rest)
- `Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper` → `Plugin\FilterSearch` (webapi_rest)
- `Smile\ElasticsuiteCore\Search\Adapter\Elasticsuite\Request\Mapper` → `Plugin\FilterSearch` (webapi_rest)
- event `admin_system_config_changed_section_btob` → `Observer\ApplyConfig` (adminhtml)
- event `controller_action_catalog_product_save_entity_after` → `Observer\SaveProductCatalogs` (adminhtml)
- event `sales_model_service_quote_submit_before` → `Observer\GuardOrder`
- event `catalog_product_save_after` → `Observer\RenameItems`
- event `catalog_product_delete_commit_after` → `Observer\ForgetProduct`
- event `catalog_category_save_after` → `Observer\CloseNewCategory`
- event `catalog_category_delete_commit_after` → `Observer\ForgetCategory`
- event `sales_model_service_quote_submit_before` → `Observer\GuardOrder` (frontend)
- event `sales_model_service_quote_submit_before` → `Observer\GuardOrder` (graphql)
- event `sales_model_service_quote_submit_before` → `Observer\GuardOrder` (webapi_rest)
