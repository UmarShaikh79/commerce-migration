# 38. The conversation window

Status: **approved** (2026-12-31). Builds on [page 37](37-guided-run.md) and [page 36](36-model-answers.md).

## 1. Scope

Today the tool is a set of commands with many options. `start` guides the steps but still expects you to have
made the folder and the settings files yourself, and shows each command's raw output.

In: you type one word, `migrate`, and stay in a window that welcomes you, sets things up with you and runs each
step when you agree.
Out: the model running anything, deciding anything or stating facts about your store on its own.

## 2. The window

Every store name and number below is invented.

```
$ migrate

  Commerce Migration
  I move an Adobe Commerce store to Magento Open Source, one step at a time.
  Nothing changes without your yes. Type "hints" at any time.

Where should I keep this migration? Give a folder.
> ~/migrations/example

That folder does not exist. May I create it and write files in it? (yes/no)
> yes
  ✓ Created. This is now your working folder.

I made three files for your databases:
  databases/old.yaml    the old store (only read)
  databases/copy.yaml   a copy I work on
  databases/new.yaml    the upgraded store
Fill them in, then type "done".
> done
  ✓ old.yaml     reachable, read access
  ✗ copy.yaml    database name is still empty
Fix that line and type "done" again.
```

## 3. Setting up, in order

| # | It asks for | It checks before going on |
|---|---|---|
| 1 | A working folder | Outside both projects; asks before creating or writing |
| 2 | The three database files | Each filled in and reachable; old is readable; copy and new are empty |
| 3 | Permission to use MySQL | Lists what it will do on each database, and asks |
| 4 | The old store's code | A folder with `composer.json`. Read where it is; copied in only if you ask |
| 5 | The new store's folder | An installed Magento Open Source project |
| 6 | Services the steps need | MySQL tools, search server, local model. Says what is missing and how to get it |

Then it reads the old store, shows the checklist for **your** store, and asks to begin step 1.

- A check that fails says what to change, and asks again. Nothing is assumed.
- You can leave at any step and return: `migrate ~/migrations/example`.

## 4. Running steps

- One question at a time: what the step does, how long it took last time, then `yes`.
- It runs the step itself. You never type a `bin/migrate` or `bin/magento` command.
- While it runs: one short progress line in plain words. The full output goes to a log file; `log` shows it.
- After it: what passed, what did not, and the suggested next step.
- Anything removed is asked separately, with what and how many.

## 5. Hints

`hints` works at every question.

| Word | Does |
|---|---|
| `hints` | This list |
| `status` | The checklist, checked again just now |
| `next` | What it suggests, and why |
| `show` | What the next step will change |
| `log` | The output of the last step |
| `questions` | What is waiting for your decision |
| `check` | Run the full check of a finished step |
| `back` | Change an answer of the set-up |
| `quit` | Leave; progress is saved |

## 6. Boundaries

| Rule | How it is kept |
|---|---|
| Only listed actions exist | The window can do what the table above and the fixed steps do, nothing else |
| Code decides what is next | The order of page 37; the model is not asked |
| Every fact comes from a check | Messages are written by the tool, from what it just looked at |
| "I do not know" is allowed | What cannot be checked is shown as unknown, never as fine |
| No yes, no action | An unclear answer is asked about (section 7); nothing runs until you say `yes` |
| Passwords are never written | Typed hidden, kept only while the window is open, not logged, never shown to the model |

## 7. When it is not sure what you meant

It never stays silent and never guesses. It asks, like a person would.

```
> stauts
  Did you mean "status" (show the checklist)? (yes/no)

> go ahead and do the next one
  Did you mean:
    1. yes   run step 3, "Copy the database"
    2. show  see what step 3 will change first
  Type 1 or 2, or say it another way.

> make me a coffee
  I can only help with this migration. Here is what you can type: ...

>
  I am waiting for your answer: may I create the folder? (yes/no)
```

- The suggestions are always words from section 5 or the answers to the question on screen. Nothing else.
- A misspelled word is matched by code. A sentence goes to the model, which may only pick from the same list.
- At most three suggestions. If none fits, it says so and shows the hints.
- A suggestion is not an answer: anything that changes something still needs `yes` after you pick it.

## 8. Where the model is used

- **Understanding you.** For a sentence ("what is left?"), the model may only pick words from section 5. The
  tool shows them as in section 7; a word that only reads, such as `status`, runs when you confirm it.
- **Explaining drafts**, as on page 36, marked as the model's words.
- It never writes a number, a status or a next step. With the model off, every word of section 5 still works.

This limits wrong answers to a wrong choice of word, or a wrong explanation beside its proof. It cannot promise
that an explanation is correct, which is why you approve each one.

## 9. Verification

- Unit tests: each set-up check refuses a bad answer; nothing is written before yes; a sentence cannot run
  anything by itself; an unclear answer gets suggestions from the list only; a password appears in no file or log.
- Trial: a person who has not used the tool moves a test store from an empty folder using only this window.

## Rules

| Finding | Rule | Action | Class |
|---|---|---|---|
| A migration has no folder, database files or permission yet | `custom.shell.setup` | Ask for each, check it, and write nothing before yes | `decision` |
| An answer is not one of the listed words | `custom.shell.meaning` | Offer listed words; run nothing until confirmed | `automatic` |

## 10. Decisions

| # | Question | Proposed |
|---|---|---|
| 1 | How is it started? | `migrate`, or `migrate <folder>` to continue |
| 2 | May you type sentences? | Yes, mapped to the listed words only |
| 3 | Passwords | Asked hidden each time the window opens; `password_env` also works |
| 4 | Old store's code | Read where it is, not copied |
| 5 | The existing commands | They stay, for scripts and `replay` |

## Change log

- 2026-12-30: drafted at the owner's request.
- 2026-12-31: owner asked for "did you mean" instead of doing nothing on an unclear answer.
- 2026-12-31: approved by the owner.
- 2026-12-31: built and tried in a real terminal up to the first step. To be reviewed, where the build differs:
  the copy and new databases must not exist yet (the tool creates them), rather than be empty; the old code is
  never copied in; `check` runs the full check of the latest done step only, since running an earlier one would
  set later steps back; `migrate` is `bin/migrate` with an alias, nothing is installed on your machine.
- 2026-12-31: after trying real sentences, a request to delete or drop gets no suggestion at all, and the window
  says it is working out a sentence, which can take up to a minute on this machine.
