# 5. Third-party extensions

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: extensions bought or downloaded from vendors, installed with Composer or placed in `app/code` or `app/design`.
Out: your own modules (page 4), Composer mechanics (page 3), payment and shipping behaviour (pages 7 and 8),
connections to other systems (page 10).

Evidence: **R** = read in two Commerce 2.4.x projects. Nothing has been run or confirmed with a vendor.

## 2. What we found (R)
- Each project has more than sixty installed extension packages from over a dozen vendors, plus others in `app/code`.
- A few name Commerce modules, and very few require them in Composer.
- A few use `row_id` without asking for the link field. Those break on Open Source.
- Some have their own tables with keys to products and categories.

## 3. Principles
1. Keep the feature. Change the package only as far as the edition requires.
2. Vendor code is not edited in place and is not given to any model.
3. Extension tables and rows are kept.
4. A licence must allow the use on Open Source. We never work around a licence check.
5. Nothing is removed without a record. A missing feature blocks go-live until you decide.

## 4. Order of work

| Step | What happens |
|---|---|
| 1. Inventory | List every extension: package, version, source, enabled or not, tables |
| 2. Scan | Commerce references, `row_id` use, Composer requirements, keys into converted tables |
| 3. Match | For each one, the version and edition that support Open Source 2.4.9 and PHP 8.4 |
| 4. Report | One line per extension with its rule and action |
| 5. Approve | You approve the list and the licences before anything is downloaded |
| 6. Apply | On the converted copy, phase D of page 4 |
| 7. Test | Section 8 |

Versions change only in phase D, because a version for 2.4.9 may not run on the current store.

## 5. Rules

| Finding | Rule | Action | Class |
|---|---|---|---|
| Disabled in `config.php` | `extensions.disabled` | Leave the code out, keep its tables | `decision` |
| Vendor has an Open Source edition supporting 2.4.9 | `extensions.edition.install` | Use it, at the lowest version that supports 2.4.9 | `decision` |
| The installed version does not accept the target | `extensions.missing` | List it: find a newer version, or leave it out and keep its tables | `decision` |
| `row_id` used without the link field | `extensions.row_id` | Use a fixed vendor version; otherwise a reviewed patch file written by a person | `decision` |
| Optional link to a Commerce feature | `extensions.commerce.optional` | Leave the vendor's Commerce add-on package out; confirm with compile and tests | `decision` |
| Needs a Commerce feature we rebuild | `extensions.commerce.bridge` | A module of our own connects it to our component; until then the link is off and recorded | `decision` |
| Own table holding `row_id` values | `extensions.table.row_id` | Check by `commerce.key.detect`; add to the page 2 table definitions | `automatic`, else `decision` |
| Key from an extension table to a converted table | `extensions.table.key` | Keep and repoint it, as page 2 does | `automatic` |
| Code cannot be read, for example encoded files | `extensions.unreadable` | Report; the vendor must confirm support | `unsupported` |

**Replacing a missing extension**, in this order: a newer version from the same vendor, another vendor's
extension, our own module, or dropping the feature. A replacement must support 2.4.9 and PHP 8.4, have a usable
licence, pass the same parity list (page 1), and keep or import the existing data.

## 6. Licences
- Many vendors license by edition and domain. Each licence is confirmed with the vendor before installing.
- Keys stay in `auth.json` or the store configuration. The tool and the agent never read them.
- The report records which licences are confirmed; an unconfirmed one blocks go-live.

## 7. Tools, agent and code format

| Job | Who |
|---|---|
| Inventory and scan | Our PHP tool |
| Test resolution | Composer, as on page 3 |
| Find versions and editions | You, from vendor sites; the result is recorded |
| Explain errors | The local agent, from error messages and the report only |

Detectors follow the design on page 4 and use the same `Finding` data object. Rules are in `rules/extensions/`.
The project's answers are recorded in the run folder, one entry per extension:

```yaml
package: vendor/example-module
installed_version: 1.2.0
target_version: 2.0.1
rule: extensions.edition.install
licence_confirmed: false
```

## 8. Verification

| Check | Passes when |
|---|---|
| Coverage | Every installed extension has a rule and a recorded result |
| Build | Compile and `setup:upgrade` succeed with the new versions |
| Tables | Row counts are unchanged; keys point at existing rows |
| Features | Each extension's parity list passes on the converted store |
| Licences | All confirmed |

## 9. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | May a model change vendor code? | No |
| 2 | Upgrade extensions while still on Commerce? | No; in phase D |
| 3 | Missing extension? | Leave out and block go-live; replace in the order of section 5 |
| 4 | Disabled extensions? | Not carried over; their tables are kept |
| 5 | Who confirms licences? | You, with each vendor |
| 6 | Vendor code in `app/code`? | Treated as third-party when its vendor is not in your own vendor list in the project configuration |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: approved by the owner.
- 2026-12-31: `extensions.missing` is built as a version check: `assess --target` lists each extension whose
  installed version does not accept the target's PHP or Magento packages. To be reviewed.
