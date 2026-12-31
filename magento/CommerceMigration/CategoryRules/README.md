# Categories filled by rules

Module `CommerceMigration_CategoryRules`, folder `magento/CommerceMigration/CategoryRules/`. Design page: `docs/areas/33-category-rules-and-jobs.md`.

Adds and removes category products by saved conditions, every night.

**Look here for business logic about:** which products belong in a category automatically.

## Where to change things

| To change | Go to |
|---|---|
| A store's own condition | plugin on `match` of Service/Matcher.php |
| Picking and ordering products by hand | Service/MerchandiserService.php |
| Sort orders | Model/Sorter.php |

## Rules to keep

- A rule that matches nothing changes nothing.

## Facts from the code

- Tables: `visual_merchandiser_rule`
- Admin address: `categoryrules/`
- Cron `commerce_category_rules`: `Cron\Apply`
- Tests: 2 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/ApplyService.php`
Puts the matching products into the category of each rule.
- `plan(array $rule): array`
- `run(): int`

### `Service/Matcher.php`
Which products meet a list of conditions.
- `match(array $conditions): array`

### `Service/MerchandiserService.php`
Picks the products of a category and puts them in order (Catalog > Merchandiser).
- `products(int $categoryId): array`
- `search(string $text): array`
- `add(int $categoryId, array $productIds, string $skus): int`
- `remove(int $categoryId, array $productIds): void`
- `move(int $categoryId, array $positions): void`
- `sort(int $categoryId, string $order): void`

### `Service/RuleService.php`
Saves and removes rules.
- `save(int $categoryId, string $text): void`
- `delete(int $ruleId): void`
