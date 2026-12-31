# 2. Database

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md) and [page 1](01-commerce-modules.md).

## 1. Scope
In: turning the Commerce database structure into the Open Source one, keeping names and rows.
Out: what Commerce features do with their data (page 1 and component pages), third-party tables beyond the
key check (page 5), configuration values (page 6), cutover planning (page 11).

Evidence: **V** = Open Source 2.4.9 schema. **D** = seen in two real Commerce 2.4.x databases, read only.
**C** = read in code. Nothing on this page has been run.

## 2. Principles
1. Work on a copy. The source database is never written to.
2. Same table and column names. No new tables. New columns only where Open Source has them, plus temporary ones.
3. The Open Source `db_schema.xml` is the source of truth for keys, indexes and their names.
4. Never switch foreign key checks off during conversion. A dump restore does so itself.
5. Every step can be run again without changing the result.
6. Scripts make every change and every pass or fail decision. A local agent investigates and proposes (section 9).

## 3. What has to change (D)

| Group | Tables | Change |
|---|---|---|
| Staged entities | `catalog_product_entity`, `catalog_category_entity`, `cms_page`, `cms_block`, `catalogrule`, `salesrule` | Key moves from `row_id` to the entity id; `row_id`, `created_in`, `updated_in` removed |
| Attribute values | `catalog_product_entity_*`, `catalog_category_entity_*`, media gallery, tier price | `entity_id` replaces `row_id` |
| Rule and CMS link tables | `catalogrule_website`, `_customer_group`; `salesrule_website`, `_customer_group`, `_label`, `_product_attribute`; `cms_page_store`, `cms_block_store` | `rule_id`, `page_id` or `block_id` replaces `row_id` |
| Columns that keep their name | `catalog_product_link.product_id`, `_option.product_id`, `_relation.parent_id`, `_super_attribute.product_id`, `_super_link.parent_id`, bundle and downloadable parent columns | Values translated from `row_id` to `entity_id` |
| Entity sequences | six `sequence_*` tables | Replaced by auto-increment |
| Flat and index tables | `*_flat_*`, `*_index*`, `*_idx`, `*_tmp`, `*_replica` | Not converted; rebuilt by reindexing |
| Third-party tables with `row_id` | varies per project | Checked by `commerce.key.detect`, never assumed |

Every foreign key that references `row_id` is `ON DELETE CASCADE` (D). That decides the order below.

Some keys, including third-party ones, point at `entity_id`, which is **not unique** while versions exist, and they
cascade too (D). Deleting an old version would very likely remove rows that belong to the live product or category.

## 4. Order of work

| Step | What happens | Why here |
|---|---|---|
| 1. Preflight | Read only: versions, table prefix, disk space, versions per entity, orphans, unknown `row_id` columns, duplicated unique keys, key detection | Stop before anything changes |
| 2. Copy | Restore a dump, snapshot or physical backup to a working database; remove `DEFINER` clauses from dumps | Protects the source |
| 3. Freeze | No application or cron on the copy; record and drop triggers | Nothing writes during conversion |
| 4. Export | Write non-live and future versions to files | Before anything is deleted |
| 5. Checksum | Record counts and checksums of live data | The reference for verification |
| 6. Remove versions | Drop the foreign keys that point at a non-unique entity id; delete non-live rows, so their `row_id` children cascade; remove their bundle and downloadable rows | The `row_id` keys must still exist, so before step 8 |
| 7. Save references | Copy each translated column to a temporary column | Makes step 9 repeatable |
| 8. Drop old keys | Foreign keys, unique keys and indexes that use `row_id` | They would reject new values |
| 9. Fill ids | Add and fill id columns; translate from the temporary columns | |
| 10. New keys | Swap each primary key in one statement; create Open Source keys, repoint sequence keys and recreate other keys recorded earlier | Fails loudly if data is wrong |
| 11. Clean up | Drop `row_id`, `created_in`, `updated_in`, temporary columns; clear Commerce class references; disable gift card products | Only after step 10 succeeds |
| 12. Sequences | Set auto-increment, drop the six entity sequences | |
| 13. Upgrade | Install the Open Source code, `setup:upgrade --dry-run=1`, then upgrade, move to MySQL 8.4 and reindex | Conversion first, version upgrade second |
| 14. Verify | Section 8 | |

## 5. Rules

| Rule | When | Action | Class |
|---|---|---|---|
| `database.preflight.disk` | Free space is less than three times the database size (an estimate until a rehearsal measures it) | Stop | `automatic` |
| `database.preflight.unknown_row_id` | A `row_id` column is in no rule | Run `commerce.key.detect`; no clear match means report and leave | `unsupported` |
| `database.preflight.duplicate_key` | Rows break a unique key | Keep every row in the copy by making that key non-unique; you decide which rows stay before step 13 | `decision` |
| `database.stage.verified` | A stage that changes data ends | It is done only when its verification passes; the next stage refuses to start otherwise, and rechecks the baseline before writing | `automatic` |
| `database.copy.target` | The working database has the source's name | Stop | `automatic` |
| `database.versions.remove` | Non-live versions exist | Export, then delete, under the `commerce.versions.*` decisions | `decision` |
| `database.versions.protect` | A foreign key points at `entity_id`, or another id that is not unique before conversion | Drop it before deleting versions; recreate it at step 10 | `automatic` |
| `database.versions.links` | Bundle or downloadable rows belong to a removed version | They do not cascade by `row_id`: export and remove them by `row_id` at step 6 | `decision` |
| `database.convert.translate` | A column keeps its name but changes meaning | Fill it from the saved temporary column, never from itself | `automatic` |
| `database.row_id.rekey` | A staged entity or its link table | Add the id, fill it, compare counts, move the key | `automatic` |
| `database.keys.create` | A key or index is needed | Take it from Open Source `db_schema.xml`; keys on Commerce and third-party tables come from the recorded original | `automatic` |
| `database.sequence.replace` | An entity sequence has no keys left pointing at it | As `commerce.dependency.sequence` | `automatic`, after `commerce.structure.remove` |
| `database.upgrade.dry_run` | The dry run would drop something kept | Stop | `decision` |

**Why `database.convert.translate` matters:** old and new ids share the same number range. Updating a column
from its own value a second time, for example after a restart, would silently point rows at the wrong product.

### Own and third-party tables
The tool keeps no list of them. It reads the database and takes a table only when one answer is left.

| What is found | What happens |
|---|---|
| A foreign key into a staged `row_id` | The column is translated, or the table gains the entity id. A narrower number type is widened |
| A `row_id` column without a key | Taken when every value is a `row_id` of exactly one entity. Without values it is left |
| `product_id` or `category_id` without a key, every value an entity id | Left, unless some value would also be a `row_id` of another product: then stop |
| Every value a `row_id`, not every one an entity id | Translated |
| Values matching neither, fitting entity ids at least as well | Left as ids of deleted rows, and counted |

A stop names the table. The owner answers with `--definitions`: `add_id` or `translate` for a `row_id`, `keep` for a
column that holds the entity id already. Columns with another name and no key are not looked at.

An orphan in a converted table is removed, with approval and after export, only when the database's own cascading
key says the column belongs to it.

## 6. Large tables and restart
- Batches by primary key, one short transaction each. Each finished batch is written to the run folder.
- Schema changes (`ALTER TABLE`) cannot be rolled back in MySQL. Each step first reads the current structure and
  skips what is already done.
- Two restore points: after step 2 and after step 5. If a step fails and cannot continue, restore and rerun.
- All changes that rebuild a table go into one `ALTER TABLE`, so it is rebuilt once.
- A rehearsal on production-sized data records the time of every step. That sets the downtime estimate.

### Strategy for large databases
Goal: production does no conversion work and needs no extra memory.

| Technique | What we do |
|---|---|
| Copy without loading production | Start from the latest backup, a storage snapshot or a replica; convert on staging or locally |
| Copy less | Structure only for index, flat, temporary and change log tables; reindexing refills them. All other data is kept |
| Parallel copy | [MySQL Shell dump utilities](https://dev.mysql.com/doc/refman/8.4/en/replication-snapshot-method.html), `mydumper` or a physical backup |
| Batches by primary key | Each batch continues after the last key, is committed and recorded; batch size and pause are settings |
| Cheap column adds | Add columns [instantly](https://dev.mysql.com/doc/refman/8.4/en/innodb-online-ddl-operations.html), then fill them in batches |
| One rebuild per table | Drop and add the primary key in the same statement, with the other key changes |
| Parallel tables | Unrelated tables are converted at the same time, with a set number of workers |

A large store needs a staging server with enough disk. Nothing is promised about duration until a rehearsal on
the real size has timed every step.

### Test data never goes live
Testing creates orders, shipments, payments and pages, and also changes existing rows such as stock, balances,
coupon use and document numbers. We do not try to clean a tested database.

| Copy | What it is | Testing allowed |
|---|---|---|
| Clean copy | Converted and upgraded, saved as a snapshot; cron off, no outside network access | **No** |
| Test copy | Restored from the clean copy, with the test rules of page 6 | Yes; thrown away afterwards |
| Live copy | The recorded run replayed on the latest snapshot (next section) | Only read checks and the live payments |

- **Baseline record:** when a clean or live copy is made, the tool saves each table's row count, highest id and
  checksum in the run folder. It proves which rows existed before anyone tested.
- In the two-phase fallback, the live copy starts from the clean copy. It must match the baseline before
  production rows are added, and afterwards every count must equal the baseline plus what came from production.
- Work to keep from testing, such as settings or new pages, is written as a script or export and applied to the
  live copy. It is never carried over by keeping the tested database.

| Rule | When | Action | Class |
|---|---|---|---|
| `database.baseline.record` | A clean or live copy is made | Save counts, highest ids and checksums | `automatic` |
| `database.baseline.match` | Before production rows are added | Stop if anything differs | `automatic` |

### Cutover: replay the run (detail on page 11)
The rehearsal is recorded, then repeated on the latest data. Nothing tested goes live.

**Run record:** written by the tool, not by a model, so it can be executed again: every step in order with its
settings, the decisions you made, the code version and patches, the schema fingerprint and the time each step
took. The agent may describe it in plain words for you.

| Step | What happens |
|---|---|
| 1. Rehearse | Migrate a snapshot, fix, test, and repeat until a full run passes with no manual step |
| 2. Freeze | Freeze code and settings changes; record the run |
| 3. Cut over | Put the store in maintenance, take the latest snapshot, replay the run |
| 4. Check | Automated checks that only read data; testing that writes uses a throwaway clone |
| 5. Go live | Real credentials, one live payment per method, open the store |

- The replay stops if the source schema, code or decisions differ from the record. No model runs during it.
- The store stays in maintenance from the snapshot to going live, so no order is lost. A snapshot taken the day
  before with the store still open would miss a day of orders.

| Rule | When | Action | Class |
|---|---|---|---|
| `database.replay.match` | Schema, code or decisions differ from the run record | Stop | `automatic` |

**Only if the replay takes longer than the business can be closed**, use two phases instead:

1. Days before: convert and upgrade a snapshot, and test it. Production stays open.
2. From then on, catalogue and content changes are frozen.
3. At cutover: put the store in maintenance and copy only what changed in tables the conversion does not
   restructure, such as orders, customers, quotes, stock, store credit, gift card, reward and number sequences.
4. Reindex, check counts and totals, switch.

This works because entity ids do not change (D). The table list is built per project. Counters inside converted
tables, such as price rule usage, are copied separately. It is a design, not yet tested.

## 7. Design pattern and code format
One class per step behind a shared interface, run in order from a pool. Code follows page 0.

```php
interface ConversionStepInterface
{
    public function isDone(): bool;

    public function execute(): void;
}
```

- `Service/Database/` holds the steps; `ResourceModel/` holds every query.
- Table definitions (old key, new key, link columns) are data in `config/database/`, apart from rules in
  `rules/database/`, so a new table adds a file.
- Open Source key definitions are read from the target project, not typed into the tool.

## 8. Verification

| Check | Passes when |
|---|---|
| Counts | Each table has its old count minus exported versions and their cascaded rows |
| Values | Checksum of `entity_id, attribute_id, store_id, value` equals the one from step 5 |
| Links | Every link, bundle and downloadable row joins the same two entities as before |
| Schema | Shared tables have the columns, keys and indexes of Open Source |
| Leftovers | No `row_id` in converted tables; no foreign key to a missing table |
| Application | Upgrade and reindex finish; admin and storefront show products, categories, CMS content and price rules |
| Repeat | Running the conversion again changes nothing |

## 9. The agent

The model never enforces its own limits. **Code does:** the agent can only call the actions listed here, and
anything else does not exist for it.

| Part | Who does it |
|---|---|
| Run the 14 steps in order | Code. The order never changes, so no model is needed |
| Enforce rules and boundaries | Code |
| Detect gaps | Code: unknown tables and columns, schema differences, class references, orphans, checksum differences |
| Pass or fail verification | Code |
| Explain a gap or a failed check | Agent |
| Find which code writes an unknown column | Agent |
| Propose a new rule, with evidence | Agent; you approve; a script runs it. A proposal is not an `ai_assisted` change |
| Summarise the run for you | Agent |

| Agent may | Agent may not |
|---|---|
| Read table structure, counts and check results | Read customer rows |
| Read the project's code | Write to any database |
| Run fixed, read-only checks by name | Write or run SQL |
| Draft a rule file as a proposal | Activate a rule, skip a step or change a check |

- The model runs locally, so client code and structure stay on your machine.
- A proposed rule must name its evidence, and its check must be run by code before you approve it.
- The agent's explanation can be wrong. It never turns a failed check into a passed one.
- With the agent switched off, the migration gives the same result.

## 10. Tools

Accuracy comes from fixed scripts and checks, not from a model. The database does the heavy work, so the script
language makes little difference to speed.

| Tool | Use | Choice |
|---|---|---|
| Our PHP command line tool | Every conversion and verification step | **Use** |
| `mysqldump` | The working copy and restore points, small databases | **Use** |
| Physical backup, `mydumper` or MySQL Shell | The same, for large databases | **Use**; chosen in the rehearsal. Installing needs your approval |
| `setup:upgrade --dry-run=1`, `setup:db:status`, indexer | Upgrade safety and rebuilding | **Use** |
| [opengento](https://github.com/opengento/magento2-downgrade-ee-ce), [DeployEcommerce](https://github.com/DeployEcommerce/magento2-ee-to-community-tool) | Community conversion tools ([review](../existing-tools-review.md)) | **Cross-check only.** They drop Commerce tables |
| [husseycoding](https://github.com/husseycoding/commercedowngrade) | Community SQL scripts | Review before the rules are built; licence not checked |
| Magento Data Migration Tool | Magento 1 to 2 | Not applicable |
| Python | | Not needed; one language to maintain |
| Local AI model | Investigates and proposes (section 9) | **Use**, without write access. Model chosen later; the conversion does not depend on it |
| Cloud AI models | | Not on client data or code |

**Cross-check:** on a second copy, run a community tool and compare the shared tables with our result. Every
difference must be explained by a rule or fixed.

**Coding assistants** may help write the tool. Cloud ones must never receive client
data or code. Patching code with a local model belongs to page 4.

## 11. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Convert first or upgrade first? | Convert on the source version, then upgrade to Open Source 2.4.9 |
| 2 | Convert in place or on a copy? | On a copy restored from a dump, snapshot or physical backup |
| 3 | Which database server? | Restore and convert on the source's MySQL 8.0, then move to 8.4 at step 13. MySQL 8.4 [by default rejects](https://docs.oracle.com/cd/E17952_01/mysql-8.4-en/ansi-diff-foreign-keys.html) keys on non-unique columns, so restoring the unconverted dump there would fail |
| 4 | `utf8mb3` tables (D) | Open Source declares `utf8mb4` (C). `setup:upgrade` handles its own tables; components convert theirs. The rehearsal times it and checks text keys |
| 5 | Table prefixes | Supported; read from `env.php` |
| 6 | Source versions | Commerce 2.4.x. Rehearse with 2.4.2 and 2.4.5. B2B stores are included |
| 7 | Views | Kept; recreated by the copy without `DEFINER`, then checked after reindex |
| 8 | Records of removed modules in `setup_module` and `patch_list` | Kept, so a component that reuses a table knows its history |
| 9 | Which tools do the conversion? | Our PHP tool; `mysqldump` for small databases, a physical or parallel copy for large ones; community tools only as a cross-check |
| 10 | Python or PHP? | PHP |
| 11 | AI on the database? | A local agent reads structure and proposes. It never writes, reads customer rows or decides |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: added the tools section and decisions 9 to 11.
- 2026-12-27: added the agent's role and limits.
- 2026-12-27: fixed step 6, which could have deleted live rows through keys on non-unique ids; convert on MySQL 8.0 before moving to 8.4.
- 2026-12-27: added handling for very large databases and raised the disk space rule.
- 2026-12-27: added the strategy for large databases and the two-phase cutover.
- 2026-12-27: consistency review: primary key swap, third-party and sequence keys, class references, money tables at cutover, local model wording.
- 2026-12-27: approved.
- 2026-12-27: B2B stores are in scope; status back to draft.
- 2026-12-27: approved by the owner.
- 2026-12-27: added clean, test and live copies and the baseline record; status back to draft.
- 2026-12-27: replaying the recorded run on the latest snapshot is the main cutover; two phases only if too slow.
- 2026-12-27: approved by the owner.
- 2026-12-27: added the duplicate key check, found on a real copy where a restore stopped on it; status back to draft.
- 2026-12-27: every data stage is gated by its own verification; `copy` runs it itself.
- 2026-12-27: approved by the owner.
- 2026-12-30: own and third-party tables are detected (section 5), orphans under their own cascading key are
  removed with approval.
- 2026-12-30: approved by the owner.
- 2026-12-31: indexers that watch a table still to be created are paused while `setup:upgrade` runs, dry run
  included, and switched on again after it. To be reviewed.
