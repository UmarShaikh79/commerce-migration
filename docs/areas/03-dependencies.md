# 3. Dependencies

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: `composer.json`, `composer.lock`, package repositories, patch tooling and the PHP version.
Out: fixing your own modules (page 4), choosing replacements for extensions (page 5), security patches (page 9),
hosting configuration (page 11).

Evidence: **R** = read in the Composer files of two Commerce 2.4.x Cloud projects and one Open Source 2.4.9
project. **W** = from public pages, not tried. Nothing on this page has been run.

## 2. What we found (R)
- The root requirement is often the Cloud metapackage, which pulls in the Commerce edition, `ece-tools`, Fastly and
  patch packages. B2B is a separate requirement.
- More than a hundred `magento/*` packages exist in a Commerce project and not in Open Source 2.4.9.
- Not all of those are Commerce features: some were only renamed or removed between versions.
- A few third-party packages require Commerce or B2B modules.
- Several of your own modules declare Commerce dependencies, which Composer does not see.
- The root `replace` section holds over a hundred entries.
- Extensions come from several private repositories, plus local `path` repositories.
- Patches come from two places: Composer patch files and `m2-hotfixes`.
- Open Source 2.4.9 needs PHP 8.3, 8.4 or 8.5.

## 3. Principles
1. Composer changes are never automatic. You approve the new files before anything is installed.
2. Work on a copy of the code. The original `composer.json` and `composer.lock` stay untouched.
3. Build the new `composer.json` from the Open Source template, then add what the project needs. Do not prune the
   Commerce file.
4. Never fake a Commerce package with `replace` or `provide` to satisfy a requirement.
5. Credentials in `auth.json` are used by Composer only. The tool and the agent never read them.
6. One change at a time: move to Magento Open Source 2.4.9 first. Mage-OS is an optional step afterwards.

## 4. Order of work

| Step | What happens |
|---|---|
| 1. Inventory | Read both Composer files and `config.php`; list packages, repositories, patches |
| 2. Classify | Every package gets one class from section 5 |
| 3. Propose | Write the new `composer.json` beside the old one, with a difference report |
| 4. Approve | You approve the file and the download |
| 5. Resolve | `composer update --dry-run`; conflicts go to the report |
| 6. Install | Install on the copy; save the new lock file |
| 7. Switch off | Disable modules that still need Commerce code, and record each one |
| 8. Check | Section 8 |

This produces the Open Source code that page 2 installs at its upgrade step.

## 5. Package classes and rules

Every package matches exactly one rule, and every rule has a fixed action.

| Package | Rule | Action | Class |
|---|---|---|---|
| Commerce edition, Cloud metapackage, Commerce base packages | `dependencies.edition.replace` | Replace with `magento/product-community-edition` 2.4.9 | `decision` |
| Commerce modules on the known list | `dependencies.commerce.remove` | Leave out; our components replace the behaviour | `decision` |
| B2B packages | `dependencies.b2b.replace` | Leave out; components 16 to 21 replace them; tables kept | `decision` |
| `magento/*` not in Open Source and not on the known list | `dependencies.magento.unknown` | Stop; the list is extended with evidence, then rerun | `unsupported` |
| Fastly, PayPal onboarding from the Cloud metapackage | `dependencies.cloud.keep_used` | Require directly if `config.php` enables it, else leave out | `decision` |
| `ece-tools`, Cloud patches, quality patches | `dependencies.cloud.remove` | Leave out | `decision` |
| Third-party package that resolves | `dependencies.vendor.keep` | Keep, at the lowest version that supports 2.4.9 | `decision` |
| Third-party package that requires Commerce or has no 2.4.9 version | `dependencies.vendor.blocked` | Use the vendor's Open Source edition if there is one; otherwise leave it out, record it as a go-live blocker for page 5 | `decision` |
| Local `path` package | `dependencies.local.keep` | Keep; requirements checked on page 4 | `automatic` in the proposal |
| `replace` entry | `dependencies.replace.filter` | Keep if the replaced package exists in the target, else remove | `automatic` in the proposal |
| Composer patch | `dependencies.patch.check` | Keep if it applies cleanly in a test; otherwise leave out and record a blocker for page 9 | `decision` |
| `m2-hotfixes` | `dependencies.hotfix.drop` | Do not copy; list each one for page 9 | `decision` |

**Approvals:** `decision` rules need no new choice. The action is fixed here; you approve the resulting
`composer.json` and the download once per run, because Composer changes are never automatic.
"In the proposal" means the script writes it into that file.

The **known list** is what the Commerce and B2B editions of the project require beyond the Open Source list in
`config/target/`. It is not guessed from package names.

## 6. Modules that still need Commerce (page 4)
Your own modules can name Commerce modules in `module.xml`, `di.xml` or code. Composer resolves without noticing,
and `setup:upgrade` or compile then fails.

- Find them by reading `module.xml` and the code, not only `composer.json`.
- Disable them in `config.php`, keep their files, and record why.
- A disabled module blocks go-live until page 4 fixes it or you decide to drop it.

## 7. Tools and the agent

| Job | Tool |
|---|---|
| Why a package is installed | `composer why` |
| Test resolution | `composer update --dry-run` |
| Validate and audit | `composer validate`, `composer audit` |
| Classify and write the proposal | Our PHP tool |

The local agent may read the Composer files and error output, explain a conflict and propose a version or a
replacement. It does not run Composer and does not edit the files. Composer needs network access to the package
repositories; only the model is offline.

## 8. Verification

| Check | Passes when |
|---|---|
| Resolution | `composer install` from the new lock file succeeds on a clean copy |
| Edition | The lock file holds no package on the known Commerce or B2B list |
| Audit | `composer audit` findings are listed for page 9 |
| Build | `setup:di:compile` and static content deployment succeed |
| Modules | Every module disabled by us is in the report |

## 9. Design pattern and code format
One classifier per package class behind a shared interface, collected in a pool. Code follows page 0.

```php
interface PackageClassifierInterface
{
    public function supports(Package $package): bool;

    public function classify(Package $package): PackageFinding;
}
```

`Package` and `PackageFinding` are data objects; mappers build them from the decoded Composer files.

## 10. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Target first: Magento Open Source or Mage-OS? | Magento Open Source 2.4.9; [Mage-OS](https://mage-os.org/get-started/) as an optional later step (W) |
| 2 | Edit the old `composer.json` or build a new one? | Build a new one from the Open Source template |
| 3 | Which PHP version? | 8.4 for the rehearsal; accepted by 2.4.9 (R) and leaves room for extensions that lag behind 8.5 |
| 4 | Who runs Composer? | You, or the tool after your approval. Never the model |
| 5 | A B2B project? | Migrated like any other; it goes live when components 16 to 21 are built |
| 6 | Extension with no version for 2.4.9? | Left out and recorded as a go-live blocker; page 5 names the replacement |
| 7 | Are Commerce patches carried over? | No. Each is listed and reviewed on page 9 |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: B2B in scope; every package rule given a fixed action.
- 2026-12-27: approved by the owner.
