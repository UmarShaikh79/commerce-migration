# Related product rules

Module `CommerceMigration_TargetRules`, folder `magento/CommerceMigration/TargetRules/`. Design page: `docs/areas/25-related-product-rules.md`.

Related, up-sell and cross-sell products chosen by rules.

**Look here for business logic about:** which products are recommended next to others.

## Where to change things

| To change | Go to |
|---|---|
| A new condition type (a change to the tool, so it must suit every store) | a class under Model/Condition/ or Model/Action/, listed in Model/ConditionTypes.php |
| Choosing products | Service/RuleProducts.php |
| Order shown | Service/Rotation.php |

## Rules to keep

- Stored type names must keep working.

## Facts from the code

- Needs: CommerceMigration_CustomerSegments
- Tables: `magento_targetrule`, `magento_targetrule_customersegment`, `magento_targetrule_product`
- Settings groups: `catalog/magento_targetrule`
- Admin address: `productrules/`
- Tests: 2 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/Rotation.php`
Orders rule products, given as id => priority where a lower number goes first.
- `reorder(array $priorities, int $mode, int $limit): array`

### `Service/RuleProducts.php`
The products the rules offer next to one product, for the current visitor.
- `find(int $productId, int $type, int $limit, array $excluded): array`

### `Service/RuleSaver.php`
Checks and stores a rule sent by the admin form.
- `save(int $id, array $data): int`
