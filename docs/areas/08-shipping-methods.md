# 8. Shipping methods

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: carriers and rates at checkout and in admin, table rates, store pickup, stock sources as far as shipping uses
them, past shipments and tracking, and B2B limits on a company's shipping methods.
Out: general extension handling (page 5), settings (page 6), other systems that receive shipments (page 10).

Evidence: **R** = read in two Commerce 2.4.x projects and databases; only names and counts. **C** = read in an
Open Source 2.4.9 lock file. Nothing has been run or confirmed with a carrier.

## 2. What we found (R)
- Store pickup and own delivery methods carry most orders. Vendor and built-in carriers are also used.
- Table rates can be large, well over a hundred thousand rows.
- Own modules add delivery methods, delivery times and shipping rules.
- B2B limits which shipping methods a company may use.
- Tables of a removed shipping extension are still in one database.
- Open Source 2.4.9 includes flat rate, table rate, free shipping, FedEx, UPS, USPS, DHL and store pickup (C).

## 3. Principles
1. A customer sees the same methods and the same price for the same cart and address.
2. Shipments, tracking numbers, rates and sources are kept unchanged.
3. Finding and reporting needs no approval. You are asked only when something would be removed.
4. A test copy uses carrier test mode or is cut off from carriers, and creates no real labels.
5. A method that is not proven to work blocks go-live.

## 4. Journey of one shipping method

| Step | Code (our tool) | Agent | You |
|---|---|---|---|
| 1. Find | Reads effective configuration, methods on orders, shipments, rates | | |
| 2. Classify | Gives each method one rule | Explains a method that matches no rule | |
| 3. Capture | Saves test carts with their rates from the current store | | Choose extra carts that matter |
| 4. Prepare | Installs packages on the converted copy | Explains build errors | Test credentials; vendor licence |
| 5. Adapt | Code changes under page 4 | Proposes a patch | Review patches |
| 6. Compare | Runs the same carts, compares methods and prices | Explains a difference | |
| 7. Cutover | Replays the run (page 2) and compares counts | | Live credentials; check one real label |

**Rate capture is the important step.** Once the Commerce store is gone there is nothing to compare against.
Carriers that quote live prices can change between runs, so for them the methods must match and price
differences are reported, not failed.

## 5. Rules

| Method or data | Rule | Action | Class |
|---|---|---|---|
| Built into Open Source | `shipping.core.keep` | Keep configuration and data | `automatic` |
| Table rates | `shipping.tablerate.keep` | Keep rows; compare counts and checksum | `automatic` |
| Vendor carrier extension | `shipping.vendor.version` | Page 5; installed under the page 3 Composer approval | `automatic` |
| Own delivery module | `shipping.custom.port` | Change under page 4 | `ai_assisted` |
| Company shipping limits (B2B) | `shipping.company.keep` | Component 16 provides them; go-live blocker until built | `automatic` |
| Shipments and tracking of a method that is gone | `shipping.history.keep` | Keep; check the order opens in admin | `automatic` |
| Tables left by a removed extension | `shipping.leftover.keep` | Keep untouched and report | `automatic` |
| Method without a working version | `shipping.missing` | Go-live blocker | `unsupported` |
| Removing a method or its data | `shipping.method.drop` | Only if you ask for it | `decision` |

Shipment number sequences are never touched (page 1).

## 6. Cutover
- Orders not yet shipped must be shippable on the new store; the tool lists them by method.
- Carrier accounts, pickup locations and source settings stay the same.
- Systems that push tracking numbers are paused during maintenance and checked afterwards (page 10).

## 7. Verification

| Check | Passes when |
|---|---|
| Data | Shipment, track, table rate and source rows match |
| Rates | Each saved cart shows the same methods, and the same prices for fixed rates |
| Pickup | Locations appear and an order can be placed |
| Label | A test label is created for each carrier that prints them |
| Old orders | An order of every method opens with its tracking |
| Restrictions | A company sees the same methods as before |

## 8. Code format
One check per method behind a shared interface, collected in a pool. Saved carts are data objects in the run
folder. Rules are in `rules/shipping/`.

```php
interface ShippingMethodCheckInterface
{
    public function supports(ShippingMethod $method): bool;

    public function assess(ShippingMethod $method): ShippingFinding;
}
```

## 9. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Approval of the shipping report? | None |
| 2 | Change carriers during migration? | No |
| 3 | How are rates proven? | Saved carts, captured before and compared after |
| 4 | Which carts? | Built from real order shapes by weight, total, region and method, plus any you add |
| 5 | Customer addresses in saved carts? | Region and postal prefix only; no names or street |
| 6 | Live carriers with changing prices? | Methods must match; price differences reported |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: approved by the owner.
- 2026-12-31: a store's own payment methods, carriers and web API routes are found by their settings and listed. To be reviewed.
