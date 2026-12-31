# Store credit

Module `CommerceMigration_StoreCredit`, folder `magento/CommerceMigration/StoreCredit/`. Design page: `docs/areas/14-store-credit.md`.

Customer balance used at checkout and filled by refunds.

**Look here for business logic about:** how store credit is added and spent.

## Where to change things

| To change | Go to |
|---|---|
| Any balance change | Service/BalanceService.php, the only place it changes |
| Cart | Service/CartService.php |
| Orders | Service/RedemptionService.php |

## Rules to keep

- Never write the balance tables directly.

## Facts from the code

- Tables: `magento_customerbalance`, `magento_customerbalance_history`, `quote`, `quote_address`, `sales_order`, `sales_invoice`, `sales_creditmemo`
- Settings groups: `customer/magento_customerbalance`
- Admin address: `storecredit/`
- Storefront address: `storecredit/`
- REST: 2 routes in `etc/webapi.xml`
- GraphQL: `etc/schema.graphqls`
- Tests: 7 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AdjustmentService.php`
An administrator adds or removes credit of a customer found by email.
- `adjust(string $email, int $websiteId, string $amount, string $comment): void`

### `Service/BalanceMailer.php`
Tells a customer their store credit changed.
- `send(string $email, int $websiteId): bool`

### `Service/BalanceService.php`
The only place a balance changes: inside a transaction, with the row locked, and always recorded.
- `get(int $customerId, int $websiteId): Balance`
- `markNotified(int $customerId, int $websiteId): void`
- `change(int $customerId, int $websiteId, float $delta, int $action, string $info): void`

### `Service/CartService.php`
Switches the use of store credit on a cart on and off.
- `available(Quote $quote): float`
- `toggle(Quote $quote, bool $use): void`

### `Service/RedemptionService.php`
Takes an order's store credit from the balance, and gives it back.
- `take(Order $order): bool`
- `giveBack(Order $order, float $base, int $action, string $info): void`

## What it hooks into

- `Magento\Sales\Block\Adminhtml\Order\Create\Data` → `Plugin\ShowOrderCreateBox` (adminhtml)
- `Magento\Sales\Api\OrderRepositoryInterface` → `Plugin\ShowOrderAmounts`
- `Magento\Sales\Api\InvoiceRepositoryInterface` → `Plugin\ShowInvoiceAmounts`
- `Magento\Sales\Api\CreditmemoRepositoryInterface` → `Plugin\ShowCreditmemoAmounts`
- `Magento\Quote\Model\Quote` → `Plugin\QuoteUsage`
- `Magento\Quote\Model\Quote\TotalsCollector` → `Plugin\ResetUsedAmount`
- event `adminhtml_sales_order_create_process_data` → `Observer\UseOnAdminOrder` (adminhtml)
- event `adminhtml_sales_order_creditmemo_register_before` → `Observer\ReadRefundChoice` (adminhtml)
- event `sales_order_creditmemo_refund` → `Observer\RefundToCredit` (adminhtml)
- event `adminhtml_customer_save_after` → `Observer\SaveCustomerCredit` (adminhtml)
- event `sales_prepare_amount_expression` → `Observer\AdjustSalesFigures` (adminhtml)
- event `sales_order_place_before` → `Observer\TakeBalance`
- event `sales_model_service_quote_submit_failure` → `Observer\ReturnOnFailure`
- event `order_cancel_after` → `Observer\ReturnOnCancel`
- event `sales_order_creditmemo_refund` → `Observer\ReturnOnRefund`
- event `sales_order_invoice_register` → `Observer\CountInvoiced`
- event `sales_order_invoice_cancel` → `Observer\UncountInvoiced`
- event `payment_cart_collect_items_and_amounts` → `Observer\PaymentCartDiscount`
- event `sales_model_service_quote_submit_before` → `Observer\CopyAmountToOrder`
- event `checkout_type_multishipping_create_orders_single` → `Observer\CopyAmountToOrder`
- event `commerce_giftcard_to_store_credit` → `Observer\ReceiveGiftCardValue`
- event `sales_quote_payment_import_data_before` → `Observer\UseOnMultishipping`
- event `sales_order_load_after` → `Observer\AllowStoreCreditRefund`
- event `checkout_multishipping_refund_all` → `Observer\ReturnOnFailure`
- event `sales_quote_merge_after` → `Observer\KeepUsageOnMerge`
- event `restore_quote` → `Observer\ReturnOnRestoredCart`
- event `website_delete_before` → `Observer\SetCurrencyOfDeletedWebsite`
