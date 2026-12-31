# 15. Reward points

Status: **approved** (2026-12-29). Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 3).

## 1. What is kept
`magento_reward`, `_history` and `_rate`, the point and amount columns on quote, order, invoice and credit memo,
and the settings under `magento_reward/`. Same names, same rows.

## 2. Behaviour
| Case | What happens |
|---|---|
| Purchase | A fully paid order earns on what was paid for goods, by the money to points rate, in full steps. Once |
| Other actions | Registration, first newsletter signup, approved review, accepted invitation, the invited customer's orders (first or each), cart price rules. Each with Commerce's limits |
| Cart and checkout | A signed in customer switches points on. Money and points count in full steps of the rate. Kept on cart merge |
| Order placed | Points are taken before payment, with the row locked. Too few stops the order |
| Order fails or is canceled | The points not invoiced are returned, also when a several address checkout fails |
| Credit memo | "Refund Reward Points" returns all spent points or a typed number |
| Taking back | Each refund takes back the share the order no longer earns, also partial ones. Money put on store credit does not count as refunded. Cart rule points go back when every item is refunded |
| Expiry | A nightly job takes out points not spent before their date (static or dynamic), oldest used first |
| Maximum balance | No change takes a balance above it |
| Account page | Points, their worth, the history and the chosen landing page |
| Admin | Balances, add or remove points, exchange rates (also delete), points field on cart price rules, all settings |
| Several addresses | Offered on the billing step; each address takes what is left |
| Website deleted | Balances stay with their currency |
| Emails | Balance change and expiry warning; each customer switches them on or off |
| GraphQL and REST | Commerce's names |

## 3. Differences from Commerce
| Ours | Commerce | Why |
|---|---|---|
| A refund through the API returns the spent points | Returns none | The customer would lose them |
| A canceled, partly invoiced order returns the part not invoiced | Returns all | The invoiced part was paid with points |
| The points box on a credit memo starts ticked with all points | Admin fills it in | The usual choice |
| A cart rule's history row also records what was taken back | Does not | It is not taken twice |

## 4. Compared with a running Commerce store (2026-12-29)
Earning, partial and full refunds, refund to store credit, odd balances, cart totals API, newsletter, review,
invitations, cart rules, maximum balance, expiry, several addresses, two currencies, emails, REST and GraphQL were run on
both and their history rows compared. Email wording and page layout are our own.

## Change log
- 2026-12-28: first draft, written with the first build.
- 2026-12-28: approved by the owner.
- 2026-12-29: added API, admin and notice features; the list of what is not built updated. To be reviewed.
- 2026-12-29: compared with a running Commerce store; action numbers corrected, emails, several addresses and API names added. To be reviewed.
- 2026-12-29: approved by the owner.
- 2026-12-29: compared every reward points hook with Commerce. Built the point actions, shared refunds, point rounding,
  expiry rows and the missing API amounts and settings. To be reviewed.
- 2026-12-29: approved by the owner.
