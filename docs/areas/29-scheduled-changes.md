# 29. Scheduled content

Status: **approved** 2026-12-29 (rewritten after the full build). Follows
[page 0](00-governance-and-code-format.md) and [page 1](01-commerce-modules.md) (component 11).

## 1. What Open Source already does
Changes take effect the moment they are saved. Some entities have their own from and to dates (special price,
price rules).

## 2. What the module adds

| Case | What happens |
|---|---|
| Store has updates still to come | The module is added |
| Admin: Content > Scheduled Changes | A named update with a start, an optional end and any number of changes |
| What can change | Product and category attributes per store view; CMS page and block fields; catalog and cart price rule fields |
| Product, category, page, block and rule forms | A "Scheduled Changes" section lists open updates and starts a new one |
| Times | Entered in the store's time zone, stored in UTC |
| Start time reached | The scheduler writes the new values, indexes and cache follow |
| End time reached | The old values are put back |
| One change fails | The update's other changes are put back and it is marked failed with the reason |
| Two updates on the same field and period | The second is refused |
| Running update | Its changes are fixed; only its end can move; it cannot be deleted |

## 3. Data
Two new tables, `commerce_scheduled_update` and `commerce_scheduled_update_change`.

Commerce keeps planned updates as extra versions of each row, which the database conversion removes. Before
that, the conversion step "planned updates" writes every update still to start, or still to end, into the two
tables: what a version holds that the one before it does not. A running update keeps the value to put back.
`staging_update` is kept as it is.

What differs but is no field (tier prices, product links, images, rule conditions and the like) is written in
the update's message, to be checked by hand. So is anything first created inside an update.

## 4. Differences from Commerce
- No preview of the store as of a later date.
- Changes are chosen field by field, not by editing the whole form inside an update.
- Not schedulable: product links, tier prices, images, options, bundle and downloadable parts, websites,
  category products, rule conditions, coupons, design fields.
- The list of updates is a table, without Commerce's timeline.
- Commerce has no public API for staging, so none is added.

## 5. To confirm with real data
The B2C copy has no updates still to come, so carrying over was tested with updates planned in a Commerce test
store.

## Change log
- 2026-12-29: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-29: rewritten after the module was completed and tested with Commerce data; approved by the owner 2026-12-29.
- 2026-12-30: security fix after the audit: saving and deleting accept only a submitted form. Asked for by the owner.
