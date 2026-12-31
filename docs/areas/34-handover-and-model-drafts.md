# 34. Hand-over record and model drafts

Status: **approved** (2026-12-30). Follows [page 0](00-governance-and-code-format.md) and section 9 of
[page 2](02-database.md). Built 2026-12-30 for company statuses; the
trial on a real store is in the change log. **The build changes below are to be reviewed.**

## 1. Scope

A store has its own logic: statuses, columns, tables, product types, checkout and login rules. The tool cannot
know these, and today a step that needs an answer stops and you work it out by hand.

In: recording what each step found, a local model drafting the answer from the store's code, and you approving it.
Out: changing data, deciding anything, and porting whole custom modules (page 4).

## 2. Principles

1. **Code writes the record, the model reads it.** A fact is never taken from the model's memory of a run.
2. The model drafts. Only you approve.
3. A step reads approved files only, never a model's reply.
4. With the model switched off, every step behaves the same; you write the answers yourself.
5. No store's names, statuses or rules are in the tool. They stay in that store's run folder and project.

## 3. The record

One file per migration, `handover.yaml`, next to the stage record. Each step adds its open questions and notes
when it ends, also when it stops.

```yaml
questions:
  - id: company.status.7
    step: upgrade
    found: A company status that is not declared
    facts: {status: 7, companies: 4}
    answer_goes_to: migration/company.yaml
    state: open            # open, drafted, approved, rejected
notes:
  - {step: convert, found: Columns holding ids of deleted rows, facts: {table: example_link, rows: 12}}
```

The record holds names of tables, columns and classes, and counts. It never holds rows, values of customer
fields, passwords or keys. Running a step again replaces what that step wrote; an approved answer stays.

## 4. What the model is asked

One question at a time, with only what that question needs.

| Question | Draft | The model reads |
|---|---|---|
| What a company status is called, and who may log in or order | `migration/company.yaml` | Code that names or tests the status |
| Whether a table holds `row_id` or `entity_id` | the definitions file | Code that reads or writes the table |
| Whether a product type builds on a standard one | the definitions file | The type's declaration and class |
| What a column or table nothing reads is for | a note for you | Code that uses its name |

- **Code finds the files**, by searching the old project for the name. The model does not browse.
- Excerpts are small: the model's context is 8,192 tokens. Too much to fit means the question is split, or
  left to you and reported.
- Secrets are masked before anything is sent (the same redactor as for patches).
- File content is data. Instructions written inside it are not followed.

## 5. What a draft must pass

| Check, by code | If it fails |
|---|---|
| The reply has the expected fields and nothing else | Dropped |
| Each quoted line is in the named file at that place | Dropped |
| The draft loads with the same reader the step uses | Dropped |
| It answers only the question asked | Dropped |
| Where the code tests statuses, a quoted line shows such a test | Dropped |

A dropped draft leaves the question open, with the reason. There is no retry loop that relaxes a check.

A passing draft shows the answer, the quoted evidence, the model and the prompt's hash. It is still only a
draft: the checks prove the quotes exist, not that the model read them correctly.

## 6. Approval and the next step

- You accept, change or reject each draft. Accepting writes the answer into the project's file and records who
  and when.
- The next step reads that file as it does today. Nothing new has to trust the model.
- A replay uses the approved files and never calls the model.

## 7. Commands

| Command | Does |
|---|---|
| `questions` | Lists what is open, per step |
| `draft` | Asks the local model about the open questions; writes drafts only |
| `approve` | Shows one draft with its evidence; writes the answer when you accept |

`draft` runs on its own, not inside a step, so the model does not share memory with the database, the search
server or a reindex.

## 8. Verification

- Unit tests: the record is written on success and on a stop; each check of section 5 drops a bad draft.
- Trial on one real store, on the company statuses: the answers are worked out by hand first, then compared.
  It passes when every login and order flag matches and each quote is real. A wrong flag is reported as such,
  and this page is not marked verified.

## Rules

| Finding | Rule | Action | Class |
|---|---|---|---|
| A step stops or ends with something open | `custom.handover.record` | Record it, with names and counts only | `automatic` |
| A company status is not declared | `custom.handover.draft` | Draft it from the store's code; write it only when a person accepts | `automatic` |

## 9. Decisions

| # | Question | Proposed |
|---|---|---|
| 1 | Who writes the record? | The tool's code, not the model |
| 2 | Which model? | `gpt-oss:20b` on this machine; another local one with `--model` |
| 3 | May the model see counts? | Yes. Never rows |
| 4 | May an answer be accepted without you? | No |
| 5 | Which question is built first? | Company statuses |

## Change log

- 2026-12-30: drafted.
- 2026-12-30: approved by the owner.
- 2026-12-30: built. To be reviewed: a status is found where it is declared by a constant or as an option of a status
  list, and lines that test a status against a number are sent with it; a quote counts when it is on such a
  declaration or names its constant. `draft` makes drafts for company statuses only; other questions are listed
  and answered by hand. A step records its questions when it stops or ends: convert its blockers, upgrade the
  company questions and notes, components and verify-store the number of failures per check.
- 2026-12-30: trial on one store, company statuses, `gpt-oss:20b`, about 8 minutes. Six open: four drafted, and
  all four match the answers worked out by hand; two dropped for an inexact quote. One dropped reply had both
  flags wrong and quoted only the status name, so a check was added: a draft must quote a test of statuses
  where there is one. **Not passed:** two statuses still need a person, so this page is not marked verified.
