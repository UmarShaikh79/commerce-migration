# 37. Guided run

Status: **approved** (2026-12-30). Follows [page 36](36-model-answers.md). 

## 1. Scope

Today you type each command yourself and remember where you are.

In: one command, `start`, that walks you through the migration one step at a time, checks what is really done,
records everything and asks before each step.
Out: running two steps without asking, and approving anything for you.

## 2. How one turn goes

1. **Check** what is already done, by looking at the real databases and folders.
2. **Show** the list: done, to do, needs you.
3. **Suggest** the next step, and why.
4. **Ask.** Nothing runs until you say yes.
5. **Run** that one step, then check its result.
6. **Record** it, and go back to 2.

```
Migration: example-store                          checked just now (8 seconds)

  ✓ done      1. Read the old project
  ✓ done      2. Copy the database        30 Dec 10:12
  ! changed   3. Convert the copy         the copy changed after it was verified
  · to do     4. Upgrade
  · to do     5. Check the features
  · to do     6. Check the store

Next: 3. Convert the copy (again)
Why:  a later step would be built on data nobody checked.
Time: about 25 minutes, from your last run.

  yes    run it
  show   what it will do
  other  pick another step
  stop   leave; your progress is saved
```

## 3. Who decides

- **Code** builds the list and picks the next step, by fixed order. The model never does.
- The model is used only where page 34 uses it, and explains as page 36 says.
- Where a step needs a person (removing rows, a company status), the question is shown on its own. `yes` to run a
  step is not a yes to that.
- A failed step stops there. The suggestion is then how to fix it, never to skip it.

## 4. The quick check

It runs every time, before the list is shown. The record alone is never believed.

| Step | Looks at |
|---|---|
| Read the old project | The report, and whether `composer.lock`, `config.php` and custom code changed |
| Old custom code | Which proposed patches are on the branch |
| Copy | The copy database: its tables and row estimates against the recorded ones |
| Convert | No old key columns or sequence tables are left; a fingerprint of the copy's structure |
| Upgrade | The new database has the recorded module versions; our modules are in the project |
| Features | The rebuilt tables still hold the recorded number of rows |
| Store | Indexers valid; code and structure fingerprints as at the last pass |

- A result is **done**, **changed** or **not done**. A changed step puts every later step back to "to do".
- It takes seconds, so it proves the work is still there, **not** that every value is right. The full checks do
  that; `check 3` runs the full check of a step on request.
- Anything it cannot look at (a server is off) is shown as **unknown**, never as done.

## 5. The record

`journal.yaml`, next to `status.yaml`. Lines are only added.

```yaml
- {at: '2026-12-30T10:12:00', by: you, step: copy, answer: yes, result: passed, seconds: 1132, report: ...}
```

It holds what was suggested, what you answered, what ran and what the quick check found. Never passwords or rows.

## 6. Setting up

The first `start` asks for the old project, the new project and the database settings files, and saves the paths
in the run folder. Passwords stay in environment variables.

## 7. Colors

| Color | Means | Also shown as |
|---|---|---|
| Green | Done | `✓ done` |
| Yellow | Needs you, or changed | `! changed` |
| Red | Failed | `✗ failed` |
| Plain | To do | `· to do` |

The word and sign are always there, so nothing depends on seeing color. `--no-ansi` turns color off.

## 8. Verification

- Unit tests: the order of steps; a change sends later steps back; nothing runs without `yes`; the record.
- Trial: a full run on a test store using only `start`, stopping and returning half way; then a table is altered
  by hand and the next start must report it.

## Rules

| Finding | Rule | Action | Class |
|---|---|---|---|
| A step is about to be suggested | `custom.guide.check` | Look at what every earlier step left, then list it | `automatic` |
| A step is to run | `custom.guide.approval` | Run one step, only after yes; ask again for anything removed | `decision` |

## 9. Decisions

| # | Question | Proposed |
|---|---|---|
| 1 | Who picks the next step? | Code, in a fixed order |
| 2 | May it run two steps on one yes? | No |
| 3 | What happens to the separate commands? | They stay, for scripts and `replay` |
| 4 | Command name | `start` |

## Change log

- 2026-12-30: drafted at the owner's request.
- 2026-12-30: approved by the owner.
- 2026-12-30: built, and tried on the test databases of the last rehearsal. To be reviewed, where the build differs
  from sections 2 to 4: the copy check is which tables hold rows and the database structure, not row estimates; a
  database step is judged by the latest step on that database; a step found done without an earlier look is taken
  as done and remembered; running a changed step first sets its pass aside, so its own checks really run again;
  `check N` is not built: run the step's own command (`verify`, `components`, `verify-store --report-only`).
