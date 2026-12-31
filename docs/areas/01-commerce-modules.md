# 1. Commerce modules

Status: **approved**. Follows [page 0](00-governance-and-code-format.md). No open questions.

## 1. Scope
In: features that exist only in Adobe Commerce, and what happens to their data.
Out, handled on their own pages: the `row_id` conversion (2 Database), Composer packages (3), your custom code
that uses these features (4), vendor extensions (5), admin roles and configuration values (6).

**Our job:** move the data in the correct format and connect it to the right component. Where Open Source has no
component, we build it. Old discrepancies in the data are carried over as they are; we do not explain or repair
them. This includes B2B: whatever the Commerce store uses must work after the migration.

## 2. What changes
The code for these features is not part of Open Source or Mage-OS.

**Principle:** keep the same table names and rows, create no new tables, change only what the schema requires.
Every Commerce table stays in place, empty or not.

Table names come from the MIT [opengento script](https://github.com/opengento/magento2-downgrade-ee-ce/blob/master/scripts/ee.sql)
and are confirmed against two real Commerce databases (one B2B, one B2C, read only).
`magento_bulk`, `magento_acknowledged_bulk`, `magento_operation` and `magento_login_as_customer_log` also start
with `magento_` but belong to Open Source.

| Group | Tables | Kind of data | Component |
|---|---|---|---|
| Store credit | `magento_customerbalance*` | **Money** | 1 |
| Gift cards | `magento_giftcardaccount*`, `magento_giftcard_amount` | **Money** | 2 |
| Reward points | `magento_reward*` | **Money** | 3 |
| Returns (RMA) | `magento_rma*` | Customer records | 4 |
| Order archive | `magento_sales_*_grid_archive` | Order history | 14 |
| Customer and address attributes | `magento_customercustomattributes_*` | Order and quote values | 5 |
| Admin action log | `magento_logging_event*` | Audit records | 14 |
| Customer segments | `magento_customersegment_*` | Marketing setup | 6 |
| Related product rules | `magento_targetrule*` | Merchandising | 7 |
| Dynamic blocks | `magento_banner*` | Content | 8 |
| CMS page hierarchy | `magento_versionscms_*` | Content structure | 9 |
| Category permissions | `magento_catalogpermissions*`, `catalogpermissions_*_cl` | **Access control** | 10 |
| Catalog events | `magento_catalogevent_*` | Sales events | 12 |
| Gift registry | `magento_giftregistry_*` | Customer records | 12 |
| Gift wrapping | `magento_giftwrapping*` | Order option | 12 |
| Invitations, reminders | `magento_invitation*`, `magento_reminder_*` | Marketing | 13 |
| Price rule filters | `magento_salesrule_filter` | Rule conditions | 15 |
| Visual merchandiser | `visual_merchandiser_rule` | Category sorting | 15 |
| Staged content | `staging_update` | Scheduled changes | 11 |
| Scheduled import/export | `magento_scheduled_operations` | Jobs | 15 |
| Support, events, preview | `support_*`, `event_data`, `event_provider`, `quote_preview` | Tooling | 15 (support); others kept only |

**B2B** is a separate set installed on top of Commerce. [Adobe lists 22 modules](https://developer.adobe.com/commerce/webapi/rest/b2b/),
including Company, CompanyCredit, NegotiableQuote, PurchaseOrder, SharedCatalog and RequisitionList.
Tables such as `company*`, `negotiable_quote`, `purchase_order`, `shared_catalog` and `requisition_list` are
present in a real B2B store. **Company credit can hold real balances**, so it counts as money, and company
permission tables can be very large. A store that uses B2B goes live only when the B2B components are built.
No B2B table references `row_id` in the checked databases (D).

Also affected, with no table of their own here: store credit, gift card, reward and gift wrapping **columns** on
quotes, orders, invoices and credit memos; and old orders that contain gift card products.

### Shared tables whose structure changes

Evidence: **V** = read in the Open Source 2.4.9 `db_schema.xml`. **D** = seen in the two real Commerce databases
(2.4.x). **C** = read in the code of a Commerce 2.4.2 project. Page 2 holds the full procedure.

| Table (and its link tables) | Open Source key (V) | Commerce today | Surgical change |
|---|---|---|---|
| `catalog_product_entity` | `entity_id`, auto-increment | D: key `row_id`; `entity_id` present and **different from `row_id`** | pick the live version, make `entity_id` the key |
| `catalog_product_entity_*` values | `value_id`; unique `entity_id, attribute_id, store_id` | D: linked by `row_id`, no `entity_id` column | add `entity_id`, fill, move the unique key |
| `catalog_category_entity` and values | `entity_id` | D: key `row_id` | as for products |
| `catalog_product_link`, `_relation`, `_super_link`, `_super_attribute`, `_option` | hold entity ids | D: hold `row_id` | translate the values |
| `catalog_product_bundle_option` (`parent_id`), `_bundle_selection` (`parent_product_id`), `downloadable_link`, `_sample` (`product_id`) | `entity_id` | C: written with `row_id`, though the foreign key names `entity_id` | translate the values |
| `cms_page`, `cms_page_store` | `page_id` | D: key `row_id` | add `page_id` to the store table, fill, move the key |
| `cms_block`, `cms_block_store` | `block_id` | D: key `row_id` | same, with `block_id` |
| `catalogrule` and website, group | `rule_id` | D: key `row_id` | same, with `rule_id` |
| `salesrule` and website, group, label | `rule_id` | D: key `row_id` | same, with `rule_id` |
| `salesrule_coupon` | `rule_id` | D: already `rule_id` | repoint the foreign key only |

Order for every table: check versions, add column, fill, compare counts, move keys and indexes, then drop
`row_id` on the copy. A leftover `row_id` is not harmless: it is the old key and new rows cannot fill it correctly.

Behaviour to respect:
- One entity can have several versions. The one live at the cutover time is kept; the others are exported to files.
- Scheduled future changes stop happening.
- Public scripts keep the newest version for CMS and catalog, even a future one, but the live one for price rules.
  We use the live one everywhere.
- Some Commerce tables have foreign keys to columns that change. Adjust the constraint; keep the data.

Seen in the real databases (D):
- Many Open Source and third-party tables have foreign keys to Commerce `sequence_*` tables. Every one must be
  repointed before a sequence table can go.
- Database triggers exist on these tables. They are dropped before conversion and recreated by the indexers after.
- Some CMS blocks and price rules have **no live version** at all. They need their own rule, not silent removal.
- Flat category tables and some third-party tables also have `row_id`. Flat and index tables are rebuilt by
  reindexing, not converted.
- A column named `row_id` proves nothing by itself: the Open Source PayPal report table has its own.
- Bundle and downloadable tables: Commerce and Open Source run the same code, which joins these columns to the
  product's *link field* (C). That is `row_id` in Commerce and `entity_id` in Open Source (V). So the values are
  `row_id` and must be translated, although the Commerce foreign key names `entity_id`.

### Unknown tables
1. Report as `unsupported` and leave untouched.
2. The agent may study the schema and code and **propose** a rule, with evidence.
3. You approve it. Only then is it a known rule, run by a script.

The agent reads structure, not customer rows, and never writes SQL that runs without approval.

## 3. Detection
1. Enabled modules from `app/etc/config.php`.
2. Commerce and B2B packages from `composer.lock`.
3. Tables that exist, with row counts, through resource models.
4. Money columns with a value other than zero.
5. Attributes that name a Commerce class.

A `magento_*` table that is in neither Open Source nor this catalogue is reported as `unsupported`.

### Components to build
Each gets its own area page, approved before code. Money comes first. The build status lives in
[components.yaml](../components.yaml); the next component is the lowest order still `to_build`.

| Order | Component | Tables |
|---|---|---|
| 1 | Store credit | `magento_customerbalance*` |
| 2 | Gift cards | `magento_giftcardaccount*`, `magento_giftcard_amount` |
| 3 | Reward points | `magento_reward*` |
| 4 | Returns | `magento_rma*` |
| 5 | Customer and address attributes | `magento_customercustomattributes_*` |
| 6 | Customer segments | `magento_customersegment_*` |
| 7 | Related product rules | `magento_targetrule*` |
| 8 | Dynamic blocks | `magento_banner*` |
| 9 | CMS page hierarchy | `magento_versionscms_*` |
| 10 | Category permissions | `magento_catalogpermissions*` |
| 11 | Scheduled content | `staging_update` |
| 12 | Catalog events, gift registry, gift wrapping | `magento_catalogevent_*`, `magento_giftregistry_*`, `magento_giftwrapping*` |
| 13 | Invitations, reminders | `magento_invitation*`, `magento_reminder_*` |
| 14 | Admin action log, order archive | `magento_logging_event*`, `magento_sales_*_grid_archive` |
| 15 | Visual merchandiser, rule filters, scheduled import/export, support | `visual_merchandiser_rule`, `magento_salesrule_filter`, `magento_scheduled_operations`, `support_*` |

| 16 | Company accounts, roles and permissions | `company`, `company_advanced_customer_entity`, `company_roles`, `company_permissions`, `company_structure` and related |
| 17 | Company credit | `company_credit*` |
| 18 | Shared catalogs and company pricing | `shared_catalog*` |
| 19 | Negotiable quotes | `negotiable_quote*` |
| 20 | Purchase orders and approval rules | `purchase_order*` |
| 21 | Requisition lists and quick order | `requisition_list*` |

Admin role scopes belong to page 6.

Scheduled content needs its own design: Commerce does it with `row_id` versions, which the migration removes,
so this component cannot reuse the old mechanism.

### How we build a component without Adobe's code
Adobe Commerce and B2B code is licensed, not open source. The data belongs to the store; the code does not.

| Allowed as a source | Not allowed |
|---|---|
| The store's own tables and rows | Copying, translating or rewriting Adobe code |
| Adobe's public user and developer documentation | Giving Adobe code to a model to write our component |
| How the running store behaves, written down as a specification | Using Adobe's `Magento_` module names or namespaces |
| General patterns seen in other projects | Copying code from a client project |

- Order for each component: specification from data and behaviour, your approval, then code and tests.
- Each specification names its sources.
- Reading Commerce code is limited to the migration facts on pages 1 and 2 (which key a column holds).

**Same experience, our own backend**
Users and admins should not have to learn the store again. Screens, menu positions, steps, field names and options
match what the client has today. The code behind them is ours, with our repositories, services and admin pages.

Each component page starts with a parity list, taken from the running store (screens and screenshots):

| Area | Listed for parity |
|---|---|
| Admin | Menu entries, grids with columns and filters, forms and fields, buttons, mass actions, permissions |
| Storefront and account | Pages, blocks, cart and checkout steps, messages |
| Settings | Every configuration option and its default |
| Background | Emails, cron jobs, indexers, import and export |
| Integrations | REST and GraphQL calls that other systems use, with the same fields where possible |

Screens are built with Magento Open Source's own UI components and the client's theme. Adobe's templates, styles,
icons and text files are not copied. A component is done only when every line of its parity list passes.

**How we prove the behaviour matches**

1. While the Commerce licence is active, run agreed scenarios on a rehearsal copy of the store: for example pay
   partly with store credit, then invoice and refund.
2. Record inputs and results (totals, balances, history rows). These become the test cases.
3. Run the same scenarios on the migrated copy with our component. Results must be equal to the cent.
4. Where old orders already carry amounts, recalculate them and compare.

The checked databases hold no orders that used store credit, gift cards or reward points, so step 4 alone would
test nothing there. Copying or closely rewriting Adobe's code is not a shortcut to this: it stays not allowed.

**What was learned from a reviewed client project** (Commerce without B2B): company features can be built as own
modules, with a company entity, a customer-to-company link, roles with permission rows per company, permissions
declared in configuration and collected in a pool, and services, repositories, mappers and validators. It covers
companies and roles, not credit, shared catalogs or approval rules, and it takes company data from an external
system, so it is a pattern, not a replacement.

## 4. Rules

| Situation | Class |
|---|---|
| Any Commerce table | `automatic`: keep it |
| Feature with no Open Source component | `decision` (recorded: build our own) |
| Money held for customers | `decision`: see Store credit and gift cards below |
| Constraint pointing at a changed column | `automatic`: adjust, keep the data |
| Unknown table | `unsupported` |

### Rules for dependencies, keys and versions

| Rule | When | Action | Class |
|---|---|---|---|
| `commerce.key.detect` | A column may hold `row_id` or `entity_id` | Match the rows against both keys, using the product type where it applies. Translate only if one matches every row. No rows: nothing to translate. Otherwise stop | `automatic`, else `decision` |
| `commerce.key.product_link` | Bundle and downloadable parent columns | Every value must match a `row_id` of the right product type. Translate to that row's `entity_id`, live version only. Any mismatch: stop | `automatic`, else `decision` |
| `commerce.schema.foreign_key` | An old foreign key, index or column is not in the Open Source schema | The tool changes it itself; `setup:upgrade` will not | `automatic` |
| `commerce.schema.whitelist` | A `db_schema_whitelist.json` in the project lists a kept table or column that no module declares | Stop: `setup:upgrade` would drop it | `decision` |
| `commerce.dependency.repoint` | A foreign key points at a `sequence_*` table (D) | Count orphans; point the key at the real id column, keeping its delete rule (`CASCADE` or `SET NULL`). Open Source tables take the key as their `db_schema.xml` declares it | `automatic` |
| `commerce.dependency.orphan` | Rows have no matching id | Carry over unchanged and count them. Where a new key that cascades would refuse one, list it for removal, export it and remove it only with approval; otherwise stop | `automatic`, else `decision` |
| `commerce.wishlist.multiple` | A customer has more than one wish list, or the store has multiple wish lists switched on | Keep every list and item; add our module, which lifts the one-per-customer key and lets shoppers and admins use several lists ([page 35](35-multiple-wishlists.md)) | `decision` |
| `commerce.gift_card.keep` | Gift card products exist | Keep them; the gift card module takes them over | `automatic` |
| `commerce.structure.remove` | Before the staging columns and entity sequences are dropped | One recorded approval per run, listing what is removed and exported | `decision` |
| `commerce.dependency.sequence` | All keys into one of the six **entity** sequences are repointed | Set auto-increment above the higher of the sequence maximum and the table maximum, then drop that table. Never any other `sequence_*` table | `automatic`, after `commerce.structure.remove` |
| `commerce.dependency.class` | An attribute names a Commerce class in its backend, source or frontend model (D: gift card, target rule, returns) | Record the old value, clear the reference, keep the attribute and its values | `automatic` |
| `commerce.dependency.trigger` | Triggers exist on a changed table | Record and drop them, convert, then set the indexer modes again so they are recreated | `automatic` |
| `commerce.versions.live` | An id has exactly one live version | Keep it, export the others | `decision`, once per run |
| `commerce.versions.multiple` | An id has more than one live version | Stop | `unsupported` |
| `commerce.versions.none_live` | Every version has ended (D: CMS blocks, price rules) | Keep the latest version **disabled**, so the storefront does not change; export all | `decision` |
| `commerce.versions.future` | A version starts later | Export with its dates and list it | `decision` |

Each rule is checked afterwards: no foreign key points at a missing table, no orphan was created, one row
per id, and row counts equal the counts before minus the exported versions.

The exception to "drop nothing" is what Open Source cannot work with: non-live versions, the six entity
sequence tables and the `row_id`, `created_in` and `updated_in` columns, all after export.

### Sequence, index and id columns (D)

| Kind | Tables | What to do |
|---|---|---|
| Entity sequences, from staging | `sequence_product`, `_catalog_category`, `_cms_page`, `_cms_block`, `_salesrule`, `_catalogrule` | Repoint keys, set auto-increment, drop. Any other sequence table with keys pointing at it is an unknown table |
| Sales number sequences | `sequence_order_N`, `_invoice_N`, `_creditmemo_N`, `_shipment_N`, `sales_sequence_*` | **Never touch.** They issue order and document numbers |
| Commerce number sequences | `sequence_rma_item_N`, `sequence_purchase_order_N` | Keep for the component |
| Ids in Commerce-only tables | `magento_*` columns such as `product_id`, `category_id`, `rule_id`, `page_id` | **No translation:** none of these tables has `row_id`, and their keys point at entity sequences or their own tables. Columns without a foreign key are matched by `commerce.key.detect` |
| Index tables | `*_index*`, `*_idx`, `*_tmp`, `*_replica`, flat tables | Repoint any key, then rebuild by reindexing; nothing to convert |
| Change logs and triggers | `*_cl`, `mview_state` | Reset, then set indexers again |

### Store credit and gift cards

**Schema (D), compared with Open Source 2.4.9 (V)**

| Part | Commerce | Open Source |
|---|---|---|
| Store credit balance | `magento_customerbalance`: customer, website, amount, currency; plus `_history` | none |
| Gift card account | `magento_giftcardaccount`: code, status, state, balance, expiry, website; plus `_history`, `_pool` | none |
| Gift card product | type `giftcard`, `magento_giftcard_amount`, gift card attributes | none |
| Reward points | `magento_reward`: points per customer and website; `_history`, `_rate` | none |
| Amounts on quote, quote address, order, invoice, credit memo | `customer_balance*`, `gift_cards*`, `reward_*` columns | the tables exist, **these columns do not** |
| Order grid | `refunded_to_store_credit` | column does not exist |

These account tables depend only on customers, websites, attributes and products by `entity_id` (D), not on
`row_id`. So they can stay exactly as they are.

**Strategy**

The tables, columns and rows stay under the same names, in place. We build a component of our own
(`vendor_module_purpose`) for **every** Commerce feature, whether or not a store uses it. Each declares its
tables in `db_schema.xml` and provides the behaviour, written without Adobe code.

| State of the store | Data | Component |
|---|---|---|
| Feature never used | Kept | Built, switched off |
| Old orders carry amounts | Kept | Needed to show them |
| Open balances or points | Kept | Needed before go-live |
| Gift card products | Kept; disabled at once, because Open Source would sell them as simple products | Needed before they are enabled again |

Each component gets its own area page before any code.

### What `setup:upgrade` does with Commerce columns and tables
Answer: **it keeps them.** In Magento 2.4.9, dropping a table, column, index or foreign key is a destructive
operation, and it runs only for names listed in a module's `db_schema_whitelist.json` (C). No Open Source module
lists the Commerce credit, gift card or reward columns or tables. Every rehearsal still runs
`setup:upgrade --dry-run=1` and stops if the log drops anything that should stay.

### Category permissions
- Rows exist: they are kept, and component 10 enforces them.
- The store does not go live until that component is built, or restricted categories would become public.
- The same applies to every component marked `go_live_blocker` in [components.yaml](../components.yaml).

### Moving large tables
See [page 2](02-database.md), section 6. Money totals must match after each table.

## 5. Governance
- Only you record run decisions. Each one stores the group, choice, row count, export file and date.
- A model never reads this data and never decides.
- At cutover, new orders and balances are expected and compared by totals. A new kind of data or new versions that
  no decision covers stop the run.
- Exports contain customer data: kept beside the project copy, never in git.

## 6. Design pattern and code format
One feature class per group behind a shared interface, collected in a pool. A new group adds a class, not an `if`.

```php
interface CommerceFeatureInterface
{
    public function assess(): FeatureFinding;
}

class StoreCreditFeature implements CommerceFeatureInterface
{
    public function assess(): FeatureFinding
    {
        $usage = $this->resource->getUsage($this->definition);

        return $this->findingMapper->map($usage);
    }
}
```

`FeatureFinding` is a data object, the mapper takes one object and returns another, and counts come from a resource model.
Component pages follow this one. Rule ids look like `commerce.gift_card.keep`; rule files live in `rules/commerce/`.

## 7. Verification
- Commerce tables have the same row counts before and after.
- Every Commerce table in the test project appears in the report, in a group or as `unsupported`.
- For money: totals are the same before and after conversion.
- After conversion and each component, the storefront, checkout and admin order view work, including an order that used store credit.
- `setup:upgrade --dry-run=1` drops nothing that should stay.

## 8. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | How are module and table names confirmed? | Confirmed on two real databases. Each run also compares the project's `db_schema.xml` with Open Source |
| 2 | Is B2B migrated? | Yes. We build components 16 to 21 on the same tables |
| 3 | Store credit and gift cards | Same data and behaviour; we build the components |
| 4 | May tables with rows be kept untouched? | Yes, keep every Commerce table |
| 5 | Are category permissions in use? | Use them where they exist; component 10 is recorded to be built |
| 6 | Which id do bundle and downloadable tables hold? | `row_id` in Commerce; translated to `entity_id` |
| 7 | Does `setup:upgrade` keep the extra columns? | Yes; checked on every rehearsal |
| 8 | Which components are built? | All of them, in the order above |
| 9 | Build, buy or copy? | Build our own. Nothing is copied; see below |

Custom tables, if ever needed, are named `vendor_module_purpose`. The tool creates none by default.

## Change log
- 2026-12-27: first draft.
- 2026-12-27: keep all Commerce tables; added table behaviour with evidence levels, unknown tables, store credit options and large table handling.
- 2026-12-27: checked against two real Commerce databases; added what was seen (D) and one unverified conflict.
- 2026-12-27: added dependency, key and version rules, and the store credit and gift card schema comparison and strategy.
- 2026-12-27: missing components are built by us; old discrepancies carried over; sequence, index and id columns researched; sequence rule limited to the six entity sequences.
- 2026-12-27: decided to build all Commerce components; added the list and order; restored the Detection section lost in an earlier edit.
- 2026-12-27: approved.
- 2026-12-27: settled bundle and downloadable keys and `setup:upgrade` behaviour; added components.yaml; no open questions left.
- 2026-12-27: consistency review: aligned classes, triggers, cutover counts and the mapper example with pages 0 and 2; status back to draft.
- 2026-12-27: approved again after the consistency review.
- 2026-12-27: B2B brought into scope (components 16 to 21); added how components are built without Adobe code; status back to draft.
- 2026-12-27: added how component behaviour is proven with recorded scenarios.
- 2026-12-27: components keep the same user experience and features; added the parity list.
- 2026-12-27: approved by the owner.
- 2026-12-28: from a third database: orphans under a cascading key are removed with approval; a table already keyed by the entity id is not translated; no live version keeps the latest one, switched off.
- 2026-12-28: added `commerce.wishlist.multiple`.
- 2026-12-30: `commerce.wishlist.multiple` now builds the shopper and admin side too (page 35).
- 2026-12-28: approved by the owner.
- 2026-12-29: gift card products are no longer disabled, now that the module can sell them; status back to draft.
- 2026-12-29: approved by the owner.
- 2026-12-29: the owner removed the client or lawyer sign-off before release.
