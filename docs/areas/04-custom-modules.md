# 4. Custom modules

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: the store's own code under `app/code` and `app/design`, and local `path` packages.
Out: third-party extensions (page 5), Composer files (page 3), the database conversion (page 2), building the
replacement components (page 1 and their own pages).

Evidence: **R** = read in two Commerce 2.4.x projects. **C** = read in Magento code. Nothing has been run.

## 2. What we found (R)
- `row_id` appears in few files. Code that uses Commerce and B2B classes appears in many more.
- Company accounts and requisition lists are by far the most used.
- Dependencies sit in `module.xml`, `di.xml`, PHP classes, layout and UI files, templates and JavaScript.
- Themes override templates of Commerce and B2B modules.
- Very little of this can be seen from `composer.json`.

## 3. Principles
1. Change only what the migration needs. Keep each module's style, and do not refactor on the way.
2. Fix on Commerce first whatever can work on both editions.
3. Never delete a module or a feature without a recorded decision. Disabling is recorded too.
4. Same behaviour and screens before and after (page 1).
5. Scripts fix what has one right answer. The local model proposes the rest, one marked block at a time.
6. No client code leaves the machine.

## 4. Order of work

| Phase | Code base | Database | Work |
|---|---|---|---|
| A. Baseline | Commerce, unchanged | Current | Scan the code; record behaviour and screens |
| B. Both editions | Commerce | Current | Replace fixed `row_id` and `entity_id` joins with the link field; remove unused Commerce references; test |
| C. Convert | | Copy (page 2) | Data checks |
| D. Open Source | Community `composer.json` | Converted copy | Disable modules still needing Commerce; then move each to our component as it is built; test |

Community code cannot run on the unconverted database: its attribute queries expect `entity_id`.

**The link field** (C): `MetadataPool` returns `row_id` on Commerce and `entity_id` on Open Source.

```php
$linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
```

## 5. Findings and rules

| Finding | Rule | Action | Phase | Class |
|---|---|---|---|---|
| `row_id` in a query on product, category, page, block or rule tables | `custom.key.link_field` | Use the link field | B | `ai_assisted` |
| `row_id` on a third-party or own table | `custom.key.own_table` | Check by `commerce.key.detect`; add to the page 2 table definitions if it holds staged ids | B | `automatic`, else `decision` |
| `db_schema.xml` key that references `row_id` | `custom.schema.reference` | Propose `entity_id` (`rule_id` for price rules) without the model; CMS keys by hand; convert the values on page 2 | D | `automatic` |
| Commerce or B2B module in `module.xml` or `composer.json`, not used by any code | `custom.dependency.unused` | Remove the reference | B | `automatic` |
| Use of a feature that one of our components replaces | `custom.dependency.component` | Point to our class, plugin target, layout handle or ACL name, from a mapping file | D | `automatic` for names, else `ai_assisted` |
| The same, before that component is built | `custom.module.disable` | Disable the module and record a go-live blocker | D | `decision` |
| Theme override of a Commerce or B2B template | `custom.theme.override` | Rewrite against our component's template; do not carry Adobe markup over | D | `ai_assisted` |
| Code using content staging classes | `custom.staging` | Remove the scheduling use; keep the rest, using component 11 where scheduling is needed | D | `decision` |
| Data patch or setup script using `row_id` | `custom.setup.patch` | Make it use the link field, so a fresh install works | B | `ai_assisted` |
| Anything else naming Commerce code | `custom.unknown` | Report; extend the rules with evidence | | `unsupported` |

Every `decision` here has a fixed default: check and convert, disable and record, or keep without scheduling.
You approve it for the run.

**Mapping file:** `config/components/<component>.yaml` lists each Adobe class, event, handle and route with our
name. It is written together with that component's specification.

## 6. The local model
Used only for `ai_assisted` rules, under the limits already built as a prototype ([boundaries](../boundaries.md)):

- It gets one rule, one file and the marked lines. It has no tools.
- It returns new text for those lines, or `cannot_do`.
- Checks: allowed file, marked lines only, size limit, no dangerous calls, no leftover Commerce references,
  valid syntax. Added for this page: coding standard, static analysis and `setup:di:compile`.
- An answer the checks reject is sent back once, with the reason.
- Every patch is shown to you; `bin/migrate apply` puts the ones you choose on a new branch of the project copy.
- A failed or refused case goes to a person. No second model decides.

In the prototype test the best models solved 7 of 8 synthetic cases, and a wrong patch can pass the checks.
Approval and tests stay mandatory.

## 7. Design pattern and code format
- Changed client code keeps that project's style; only marked lines change.
- New classes in the client project follow page 0 and the module rules in the agent guide.
- The tool: one detector per finding behind a shared interface, collected in a pool.

```php
interface CodeDetectorInterface
{
    /**
     * @return Finding[]
     */
    public function detect(SourceFile $sourceFile): array;
}
```

Rule files are in `rules/custom/`. The prototype's `rules/code/` moves there.

## 8. Verification

| Check | Passes when |
|---|---|
| Scan | No Commerce or B2B name is left without a rule or a record |
| Phase B | The modules work on Commerce exactly as before |
| Build | Compile, static content and `setup:upgrade` succeed on Open Source |
| Tests | Existing tests pass; changed code has a test |
| Behaviour | The recorded scenarios give the same results (page 1) |
| Disabled | Every disabled module is listed as a go-live blocker |

## 9. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Code or database first? | Code that works on both editions first, then the database, then the rest |
| 2 | Which local model? | `gpt-oss:20b`: no wrong patch passed the checks in the test, though it is slower. Configurable |
| 3 | Cloud models on client code? | No |
| 4 | Fix old problems found on the way? | No; list them |
| 5 | Vendor name of our components | Set in the project configuration; the tool stops if it is missing |
| 6 | Build order of components | As in `components.yaml` |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: approved by the owner.
- 2026-12-28: one retry with the check's reason, and the `apply` command (owner approved in chat).
- 2026-12-31: schema key changes proposed without the model; names of features the tool has no component for are listed as unknown. To be reviewed.
- 2026-12-31: theme overrides: an unchanged copy is reported to drop; where the theme changed a listed template, the model proposes our template with the theme's words and classes, and it may run nothing ours does not (`config/templates.yaml`). The `entity_id` join finding is removed: such a join is right on Open Source. To be reviewed.
