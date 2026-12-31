# Reward points

Module `CommerceMigration_RewardPoints`, folder `magento/CommerceMigration/RewardPoints/`. Design page: `docs/areas/15-reward-points.md`.

Points earned by actions and purchases, spent at checkout.

**Look here for business logic about:** how points are earned, spent and expire.

## Where to change things

| To change | Go to |
|---|---|
| Any balance change | Service/PointsService.php, the only place it changes |
| Points for an action | Service/AwardService.php |
| Order earning and spending | Service/OrderService.php |
| Money rate | Service/RateService.php |

## Rules to keep

- Never write the reward tables directly.
- Amounts and limits are settings.

## Facts from the code

- Tables: `magento_reward`, `magento_reward_history`, `magento_reward_rate`, `quote`, `quote_address`, `sales_order`, `sales_invoice`, `sales_creditmemo`, `magento_reward_salesrule`
- Settings groups: `magento_reward/general`, `magento_reward/notification`, `magento_reward/points`
- Admin address: `reward/`
- Storefront address: `reward/`
- REST: 3 routes in `etc/webapi.xml`
- GraphQL: `etc/schema.graphqls`
- Cron `commerce_reward_expire`: `Service\ExpiryService`
- Cron `commerce_reward_expiry_warning`: `Service\ExpiryWarningService`
- Tests: 9 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AdjustmentService.php`
An administrator adds or removes points of a customer found by email.
- `adjust(string $email, int $websiteId, string $points, string $comment): void`

### `Service/AwardService.php`
Gives points for something a customer did, once and within the limit set for it.
- `award(int $customerId, int $websiteId, Change $change, int $limit=…): int`

### `Service/CartService.php`
What a cart's customer can pay with points, and the choice to do so.
- `points(Quote $quote): int`
- `rate(Quote $quote): Rate`
- `available(Quote $quote): float`
- `toggle(Quote $quote, bool $use): void`

### `Service/ExpiryService.php`
Takes away points that were not spent before their date.
- `execute(): void`

### `Service/ExpiryWarningService.php`
Warns customers, once, some days before their points expire.
- `execute(): void`

### `Service/NotificationService.php`
The points emails. Template ids, settings and variables are those of the original store, so that templates a store has customised keep working.
- `sendBalanceUpdate(int $customerId, int $websiteId): bool`
- `sendExpiryWarning(int $customerId, int $websiteId, int $expiring, int $daysLeft): bool`

### `Service/OrderService.php`
Points an order spends, gives back and earns.
- `take(Order $order): bool`
- `giveBack(Order $order, int $points, int $action, string $comment): void`
- `earn(Order $order): void`

### `Service/PointsService.php`
The only place a balance changes: inside a transaction, with the row locked, and always recorded.
- `balance(int $customerId, int $websiteId): int`
- `change(int $customerId, int $websiteId, Change $change): int`

### `Service/PromotionService.php`
Points given by cart price rules.
- `award(Order $order): void`

### `Service/RateService.php`
The exchange between points and money.
- `get(int $websiteId, int $groupId, int $direction): Rate`
- `save(int $websiteId, int $groupId, int $direction, int $points, float $amount): void`

### `Service/SubscriptionService.php`
Which points emails a customer wants.
- `wants(int $customerId, string $code): bool`
- `save(int $customerId, bool $updates, bool $warnings): void`

### `Service/VoidService.php`
Takes back points an order earned when it is refunded.
- `purchase(Order $order): void`
- `promotion(Order $order): void`

## What it hooks into

- `Magento\Sales\Block\Adminhtml\Order\Create\Data` → `Plugin\ShowOrderCreateBox` (adminhtml)
- `Magento\SalesRule\Model\Rule\DataProvider` → `Plugin\ShowRulePoints` (adminhtml)
- `RewardPoints\Service\PointsService` → `Plugin\NotifyBalanceChange`
- `Magento\Quote\Model\Quote\TotalsCollector` → `Plugin\ResetQuotePoints`
- `Magento\Sales\Api\OrderRepositoryInterface` → `Plugin\ShowOrderAmounts`
- `Magento\Quote\Api\CartTotalRepositoryInterface` → `Plugin\ShowTotalPoints`
- event `adminhtml_sales_order_create_process_data` → `Observer\UseOnAdminOrder` (adminhtml)
- event `review_save_commit_after` → `Observer\AwardReview` (adminhtml)
- event `adminhtml_sales_order_creditmemo_register_before` → `Observer\ReadRefundChoice` (adminhtml)
- event `website_delete_after` → `Observer\SetCurrencyOfDeletedWebsite` (adminhtml)
- event `admin_system_config_changed_section_magento_reward` → `Observer\UpdateDynamicExpiry` (adminhtml)
- event `salesrule_rule_save_after` → `Observer\SaveRulePoints` (adminhtml)
- event `sales_order_place_before` → `Observer\TakeBalance`
- event `sales_model_service_quote_submit_failure` → `Observer\ReturnOnFailure`
- event `order_cancel_after` → `Observer\ReturnOnCancel`
- event `sales_order_creditmemo_refund` → `Observer\ReturnOnRefund`
- event `sales_order_invoice_register` → `Observer\CountInvoiced`
- event `sales_order_invoice_cancel` → `Observer\UncountInvoiced`
- event `sales_order_invoice_save_commit_after` → `Observer\EarnOnPayment`
- event `customer_register_success` → `Observer\SubscribeOnRegistration`
- event `customer_register_success` → `Observer\AwardRegistration`
- event `payment_cart_collect_items_and_amounts` → `Observer\PaymentCartDiscount`
- event `sales_model_service_quote_submit_before` → `Observer\CopyAmountToOrder`
- event `checkout_type_multishipping_create_orders_single` → `Observer\CopyAmountToOrder`
- event `sales_quote_payment_import_data_before` → `Observer\UseOnMultishipping`
- event `checkout_multishipping_refund_all` → `Observer\ReturnOnFailure`
- event `checkout_submit_all_after` → `Observer\EarnPromotion`
- event `sales_order_creditmemo_save_after` → `Observer\VoidOnRefund`
- event `newsletter_subscriber_save_commit_after` → `Observer\AwardNewsletter`
- event `commerce_invitation_accepted` → `Observer\AwardInvitation`
- event `sales_order_invoice_pay` → `Observer\AwardInvitationOrder`
- event `sales_quote_merge_after` → `Observer\KeepUsageOnMerge`
