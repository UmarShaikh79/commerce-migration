# Company credit, "Payment on Account"

Module `CommerceMigration_CompanyCredit`, folder `magento/CommerceMigration/CompanyCredit/`. Design page: `docs/areas/16-company-credit.md`.

Credit limit and balance per company, used as a payment method.

**Look here for business logic about:** how much a company may buy on account; what happens to credit on refund or cancel.

## Where to change things

| To change | Go to |
|---|---|
| Any balance change | Service/CreditService.php, the only place it changes |
| Limit and currency | Service/LimitService.php |
| Order amounts | Service/OrderCreditService.php |

## Rules to keep

- Never write the credit tables directly. Every change needs a history row.

## Facts from the code

- Needs: CommerceMigration_Company
- Tables: `company_credit`, `company_credit_history`
- Settings groups: `company/email`, `payment/companycredit`
- Admin address: `companycredit/`
- Storefront address: `companycredit/`
- Storefront address: `company_credit/`
- REST: 9 routes in `etc/webapi.xml`
- GraphQL: `etc/schema.graphqls`
- Tests: 5 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/ActorName.php`
Name of the person or integration behind a history entry.
- `current(): string`
- `of(int $type, int $id): string`

### `Service/AdjustmentService.php`
What an administrator does: set a limit, or record a payment received.
- `limit(int $companyId, string $limit, bool $exceed, string $comment=…, string $currency=…, string $rate=…): void`
- `convert(string $from, string $to, string $rate): int`
- `reimburse(int $companyId, string $amount, string $comment, string $reference=…): void`
- `correctReimbursement(int $historyId, ?string $reference, ?string $comment): void`

### `Service/CompanyResolver.php`
Which company a customer buys for, and whether on account.
- `companyFor(int $customerId, string $permission): int`
- `payer(int $customerId): int`

### `Service/CreditCurrency.php`
The currencies a company's credit can be kept in: the base currencies of the websites, as in Commerce.
- `codes(): array`
- `check(string $code): void`

### `Service/CreditNotifier.php`
Emails the company administrator about a change of the credit, with the settings and variables Commerce uses.
- `notify(int $historyId): void`

### `Service/CreditService.php`
The only place company credit changes: in a transaction, with the company locked, and always recorded.
- `get(int $companyId): Credit`
- `ensureAccount(int $companyId): void`
- `apply(int $companyId, Operation $operation, bool $limited=…): void`
- `inTransaction(int $companyId, callable $work): void`

### `Service/CurrencyWarning.php`
Tells the administrator when companies are left with credit in a currency no website uses as before.
- `leftBehind(string $website, string $currency): void`

### `Service/ExchangeRate.php`
Exchange rates between a credit currency and an operation currency.
- `get(string $from, string $to): float`
- `find(string $from, string $to): float`

### `Service/HistoryList.php`
The history of a company's credit, one page at a time.
- `page(int $companyId, int $page=…, int $size=…, array $filters=…): array`
- `count(int $companyId, array $filters=…): int`

### `Service/HistoryWriter.php`
Writes one row of the credit history, with the columns as Commerce fills them.
- `write(Credit $after, Operation $operation): int`

### `Service/LimitService.php`
Changes the credit limit, the right to exceed it and the currency, and records it as Commerce does.
- `change(int $companyId, LimitChange $change): void`

### `Service/OrderCreditService.php`
What an order on account takes from the credit, and gives back.
- `take(Order $order): void`
- `cancel(Order $order): ?bool`
- `refund(Order $order, float $amount, string $comment=…): void`
- `revert(Order $order): void`

## What it hooks into

- `Magento\Sales\Block\Adminhtml\Order\Creditmemo\Create\Items` → `Plugin\RefundScreen` (adminhtml)
- `StoreCredit\Block\Adminhtml\Creditmemo\Refund` → `Plugin\NoStoreCreditRefund` (adminhtml)
- `Magento\Config\Model\Config` → `Plugin\BaseCurrencyChange` (adminhtml)
- `Magento\Store\Model\Website` → `Plugin\WebsiteRemoved` (adminhtml)
- `Company\Controller\Adminhtml\Company\Edit` → `Plugin\InvalidCurrencyNotice` (adminhtml)
- `Company\Api\CompanyRepositoryInterface` → `Plugin\OpenAccount`
- `Magento\Sales\Model\Order` → `Plugin\RefundComment`
- `Company\Ui\DataProvider\CompanyFormDataProvider` → `Plugin\CompanyFormCredit`
- `Company\Model\ResourceModel\Company\Grid\Collection` → `Plugin\CompanyGridCredit`
- `Magento\Sales\Model\Order\Payment` → `Plugin\RefundTarget`
- `Returns\ViewModel\Pages` → `Plugin\ReturnResolutions`
- event `adminhtml_company_save_after` → `Observer\SaveFromCompanyForm` (adminhtml)
- event `sales_order_place_before` → `Observer\TakeCredit`
- event `sales_model_service_quote_submit_failure` → `Observer\ReturnOnFailure`
- event `order_cancel_after` → `Observer\ReturnOnCancel`
- event `sales_order_creditmemo_refund` → `Observer\ReturnOnRefund`
- event `payment_method_is_active` → `Observer\OfferOnAccount`
- event `sales_order_invoice_register` → `Observer\InvoiceComment`
- event `customer_delete_commit_after` → `Observer\ForgetCustomer`
