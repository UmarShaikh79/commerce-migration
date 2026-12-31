# 6. Settings

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: `env.php`, `config.php`, `core_config_data`, admin users, roles and permissions, and settings that must be
made safe on a test copy.
Out: payment and shipping behaviour (pages 7 and 8), integrations (page 10), hosting and infrastructure (page 11).

Evidence: **R** = read in two Commerce 2.4.x projects and databases; only names and counts. **C** = read in Magento
code. Nothing has been run.

## 2. What we found (R)
- A few thousand configuration rows per store, some of them encrypted.
- Many paths belong to Commerce, B2B or extensions.
- Hundreds of admin permission rows name Commerce or B2B resources.
- One encryption key in each project.
- No admin role was limited to particular websites in the checked databases.

## 3. Principles
1. Settings carry over unchanged. Our components read the same configuration paths.
2. No secret is printed, logged, exported to a report or shown to a model.
3. The encryption key is kept. Without it, stored passwords and tokens cannot be read.
4. Nobody gets more access after the migration than before.
5. A test copy must not be able to contact customers or live systems.
6. No settings row is deleted.

## 4. Order of work

| Step | What happens |
|---|---|
| 1. Inventory | List configuration paths, scopes, locked values, roles and users, without values |
| 2. Carry over | Copy `env.php` keys and `config.php`; point the copy at its own services |
| 3. Make safe | Apply the test copy rules before the application first starts |
| 4. Remap | Rename admin permissions to our components' names |
| 5. Check | Section 8 |

## 5. Rules

| Finding | Rule | Action | Class |
|---|---|---|---|
| Encryption key | `settings.crypt.keep` | Copy the full key list; stop if missing or if a sample value cannot be read | `automatic` |
| Configuration of Open Source, extensions or our components | `settings.config.keep` | Keep path, scope and value | `automatic` |
| Configuration of a component not built yet | `settings.config.pending` | Keep the rows; unused until the component exists | `automatic` |
| `config.php` module list | `settings.modules.rebuild` | Rebuild from the installed modules; keep disabled ones disabled | `automatic` |
| `config.php` scopes and locked values | `settings.config.keep` | Keep | `automatic` |
| Database, cache, session, queue, storage settings in `env.php` | `settings.env.target` | Take the target environment's values; never copy live addresses to a test copy | `decision` |
| Values set by Cloud environment variables | `settings.cloud.export` | Write them into the target configuration; list each | `decision` |
| Permission naming a Commerce or B2B resource | `settings.acl.remap` | Add our permission from the mapping file, allowed only when the Commerce one was; keep the Commerce row | `automatic` |
| Permission with no component yet | `settings.acl.pending` | Keep the row; the role cannot use what does not exist | `automatic` |
| Role limited to websites or stores | `settings.acl.scope` | Add the role limit component; disable users who need pages it refuses | `decision` |
| Admin users, two-factor settings, integration tokens | `settings.access.keep` | Keep | `automatic` |

**Role limits:** Open Source ignores the Commerce website restriction on a role, so a limited admin would see
every website. Component 22 ([page 23](23-admin-role-limits.md)) keeps the limit on sales and customer pages and refuses
the rest.

"Disable its users" turns accounts off; it deletes nothing.

## 6. Making a test copy safe
Applied by the script to the copy only, before anything runs:

| Rule | Action |
|---|---|
| `settings.safety.email` | Turn off outgoing email |
| `settings.safety.cron` | Keep cron off until you start it |
| `settings.safety.payment` | Switch payment methods to test mode or off |
| `settings.safety.endpoints` | Clear or replace addresses of ERP, CRM, search, analytics and other outside systems |
| `settings.safety.urls` | Set test base URLs |

More safety rules for a test copy:

| Finding | Rule | Action | Class |
|---|---|---|---|
| Logins of outside systems in module tables | `settings.safety.tables` | Empty encrypted logins and the server next to them | `automatic` |
| No offline payment or shipping method is on | `settings.safety.checkout` | Switch one of each on | `automatic` |
| Module code that sends mail or connects to servers | `settings.safety.direct_calls` | List the modules for a person | `automatic` |
| A test copy reaching other machines, from the server or the browser | `settings.safety.network` | Run it cut off (macOS), and tell the browser to load nothing from other hosts | `automatic` |

Each changed value is saved in the run folder, encrypted values as they are. **The final cutover copy gets the
real values, never the test ones.** The run stops if a safety rule was applied to it.

Settings are frozen together with the catalogue during the two-phase cutover (page 2).

## 7. Agent and code format
- The agent sees configuration paths, scopes and counts. Never values.
- One handler per finding behind a shared interface, collected in a pool; queries in resource models.
- Path groups and permission mappings are data in `config/`; rules are in `rules/settings/`.

```php
interface SettingsRuleInterface
{
    public function supports(SettingEntry $entry): bool;

    public function apply(SettingEntry $entry): SettingResult;
}
```

## 8. Verification

| Check | Passes when |
|---|---|
| Rows | `core_config_data`, users, roles and rules keep their row counts |
| Secrets | A sample encrypted value can be read; no secret appears in logs or reports |
| Access | Each role can do on the new store what it could before, and nothing more |
| Admin | Configuration screens open and show the same values |
| Test copy | No email or outside call leaves it during a full test run |

## 9. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Keep configuration of removed or unbuilt features? | Yes |
| 2 | Same configuration paths in our components? | Yes, so values carry over |
| 3 | Restricted admin roles? | Component 22 limits them; disable users who need more |
| 4 | Test copy safety? | Mandatory; the application does not start without it |
| 5 | Rotate the encryption key during migration? | No; change it afterwards if wanted |
| 6 | Who provides live credentials for the target? | You, directly in the target environment; never through the tool |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: approved by the owner.
- 2026-12-28: role limit rule updated for component 22 (page 23).
- 2026-12-31: module tables, offline checkout and a list of modules that call out by themselves added. To be
  reviewed.
- 2026-12-31: test copies run cut off from other machines, and the `serve` command added. To be reviewed.
- 2026-12-31: `upgrade` adds role permissions for the replacement modules (`config/acl_map.yaml`) and lists those
  without a replacement; `assess` lists settings set by Cloud variables. To be reviewed.
