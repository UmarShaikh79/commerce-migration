# 28. CMS page tree

Status: **approved** 2026-12-29 (rewritten after the full build). Follows
[page 0](00-governance-and-code-format.md) and [page 1](01-commerce-modules.md) (component 9).

## 1. What Open Source already does
CMS pages with one flat address each.

## 2. What the module adds

| Case | What happens |
|---|---|
| Store has a page tree | The module is added |
| Address of a node | Opens its page. A node without a page leads to the first node below it |
| Page open only through the tree | Its own address redirects to the node; with no node it gives 404 |
| Trees per place | One for all store views, and own trees per website and store view. A place without its own shows its parent's |
| Menu beside the page | In the content, left or right column; depth, "only children", list type and style; nodes can be left out |
| Page links below the page | Previous, next, numbers, frame and jumps, set per node |
| Head of the page | Chapter, section, previous, next and start links |
| Breadcrumbs | The nodes above the page |
| Main menu | Trees marked for it follow the categories |
| Widget | "CMS Hierarchy Node Link", block and inline; widgets stored by Commerce keep working |
| Admin: Content > Hierarchy | Add pages and nodes, move by dragging or buttons, node settings, copy to other places, delete, use the parent's tree |
| Admin: CMS page form | "Hierarchy" section: put the page under nodes, website root |
| Page renamed or deleted | Node addresses follow; deleted pages leave the tree |
| Store view or website deleted | Its tree is removed |
| Settings | Stores > Configuration > Content Management > CMS Page Hierarchy |

## 3. Data
The `magento_versionscms_*` tables and `cms_page.website_root` keep their names, columns and values.
The setting paths `cms/hierarchy/*` and the admin permission `Magento_VersionsCms::hierarchy` stay.

## 4. Differences kept on purpose
- A switched-off page gives a plain 404. Commerce also shows the tree menu and page links on it.
- A widget pointing at a removed node prints nothing. In the compared Commerce install it emptied the page content.
- The admin tree, the page form section and the widget's node list are own screens, simpler than Commerce's
  (no preview link, no popup tree).
- Deleting a store view does not clean per store view widget texts.
- The lock and increment tables are kept but not used.

## 5. To confirm with real data
The compared stores and the B2C copy have no stored trees, so all tests use made-up trees.

## Change log
- 2026-12-29: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-29: rewritten after the module was completed and compared with Commerce; approved by the owner 2026-12-29.
