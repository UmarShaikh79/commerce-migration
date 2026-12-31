# 19. Category permissions

Status: **approved** 2026-12-30. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 10).

## 1. What Open Source already does
Nothing: every category and product is shown to everyone.

## 2. What the module adds
The module is added when a store has permission rows or has the feature switched on.

| Case | What happens |
|---|---|
| Browsing denied | The category page and product page send the visitor to the landing page; the products leave listings, search, filters, links and the menu |
| Price denied | No prices, no price filter, cannot be bought |
| Adding to cart denied | No add to cart button, adding is refused, already added items leave the cart, the order is refused |
| Inheritance | A category takes its parent's value for what it does not state; rows for all groups and for one group are inherited separately |
| Product in several categories | Open when any of its categories with a rule allows it; categories without a rule do not count |
| Category being browsed | Its own rule decides for the products listed or opened in it |
| Search denied for a group | No search box; search pages go to the landing page |
| Admins and integrations | Never filtered |
| Admin | "Category Permissions" section on the category form; a list of all rows under Catalog > Inventory |
| Settings | As in Commerce: who may browse, see prices and buy, landing page, groups that may not search |

## 3. Data
The table keeps its name, columns and rows. Settings keep their Commerce paths and defaults. Values: -1 allow,
-2 deny, 0 as the parent.

## 4. Deliberate differences
- Commerce keeps a permission index; the module works the rules out when a page is built, so nothing needs
  reindexing after a change.
- Hidden products are left out of the search query by their ids. A very large hidden list makes searches slower.
- A removed cart item is also reported on the page.
- The list of all rows is extra.

## 5. Not checked
- Speed with many visitors at once, or more than 40,000 products
- The Elasticsearch adapter in a running store

## 6. Checked
The stored values and the combining rules: identical to Commerce's own index for 193 random sets of rules and
settings, for every category, group and product.

The standard OpenSearch adapter and ElasticSuite in a running store: listings, search and GraphQL leave out the
hidden products. With 40,000 products, 500 categories and up to 87% hidden, pages took at most 0.1 seconds longer
than with the module off (one visitor, full page cache off).

## Change log
- 2026-12-28: first draft, written after the first build; approved by the owner.
- 2026-12-29: price hiding and the category list built. To be reviewed.
- 2026-12-30: rewritten after matching Commerce rules; approved by the owner 2026-12-30.
- 2026-12-30: standard search and large-catalog speed checked; a missing-class fault in the wiring fixed.
