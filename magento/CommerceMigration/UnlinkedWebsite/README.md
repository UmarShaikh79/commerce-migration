# Websites with no stock

Module `CommerceMigration_UnlinkedWebsite`, folder `magento/CommerceMigration/UnlinkedWebsite/`. Design page: `docs/areas/02-database.md`.

A small fix: a website that is linked to no stock no longer breaks the storefront or the indexer.

## Where to change things

| To change | Go to |
|---|---|
| The fix | Plugin/ |

## Rules to keep

- Only added when a store has such a website.

## Facts from the code

- Tests: none

## What it hooks into

- `Magento\InventoryConfigurableProduct\Pricing\Price\Indexer\OptionsIndexer` → `Plugin\MarkOptionsIndexing`
- `Magento\InventorySalesApi\Api\StockResolverInterface` → `Plugin\DefaultStockWhileIndexing`
