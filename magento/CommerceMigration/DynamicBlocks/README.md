# Dynamic blocks

Module `CommerceMigration_DynamicBlocks`, folder `magento/CommerceMigration/DynamicBlocks/`. Design page: `docs/areas/26-dynamic-blocks.md`.

Content blocks shown by segment or price rule, used by widgets.

**Look here for business logic about:** which banner or block a visitor sees.

## Where to change things

| To change | Go to |
|---|---|
| Which blocks show | Service/BlockSelector.php |
| Saving from admin | Service/BannerSaver.php |

## Rules to keep

- Widget class names stored in content must keep working.

## Facts from the code

- Needs: CommerceMigration_CustomerSegments
- Tables: `magento_banner`, `magento_banner_content`, `magento_banner_customersegment`, `magento_banner_catalogrule`, `magento_banner_salesrule`
- Admin address: `dynamicblocks/`
- Storefront address: `dynamicblocks/`
- GraphQL: `etc/schema.graphqls`
- Tests: 2 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/BannerSaver.php`
Checks and stores what the admin form sends.
- `save(array $data): int`

### `Service/BlockSelector.php`
Decides which blocks a place in a page shows. Rotation is left to the browser.
- `select(Selection $selection, Visitor $visitor): array`
- `blocks(array $ids, Selection $selection, array $segmentIds): array`

### `Service/ProductRules.php`
The catalog price rules that price a product today.
- `get(int $productId, int $storeId, Visitor $visitor): array`

### `Service/VisitorReader.php`
Reads the visitor of the current request from the session.
- `read(): Visitor`

## What it hooks into

- `Magento\SalesRule\Model\Rule\DataProvider` → `Plugin\ShowCartRuleBanners` (adminhtml)
- `Magento\CatalogRule\Model\Rule\DataProvider` → `Plugin\ShowCatalogRuleBanners` (adminhtml)
- `Magento\Framework\View\FileSystem` → `Plugin\FindWidgetTemplate` (adminhtml)
- event `salesrule_rule_save_after` → `Observer\SaveRuleBanners` (adminhtml)
- event `catalogrule_rule_save_after` → `Observer\SaveRuleBanners` (adminhtml)
