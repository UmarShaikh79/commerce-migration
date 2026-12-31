# 17. Customer attributes

Status: **approved** 2026-12-29. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 5).

## 1. What Open Source already does
It keeps custom customer and address attributes and their values, shows them on the admin customer page, saves them
from the storefront forms and draws address attributes at checkout. It does not draw them on the registration, account
or address pages, has no screen to manage them and does not copy them to orders.

## 2. What the module adds
The module is added when a store has an attribute of its own.

| Case | What happens |
|---|---|
| Registration, account edit, address page | The fields set for that page are shown, with their labels, options, default value and required mark |
| Registration page that asks for an address | The address fields are shown in the address part |
| Input types | Text, text area, multiple line, date, yes/no, dropdown, multiple select, file, image |
| File and image | Upload, replace and delete; size, type and picture size limits; a customer downloads only their own file |
| Checkout | Address fields on the shipping and billing forms, for guests and signed in customers; a file uploads when chosen |
| Admin: Stores > Customer Attributes | Add, change and delete; choose the pages; labels per store view; rename, order, default and remove options; text checks and filters; date range; customer grid choices; required, shown, default and line count per website |
| New attribute | A column is added to the sales tables, `customer_` plus the code for customer attributes; deleting drops it |
| Quote and order | Values are kept in the `magento_customercustomattributes_sales_flat_*` tables, follow the address between address book, cart and order, and are put back when a cart or order is read |
| Admin order creation | The customer attributes set for it are on the order form |
| Admin order page | Shows the kept values |

The four tables keep their names, columns and rows.

Compared with a running Commerce store with the same attributes: columns, cart and order values, address book,
reorder, address formats and the order API give the same result.

## 3. Differences kept on purpose
- Commerce also adds an unused column to the two address tables for every customer attribute. New attributes do not
  get one. Columns already there are kept.
- The admin order page lists the values in a block of its own.
- The Commerce screens for arranging form layouts are not built; they are not in the Commerce menu.

Same as Commerce, from core code: the checkout address summary shows an option's number and a file's path, and
uploading a `.php` file to a file attribute ends in an error page.

## 4. Not built
Nothing known.

## 5. Confirmed against a running Commerce store
Every attribute, customer or address, gets sales table columns. Address formats and the order API do not include the
values unless the address template names them.

## Change log
- 2026-12-28: first draft, written with the first build; approved by the owner.
- 2026-12-29: option removal and text validation rules built. Approved by the owner.
- 2026-12-29: file, image and multiple line types, checkout, order columns, labels, options, grid and website
  settings built and compared side by side. Approved by the owner.
