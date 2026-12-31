# 31. Invitations and email reminders

Status: **approved** 2026-12-29. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 13).

## 1. What Open Source already does
Anyone can register; there are no invitations and no reminder emails.

## 2. What the module adds

| Case | What happens |
|---|---|
| Store has invitations | Account > My Invitations: invite by email; the link leads to registration and records who came |
| Invitation required | Registration without one is refused |
| Inviter group setting | The new account joins the group of the inviter |
| Store has reminder rules | Once a day: a customer whose cart or wish list meets the rule gets one email, then again only on the rule's days, up to the `promo/magento_reminder/limit` a rule a run |
| A rule holds a coupon | A code of the cart price rule is made for the customer and put in the email; the same one next time |
| A rule has nested conditions | All or any, true or false: cart age, amount, item count and quantity, coupon applied, virtual, SKU, store view; wish list age, quantity, sharing, store view |
| A rule has a condition we cannot run | Listed in the admin and not sent at all |
| Admin | Customers > Invitations (invite with a group, send again, cancel) and Marketing > Email Reminders |

## 3. Data
The `magento_invitation*` and `magento_reminder_*` tables keep their names, columns and values. Settings keep
their `magento_invitation/*` paths.

## 4. Not built yet
- Product attribute and subselection conditions
- Editing a rule; delete and add it again

## 5. To confirm against a running Commerce store
The stored condition format of reminder rules and the invitation link format.

## Change log
- 2026-12-29: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-31: coupons, nested conditions, send days, admin invitations; a reminder now goes once unless the rule has send
  days, as Commerce does. To be reviewed.
