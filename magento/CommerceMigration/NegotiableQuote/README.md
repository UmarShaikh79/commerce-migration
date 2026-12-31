# Negotiable quotes (B2B)

Module `CommerceMigration_NegotiableQuote`, folder `magento/CommerceMigration/NegotiableQuote/`. Design page: `docs/areas/21-negotiable-quotes.md`.

A buyer asks for a price; the seller offers; the buyer orders at it.

**Look here for business logic about:** who may ask for or approve a quote; how an offered price is applied; when a quote expires.

## Where to change things

| To change | Go to |
|---|---|
| Who may act | Service/AccessService.php |
| Buyer steps | Service/BuyerService.php |
| Seller steps | Service/SellerService.php |
| Price maths | Service/PriceCalculator.php, Service/OfferPricer.php |
| Expiry | Service/ExpirationService.php |

## Rules to keep

- A quote cart is locked. Service/OrderGuard.php refuses an order that differs from what was agreed.

## Facts from the code

- Needs: CommerceMigration_Company
- Tables: `negotiable_quote`, `negotiable_quote_comment`, `negotiable_quote_comment_attachment`, `negotiable_quote_company_config`, `negotiable_quote_grid`, `negotiable_quote_history`, `negotiable_quote_item`, `negotiable_quote_purged_content`
- Settings groups: `btob/website_configuration`, `quote/attached_files`, `quote/general`, `sales_email/quote`
- Admin address: `quoteadmin/`
- Storefront address: `quotes/`
- Storefront address: `negotiable_quote/`
- REST: 9 routes in `etc/webapi.xml`
- Cron `commerce_quote_expire`: `Cron\ExpireQuotes`
- Cron `commerce_quote_reminders`: `Cron\SendReminders`
- Tests: 7 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AccessService.php`
Who may ask for, see and act on quotes: company roles and the company structure.
- `mayRequest(int $customerId, int $storeId): bool`
- `visibleCustomerIds(int $customerId): array`
- `visibleQuote(int $quoteId, int $customerId): array`
- `mayAct(array $quote, int $customerId, string $resource): bool`

### `Service/AttachmentService.php`
The files sent with messages, in the media folder Commerce uses.
- `assertAllowed(array $files): void`
- `store(int $commentId, array $files): void`
- `content(array $attachment): string`

### `Service/BuyerService.php`
What a company member does with a quote.
- `request(Quote $cart, string $name, QuoteEdit $edit): int`
- `save(int $quoteId, int $customerId, QuoteEdit $edit, bool $send): void`
- `close(int $quoteId, int $customerId): void`
- `delete(int $quoteId, int $customerId): void`
- `checkout(int $quoteId, int $customerId): Quote`
- `setAside(int $quoteId, int $customerId): void`

### `Service/EditMapper.php`
Reads a posted quote form into data objects.
- `edit(RequestInterface $request): QuoteEdit`
- `terms(RequestInterface $request): Terms`

### `Service/ExpirationService.php`
The end date of a quote: its default, the daily expiry and the reminders.
- `defaultDate(int $storeId): ?string`
- `isExpired(array $quote): bool`
- `expire(): void`
- `remind(): void`

### `Service/ItemEditor.php`
Changes the lines of a quote: quantities, removals and new products.
- `apply(Quote $cart, QuoteEdit $edit): bool`
- `prices(Quote $cart): array`
- `quantities(Quote $cart): array`

### `Service/Mailer.php`
Quote mails to the buyer and to the sales representative.
- `toBuyer(array $quote, string $field, string $subject): void`
- `toSeller(array $quote, string $field, string $subject): void`

### `Service/OfferPricer.php`
Puts the offered prices on the lines of a quote, or takes them off again.
- `price(Quote $cart, int $type, float $value): array`

### `Service/OrderGuard.php`
Stops an order of a quote cart that differs from what was agreed.
- `check(Quote $cart): void`

### `Service/PriceCalculator.php`
Turns the seller's offer into one factor for every line.
- `factor(int $type, float $value, float $total): float`

### `Service/QuoteEditLock.php`
Lets the quote services change the lines of a cart that is otherwise locked.
- `unlocked(callable $action)`
- `isOpen(): bool`

### `Service/SellerService.php`
What the store does with a quote.
- `open(int $quoteId, int $adminId): void`
- `save(int $quoteId, int $adminId, Terms $terms, QuoteEdit $edit, bool $send): void`
- `decline(int $quoteId, int $adminId, QuoteEdit $edit): void`

## What it hooks into

- `Company\Ui\DataProvider\CompanyFormDataProvider` → `Plugin\CompanyFormData` (adminhtml)
- `Magento\Quote\Model\Quote\Address` → `Plugin\ProposedShipping`
- `Magento\Quote\Model\Quote` → `Plugin\LockOfferedCart` (frontend)
- `Magento\Quote\Model\Quote` → `Plugin\LockOfferedCart` (graphql)
- `Magento\Quote\Model\Quote` → `Plugin\LockOfferedCart` (webapi_rest)
- event `adminhtml_company_save_after` → `Observer\SaveCompanySetting` (adminhtml)
- event `sales_model_service_quote_submit_before` → `Observer\CheckOffer` (frontend)
- event `sales_model_service_quote_submit_success` → `Observer\MarkOrdered` (frontend)
- event `sales_model_service_quote_submit_before` → `Observer\CheckOffer` (graphql)
- event `sales_model_service_quote_submit_success` → `Observer\MarkOrdered` (graphql)
- event `sales_model_service_quote_submit_before` → `Observer\CheckOffer` (webapi_rest)
- event `sales_model_service_quote_submit_success` → `Observer\MarkOrdered` (webapi_rest)
