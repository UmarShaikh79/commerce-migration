# 40. Build the new project

Status: **approved** (2026-12-31). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope

One command that turns a copy of the old project into a 2.4.9 Open Source project that runs: it copies your code,
theme and extensions, finds what breaks, has the local model fix it, and lists the rest.

It joins steps the tool already has ([dependencies](03-dependencies.md), [own code](04-custom-modules.md),
[extensions](05-third-party-extensions.md), `upgrade`, `verify-store`) and adds the copying and the fix loop.

Out: media files, the server, hosting, and judging whether a page behaves as before.

## 2. What goes in

| From the old project | In the new one |
|---|---|
| `app/code`, `app/design`, `app/i18n` | Copied |
| `composer.json` packages and `path` repositories | As proposed by page 3, after you approve |
| Composer patches and `m2-hotfixes` | Those that still apply; the rest listed |
| Module on and off states in `config.php` | Kept |
| `env.php`, `auth.json`, dumps, `var`, `generated` | **Never copied** |

The old project is only read. The new project is a separate folder, a git copy, with one commit per step so any
step can be undone.

## 3. Order of work

The work goes one group at a time: `app/code`, then `app/design`, then what is left of the Commerce features, then
extensions. Inside a group, one module or theme at a time, in the order they depend on each other. The next starts
only when this one passes.

| Step | What happens | Model | Passes when |
|---|---|---|---|
| 1. Set up | Approved `composer.json`, `composer install` | No | It resolves |
| 2. Own code | For each module: copy, bring what it needs (below), known fixes, compile | Yes | Compile passes with it |
| 3. Theme | For each theme: copy, bring what it needs, deploy static content | Yes | It deploys |
| 4. Commerce features | Features the store's data uses but no code asked for | Yes | Compile passes |
| 5. Extensions | For each one that breaks (section 6) | Yes | Compile passes |
| 6. Database | `upgrade` on the converted test copy | Yes | It passes |
| 7. Pages | Home, category, product, cart, checkout, account, admin | Yes | Each opens with no error |

An error that cannot be fixed switches its module off in the new project, records it as a go-live blocker and the
run goes on; `--stop-on-error` stops there. Magento's own modules are never switched off. Running the command again
leaves the same modules off, which are kept in
`app/etc/build-switched-off.json` of the new project; deleting that file tries them again.

### Bringing what a module or theme needs

Before anything is compiled, the tool reads what it asks of Commerce: classes, module dependencies, wiring, layout
handles and templates.

| It asks for | What happens |
|---|---|
| A feature we have a replacement module for | That module is copied in and enabled, and the Commerce names are changed to ours from a list kept with the module |
| A name our module does not offer yet | The model adapts the calling code to what our module does offer; if that is not enough, it is listed for you |
| A feature we have no module for | Listed as a blocker. The module stays out until you decide |
| Nothing it really uses | The reference is removed |

A replacement module is our own code. Adobe's code is never copied.

## 4. The model drives the fixing

gpt-oss watches every step. When one fails it reads the errors, decides what to do, fixes, and the step runs again.
The tool is the road it drives on: it keeps the order of the steps, carries out what the model chooses and proves
the result.

| The model decides | From this list only |
|---|---|
| What the error means | A short reason, shown in the report |
| What to read | A file or class in the new project that the error leads to |
| What to do | Change lines in a file; add or correct a wiring entry; write an override; list a package for a newer version; ask you |
| What next | Run the step again, try the next error, or give up on this one |

| The tool decides | |
|---|---|
| Order of steps | Section 3 |
| What may be touched | The new project only; never a vendor file, a setting with a secret, or a database |
| Whether a fix stays | The error is gone, no new one appeared, and every check passes. Otherwise it is undone |
| When to stop | Two tries for an error, and a time limit for the run |

The model has no shell and runs no command of its own. Every choice it makes is one of the entries above, and is
written to the report as it happens.

Known errors with one right answer are fixed by rule without asking the model, which is faster and never differs.

| Finding | Rule | Action | Class |
|---|---|---|---|
| A step stops on an error in the store's own code | `custom.build.compile` | The model changes that method; kept only if the step gets past the error | `ai_assisted` |

## 5. Coding standard for what the model writes

| Rule | Checked by |
|---|---|
| Changed client lines keep that project's style | Review of the diff |
| New classes: strict types, doc blocks, one job each, early returns, no compound conditions, custom exceptions | Magento coding standard and a check of our own |
| No ObjectManager, no raw SQL, plugins before preferences | The checks that exist today |
| Every file parses and the project compiles | Syntax check and `setup:di:compile` |

The rules are given to the model with each request. A change that breaks one is sent back once with the reason.

## 6. Third-party extensions

| Case | What happens |
|---|---|
| The vendor has a version that accepts 2.4.9 | Listed with the version; you approve and supply the licence |
| It installs but breaks a step | A module of our own overrides the broken part (plugin or preference). Vendor files are not edited |
| No version installs | Left out, its tables kept, and listed as a go-live blocker |

The tool writes the module and its wiring. The model only fills the marked lines of the method.

## 7. What you get

| File | Holds |
|---|---|
| The new project | Every step that passed |
| `build-report.md` | Each step: passed, fixed by rule, fixed by the model, or waiting for you |
| Blocker list | Everything left out or switched off |

**"Runs" means:** it compiles, the upgrade passes, the theme deploys and the pages of step 7 open. It does not
mean that prices, orders or integrations behave as before. [Verification](../architecture.md) and your own checks
decide that.

## 8. Rules

1. No package is dropped without your approval. A module is switched off only in the new project, when its error
   cannot be fixed, and is listed as a blocker.
2. The model never edits `composer.json`, `config.php`, a vendor file or a database.
3. Credentials in `auth.json` are used by Composer only.
4. `composer install` is the only step that goes to the network. Magento commands run with other machines blocked,
   where that can be done.

## 9. Build order

| Slice | Work | Model needed | Proves |
|---|---|---|---|
| A | Step 1, then copy `app/code` with the modules it needs, compile, and list the errors | No | How much really breaks |
| B | Name lists for the replacement modules; database step and page check | No | How far it runs |
| C | Fix loop for compile | Yes | How much the model can repair |
| D | Theme step and its fix loop | Yes | Themes |
| E | Extension override modules | Yes | Third-party code |

Each slice is tried on a real project before the next starts.

## 10. Decisions for you

| # | Question | Proposed |
|---|---|---|
| 1 | Own code and theme were closed as per-migration work (2026-12-31). Bring them into the tool? | Yes, through this page |
| 2 | [Page 5](05-third-party-extensions.md) keeps vendor code away from any model. Let the local model read the lines it has to override? | Yes; it stays on the machine and vendor files are not edited |
| 3 | May the model choose which file to read and which action to take? Today the tool chooses both | Yes, within section 4 |
| 4 | Who creates the empty 2.4.9 project? | You, as today; the command fills it |
| 5 | Apply model changes during the run without asking each time? | Yes in the new project only, one commit each, with all diffs to review at the end |

## Change log
- 2026-12-31: slice A built: step 1 is not run by the tool yet, so packages are installed by hand and missing ones show up as missing classes; `config.php` states are kept. To be reviewed.
- 2026-12-31: tried on a real project. A package can pull in Commerce modules, so `build` refuses a new project that has them. One broken file stops every `bin/magento` command, so missing classes are listed before anything is switched on. Installed package modules are switched on as the old project had them. To be reviewed.
- 2026-12-31: slices C and D built in a first form. A fix changes one method of the store's own code and is kept if the step gets past the error. Names are changed only where our module has a class at the same place. Themes are copied after compile passes. Not built: other actions than changing a method, extension overrides (E), the database step and page check inside `build` (B). To be reviewed.
- 2026-12-31: tightened: a fix keeps the method's name, visibility, parameters and every call, adds no exit, @ or catch, and returns what it declares (`MethodIntactValidator`). Evals in `evals/fixes`.
- 2026-12-31: first try of the model on a real project got no answer within ten minutes on a 16 GB machine that was also running other heavy programs. The fix loop is not proven with the model. To be reviewed.
- 2026-12-31: run on a real project with scripted answers in place of the model, which found three faults in the loop (error forms, the same error in two files, folded console output); fixed. An undeclared property is now declared by rule. To be reviewed.
- 2026-12-31: a console command that returns no exit code is fixed by rule. Rules run without the model, also with `--no-model`, and do not count against `--max-fixes`. To be reviewed.
- 2026-12-31: the owner asked that the run not stop at what it cannot fix: the module is switched off and listed. Third-party files are never edited or given to the model. To be reviewed.
- 2026-12-31: first draft.
- 2026-12-31: the owner set the order of work and asked for needed Commerce features to be brought in on the way.
- 2026-12-31: the owner asked for gpt-oss to drive the run: sections 4 and 5, decision 3.
