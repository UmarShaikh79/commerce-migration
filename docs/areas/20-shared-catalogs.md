# 20. Shared catalogs

Status: **approved** 2026-12-30. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 18).

## 1. What Open Source already does
Nothing: it has customer groups, but no list of products or categories per group.

## 2. What the customer sees
The module is added when a store has company catalogs, listed products or the feature switched on. It needs
company accounts and category permissions (component 10), which are added with it.

| Who | Sees and buys |
|---|---|
| Group with a catalog | Only the catalog's products and categories: listings, category counts, search, product pages, GraphQL and the cart |
| Guests | What the public catalog holds |
| Group without a catalog | Everything |
| Admins and integrations | Never filtered |

## 3. What the store does with a catalog

| Area | Behaviour |
|---|---|
| Catalog | Name (32 characters), tax class, store, custom or public; its customer group is created and renamed with it |
| Public catalog | Only one. A new public one takes over the guests, the companies and the default group |
| Categories | Ticked per catalog. Closing one also removes the products that are in no other open category |
| Products | Add, remove or replace by SKU, or tick them in a grid; adding a product opens its categories |
| Prices | "SKU,price" or "SKU,price,quantity" lines; a price ending in % is a discount |
| Companies | Ticked per catalog; their users move to its group |
| Copy, delete | A copy gets categories, products and prices. Public cannot be deleted. Companies of a deleted catalog keep its group and then see everything |
| Elsewhere | Product form field; new categories start closed; renamed, copied and deleted products follow |
| Switching off | Saving the B2B settings removes the catalogs' category permissions. Without company accounts it goes off |

The REST routes, their names and the permission ids are the ones Commerce uses.

## 4. Data
All three tables (`shared_catalog`, `shared_catalog_product_item`, `sharedcatalog_category_permissions`) keep
their names, columns and rows. The setting keeps its Commerce path.

## 5. Differences from Commerce

| Difference | Effect |
|---|---|
| Admin screens are one page per catalog, not a step-by-step wizard | Same results, different clicks |
| Prices are imported as lines, not edited in a price grid | Same tier prices |
| The cart accepts only what the customer can see | Commerce's API also accepts public catalog products |
| Switching the feature from the command line changes nothing by itself | Save the settings in the admin once |
| Customer group lists are not split into groups and shared catalogs | Looks only |

## 6. Not checked
- Side by side with a running Commerce B2B store
- A catalog product that sits in no category
- Several websites, and speed with a large catalog
