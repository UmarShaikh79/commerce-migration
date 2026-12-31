# Scheduled changes

Module `CommerceMigration_ScheduledContent`, folder `magento/CommerceMigration/ScheduledContent/`. Design page: `docs/areas/29-scheduled-changes.md`.

Changes to products, categories, pages, blocks and price rules that start and end on a date.

**Look here for business logic about:** timed price or content changes.

## Where to change things

| To change | Go to |
|---|---|
| A new kind of thing to schedule | implement Service/Target/TargetInterface.php and add it to the `targets` argument of Service/Targets.php in your di.xml |
| Running updates | Service/UpdateRunner.php |

## Rules to keep

- Two updates may not hold one field at the same time.

## Facts from the code

- Tables: `commerce_scheduled_update`, `commerce_scheduled_update_change`
- Admin address: `scheduleadmin/`
- Cron `commerce_scheduled_content`: `Cron\Apply`
- Tests: 4 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/Clock.php`
The admin works in the store's time zone; the database holds UTC.
- `zone(): string`
- `toUtc(string $local): ?string`
- `toLocal(?string $utc, string $format=…): string`

### `Service/OverlapCheck.php`
Two updates must not hold the same field at the same time, or the value put back at the end would be wrong.
- `assertFree(Update $update, Change $change): void`
- `overlaps(Update $a, Update $b): bool`

### `Service/Target/AttributeFields.php`
The attributes of products or categories that can be given a new value.
- `fields(string $entityType): array`
- `attribute(string $entityType, string $code): AbstractAttribute`

### `Service/Target/BlockTarget.php`
Scheduled changes to CMS blocks.
- `label(): string`
- `referenceHint(): string`
- `find(string $reference): int`
- `fields(): array`

### `Service/Target/CartRuleTarget.php`
Scheduled changes to cart price rules.
- `label(): string`
- `referenceHint(): string`
- `fields(): array`

### `Service/Target/CatalogRuleTarget.php`
Scheduled changes to catalog price rules.
- `label(): string`
- `referenceHint(): string`
- `fields(): array`
- `write(int $entityId, array $values, int $storeId): void`

### `Service/Target/CategoryTarget.php`
Scheduled changes to category attributes.
- `label(): string`
- `referenceHint(): string`
- `find(string $reference): int`
- `name(int $entityId): string`
- `fields(): array`
- `hasStoreValues(): bool`
- `read(int $entityId, array $fields, int $storeId): array`
- `write(int $entityId, array $values, int $storeId): void`

### `Service/Target/ModelTarget.php`
Things saved as one record: pages, blocks and price rules.
- `find(string $reference): int`
- `name(int $entityId): string`
- `hasStoreValues(): bool`
- `read(int $entityId, array $fields, int $storeId): array`
- `write(int $entityId, array $values, int $storeId): void`

### `Service/Target/PageTarget.php`
Scheduled changes to CMS pages.
- `label(): string`
- `referenceHint(): string`
- `find(string $reference): int`
- `fields(): array`

### `Service/Target/ProductTarget.php`
Scheduled changes to product attributes.
- `label(): string`
- `referenceHint(): string`
- `find(string $reference): int`
- `name(int $entityId): string`
- `fields(): array`
- `hasStoreValues(): bool`
- `read(int $entityId, array $fields, int $storeId): array`
- `write(int $entityId, array $values, int $storeId): void`

### `Service/Target/Reindex.php`
Brings indexes and cached pages in step with a value written to the database.
- `row(array $indexerIds, string $cacheTag, int $entityId): void`

### `Service/Target/TargetInterface.php`
One kind of thing that changes can be scheduled for.
- `label(): string`
- `referenceHint(): string`
- `find(string $reference): int`
- `name(int $entityId): string`
- `fields(): array`
- `hasStoreValues(): bool`
- `read(int $entityId, array $fields, int $storeId): array`
- `write(int $entityId, array $values, int $storeId): void`

### `Service/Targets.php`
The kinds of thing that can be scheduled, by code.
- `all(): array`
- `get(string $code): TargetInterface`

### `Service/UpdateEditor.php`
What the admin may do with an update.
- `save(int $updateId, string $name, string $description, string $start, ?string $end): int`
- `addChange(int $updateId, string $type, string $reference, int $storeId, string $field, string $value): void`
- `removeChange(int $updateId, int $changeId): void`
- `delete(int $updateId): void`

### `Service/UpdateRunner.php`
Starts and ends updates when their time comes.
- `run(): int`

### `Service/ValueCheck.php`
Refuses a value when it is entered, not when the update runs.
- `assertFits(Field $field, string $value, int $storeId): void`
