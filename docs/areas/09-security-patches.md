# 9. Security patches

Status: **approved** (2026-12-29). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: patches applied to the current store, security fixes for the target, checking the store for compromise before it
is carried over, and keeping the new store patched.
Out: package versions in general (page 3), extension versions (page 5), firewall and hosting (page 11).

Evidence: **R** = read in two Commerce 2.4.x projects; file names and targets. **W** = web search on 2026-12-27,
not checked further. Nothing has been run.

## 2. What we found (R)
- Patches come from four places: `m2-hotfixes`, Adobe's quality patches, Cloud patches and Composer patch files.
- Some hotfix files carry an Adobe patch number; many do not say what they fix.
- Some patch third-party extensions or `app/` code, not only Adobe modules.
- Adobe publishes security bulletins during the year, some as single patch files for the latest release of each
  line (W). The newest found was
  [APSB26-237](https://www.adobe.com/trust/security/products/commerce/apsb26-237.html), 8 December 2026 (W).

## 3. Principles
1. The new store starts fully patched: the latest security release of 2.4.9 plus current single patches.
2. No old patch is copied over without proving it is still needed.
3. A compromised store is cleaned before it is migrated, not after.
4. Patch files are not written or edited by a model.
5. An unexplained patch blocks go-live.

## 4. Order of work

| Step | What happens |
|---|---|
| 1. Inventory | List every patch: source, number, files it changes, why it exists |
| 2. Classify | One rule per patch |
| 3. Check the store | Look for signs of compromise (section 6) |
| 4. Apply | Current release and security patches on the converted copy |
| 5. Test | Section 8 |
| 6. Re-check | Look for new bulletins on the day of the cutover rehearsal and again before cutover |

## 5. Rules for existing patches

| Patch | Rule | Action | Class |
|---|---|---|---|
| Changes only Commerce or B2B code | `security.patch.commerce` | Drop; if our component needs the same behaviour, add it to its parity list | `automatic` |
| Cloud patches | `security.patch.cloud` | Drop | `automatic` |
| Fix already present in the target | `security.patch.included` | Drop, with the proof: the fixed lines in the target | `automatic` when it matches exactly, else `decision` |
| Fix still missing in the target | `security.patch.needed` | A developer rewrites it as a Composer patch with a test | `unsupported` |
| Changes a third-party extension | `security.patch.vendor` | Prefer a fixed vendor version (page 5) | `decision` |
| Changes `app/` code | `security.patch.own` | Already in the code; keep, check under page 4 | `automatic` |
| Purpose unknown | `security.patch.unknown` | Report; someone identifies it | `unsupported` |

Patches published for the target are handled by one more rule:

| Patch | Rule | Action | Class |
|---|---|---|---|
| Published for the new store's release | `security.patch.target` | Check each supplied file against the new store, apply the missing ones, block go-live until none are left | `automatic` |

## 6. Is the current store clean?
Read only, on a copy. Findings are reported; nothing is removed automatically.

| Check | Looks for |
|---|---|
| Admin users and integrations | Accounts nobody recognises |
| Configuration and CMS content | Unexpected scripts, especially around checkout |
| Files | Changed vendor files that no patch explains; executable files in media folders |
| Database | Unknown triggers and scheduled events |

A finding blocks go-live until you record what it is. If the store was compromised, the encryption key and all
passwords and tokens are changed, as an exception to page 6 decision 5. These checks do not prove a store is clean.

## 7. Keeping the new store patched
- One named person watches [Adobe's security bulletins](https://helpx.adobe.com/security/products/magento.html).
- Each release is assessed within a week; actively exploited issues at once.
- Patches are applied on staging, tested, then deployed. `composer audit` runs with every build; a library with a
  fix that the release allows is updated, and the patch check is run again.
- Extensions are watched the same way, through their vendors.

The tool can list what is installed. It works offline, so it does not know about new bulletins.

A person downloads the patch files from the publisher into one folder. The tool then does the rest:

```
bin/migrate security <new store> --patches=<folder>           # reports
bin/migrate security <new store> --patches=<folder> --apply   # applies what is missing
```

| Result | Meaning |
|---|---|
| `applied` | The fix is in the store |
| `missing` | Fits and is not there; `--apply` adds it |
| `does not fit` | The store's code differs; a developer checks the release and the patch |
| `not installed` | Only changes packages the store does not have |

The monthly patches stack on each other, so the files are judged together, in the order of their names. For an Open
Source store use the `CE` files, plus any separate hotfix the bulletins name; `EE` and `B2B` files are for code the
new store does not have. A patch may change files that Composer places in the store's root, so run it on a store
installed by Composer, not on a partial copy.

A bulletin may ask for more than a patch. The article for [APSB26-146](https://experienceleague.adobe.com/en/docs/commerce-knowledge-base/kb/announcements/commerce-apsb26-146)
asks for the encryption key and credentials to be changed where they may have been exposed.

It fails on an empty folder. A passing run covers only the files in the folder, so the folder must hold every
patch the bulletins name. A `composer install` puts the unpatched code back, so the check runs again after each one.

## 8. Verification

| Check | Passes when |
|---|---|
| Inventory | Every old patch has a rule and a result |
| Version | The installed release and patches match the list chosen for this run |
| Needed fixes | Each rewritten patch has a test that fails without it |
| Audit | `composer audit` shows nothing unexplained |
| Store check | Every finding is recorded |

## 9. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Which release? | The latest security release of 2.4.9 on the day of the rehearsal; unchanged until after go-live, except urgent fixes |
| 2 | An urgent fix between rehearsal and cutover? | Apply it, rehearse again, then cut over |
| 3 | May a model write patches? | No |
| 4 | Cloud and Adobe quality patches? | Not carried over; a fix still needed is handled as `security.patch.needed` |
| 5 | Who watches bulletins after go-live? | The approver named for the client project, or whom they name |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: approved by the owner.
- 2026-12-29: added the check that applies published security patches to the new store. To be reviewed.
- 2026-12-29: tried with the published 2.4.9 patches of July to October and the CVE-2026-75650 hotfix on an Open
  Source store: all applied, the publisher's `patch-status` showed none missing, and the comparison results did not change.
- 2026-12-29: approved by the owner.
