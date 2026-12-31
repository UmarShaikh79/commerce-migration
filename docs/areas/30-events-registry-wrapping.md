# 30. Sale events, gift registry and gift wrapping

Status: **approved** 2026-12-29. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 12).

## 1. What Open Source already does
Nothing of the three: categories are always open, there are no registries and no wrapping.

## 2. What the modules add

### Sale events
| Case | What happens |
|---|---|
| A category, or a parent of it, has an open event | Its products can be bought; the category and product pages count down |
| The event is upcoming or closed | Products cannot be added; lines already in the cart are stopped with a message |
| Status over time | Stored by a job that runs every minute |
| Order | Each order line keeps the event it was bought in |
| Admin | Marketing > Events (list, form, image), and Add/Edit Event on the category form |
| Widget and settings | Event lister widget; the settings keep their paths |

### Gift registry
| Case | What happens |
|---|---|
| Owner | Account > Gift Registry: types and their fields, people, event date, shipping address |
| Filling | Product page, cart, wish list, or by SKU; the same choice again raises the quantity |
| Sharing | Invitation emails with a link, at most the number set in the settings |
| Guests | Search by first and last name, email or registry number; add wished items to the cart |
| Checkout | A signed-in buyer can send the gift to the registry's address without seeing it |
| After the order | Bought quantities are counted and the owner is told by email |
| Hidden address | Buyer pages and emails show a notice instead; the admin panel shows the address |
| Admin | Customers > Gift Registries: list, delete, rename and order the types |

### Gift wrapping
| Case | What happens |
|---|---|
| Choosing | On the cart page: wrapping for the order and per line, gift receipt, printed card |
| Totals | Cart, checkout, order, invoice, credit memo, their emails and prints, with tax |
| Product | "Allow Gift Wrapping" and "Price for Gift Wrapping" per product |
| Reorder | The choice is copied |
| Admin | Stores > Gift Wrapping: designs with price, image and websites; settings keep their paths |

## 3. Data
The `magento_catalogevent_*`, `magento_giftregistry_*` and `magento_giftwrapping*` tables keep their names,
columns and values. The `gw_*` amounts stay on quotes, orders, invoices and credit memos. The event and
registry links stay on cart and order lines.

## 4. Deliberate differences from Commerce
- Wrapping of a line is billed per unit on each invoice and credit memo. Commerce bills it all on the first
  invoice that has the line, so units invoiced later are lost.
- A product of a closed sale is refused also when the request is forged; Commerce adds it and then complains.
- A buyer whose shipping goes to a registry must enter their own billing address.

## 5. Not built
- Shipping to a registry for guest buyers
- Wrapping choice on the admin order screen and in multi-address checkout
- A region drop-down on the registry form (the typed state is checked instead)
- API and GraphQL for all three

## 6. To confirm against a running Commerce store
- Category listings during events: the Commerce test copy could not build its search index.
- Wrapping amounts: the Commerce test copy has no wrapping module, so Commerce's code was read only.

## Change log
- 2026-12-29: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-29: rewritten after the three modules were completed; approved by the owner 2026-12-29.
