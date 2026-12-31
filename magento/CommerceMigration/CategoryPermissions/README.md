# Category permissions

Module `CommerceMigration_CategoryPermissions`, folder `magento/CommerceMigration/CategoryPermissions/`. Design page: `docs/areas/19-category-permissions.md`.

Controls who may browse, see prices and add to cart, per category, website and customer group.

**Look here for business logic about:** which customer group may see a category or its prices; what a guest may buy.

## Where to change things

| To change | Go to |
|---|---|
| How rows combine and inherit | Service/PermissionResolver.php |
| The answer for one visitor | Service/AccessService.php |

## Rules to keep

- A new place that shows products (API, block, search) must ask AccessService.

## Facts from the code

- Tables: `magento_catalogpermissions`
- Settings groups: `catalog/magento_catalogpermissions`
- Admin address: `categorypermissions/`
- Tests: 3 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AccessService.php`
Answers what the visitor may see and buy.
- `isActive(): bool`
- `category(int $categoryId): Access`
- `hiddenCategoryIds(): array`
- `canView(int $productId): bool`
- `canSeePrice(int $productId): bool`
- `isBuyable(int $productId): bool`
- `canBuy(int $productId, int $groupId, int $storeId): bool`
- `canFilterByPrice(): bool`
- `filter(Collection $collection, bool $mustBeBuyable=…): void`
- `hiddenProductIds(): array`

### `Service/CategoryRows.php`
Saves the permission rows sent with a category.
- `save(int $categoryId, array $sent): void`

### `Service/GroupResolver.php`
The customer group of the visitor, on pages and in the web API.
- `get(): int`
- `isStaff(): bool`

### `Service/PermissionResolver.php`
Commerce's rules for combining permission rows.
- `index(array $paths, array $rows): array`
- `category(?array $entry, Access $default): Access`
- `product(array $entries, Access $default): Access`

## What it hooks into

- `Magento\Catalog\Model\Category\DataProvider` → `Plugin\CategoryFormData` (adminhtml)
- `Magento\Catalog\Model\ResourceModel\Product\Collection` → `Plugin\FilterProducts` (frontend)
- `Magento\Quote\Model\Quote` → `Plugin\GuardCart` (frontend)
- `Magento\Catalog\Controller\Category\View` → `Plugin\GuardCategoryPage` (frontend)
- `Magento\Catalog\Model\ResourceModel\Category\Collection` → `Plugin\FilterCategories` (frontend)
- `Magento\Framework\Pricing\Render\PriceBox` → `Plugin\HidePrice` (frontend)
- `Magento\Catalog\Block\Product\View` → `Plugin\HidePriceData` (frontend)
- `Magento\ConfigurableProduct\Block\Product\View\Type\Configurable` → `Plugin\HidePriceData` (frontend)
- `Magento\Catalog\Model\Layer\FilterList` → `Plugin\PriceFilter` (frontend)
- `Magento\Theme\Block\Html\Topmenu` → `Plugin\CacheByGroup` (frontend)
- `Magento\Framework\Pricing\Render\PriceBox` → `Plugin\CachePriceByGroup` (frontend)
- `Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper` → `Plugin\FilterSearch` (frontend)
- `Smile\ElasticsuiteCore\Search\Adapter\Elasticsuite\Request\Mapper` → `Plugin\FilterSearch` (frontend)
- `Magento\Catalog\Model\ResourceModel\Product\Collection` → `Plugin\FilterProducts` (graphql)
- `Magento\Quote\Model\Quote` → `Plugin\GuardCart` (graphql)
- `Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper` → `Plugin\FilterSearch` (graphql)
- `Smile\ElasticsuiteCore\Search\Adapter\Elasticsuite\Request\Mapper` → `Plugin\FilterSearch` (graphql)
- `Magento\Catalog\Model\ResourceModel\Product\Collection` → `Plugin\FilterProducts` (webapi_rest)
- `Magento\Quote\Model\Quote` → `Plugin\GuardCart` (webapi_rest)
- `Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper` → `Plugin\FilterSearch` (webapi_rest)
- `Smile\ElasticsuiteCore\Search\Adapter\Elasticsuite\Request\Mapper` → `Plugin\FilterSearch` (webapi_rest)
- event `catalog_category_save_after` → `Observer\SaveCategoryRows` (adminhtml)
- event `sales_model_service_quote_submit_before` → `Observer\GuardOrder`
- event `sales_model_service_quote_submit_before` → `Observer\GuardOrder` (frontend)
- event `catalog_controller_product_init_after` → `Observer\GuardProductPage` (frontend)
- event `review_controller_product_init_after` → `Observer\GuardProductPage` (frontend)
- event `checkout_cart_save_before` → `Observer\CleanCart` (frontend)
- event `controller_action_predispatch_catalogsearch` → `Observer\GuardSearch` (frontend)
- event `layout_load_before` → `Observer\HideSearch` (frontend)
- event `catalog_product_is_salable_after` → `Observer\NotSalable` (frontend)
- event `sales_model_service_quote_submit_before` → `Observer\GuardOrder` (graphql)
- event `catalog_product_is_salable_after` → `Observer\NotSalable` (graphql)
- event `sales_model_service_quote_submit_before` → `Observer\GuardOrder` (webapi_rest)
- event `catalog_product_is_salable_after` → `Observer\NotSalable` (webapi_rest)
