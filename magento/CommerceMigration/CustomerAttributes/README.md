# Custom customer and address fields

Module `CommerceMigration_CustomerAttributes`, folder `magento/CommerceMigration/CustomerAttributes/`. Design page: `docs/areas/17-customer-attributes.md`.

Shows and saves custom fields on storefront forms and copies them to quotes and orders.

**Look here for business logic about:** extra registration, account, address or checkout fields.

## Where to change things

| To change | Go to |
|---|---|
| A new field | create the attribute in admin; no code |
| Fields on a form | Service/FieldProvider.php |
| Copy to orders | Service/OrderValueService.php |

## Rules to keep

- Each attribute needs a column on the quote and order tables: Service/SalesColumns.php.

## Facts from the code

- Tables: `magento_customercustomattributes_sales_flat_order`, `magento_customercustomattributes_sales_flat_order_address`, `magento_customercustomattributes_sales_flat_quote`, `magento_customercustomattributes_sales_flat_quote_address`
- Admin address: `customerattributes/`
- Storefront address: `customerattributes/`
- Tests: 2 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AddressValues.php`
Reads and writes custom values on quote, order and customer addresses.
- `read(object $address, string $code): ?string`
- `copy(object $from, object $to): void`
- `write(object $address, string $code, string $value): void`
- `flatten($value): string`

### `Service/AttributeCodes.php`
The custom attribute codes of customers and of addresses.
- `customer(): array`
- `address(): array`

### `Service/AttributeService.php`
Creates, changes and removes custom customer and address attributes.
- `save(AttributeInput $input): int`
- `delete(int $attributeId): void`
- `load(int $attributeId): Attribute`

### `Service/CheckoutLayout.php`
The custom address fields of the shipping and billing forms of checkout.
- `add(array $layout): array`

### `Service/FieldProvider.php`
The custom attributes of one storefront form, with their current values.
- `get(string $entity, string $formCode, array $values): array`

### `Service/OrderValueService.php`
Keeps the values of quotes and orders in their own tables, and puts them back when those are read.
- `saveQuote(Quote $quote): void`
- `saveQuoteAddress(QuoteAddress $address): void`
- `copy(Order $order, ?Quote $quote=…): void`
- `load(string $type, $record): void`
- `loadAddress(string $type, $address): void`

### `Service/SalesColumns.php`
Each attribute has a column on the tables that keep the values of quotes and orders.
- `add(string $entity, string $code, string $backendType): void`
- `remove(string $entity, string $code): void`

## What it hooks into

- `Magento\Quote\Model\Quote\Address\ToOrderAddress` → `Plugin\CarryAddressValues`
- `Magento\Quote\Model\Quote\Address` → `Plugin\CarryAddressValues`
- `Magento\Checkout\Block\Checkout\LayoutProcessor` → `Plugin\CheckoutFields`
- `Magento\Checkout\Api\ShippingInformationManagementInterface` → `Plugin\CheckoutAddressValues`
- `Magento\Checkout\Api\PaymentInformationManagementInterface` → `Plugin\CheckoutAddressValues`
- `Magento\Checkout\Api\GuestPaymentInformationManagementInterface` → `Plugin\CheckoutAddressValues`
- `Magento\Quote\Model\Quote\Address\CustomAttributeListInterface` → `Plugin\QuoteAddressCodes`
- event `sales_model_service_quote_submit_success` → `Observer\SaveOrderValues`
- event `sales_quote_save_after` → `Observer\SaveQuoteValues`
- event `sales_quote_address_save_after` → `Observer\SaveQuoteAddressValues`
- event `sales_quote_load_after` → `Observer\LoadQuoteValues`
- event `sales_quote_address_load_after` → `Observer\LoadQuoteAddressValues`
- event `sales_quote_address_collection_load_after` → `Observer\LoadQuoteAddressValues`
- event `sales_order_load_after` → `Observer\LoadOrderValues`
- event `sales_order_address_load_after` → `Observer\LoadOrderAddressValues`
- event `sales_order_address_collection_load_after` → `Observer\LoadOrderAddressValues`
