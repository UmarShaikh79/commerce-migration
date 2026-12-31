# 16. Company credit

Status: **approved** (2026-12-29). Follows [page 0](00-governance-and-code-format.md),
[page 1](01-commerce-modules.md) (component 17) and [page 13](13-company-accounts.md).

## 1. What is kept
`company_credit` and `company_credit_history` with their rows, the settings under `payment/companycredit/`, and the
method code `companycredit` on existing orders. It is added when a company has a limit, a balance or history.

## 2. Behaviour
| Case | What happens |
|---|---|
| Company created | It gets a credit account with a limit of 0, and an "allocated" history entry |
| Limit change | History only when the limit, the "may exceed" choice or the currency changes. An empty limit clears it |
| Checkout | "Payment on Account" is offered to a member allowed to use it, of a company that may order. It shows the available credit and takes a "Custom Reference Number" |
| Over the limit | The method stays visible with a message and Place Order is disabled, unless the company may exceed |
| Order placed | The company owes the amount, with the company row locked. The history carries order currency, rates and reference |
| Order from the admin | Same method, with the available credit and the reference number |
| Order fails | The amount is reverted |
| Order canceled | What was not invoiced is returned. Nothing for a pending or rejected company |
| Credit memo | Lowers what is owed, for an approved or blocked company only. The button reads "Refund to Company Credit" and store credit is not offered |
| Returns | "Store Credit" is not offered as a resolution for an order paid on account |
| Order comments | Charged, reverted and refunded amounts are written on the order |
| Orders from before | The company is found through the history entry of the order |
| Account page | Balance, available credit, limit and paged history, for members allowed to see it |
| Company page (admin) | Currency, limit, may exceed and reason; record or correct a reimbursement; the history |
| Company list (admin) | Outstanding balance, credit limit and currency columns, sortable and filterable |
| Company Credit (admin) | The same tasks, plus converting a company to another website base currency with a rate |
| Emails | Allocated, limit updated, reimbursed, refunded and reverted, to approved companies; settings under Stores > Configuration > Company Credit Emails |
| REST and GraphQL | The `/V1/companyCredits` routes and the `company.credit` / `credit_history` fields, with the same names |
| Credit in another currency | History keeps the rates as Commerce does, and shows both amounts with the rate |
| Currency no longer a base currency | A warning after the currency settings are saved or a website is deleted, and a notice on the company page |
| Currency change through the API | Without a rate of its own, the store's rate is used |
| Deleted customer | Their entry in the history keeps no user |

The balance is negative while the company owes money, as the existing rows store it.

## 3. Differences from Commerce
- Canceling a partly invoiced order returns only the part not invoiced; Commerce returns the whole total.
- A deleted customer clears only history entries made by a customer; Commerce clears any entry with the same number.
- A refused credit currency has its own message.

## 4. Not built
Nothing known.

## 5. Confirmed against a running Commerce store
The history `type` numbers, the `user_type` of entries, and the same scenarios run on both stores, including a
second website with its own base currency.

## Change log
- 2026-12-28: first draft, written with the first build.
- 2026-12-28: approved by the owner.
- 2026-12-29: added API, admin and notice features; the list of what is not built updated.
- 2026-12-29: compared with Commerce and completed: limit history, checkout, admin screens, emails, REST, GraphQL, currency change and reimbursements.
- 2026-12-29: approved by the owner.
- 2026-12-29: second currency compared side by side; rates, amount display and the currency warnings added. Approved by the owner.
