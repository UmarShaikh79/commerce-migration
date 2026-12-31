# 21. Negotiable quotes

Status: **approved** 2026-12-30. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 19).

## 1. What Open Source already does
Nothing: a cart cannot be offered at a negotiated price.

## 2. Who may do what
The module is added when a store has quotes, companies allowed to ask for them, or the feature switched on.
A company is allowed on its admin form. Company roles keep their four quote permissions.

| Who | May |
|---|---|
| Buyer with "request, edit" | Ask for a quote, change it, send it back, close or delete it |
| Buyer with "checkout with quote" | Order it |
| Manager with "view quotes of subordinate users" | Read their team's quotes |
| Company administrator | Read every quote of the company |
| Only the buyer who asked | Acts on the quote |

## 3. What the store and the buyer do
| Case | What happens |
|---|---|
| Request | The cart becomes a quote with a name, a message and files; a minimum amount can be set |
| Store opens it | Status turns to open; lines can be resized, removed or added by SKU |
| Offer | Percent off, amount off or new total; shipping price; end date; draft or send |
| Buyer answers | Changes quantities, removes lines, picks another shipping address, sends back, closes |
| Order | The quote becomes the cart at the agreed prices; lines and coupons are locked |
| Decline or expiry | The buyer can still order at list prices |
| Daily jobs | Quotes waiting for the store get more time, others expire; reminders two days and one day before |
| Mails | To the buyer and the sales representative, with the store's quote mail settings |

## 4. Data and settings
The tables keep their names, columns and rows. Attached files move from `pub/media` to `var`, under the same
folder names, on `setup:upgrade`, so no web server hands them out; a deployment must keep and back up that folder.
The settings, permission ids and admin role ids are those of Commerce. A quote is the store's own cart record.

## 5. APIs
Request, send to customer, decline, comments, attachment content, shipping method, prices updated, and the
buyer's own list and accept.

## 6. Differences from Commerce
- One admin page per quote with plain forms; no live recalculation before saving
- Comments are sent with the offer; a saved draft keeps no message
- The history lists who and when with the status, not each changed value
- The cart-level APIs (negotiable-carts, and changing a quote by PUT) are not offered
- Mails use one simple template; a store's own copies of the Commerce templates are not carried over
- Attached files are kept in `var`, not `pub/media`

## 7. Not checked
- Side by side with a running Commerce B2B store
- Status names and stored prices against real quotes; the copy used has only two incomplete ones
- Mail delivery (the test store cannot send), several websites and currencies

## Change log
- 2026-12-28: first draft, written after the first build; approved by the owner.
- 2026-12-29: added API, admin and notice features.
- 2026-12-30: rebuilt with role permissions, files, line changes, shipping, expiry and more APIs; approved by the owner.
- 2026-12-30: security fix after the audit: attached files are kept in var. Asked for by the owner.
