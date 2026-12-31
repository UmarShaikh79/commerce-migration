# 18. Requisition lists and quick order

Status: **approved** 2026-12-30. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 21).

## 1. What Open Source already does
Nothing: no lists, no quick order page. It does not read or remove the two Commerce tables.

## 2. What the module adds
The module is added when a store has a requisition list, or has lists or quick order switched on.

| Case | What happens |
|---|---|
| My Requisition Lists | Create, rename and delete lists, up to the number the store allows (999 unless set) |
| One list | Change quantities, remove, copy or move items, add by SKU, print, download as CSV |
| Change options | The product page opens with the item's choices filled in and saves them back to the list |
| Product page, cart, order | Add the chosen product, the cart or an earlier order to a list |
| Quick Order | Find products by SKU or name, type or upload "SKU,quantity" lines; what cannot be added says why |
| Item that cannot be bought | It stays in the list and shows the reason |
| Settings | B2B Features and Requisition Lists, under the Commerce setting paths and permission id |

Page addresses are `requisition_list/requisition` and `quickorder`. A customer reaches only their own lists.
Suggestions and lists follow shared catalogs and category permissions.

## 3. Data
Both tables keep their names, columns and rows. Magento 2.4.9 gives the text columns its own character set
(utf8mb4), as it does to its own tables.

An item holds a SKU, a quantity and the choices made on the product page. Choices that no longer match the product are
kept as they are; the customer is asked to choose again.

## 4. Differences from Commerce
- Products with options are not configured on the quick order page: add them from their product page
- A file uploaded into a custom option is kept with the item but cannot be downloaded from the list
- APIs cover reading and creating one's lists and adding by SKU; Commerce's GraphQL also changes and deletes them

## 5. To confirm against a running Commerce store
Menu names, and how prices with tax are shown.

## Change log
- 2026-12-28: first draft, written with the first build; approved by the owner.
- 2026-12-29: added API, admin and notice features; the list of what is not built updated. To be reviewed.
- 2026-12-30: list limit, change options, print, CSV export, SKU suggestions and sample file; approved by the owner.
- 2026-12-30: security fix after the audit: the CSV export writes a product code that a spreadsheet would run as text. Asked for by the owner.
