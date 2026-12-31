# 25. Related product rules

Status: **approved** 2026-12-29. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 7).

## 1. What Open Source already does
Related, up-sell and cross-sell products linked by hand on each product.

## 2. What the module adds

| Part | What happens |
|---|---|
| Store has rules | The module is added, with customer segments |
| Product page | Related and up-sell lists show hand picked and rule products |
| Cart page | Cross-sells of the product added last first, then of the rest of the cart |
| Rules | Highest priority first, within dates, for everyone or the visitor's segments, each up to its result limit |
| List settings | Which products show, how many (at most 20) and rotation, in Stores > Configuration > Catalog |
| Product settings | A product can set which related and up-sell products show and how many |
| Admin | Catalog > Related Product Rules, with both condition builders |

## 3. Conditions

| Tree | Can test |
|---|---|
| Products that show the rule | Categories and product attributes, in nested all, any and "not true" groups |
| Products to display | The same, with a fixed value or the value of the product shown; "child of" categories; price as a percentage |

## 4. Data
The rule, segment and matched product tables, the product settings, the store settings and the stored condition
type names keep their names and values. Nothing is converted.

## 5. How it was checked
- The same rules and products on a Commerce and an Open Source test store: 111 cases show the same products.
- The matching of products to rules agrees with the results a real Commerce store had stored.

## 6. Behaviour kept as it is in Commerce

| Behaviour | What it means |
|---|---|
| "Same as" and "child of" categories | They compare with the category named in the rule's own conditions, not with the categories of the product shown; a rule without one finds nothing for "same as" |
| Multi-select "contains the same as" | Finds nothing when the product shown has two or more values |

## 7. Where it differs from Commerce

| Difference | Why |
|---|---|
| Matches are worked out when the page is built, not stored by an indexer | Nothing to reindex; a page is cached as before |
| A condition on an attribute that no longer exists is left out | Commerce stops with a database error |
| More products match a rule than its limit | Neither defines which are taken, and the two databases can pick differently |

## 8. Not covered
- Commerce has no API for these rules, so none is added.

## Change log
- 2026-12-28: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-29: shuffle rotation built; approved by the owner 2026-12-29.
- 2026-12-29: rebuilt with all condition types, Commerce's ordering, rotation and cart behaviour, settings,
  product settings and the full admin form; compared side by side; approved by the owner 2026-12-29.
- 2026-12-29: theme note removed; the owner's decision is to build for standard Magento themes.
