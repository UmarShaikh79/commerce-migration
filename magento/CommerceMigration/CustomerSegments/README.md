# Customer segments

Module `CommerceMigration_CustomerSegments`, folder `magento/CommerceMigration/CustomerSegments/`. Design page: `docs/areas/24-customer-segments.md`.

Groups customers by conditions; other modules show content and rules per segment.

**Look here for business logic about:** which customers belong to a segment.

## Where to change things

| To change | Go to |
|---|---|
| A new condition type (a change to the tool, so it must suit every store) | a class in Model/Condition/, listed in Model/ConditionTypes.php |
| Current visitor's segments | Service/VisitorSegments.php |
| Recalculation | Service/RefreshService.php |

## Rules to keep

- Stored type names are Commerce's. Do not rename them: existing segments point at them.

## Facts from the code

- Tables: `magento_customersegment_segment`, `magento_customersegment_website`, `magento_customersegment_customer`, `magento_customersegment_event`, `customer_eav_attribute`
- Admin address: `segments/`
- Cron `commerce_segments_recalculate`: `Cron\Recalculate`
- Tests: 5 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/ExportService.php`
The customers of a segment as a CSV file.
- `csv(int $segmentId): string`

### `Service/MembershipService.php`
Records who is in which segment, and tells the store who the current visitor is.
- `current(): array`
- `remember(int $websiteId, array $ids): void`
- `idsFor(int $customerId, int $websiteId): array`
- `onEvent(string $event, int $customerId): void`
- `onCustomerEvent(string $event, int $customerId): void`
- `refresh(array $segment, array $websiteIds): int`

### `Service/RefreshService.php`
Works out the members of segments again, for one segment or all of them.
- `refresh(int $segmentId): int`
- `refreshAll(): int`

### `Service/SegmentMatcher.php`
Answers whether one segment fits one customer or visitor.
- `fits(array $segment, Subject $subject): bool`
- `isOpen(array $segment): bool`

### `Service/VisitorSegments.php`
The segments of the person looking at the store, for the modules that show things by segment.
- `get(): array`

## What it hooks into

- `StoreCredit\Model\ResourceModel\Balance` → `Plugin\CreditChanged`
- `Magento\Framework\View\Layout` → `Plugin\KeepSegments` (frontend)
- event `customer_save_commit_after` → `Observer\SegmentEvent`
- event `customer_address_save_commit_after` → `Observer\SegmentEvent`
- event `customer_address_delete_commit_after` → `Observer\SegmentEvent`
- event `customer_balance_save_commit_after` → `Observer\SegmentEvent`
- event `sales_order_save_commit_after` → `Observer\SegmentEvent`
- event `newsletter_subscriber_save_commit_after` → `Observer\SegmentEvent`
- event `customer_login` → `Observer\SegmentEvent`
- event `salesrule_rule_condition_combine` → `Observer\AddRuleCondition`
- event `sales_quote_save_commit_after` → `Observer\SegmentEvent` (frontend)
- event `sales_quote_collect_totals_after` → `Observer\SegmentEvent` (frontend)
- event `catalog_controller_product_view` → `Observer\SegmentEvent` (frontend)
- event `checkout_cart_save_after` → `Observer\SegmentEvent` (frontend)
- event `wishlist_items_renewed` → `Observer\SegmentEvent` (frontend)
- event `visitor_init` → `Observer\SegmentEvent` (frontend)
- event `controller_action_predispatch` → `Observer\SetContext` (frontend)
