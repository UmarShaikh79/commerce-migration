# 35. Multiple wish lists

Status: **approved** (2026-12-30). Follows [page 0](00-governance-and-code-format.md) and [page 1](01-commerce-modules.md)
(`commerce.wishlist.multiple`). Compared with Adobe's own module, `Magento_MultipleWishlist`, read only and
never copied; a store's changes to it are not part of this page.

## 1. Scope

Open Source allows one wish list per customer. Commerce allows several. The data is kept today and the one-per-
customer key is lifted, but shoppers cannot see or manage more than one list.

In: everything section 3 lists, in our own module. Out: a store's own changes to wish lists (page 4), and any
GraphQL or REST addition (the Commerce module adds none).

## 2. Data

The same `wishlist` table with `name` and `visibility`. No row is changed. The first list of a customer is the
default one.

## 3. What a shopper and an administrator can do

| Area | Behaviour, as in Commerce |
|---|---|
| Settings | `wishlist/general/multiple_enabled` per website and store view, and the number of lists (5 unless set) |
| Lists | Create, rename, make public or private. A name is required and unique for the customer; the limit applies |
| Delete | Any list except the default one, with its items |
| Items | Move or copy one item or several selected ones to another list, with a quantity |
| Add to | On product, listing and cart pages: pick a list or create one on the spot |
| Summary | Header and sidebar counts cover all lists of the website's store views |
| Search | Find public lists by the owner's name (two letters or more for each part) or email, view one, add to cart |
| Widget | A wish list search form for pages and blocks |
| Admin | Customers report of wish lists with CSV and Excel export; the customer page and order creation show the lists |
| Sharing and feed | The shared page and RSS feed name the list |
| Switched off | The added pages answer "page not found" and the store behaves as Open Source does |

## 4. Where ours differs, on purpose

| Difference | Why |
|---|---|
| Copying an item needs it to be in your own list or a public one | Commerce's copy action does not check this, going by its code (not tried). Without the check an item of someone's private list can be copied by its number |
| Search by name looks at the current website only | Commerce limits the email search to the website but not the name search |

## 5. When the module is added

The upgrade adds it when a customer has more than one list, or the store has the setting switched on. A store
with neither gets nothing.

## 6. Verification

- Unit tests for every service: limit, duplicate name, default list, move, copy, ownership, search rules.
- On a test store: each row of section 3 by hand, next to the Commerce store with the same setting.
- Item and list counts per customer are the same before and after.

## 7. Decisions

| # | Question | Proposed |
|---|---|---|
| 1 | Build the whole list of section 3, including public search? | Yes. Public search shows owner names, as Commerce does |
| 2 | Keep the two differences of section 4? | Yes |

## Change log

- 2026-12-30: drafted from Adobe's module.
- 2026-12-30: approved by the owner.
- 2026-12-30: built. Tried on a test store and compared with Commerce for the account page, "Add to" and the
  search form. "Add to Wish List" stays a one-click add with an arrow for the other lists, as in Commerce. The
  account page's own layout differs; what it does is the same.
