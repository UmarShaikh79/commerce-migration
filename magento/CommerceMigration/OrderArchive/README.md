# Order archive

Module `CommerceMigration_OrderArchive`, folder `magento/CommerceMigration/OrderArchive/`. Design page: `docs/areas/32-action-log-order-archive.md`.

Moves old finished orders out of the order lists and back.

**Look here for business logic about:** which orders are archived and when.

## Where to change things

| To change | Go to |
|---|---|
| Archive rule | Service/ArchiveService.php (age and statuses are settings) |
| "Move to archive" on the order list | Controller/Adminhtml/Manage/MassAdd.php |

## Rules to keep

- Orders are moved between grids, never deleted.

## Facts from the code

- Tables: `magento_sales_order_grid_archive`, `magento_sales_invoice_grid_archive`, `magento_sales_shipment_grid_archive`, `magento_sales_creditmemo_grid_archive`
- Admin address: `archiveadmin/`
- Cron `commerce_order_archive`: `Cron\Run`
- Tests: 1 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/ArchiveService.php`
Archives old finished orders, using the settings Commerce uses.
- `run(): int`
- `archiveChosen(array $orderIds): int`
- `restore(int $orderId): bool`

## What it hooks into

- event `sales_order_process_relation` → `Observer\RestoreOnChange`
