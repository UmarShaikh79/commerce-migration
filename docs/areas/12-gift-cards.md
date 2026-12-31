# 12. Gift cards

Status: **approved** (2026-12-29). Follows [page 0](00-governance-and-code-format.md) and [page 1](01-commerce-modules.md).
Component 2 in [components.yaml](../components.yaml).

## 1. What a store may hold
Evidence: **D** = seen in Commerce databases. **A** = Adobe's public documentation. **B** = behaviour read from the
code and tests of a licensed Commerce install, on 2026-12-29 at the owner's request. None of that code is in the tool:
every class is our own. Counts found in one project belong in that project's reports, never on this page.

A store may use gift cards fully, or only carry the empty tables and a generated code pool (D). Use is counted from
accounts, amounts, products and orders, not from the code pool: `bin/migrate components` does this. Under page 1 an
unused feature does not stop a store going live.

Used codes with no account can exist (D). They are kept as they are.

## 2. Scope
In: gift card accounts, the code pool, paying with a gift card, the gift card product, admin screens, account page,
emails, and the API.
Redeeming a card into store credit works where the store credit module (component 1) is installed and switched on.
Elsewhere the button stays hidden.

## 3. Data
Same tables, same names, same rows. No new tables. (D)

| Table | Holds |
|---|---|
| `magento_giftcardaccount` | code, status, state, balance, expiry, website, redeemable |
| `magento_giftcardaccount_history` | every change of a balance |
| `magento_giftcardaccount_pool` | codes not yet given out, with a used flag |
| `magento_giftcard_amount` | fixed values of a gift card product, per website |

Columns that stay on shop tables: `gift_cards`, `gift_cards_amount` and their base, invoiced and refunded forms on
quotes, quote addresses, orders, invoices and credit memos.

The module declares these tables and columns in `db_schema.xml` as they are in the database. On a migrated store
`setup:upgrade` keeps every row and only moves their text columns to utf8mb4, as for the rest of the store. On a new
store it creates them.

The list in `gift_cards` is JSON, one entry for each card (B): `i` account id, `c` code, `a` amount, `ba` base amount,
and `authorized` once the order has taken the money. The module reads and writes the same keys, and adds `r` for what
has gone back. State numbers: 0 available, 1 used, 2 redeemed, 3 expired (B).

## 4. Parity list
From Adobe's documentation (A). **Each line must be confirmed against the running store's screens before build.**

| Area | To match |
|---|---|
| Admin: Marketing > Gift Card Accounts | Grid (ID, code, website, created), create and edit (active, redeemable, website, balance, expiry), history, send to a recipient |
| Admin: code pool | Generate codes; configuration shows how many are free |
| Settings: Sales > Gift Cards | Code length, format, prefix, suffix, dash spacing, pool size, low-pool alert, redeemable, lifetime, email sender and template, when the account is created |
| Product | Type virtual, physical or combined; fixed amounts; open amount with minimum and maximum; redeemable, lifetime, message, email template |
| Cart and checkout | Enter a code, apply several cards, pay part or all of an order, remove a card |
| Order, invoice, credit memo | Gift card line in totals; refund returns the amount to the card |
| Customer account | Gift Card page: check status and balance |
| Emails | Gift card sent to the recipient |
| API | REST account endpoints and GraphQL product fields, with the same names where possible |

## 5. Design
Module `CommerceMigration_GiftCard`, kept in the tool under `magento/` and added to a project only when its data
calls for it (decision 2). Magento Open Source payment, totals and UI components; our own code.

| Part | Holds | Phase |
|---|---|---|
| Account | Data objects, repository, resource model, history, validator for status, expiry and website | 1 |
| Code pool | Generator, reservation of one code under a row lock | 1 |
| Admin | Grid, form, history, settings | 1 |
| Totals | A quote total collector and the invoice and credit memo totals | 2 |
| Redemption | Apply and remove in cart and checkout; balance taken when the order is placed, returned on cancel or refund | 2 |
| Account page | Check status and balance, with a limit on attempts | 2 |
| Product type | Amounts, options, price, account created on order or invoice | 3 |
| Emails and API | Recipient email, REST, GraphQL | 3 |

Money rules:
- A balance changes only through one service, inside a transaction, with the row locked.
- Every change writes a history row. A balance never goes below zero.
- Codes are secrets: not logged, and masked where a full code is not needed.

Phase 2 as built:
- A card pays after tax and shipping.
- An order that a card pays in full needs the Zero Subtotal Checkout payment method to be on.
- Five wrong codes make a visitor wait 15 minutes, in the cart, checkout and account page together.

## 5a. Phase 3: the product and what hangs on it

The stored layout is the one Commerce databases already have (D): the product type `giftcard`, its attributes
(`giftcard_type`, `giftcard_amounts`, `allow_open_amount`, `open_amount_min`, `open_amount_max`, and the
`is_redeemable`, `lifetime`, `allow_message`, `email_template` values with their `use_config_*` flags) and
`magento_giftcard_amount`.

| Case | What happens |
|---|---|
| Product type | 0 virtual, 1 physical, 2 combined; only a virtual card needs no shipping |
| Price | A fixed amount, or an open amount inside the minimum and maximum; lists show the lowest |
| Buying | Sender and recipient name, email for virtual and combined, message when allowed |
| When the account is made | On invoice (default) or on order, by setting; one account for each unit |
| Email | The recipient of a virtual or combined card gets the code |
| Refund of a sold card | Unused cards are switched off; a card already spent from cannot be refunded |
| API | Admin REST for accounts; GraphQL product fields |
| Upgrade | A store with gift card products gets the module, so convert no longer disables them |

Phase 3 as built:
- A store that sells from its own stock gives a gift card product a stock source, like any other product.
- A failed order placed with several addresses returns the money to the card.
- Stored templates of a migrated store are used as configured; their own variables may need adjusting.

Not covered: printing a physical card, and product pages of themes other than Luma.

## 5b. How money moves (B)

| Event | What happens |
|---|---|
| Several cards | The one with the smallest balance pays first |
| Card expired or empty while in the cart | It leaves the cart |
| Sign-in with a guest cart | Its cards follow |
| Order placed | Each card is charged; an order that fails gives the money back |
| Payment not finished and the cart restored | Cards get their money back |
| Order canceled in the admin | A registered customer gets store credit; a guest gets the cards back |
| Order canceled elsewhere | Cards get their money back |
| Refund, customer with store credit switched on | The card part becomes store credit |
| Refund, guest or no store credit | Back to the cards, the first card first; a deleted card is made again |
| Refund to a card that is off or expired | Refused |
| Order paid in full by cards | It can still be refunded |
| Redeem on the account page | The whole balance becomes store credit; only for redeemable cards |
| Expired cards | Marked once a day |

Order comments say where each amount went. Order, invoice and credit memo APIs carry the gift card amounts.

Where this differs from Commerce, on purpose:

| Commerce | Here | Why |
|---|---|---|
| A cancel outside the admin returns nothing by itself | Money goes back to the cards | A customer would lose it |
| A second part refund can give the first card more than it paid | What went back to each card is counted | Money on the wrong card |
| The admin can untick store credit, and the card part is then paid nowhere | It always goes to store credit | Same |
| A sold card that was spent can be deleted by a refund | The refund is refused | Approved before |
| A card switched off after it was applied can still pay | The order is refused | A switched-off card stays off |
| A second part refund to store credit can be refused, because card money is counted as used store credit | It completes | The customer is owed the money |
| `customer_balance_refunded` also counts card and cash money sent to store credit | It counts only store credit that was used; the store credit total counts everything | The next refund is worked out from it |
| A redeem writes 0.00 as the amount in the card history | The amount taken is written | The history adds up |
| A refund deletes a sold card that was not used | The card is switched off | Its history stays |

The dashboard sales figures leave out refunds that went back to cards.

### Compared with a running Commerce store (B)

The same 16 scenarios ran on a clean Commerce 2.4.5-p4 and a clean Open Source 2.4.9 with these modules: paying with
one or several cards, store credit and points; part invoices; full and part refunds; cancels; guest orders; redeeming;
buying cards; refused cards. Order totals, card balances and history, store credit and points were compared.

1,104 of 1,136 values are equal. The rest are the differences above, and one from core Magento: 2.4.9 closes a fully
refunded order of virtual items, 2.4.5 leaves it complete.

Also compared on both stores: the storefront product, cart, checkout and account screens, the admin card list, card
page, product form, order and credit memo, emails, REST, GraphQL, several addresses and two currencies. Email wording
and page styling are our own.

Data: the Commerce store's database went through `copy`, `convert` and `upgrade`. Account, history, code pool, amount,
order, invoice, credit memo, quote and bought code totals were identical before and after.

Not compared: a typed part amount of store credit, product pages of themes other than Luma.

## 5c. Settings, admin, APIs and file transfer (B)

| Part | What it does |
|---|---|
| Purchase email | One email for an order line, listing every code made; sender and template by setting |
| Account email | Sent from the card's admin page with its code and balance; an inactive card is not sent; history says sent |
| Template variables | The names Commerce templates use, so a migrated custom template keeps working |
| Message length | A setting, 255 by default, checked on the product page, the cart and the API |
| Admin grid | Delete one or several accounts (their history goes too); export as CSV or Excel XML |
| reCAPTCHA | A "Gift Cards" choice: cart, checkout and account forms, REST for guests and customers, GraphQL mutations |
| Wrong codes | The five-try limit also covers REST and GraphQL |
| REST | Account endpoints; cards on a cart for admin, customer and guest, at Commerce's addresses and body |
| GraphQL | Balance, apply, remove, redeem, applied cards, product and amount fields, buying, wishlist, order, invoice, credit memo and shipment items, order total, with Commerce's names |
| Product import and export | The `giftcard_*` columns; an absent setting column means "use the store setting" |

Requisition lists and admin action logging need nothing of their own: the list keeps the options as chosen, and the
log records every admin action.

Where this differs from Commerce:

| Commerce | Here | Why |
|---|---|---|
| Imported amounts are added to those already there | Amounts of that website are replaced | Importing twice would double them |
| The shared catalog price screen shows a gift card at its lowest amount | No such column | That screen is not part of the shared catalog module here |

Magento itself checks reCAPTCHA on GraphQL mutations only, so the balance query relies on the wrong code limit.

Compared by reading Commerce's code and tests, not by running both side by side.

## 6. Proof
- Unit tests for each service and validator.
- Integration tests: pay partly and fully, cancel, invoice, refund, two orders using one card at the same time.
- On the migrated copy: table row counts and balance totals equal those before.
- While the Commerce licence is active: run the same scenarios there and compare totals to the cent. Where a store
  has no past gift card orders, this is the only comparison available.

## 7. Decisions for you

| # | Question | Proposed |
|---|---|---|
| 1 | Should an unused feature stop go-live? | Decided: no |
| 2 | Add the module to a store that does not use gift cards? | Only if the business wants to start selling them |
| 3 | When is it built? | When a project that uses gift cards needs it, or the owner asks |
| 4 | If built, all three phases? | Yes, in order, each tested before the next |

## Sources
- Adobe Commerce: [gift card accounts](https://experienceleague.adobe.com/en/docs/commerce-admin/stores-sales/point-of-purchase/gift-cards/product-gift-card-accounts)
- Adobe Commerce: [gift card product](https://experienceleague.adobe.com/en/docs/commerce-admin/catalog/products/types/product-gift-card-create)
- Adobe Commerce: [settings](https://experienceleague.adobe.com/en/docs/commerce-admin/config/sales/gift-cards)
- Adobe Commerce: [purchase and redemption](https://experienceleague.adobe.com/en/docs/commerce-admin/stores-sales/point-of-purchase/gift-cards/product-gift-card-workflow)

## Change log
- 2026-12-27: first draft.
- 2026-12-28: made general: project counts removed.
- 2026-12-28: phase 1 built; said what the upgrade changes and what is not yet checked.
- 2026-12-28: phase 2 built (totals, paying, account page); said what it does not cover.
- 2026-12-29: phase 3 design added at the owner's request to finish gift cards. To be reviewed.
- 2026-12-29: approved by the owner.
- 2026-12-29: money flows matched to Commerce behaviour (sections 2, 3 and 5b). Back to draft for review.
- 2026-12-29: approved by the owner, with the listed differences from Commerce.
- 2026-12-29: added the rest of the Commerce features (section 5c). Back to draft for review.
- 2026-12-29: approved by the owner, with section 5c and its listed differences.
- 2026-12-29: compared on a running Commerce store. Refunds to store credit now count in the order's store credit total.
  Back to draft for review.
- 2026-12-29: approved by the owner, with the comparison result and the new differences.
- 2026-12-29: compared screens, emails, REST, GraphQL, several addresses and two currencies. Gift cards now work on the
  several address checkout and in carts read through GraphQL and REST. On a refund of a guest order in a second
  currency, Commerce returns the card amount in the order currency; ours returns the base amount that is owed.
  Back to draft for review.
- 2026-12-29: approved by the owner.
- 2026-12-29: closing checks. Fixed: the Luma product page and the cart and wishlist edit pages showed no gift card
  fields; a cart holding a gift card product crashed; convert stopped on fixed amounts. Added the card status and the
  sending store view to the card page. Data totals compared. Marked built at the owner's request.
- 2026-12-29: the owner removed the client or lawyer sign-off before release.
- 2026-12-30: security fix after the audit: the GraphQL balance query asks for the gift card captcha when it is on. Asked for by the owner.
