# 22. Purchase orders

Status: **approved** 2026-12-30. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 20).

## 1. What Open Source already does
Nothing: every checkout places an order.

## 2. What the module adds
The module is added when a store has purchase orders or rules, companies using them, or the feature switched on.

| Case | What happens |
|---|---|
| Any checkout of a company that uses purchase orders | A purchase order is recorded |
| No rule applies, or the role approves automatically | The sales order is placed at once |
| A rule asks for approval | The cart is put away at its prices; nothing is charged; a purchase order waits |
| Last approval, offline payment | The sales order is placed by itself |
| Last approval, online payment | The buyer pays it from the purchase order page |
| Placing fails | The purchase order says so and the buyer can try again |
| Account pages | My, awaiting my approval and company purchase orders; approve or reject one or several, cancel, comment, history, add the items to the cart again |
| Approval rules | On order total, shipping cost or number of products; for all roles or some; approved by the administrator, the buyer's manager or roles |
| Admin | A switch on the company form, and a list of purchase orders |

Company roles keep their Commerce permissions for purchase orders and approval rules. Mails use the store's purchase
order mail settings.

## 3. Data
All ten tables keep their names, columns and rows. Rule conditions, approver types and history lines are written the
way Commerce writes them. The setting keeps its Commerce path.

## 4. Differences from Commerce
- The order is placed while the approver waits, not by a background queue
- A rule made here has one condition; stored rules with several are obeyed, but editing one keeps only the first
- The cart-level APIs (purchase-order-carts) and GraphQL are not offered; the buyer's own list, approve and reject are
- Mails use one simple template; a store's own copies of the Commerce templates are not carried over

## 5. Not checked
- Side by side with a running Commerce B2B store; the copies used hold no purchase order and no rule
- A real payment gateway: payment after approval was tried with a stand-in online method
- Mail delivery, several currencies

## Change log
- 2026-12-28: first draft, written after the first build; approved by the owner.
- 2026-12-29: added API, admin and notice features; the list of what is not built updated. To be reviewed.
- 2026-12-30: role permissions, full rules, automatic placing, account pages and company switch; approved by the owner.
- 2026-12-31: approval followed by online payment tried from holding the order to the placed order. To be reviewed.
