# 26. Dynamic blocks

Status: **approved** 2026-12-29. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 8).

## 1. What Open Source already does
Static CMS blocks only. Content that uses a dynamic block widget fails.

## 2. What the module adds

| Case | What happens |
|---|---|
| Store has dynamic blocks | The module is added, with customer segments |
| Widget already in content or layout | Works unchanged, under the class name Commerce stored |
| Specified blocks | The listed enabled blocks, in the stored order; a block linked to a price rule only while that rule applies |
| Cart price rule related | Blocks of the active cart rules applied to the visitor's cart |
| Catalog price rule related | Blocks of catalog rules for the website and customer group; on a product page only rules that price the product |
| Block limited to segments | Shown only to visitors in one of them |
| Type filter | Leaves out blocks that have types and none of the chosen ones |
| Block of a store view | That content, otherwise the default |
| Rotation | All, or one at a time: random, series or shuffle |
| Cached page | The page holds an empty place; the browser loads the blocks for the visitor |
| Admin | List, form with Page Builder, store view content, related price rules (on the block and on the rule), widget block chooser |
| Page Builder content | The Dynamic Block content type, stored in the same form as Commerce |
| GraphQL | `dynamicBlocks` |

## 3. Data
The five banner tables keep their names, columns and values. Widgets and content keep the class name they stored.

## 4. Differences from Commerce
- GraphQL, type "specified": a block with content for the store view returns that content (Commerce returns the
  default), and a block with no content is left out (Commerce returns it empty).
- Google Analytics promotion tracking belongs to Commerce's tag module and is not built. The two stored columns are
  kept.
- The widget looks for its templates in this module when the admin saves it.

## 5. Tested
- Storefront selection compared with Commerce on made-up data: guests, product pages, a customer in a segment with a
  cart, type filter and order.
- GraphQL compared with Commerce; the only difference is the one above.
- Admin clicked through: add, change, delete, delete several, store view content, Page Builder, related price rules,
  widget with block chooser. Widget, rotation and inline template seen on the storefront.
- Stored blocks, content and widgets of a real store resolved on an upgraded copy. Its own theme is not installed
  on that copy, so the look in that theme is not checked.

## Change log
- 2026-12-28: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-29: content per store view built. To be reviewed.
- 2026-12-29: built in full (price rule modes, type filter, series rotation, browser loading, Page Builder,
  admin screens, GraphQL). Open items closed. Approved by the owner 2026-12-29.
