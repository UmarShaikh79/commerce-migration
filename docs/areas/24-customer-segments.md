# 24. Customer segments

Status: **approved** 2026-12-29. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 6).

## 1. What Open Source already does
Nothing: customers can only be targeted by customer group.

## 2. What the module adds

| Case | What happens |
|---|---|
| Store has segments, related product rules or dynamic blocks | The module is added |
| Customer signs in, is saved, orders, changes an address, fills a cart | The segments that listen to it are matched |
| Guest browses or fills a cart | Their segments are kept for the visit |
| Page is shown | Cached pages are kept apart by segment |
| Every night, or on the refresh button | Every customer is matched again; nobody drops out while it runs |
| A condition cannot be read | It is never counted as met |
| Admin | Customers > Customer Segments: condition builder, members, CSV export, attributes to use |
| Cart price rules | Condition "Customer Segment": matches, does not match, is one of, is not one of |

## 3. Conditions

| Group | Conditions |
|---|---|
| Groups | All or any of these are true or false |
| Customer | Attributes, newsletter, store credit |
| Customer address | Attributes, default billing or shipping, has a state |
| Shopping cart | Totals, number of lines, quantity |
| Products | In the cart or wish list; viewed or ordered |
| Sales | Order address, amount, number of orders, quantity bought |
| Narrowing | Order status, last so many days, date range, product attributes |

## 4. Data
- The segment, website, customer and event tables keep their names, columns and values.
- Condition types keep their stored names, so no segment or price rule is rewritten.

## 5. Where it differs from Commerce
Compared with the same customers, carts and orders on both stores.

| Case | Commerce | The module |
|---|---|---|
| "Default address is not" | The "not" is ignored | The same, so members do not change |
| Wish list "not found", at sign-in | Treated as "found" | "Not found", as its own refresh button does |
| A group inside a group set to "false", at sign-in | Treated as "true" | "False", as its own refresh button does |
| Cart "not found", on refresh | Only customers with an active cart | Everyone without the product, as at sign-in |
| Cart with no product filter, on refresh | Finds nobody | Anyone with something in the cart |
| Cart items of the last so many days | Fails with a database error | Works |
| Sales amount equal to 0, on refresh | Finds nobody | Customers without orders |
| Number of orders "is not" | Fails with an error | Works |
| Guest and a wish list segment | Every guest matches | No guest matches |
| Segment for visitors only, refreshed | Lists every customer | Lists nobody (Commerce shows no button for it) |

## 6. Limits
- A refresh matches one customer at a time. Measured: about 0.4 ms a customer for a segment of eight customer
  conditions, so about 40 seconds for 100,000 customers; order and product conditions cost more.
- Guests are matched while they browse; they are not listed in the admin.

## Change log
- 2026-12-28: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-29: order history and address conditions, recalculation button and nightly run built. Approved by the owner.
- 2026-12-29: all condition types, condition builder, members and export, cart price rule condition, events and
  guest matching built and compared with Commerce. Open Source can now do what sections 3 to 5 describe. Approved by the owner.
