# 14. Store credit

Status: **approved** (2026-12-29). Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 1).

## 1. What is kept
`magento_customerbalance` and `_history`, the amount columns on quote, order, invoice and credit memo, and the
settings under `customer/magento_customerbalance/`. Same names, same rows.

## 2. Behaviour
| Case | What happens |
|---|---|
| Cart and checkout | A signed in customer switches store credit on. It pays what is left after gift cards |
| Order placed | The balance is taken before payment, with the row locked. Not enough credit stops the order |
| Order fails or is canceled | The credit not invoiced is returned |
| Invoice | Takes the part not invoiced yet |
| Credit memo | Returns the invoiced credit first; the rest goes to the payment method |
| Refund to store credit | A tick box and an amount on the credit memo. The amount is the total to put on store credit |
| Order paid in full by credit | It can still be refunded, and closes once all of it is back |
| Customer page | The Store Credit tab shows balance and history, and changes the balance |
| Account page | Balance and history of the customer |
| Admin | List of balances; add or remove credit by customer email |
| Several addresses | Offered on the billing step; each address takes what is left |
| Emails | The balance notice, with Commerce's sender and template settings |
| GraphQL and REST | Commerce's names, also on orders, invoices, credit memos and cart totals |
| Cart given up at payment, merged or emptied | Credit returns; the choice to use it is kept on merge and dropped on empty |
| Dashboard sales figures | Money put on store credit counts as sales |
| Website deleted | Balances stay with their currency; the customer page can delete them |

## 3. Where it differs from Commerce
| Commerce | Ours | Why |
|---|---|---|
| Used credit goes back only when "Refund to Store Credit" is ticked | It always goes back | As page 12: otherwise the money is paid nowhere |
| A typed amount below the used credit returns only that amount | The used credit goes back in full | Same |
| With the box ticked, points paid on an order can also become store credit | Points go back as points | The customer would be paid twice |
| An order canceled after its cart was restored returns the credit twice | It returns it once | The store would lose money |

The order and credit memo refund columns follow the rule above: `customer_balance_refunded` counts used credit that
went back, and `customer_bal_total_refunded` everything put on store credit. Email wording and page layout are our own.

## 4. Compared with a running Commerce store (2026-12-29)
History action numbers, order amounts, refund choices, several addresses, two currencies, emails, REST, GraphQL, the
account page, the admin credit memo, settings and customer page were run on both.

Data: the Commerce store's database went through `copy`, `convert` and `upgrade`. Balance, history, order, invoice,
credit memo and quote totals were identical before and after.

## Change log
- 2026-12-28: first draft, written with the first build.
- 2026-12-28: approved by the owner.
- 2026-12-29: added API, admin and notice features; the list of what is not built updated. To be reviewed.
- 2026-12-29: compared with a running Commerce store; several addresses, emails and API names added. To be reviewed.
- 2026-12-29: approved by the owner.
- 2026-12-29: closing checks. Added the typed refund amount, the automatic tick setting, refunds of orders paid in full
  by credit, the balance form on the customer page, and the return of credit when a several address order fails.
  Fixed: the admin customer edit page did not load. Marked built at the owner's request.
- 2026-12-29: approved by the owner, with the differences in section 3.
- 2026-12-29: compared every store credit hook with Commerce. Added: API amounts, return on a restored cart, merge and
  empty cart handling, dashboard figures, the customer notified flag, deleted websites and orphan balances. Admin order
  totals now show Store Credit below Tax. Orders paid in full by points refund correctly. To be reviewed.
- 2026-12-29: approved by the owner.
