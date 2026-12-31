# Gift cards

Module `CommerceMigration_GiftCard`, folder `magento/CommerceMigration/GiftCard/`. Design page: `docs/areas/12-gift-cards.md`.

Gift card products, accounts, codes, redemption at cart and checkout, emails and APIs.

**Look here for business logic about:** how a gift card is created, sent, spent or refunded; code format and expiry.

## Where to change things

| To change | Go to |
|---|---|
| Any balance change | Service/BalanceService.php, the only place it changes |
| Making cards after purchase | Service/CardIssueService.php |
| Spending on an order | Service/RedemptionService.php |
| Code format | Service/CodeGenerator.php |

## Rules to keep

- Codes are money. Anything that accepts a code from outside goes through Service/CodeAttemptGuard.php.
- Never log a code.

## Facts from the code

- Tables: `magento_giftcardaccount`, `magento_giftcardaccount_history`, `magento_giftcardaccount_pool`, `magento_giftcard_amount`, `quote`, `quote_address`, `sales_order`, `sales_invoice`, `sales_creditmemo`
- Settings groups: `giftcard/email`, `giftcard/general`, `giftcard/giftcardaccount_email`, `giftcard/giftcardaccount_general`, `recaptcha_frontend/type_for`, `sales/totals_sort`
- Admin address: `commerce_giftcard/`
- Storefront address: `giftcard/`
- REST: 11 routes in `etc/webapi.xml`
- GraphQL: `etc/schema.graphqls`
- Cron `commerce_giftcard_expiry`: `Cron\UpdateExpiryStates`
- Tests: 27 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AccountReader.php`
Finds a card and says whether it can be used.
- `get(int $accountId): ?Account`
- `findByCode(string $code): ?Account`
- `problem(Account $account, int $websiteId): string`
- `isExpired(Account $account): bool`

### `Service/AccountSaveService.php`
Saves a gift card entered in the admin.
- `save(AccountInput $input, string $info): int`
- `restore(string $code, int $websiteId, string $info): int`

### `Service/AttemptLimiter.php`
Stops codes being guessed: after too many wrong ones, a visitor waits.
- `isBlocked(array $visitor): bool`
- `fail(array $visitor): void`

### `Service/BalanceCheckService.php`
Says what is on a card.
- `describe(string $code)`

### `Service/BalanceService.php`
The only place a balance changes: inside a transaction, with the row locked, and always recorded.
- `change(int $accountId, float $amount, int $action, string $info): void`
- `set(int $accountId, float $balance, string $info): void`
- `redeem(int $accountId, string $info): float`
- `recordCreated(int $accountId, float $balance, string $info): void`
- `recordSent(int $accountId, float $balance, string $info): void`

### `Service/CardAllocator.php`
Shares an amount among cards, in the order they were added.
- `allocate(array $available, float $total): array`

### `Service/CardByCode.php`
Takes a card off a cart by its code.
- `remove(Quote $quote, string $code): void`

### `Service/CardFactoryService.php`
Makes the account of one sold gift card.
- `create(float $amount, int $websiteId, bool $redeemable, int $lifetime, string $info): string`

### `Service/CardIssueService.php`
Makes the cards an order has earned and sends them. Running it again makes nothing twice.
- `issue(Order $order): void`

### `Service/CardMailer.php`
Sends a gift card code to the person it is for.
- `sendBought(string $email, array $codes, array $values, int $storeId): bool`
- `sendAccount(string $email, string $name, string $code, float $balance, int $storeId): bool`

### `Service/CartService.php`
Adds gift cards to a cart and takes them off.
- `apply(Quote $quote, string $code): void`
- `remove(Quote $quote, int $accountId): void`
- `removeByCode(Quote $quote, string $code): void`

### `Service/CodeAttemptGuard.php`
Runs something that takes a code from outside, and counts the wrong codes of a visitor.
- `run(callable $action)`

### `Service/CodeGenerator.php`
Makes one code as the settings describe it. Codes are money, so they come from a secure random source.
- `generate(): string`

### `Service/CodePoolService.php`
Fills the code pool and hands out codes.
- `fill(): int`
- `take(): string`

### `Service/DeleteCardService.php`
Removes gift card accounts; their history goes with them.
- `delete(array $accountIds): int`

### `Service/QueryCaptcha.php`
The gift card captcha for a GraphQL query, which Magento checks on mutations only.
- `passes(): bool`

### `Service/RedeemService.php`
Turns the balance of a redeemable card into store credit of its owner.
- `isAvailable(): bool`
- `redeem(string $code, int $customerId, int $websiteId): float`

### `Service/RedemptionService.php`
Takes money from the cards of an order, and gives it back.
- `take(Order $order): void`
- `giveBack(Order $order, float $baseAmount, string $info, bool $onlyUsable=…): array`
- `release(Order $order, float $baseAmount): array`

### `Service/SendCardService.php`
Emails the code of an existing account to someone.
- `send(int $accountId, string $email, string $name, int $storeId=…): bool`

### `Service/SoldCardService.php`
Takes sold cards back when their line is refunded or cancelled. A card already spent from stays.
- `assertCanReturn(Item $item, int $qty): void`
- `takeBack(Item $item, int $qty): void`

### `Service/StoreCreditGateway.php`
Hands gift card money to store credit. The module works without store credit: nothing then takes it.
- `credit(int $customerId, int $websiteId, float $baseAmount, string $reason, string $info): bool`

### `Service/Visitor.php`
Who is asking, for counting wrong codes.
- `identify(): array`

## What it hooks into

- `Magento\Catalog\Controller\Adminhtml\Product\Initialization\Helper` → `Plugin\KeepRemovedAmounts` (adminhtml)
- `Magento\Sales\Controller\Adminhtml\Order\Edit\Index` → `Plugin\ExplainOrderEdit` (adminhtml)
- `Magento\Sales\Block\Adminhtml\Order\Create\Data` → `Plugin\ShowOrderCreateBox` (adminhtml)
- `Magento\Sales\Model\Service\CreditmemoService` → `Plugin\CheckSoldCardRefund`
- `Magento\Checkout\CustomerData\AbstractItem` → `Plugin\ShowCardInMiniCart`
- `Magento\Sales\Api\OrderRepositoryInterface` → `Plugin\ShowOrderCards`
- `Magento\Sales\Api\InvoiceRepositoryInterface` → `Plugin\ShowInvoiceAmounts`
- `Magento\Sales\Api\CreditmemoRepositoryInterface` → `Plugin\ShowCreditmemoAmounts`
- `Magento\SalesGraphQl\Model\Resolver\OrderTotal` → `Plugin\AddGiftCardOrderTotal` (graphql)
- event `adminhtml_sales_order_create_process_data` → `Observer\ApplyOnAdminOrder` (adminhtml)
- event `order_cancel_after` → `Observer\ReturnOnAdminCancel` (adminhtml)
- event `sales_prepare_amount_expression` → `Observer\AdjustSalesFigures` (adminhtml)
- event `sales_order_place_before` → `Observer\TakeBalance`
- event `sales_model_service_quote_submit_failure` → `Observer\ReturnOnFailure`
- event `order_cancel_after` → `Observer\ReturnOnCancel`
- event `order_cancel_after` → `Observer\TakeBackSoldCards`
- event `sales_order_creditmemo_refund` → `Observer\ReturnOnRefund`
- event `sales_order_creditmemo_refund` → `Observer\TakeBackSoldCards`
- event `sales_order_invoice_register` → `Observer\CountInvoiced`
- event `sales_order_invoice_cancel` → `Observer\UncountInvoiced`
- event `payment_cart_collect_items_and_amounts` → `Observer\PaymentCartDiscount`
- event `sales_model_service_quote_submit_before` → `Observer\CopyCardsToOrder`
- event `checkout_type_multishipping_create_orders_single` → `Observer\CopyCardsToOrder`
- event `sales_order_invoice_save_commit_after` → `Observer\IssueOnInvoice`
- event `sales_model_service_quote_submit_success` → `Observer\IssueOnOrder`
- event `checkout_multishipping_refund_all` → `Observer\ReturnOnFailure`
- event `checkout_submit_all_after` → `Observer\ReturnOnFailure`
- event `checkout_submit_all_after` → `Observer\IssueOnOrder`
- event `sales_order_load_after` → `Observer\AllowCardRefund`
- event `restore_quote` → `Observer\ReturnOnRestoredCart`
- event `sales_quote_merge_after` → `Observer\KeepCardsOnMerge`
- event `controller_action_predispatch_giftcard_cart_add` → `Observer\CheckCaptcha` (frontend)
- event `controller_action_predispatch_giftcard_account_check` → `Observer\CheckCaptcha` (frontend)
- event `controller_action_predispatch_giftcard_account_redeem` → `Observer\CheckCaptcha` (frontend)
