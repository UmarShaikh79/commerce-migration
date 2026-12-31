# 23. Admin role limits

Status: **approved** 2026-12-30. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 22).

## 1. What Open Source already does
Nothing: every admin role reaches every website. It drops no column, but reads none of them.

## 2. What the module adds
The module is added when a role is limited to websites or store groups.

| Case | What happens |
|---|---|
| Unlimited role | No change |
| Order, invoice, shipment, credit memo, customer, product, page and block grids | Only the role's websites |
| Order, invoice, shipment, credit memo and customer pages | Open only for records of those websites |
| Products | Open, create and change those sold on the role's websites; only those websites can be chosen |
| Product also sold elsewhere | Changed only in the role's own store views; shared values are kept; no delete |
| Categories | Those under the role's root categories; a shared tree is changed only per store view |
| Sales reports and their exports | Only for one website or store view of the role |
| Every other admin page | Refused, because it cannot be filtered |
| Web API | Refused for a limited admin |
| Admin | Stores > Role Website Limits |

## 3. Data
The three role columns keep their names and values. A limit on store groups is read and kept until the role is saved on the screen.

## 4. Differences from Commerce
- Marketing rules, content editing, configuration, stores, customer creation, other reports and the dashboard are refused
- Product attribute mass update and status mass change are refused; mass delete is open and checked per product
- Panels added by other modules are refused
- Choosers inside an allowed page still list all websites; a foreign choice is dropped or refused on saving
- On a shared product, category assignment and stock are not held back

## 5. Not checked
Side by side with a running Commerce store.

## Change log
- 2026-12-28: first draft, written after the first build; approved by the owner.
- 2026-12-30: product and category editing and sales reports within the role\'s websites; approved by the owner.
