# 7. Payment methods

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: payment methods at checkout and in admin, past payments, saved cards, open authorizations, credit-based
payments and how payments behave at cutover.
Out: component internals (component pages), general extension handling (page 5), settings (page 6).

Evidence: **R** = read in two Commerce 2.4.x projects and databases; only method names and counts. Nothing has
been run or confirmed with a payment provider.

## 2. What we found (R)
- Card gateway methods through a vendor extension, PayPal, a financing provider and offline methods.
- Company credit and purchase order (B2B), and paying with reward points through the store's own modules.
- Saved cards and PayPal billing agreements exist. Many saved cards are inactive or expired.
- Many authorizations are still marked open, and many orders are not finished.
- Custom modules restrict which methods a company or user may use.

## 3. Principles
1. Every method available today is available after the migration, with the same checkout steps.
2. Payment history, tokens and transaction ids are kept unchanged.
3. No model sees payment data or changes payment module code. A person does that work.
4. The tool never calls a payment provider and never captures, refunds or voids anything.
5. A test copy uses provider test mode only.
6. A method that is not proven to work blocks go-live.

## 4. Order of work

| Step | What happens |
|---|---|
| 1. Inventory | Methods enabled, methods used on orders, saved cards, agreements, open authorizations |
| 2. Match | For each method: built into Open Source, vendor extension, own module or component |
| 3. Prepare | Install or adapt, on the converted copy |
| 4. Test | Provider test mode, section 7 |
| 5. Cutover | Section 6 |

### Journey of one payment method

| Step | Code (our tool) | Agent | You |
|---|---|---|---|
| 1. Find | Reads enabled methods, methods on orders, token and authorization counts | | |
| 2. Classify | Gives each method one rule from section 5 | Explains a method that matches no rule | |
| 3. Report | One line per method: rule, action, blockers | Summarises | Read it if you want; nothing to approve |
| 4. Prepare | Installs what you approved on the converted copy | Explains build errors | Confirm vendor licence; give test-mode keys in the environment |
| 5. Adapt | | | A developer adapts own payment modules |
| 6. Test | Compares rows and totals, records each result | Explains a failure from the test result | Run or watch the test-mode payments |
| 7. Cutover | Copies payment rows, compares totals | | Capture or void beforehand; one live payment per method |

The agent sees method names, rules, counts and test results. It never sees payment rows or keys.

**What is kept, and what is not**

| Item | What happens |
|---|---|
| Payments on orders, transactions, saved cards, agreements | Kept unchanged, never edited or rejected |
| Method settings and encrypted keys | Kept (page 6); test copies get test mode |
| Vendor or own module version | Replaced by one that runs on 2.4.9 |
| Method with no working version | Not installed; its data stays; go-live blocked |
| Totals that differ between old and new | The run stops; nothing is corrected automatically |

## 5. Rules

| Method or data | Rule | Action | Class |
|---|---|---|---|
| Built into Open Source (PayPal, offline methods) | `payment.core.keep` | Keep configuration and data | `automatic` |
| Vendor gateway or financing extension | `payment.vendor.version` | Page 5; installed under the page 3 Composer approval | `automatic` |
| Company credit | `payment.component.company_credit` | Component 17; go-live blocker until built | `automatic` |
| Purchase order with approval (B2B) | `payment.component.purchase_order` | Component 20; the plain Open Source method is not a replacement | `automatic` |
| Store credit, gift card, reward points | `payment.component.balance` | Components 1 to 3 | `automatic` |
| Own payment module | `payment.custom.port` | Reported; a developer adapts it | `unsupported` |
| Method on old orders that no longer exists | `payment.history.keep` | Keep the rows; check the order opens in admin | `automatic` |
| Saved cards and billing agreements | `payment.token.keep` | Keep rows; same gateway account and encryption key | `automatic` |
| Company or user method restrictions | `payment.restriction.keep` | Keep the rows and the behaviour | `automatic` |
| Method without a working version | `payment.missing` | Go-live blocker | `unsupported` |
| Removing a method or its data | `payment.method.drop` | Only if you ask for it | `decision` |

**No approval is needed to find, keep or report payment methods.** The report is information. You are asked only
when something would be removed.

**What counts as in use** is read from all of: the effective configuration (stored values, module defaults,
`env.php` and `config.php`), methods on past orders, saved cards, billing agreements and open authorizations.
The configuration table alone is not enough: a switched-off method can still have open payments.

**Test credentials** are the one thing needed from you before testing: enter them in the admin panel of the test
copy, or put them in a file in the run folder, outside git. The tool applies the file without printing it, and
the agent never reads it.

## 6. Cutover
- Capture, void or let expire what you can before cutover. What stays open must be captured on the new store, so
  the tool lists each open authorization with its method and age.
- Keep the same provider accounts, and the same domain so that return and notification addresses still work.
- Put the old store in maintenance before copying orders (page 2). Provider notifications sent during that time
  may fail: after switching, compare the provider's report with the orders.
- Never let both stores take payments at the same time.

## 7. Verification

| Check | Passes when |
|---|---|
| Data | Payment, transaction, token and agreement rows and totals match |
| New payment | Each method authorizes, captures, refunds and voids in test mode |
| Saved card | A card saved in test mode on the new store can be used again |
| Old order | An order of every method opens in admin, with its payment details |
| Restrictions | A company or user sees the same methods as before |
| Live check | One small real transaction per method, done by you after cutover, then refunded |

Live saved cards cannot be tried on a test copy, because it runs in test mode. They are covered by the live check.

## 8. Code format
One check per method behind a shared interface, collected in a pool. Rules are in `rules/payment/`.

```php
interface PaymentMethodCheckInterface
{
    public function supports(PaymentMethod $method): bool;

    public function assess(PaymentMethod $method): PaymentFinding;
}
```

## 9. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | May a model work on payment module code? | No |
| 2 | Change gateway during migration? | No; keep the same providers and accounts |
| 3 | Open authorizations at cutover? | List them; you capture or void what you can beforehand |
| 4 | Saved cards? | Kept as they are; inactive ones too |
| 5 | Who tests live payments? | You |
| 6 | A method with no 2.4.9 version? | Blocks go-live |
| 7 | Approval of the payment report? | None; only removing something needs you |
| 8 | Where do test credentials come from? | You: admin panel or a file in the run folder |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: added the step-by-step journey and what is kept.
- 2026-12-27: removed the report approval; added how use is detected and where test credentials come from.
- 2026-12-27: approved by the owner.
- 2026-12-31: a store's own payment methods, carriers and web API routes are found by their settings and listed. To be reviewed.
