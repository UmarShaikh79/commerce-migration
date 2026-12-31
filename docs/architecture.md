# Architecture

Status: **approved** (2026-12-27). Follows [page 0](areas/00-governance-and-code-format.md).

## 1. What we are building
A command line tool that migrates a copy of an Adobe Commerce project to Magento Open Source. It drives a local
model itself. There is no dashboard and no outside AI assistant.

The tool is for developers and managers in one team. It never runs against a production system.

## 2. Parts

```
Person at a terminal
        |
Command line tool (PHP)      runs the steps, enforces rules, decides pass or fail
        |-- rules/           what may be done, one rule per file
        |-- local model      explains, investigates, proposes
        |-- project copy     code
        |-- database copy    data
        '-- run folder       record, reports, exports (outside git)
```

| Part | Does | Never does |
|---|---|---|
| Tool | Runs steps, validates, records, stops on failure | Call a model to decide pass or fail |
| Rules | Say which finding gets which action | Run anything by themselves |
| Model | Returns text for one task | Run commands, write SQL, write files, read customer or payment rows or secrets |
| Person | Approves what page 0 requires | |

The model is called by the code, for a named task, with the input that task needs. It has no tools of its own.
A check it asks for is one of a fixed list that the code runs.

## 3. Model tasks

| Task | Input | Output | Then |
|---|---|---|---|
| Propose a code change | One rule, one file, marked lines | New text or `cannot_do` | Checks, then your approval |
| Explain a failure | Check name, error text, structure, counts | Explanation | You read it |
| Investigate an unknown column or table | Structure and project code | Proposed rule with evidence | A check, then your approval |
| Summarise a run | The run record | Summary | You read it |

With the model switched off, scanning, conversion and verification give the same result. Code changes that need
it are left for a person.

## 4. Commands

| Command | Does | State |
|---|---|---|
| `migrate` | The conversation window: set up, then run step by step | **Built**; copy, convert and upgrade not yet started from it |
| `bin/migrate start` | The same steps with less conversation | **Built** |
| `bin/migrate assess <project>` | Read the project and report; changes nothing | **Built** |
| `bin/migrate code`, `apply` | Propose code changes; put approved ones on a branch | **Partly exists** |
| `bin/migrate copy`, `verify` | Copy the database and compare it with its source | **Built** |
| `bin/migrate convert` | Convert the database copy | **Built** |
| `bin/migrate upgrade` | Upgrade a duplicate of the converted copy and reindex | **Built** |
| `bin/migrate components` | List Commerce features holding data; stop on unbuilt ones | **Built** |
| `bin/migrate verify-store` | Check the upgraded store | **Built** |
| `bin/migrate questions`, `draft`, `approve` | Decisions, with drafts from the local model | **Built** for company statuses |
| `bin/migrate replay` | Rehearse the whole run from a plan file | **Built**, passed twice on one store |
| `bin/migrate ready`, `status`, `security` | Go-live list, stages, security patches | **Built** |

## 5. Local setup

| Need | Detail |
|---|---|
| PHP 8.3 or later, Composer | The tool |
| MySQL 8.0 and 8.4 | Convert, then upgrade (page 2) |
| Ollama with `gpt-oss:20b` | About 13 GB to download once; the model then runs offline |
| Memory and disk | 16 GB ran the model slowly, more slowly with containers running. Disk: about 13 GB for the model, plus four times the database |

```bash
composer install
```

```bash
ollama pull gpt-oss:20b
```

```bash
bin/migrate assess /path/to/project/copy --db=config/database.yaml
```

Composer and the downloads need a network. The model needs none, and the tool accepts only a model address on the
same machine.

## 6. Working as a team

**Two kinds of repository**

| Repository | Holds | Who |
|---|---|---|
| Tool (this one) | Code, rules, area pages | Everyone who improves the tool |
| One per client project | The client's code, its migration configuration, decisions and patches | That project's team |

Teams share the tool and its rules. They never share client code or data with each other.

**Shared memory is files, not the model.** The model remembers nothing between tasks.

| What | Where |
|---|---|
| Project configuration, decisions, approved patches, stage status | Client repository, in `migration/` |
| Dumps, exports, logs, database copies | The project's server or disk, never git |
| Rules and pages | Tool repository |

**Stages** are recorded in `migration/status.yaml`, so anyone can see where a project is and continue it:
`assess` → `code` → `copy` → `convert` → `upgrade` → `components` → `verify` → `replay` → `live`. Each stage has one of
`not_started`, `running`, `done` or `failed`, with who ran it, when and with which tool version.

**Two developers at once**
- Code and rules: each works on a branch and opens a pull request; the other reviews it.
- Database stages: one at a time per database copy. The tool takes a lock and refuses a second run.
- Each developer can also work on their own database copy.
- The stage file is pulled before a stage starts and pushed after it ends.
- Every developer uses the same tool version, recorded in the project configuration.

The stage file and the gate exist for the data stages, starting at `copy`; a stage is `done` only when its
verification passes. Not built yet: the project configuration.

A short user guide is written when the commands exist.

### Where the migration lives
The migrated code stays in the project's own repository, with the same folder layout and the same path to stage
and production.

```
project repository
  main / release branches    the Commerce store, deployed as today
  migration branch           Community packages, changed code, migration/ folder
      migration/             configuration, decisions, approved patches, status (never deployed)
```

| Piece | Where |
|---|---|
| Migrated code | A long-lived migration branch of the project repository |
| The tool | Its own folder, run with its own PHP and pointed at a checkout of that branch. Installing it into the project with Composer could clash with the project's PHP and packages |
| Database | A copy, on a developer machine or the stage server; never in git |
| Changes made to production meanwhile | Merged into the migration branch regularly |

Flow: migration branch → a new stage environment on Community → rehearsals (page 11) → production cutover, after
which the migration branch becomes the main line.

**Hosting:** a project on Adobe Commerce Cloud cannot deploy Community code there (to be confirmed against the
client's Adobe contract). Stage and production then need new hosting, and the cloud configuration files and the
deploy step of the pipeline are replaced. Branches, reviews and builds can stay as they are.

## 7. Code layout
`Command/` calls one service in `Service/<Domain>/`. Data objects, mappers, validators, resource models and
exceptions follow page 0. Each kind of finding is one class behind a shared interface, collected in a pool.

## 8. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Interface | Command line only |
| 2 | Language | PHP |
| 3 | Outside AI assistants in the product | None |
| 4 | Model | `gpt-oss:20b` by default, changeable in configuration |
| 5 | Model on another machine | Not supported; run the tool where the model is |
| 6 | Who approves in a client project | The one approver named in its configuration |
| 7 | Changes to the tool, rules and pages | You approve them |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: added the team workflow, shared files, stages and locking.
- 2026-12-27: approved by the owner.
- 2026-12-27: the migration lives on a branch of the project repository; hosting noted; benchmark removed; status back to draft.
- 2026-12-27: approved by the owner.
- 2026-12-27: `verify` compares a database copy with its source; status back to draft.
- 2026-12-27: approved by the owner.
- 2026-12-27: `convert` built; status back to draft.
- 2026-12-27: approved by the owner.
- 2026-12-27: `upgrade` built, with compatibility modules under `magento/`; status back to draft.
- 2026-12-27: approved by the owner.
- 2026-12-27: `components`, `verify-store`, `replay`, `ready` and the stage lock built; status back to draft.
- 2026-12-27: approved by the owner.
- 2026-12-31: the conversation window, the guided run, decisions with drafts, and the commands table brought up to
  date. To be reviewed.
