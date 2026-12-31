# Purchase orders and approval rules (B2B)

Module `CommerceMigration_PurchaseOrder`, folder `magento/CommerceMigration/PurchaseOrder/`. Design page: `docs/areas/22-purchase-orders.md`.

Company orders can wait for approval according to rules.

**Look here for business logic about:** when an order needs approval and who approves; approval limits by amount, items or shipping.

## Where to change things

| To change | Go to |
|---|---|
| A store's own rule condition | plugin on `matches` of Service/ConditionMatcher.php |
| Who approves | Service/ApproverService.php |
| Approve or reject | Service/DecisionService.php |
| Placing the order | Service/PlacementService.php |

## Rules to keep

- Nothing is charged while a purchase order waits.

## Facts from the code

- Needs: CommerceMigration_Company
- Tables: `purchase_order`, `purchase_order_rule`, `purchase_order_rule_applies_to`, `purchase_order_rule_approver`, `purchase_order_applied_rule`, `purchase_order_applied_rule_approver`, `purchase_order_approved_by`, `purchase_order_comment`, `purchase_order_log`, `purchase_order_company_config`
- Settings groups: `btob/website_configuration`, `sales_email/purchase_order_notification`
- Admin address: `purchaseorderadmin/`
- Storefront address: `purchaseorders/`
- Storefront address: `purchaseorder/`
- REST: 3 routes in `etc/webapi.xml`
- Tests: 3 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AccessService.php`
Which purchase orders and rules a customer may see and act on.
- `may(int $customerId, string $resource): bool`
- `visible(int $entityId, int $customerId): array`
- `lists(int $customerId): array`
- `canDecide(array $order, int $customerId): bool`
- `isSuperApprover(array $order, Member $member): bool`
- `openApprovals(array $order, Member $member): array`

### `Service/ApproverService.php`
Who has to approve, and whether a member may give an approval.
- `required(array $approvers, Member $creator): array`
- `mayGive(array $approval, Member $member, array $order): bool`

### `Service/ConditionMatcher.php`
Whether a cart meets the conditions of an approval rule.
- `matches(array $condition, Cart $cart): bool`

### `Service/DecisionService.php`
Approve, reject, cancel and comment.
- `approve(int $entityId, int $customerId): void`
- `reject(int $entityId, int $customerId): void`
- `cancel(int $entityId, int $customerId): void`
- `canCancel(array $order, int $customerId): bool`
- `comment(int $entityId, int $customerId, string $comment): void`

### `Service/Mailer.php`
Notices about purchase orders, with the store's Commerce mail settings.
- `toBuyer(int $entityId, string $event): void`
- `toApprovers(int $entityId): void`

### `Service/PlacementService.php`
Turns an approved purchase order into a sales order.
- `approved(int $entityId, int $actorId): void`
- `place(int $entityId, int $actorId): int`
- `openCheckout(int $entityId, int $customerId): int`
- `placed(int $entityId, int $orderId, string $number, int $actorId): void`
- `isOffline(string $method): bool`

### `Service/PlacingState.php`
Remembers which cart is being placed from its approved purchase order.
- `set(int $quoteId): void`
- `isPlacing(int $quoteId): bool`

### `Service/ReorderService.php`
Puts the products of a purchase order into the cart again.
- `addToCart(array $order): array`

### `Service/RuleService.php`
Approval rules, changed by people whose role allows it.
- `mayView(int $customerId): bool`
- `mayManage(int $customerId): bool`
- `save(int $customerId, int $ruleId, RuleEdit $edit): int`
- `delete(int $customerId, int $ruleId): void`

### `Service/SubmitService.php`
Makes a purchase order when a company buyer places an order.
- `check(Quote $quote): void`

## What it hooks into

- `Company\Ui\DataProvider\CompanyFormDataProvider` → `Plugin\CompanyFormData` (adminhtml)
- event `adminhtml_company_save_after` → `Observer\SaveCompanySetting` (adminhtml)
- event `sales_model_service_quote_submit_before` → `Observer\HoldOrder` (frontend)
- event `sales_model_service_quote_submit_success` → `Observer\CloseOrder` (frontend)
- event `sales_model_service_quote_submit_before` → `Observer\HoldOrder` (graphql)
- event `sales_model_service_quote_submit_success` → `Observer\CloseOrder` (graphql)
- event `sales_model_service_quote_submit_before` → `Observer\HoldOrder` (webapi_rest)
- event `sales_model_service_quote_submit_success` → `Observer\CloseOrder` (webapi_rest)
