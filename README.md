# Commerce Migration

Moves a **copy** of an Adobe Commerce store to Magento Open Source, step by step, and checks each step before the
next one may start. Your live store is never changed. Early work.

**Works with a local AI model, no cloud AI.** The model (`gpt-oss:20b`, through Ollama) runs on your own computer,
so your code is not sent to an AI service and no API key is needed. Read
[Your data: where it goes](docs/data-safety.md) before using it near customer or payment data.

## What you need at least

| Need | Minimum | Note |
|---|---|---|
| Memory | 16 GB | Tested on an Apple M1: the model is slow, from seconds to minutes for each answer |
| Free disk | About 13 GB for the model, plus 4 times the database size | |
| System | macOS | Linux and Windows are not tested. Cutting test stores off from the network needs macOS |
| Software | PHP 8.3, Composer, MySQL, OpenSearch or Elasticsearch, Ollama | Details under [Before you start](#before-you-start) |

More memory should help; larger machines have not been measured. Without the model, the other steps still work.

## The problem

Leaving Adobe Commerce is not a change of licence. The database keys its content differently, the Commerce
features disappear with their data still in the tables, and custom code that relies on either stops working. Done by
hand it is months of work, and mistakes show up after go-live.

## Use case: from start to end

**You have** an Adobe Commerce store with its own modules, themes and bought extensions, and you want it on Magento
Open Source without losing data or rewriting everything by hand.

| # | The tool does | You do |
|---|---|---|
| 1 | Reads the old store and lists what needs a decision (`assess`) | Read the list |
| 2 | Proposes the new `composer.json` (`code`) | Install a fresh Open Source project with those packages |
| 3 | Copies the database and checks the copy is identical (`copy`) | Give it a login that can only read |
| 4 | Converts the copy to the Open Source layout (`convert`) | Approve the removals |
| 5 | Copies `app/code`, adds our replacements for Commerce features and renames classes to ours (`build`) | Nothing |
| 6 | Compiles. Fixes what it can, by rule or with the local model, and proves each fix by running the step again (`build`) | Read each commit |
| 7 | Switches off the module it cannot fix, notes why, and goes on (`build`) | Decide what to do with each one |
| 8 | Copies themes and translations and deploys static content (`build`) | Check the pages |
| 9 | Upgrades a duplicate of the converted database with the new project, cut off from email and payments (`upgrade`) | Answer what it cannot decide |
| 10 | Checks features, data, pages and security patches (`components`, `verify-store`, `security`) | Try your business flows |
| 11 | Rehearses the whole run and shows the go-live checklist (`replay`, `ready`) | Go live |

Steps 5 to 8 are early. They have been run on one real project, with scripted answers in place of the model: compile
and static content deploy passed only with many modules switched off, so that store did not yet work. `upgrade`
has not been run on a project made by `build`.

## What is built

- **A guided run.** One window: read the old project, copy the database, convert it to the Open Source layout,
  upgrade, check. A step cannot start until the one before it has passed.
- **23 Commerce features rebuilt** as Open Source modules, B2B included, on the same table names and rows.
- **Safety.** The source is only read. Test copies are cut off from email, payments and outside systems (the
  network block needs macOS).
- **Code and themes** (early). Copies the old store's own code and themes, fixes what it can and lists what it
  switched off.
- **Security.** Checks that published patches are in the new store, and applies them.
- **A local model**, run on your own machine, that drafts changes to custom code. Code checks limit it, and
  nothing it writes is applied without a person.

## What is tested

| Tested | How |
|---|---|
| The tool and its modules | Automated unit tests: `vendor/bin/phpunit` for the tool, and each module's `Test/Unit` |
| Copy, convert, upgrade and store checks | Run as commands on copies of real stores on a test machine |
| 8 features | Compared side by side with a running Commerce store |
| 15 more features | Tried on a test store, not compared side by side |
| Theme files that override Commerce features | Passed on made-up [evals](evals/README.md). Run on real stores, no theme file was rewritten: each was listed for a person, with the reason |

## What is not tested or not finished

- A full go-live run from start to finish has **never** been done. Rehearse before any live use.
- Copy, convert and upgrade have not been started from the window on a real store.
- Some rebuilt features still lack smaller parts; `docs/components.yaml` lists them for each one.
- Company accounts have not been compared with Commerce. Online payment after a purchase order, and return carrier
  labels, need outside accounts and are not done.
- Mage-OS has not been tried. Table prefixes are refused.
- `build` does not override third-party code, and not every custom module or theme change can be carried over by it.

The status of each feature, and what it still lacks, is in [docs/components.yaml](docs/components.yaml).

## Contents

1. [How it works](#how-it-works)
2. [Words used here](#words-used-here)
3. [Before you start](#before-you-start)
4. [Install once](#install-once)
5. [The window: the easy way](#the-window-the-easy-way)
6. [Settings](#settings)
7. [The same steps as commands](#the-same-steps-as-commands)
8. [Practise: run everything twice](#practise-run-everything-twice)
9. [Go live](#go-live)
10. [When a step stops](#when-a-step-stops)
11. [What it cannot do yet](#what-it-cannot-do-yet)

## How it works

You open one window and answer its questions. It checks where you are, suggests the next step, and runs it only
when you type `yes`.

| # | Step | In plain words | Changes |
|---|---|---|---|
| 1 | Read the old project | Lists what needs a decision | Nothing |
| 2 | Old custom code | Writes proposals for your developer | Nothing |
| 3 | Copy the database | Copies it and checks the copy is identical | Makes the copy database |
| 4 | Convert the copy | Reshapes the copy into the Open Source layout | The copy. Asks before removing rows |
| 5 | Upgrade | Builds the new store's database, adds replacement modules | The new database and new store folder |
| 6 | Check the features | Finds Commerce features with no replacement | Nothing |
| 7 | Check the store | Checks data, pages and indexes | Nothing |

Steps run in this order. None can be skipped. Every time the list is shown, the tool looks at your databases and
folders again, so a step that changed afterwards is shown as `changed`, not `done`.

## Words used here

| Word | Meaning |
|---|---|
| Old store | Your Adobe Commerce store |
| New store | The Magento Open Source or Mage-OS project that will replace it |
| Source | The old store's database. Only read |
| Copy | A copy of the source, made by the tool |
| Converted copy | The copy after `convert` |
| Terminal | The window where you type commands |

## Before you start

**You need a developer for the set-up.** Running the steps afterwards is typing commands and reading results.
Ask the developer to prepare the items below, and tick them off:

- [ ] A computer or test server that is **not** the live one
- [ ] PHP 8.3 or newer, and Composer
- [ ] A MySQL server for the copies, with the `mysql` and `mysqldump` programs
- [ ] A search server (OpenSearch or Elasticsearch) that the new store can use
- [ ] Free disk space of at least **4 times the database size** (copy, converted data and new store)
- [ ] A copy of the old store's code
- [ ] Access to the old store's database with a login that can **only read**
- [ ] A login on the test MySQL server that may create databases
- [ ] An installed new store (Magento Open Source or Mage-OS) with your own and third-party modules, using the
      **same encryption key** as the old store. Without that key, saved passwords and payment settings cannot be read

Plan the time. A database of about 10 GB took roughly two hours from copy to check on a laptop.
Larger databases take longer.

## Install once

Open a terminal in the tool's folder:

```bash
composer install
```

Check that it works. It should end with `OK`:

```bash
vendor/bin/phpunit
```

To type `migrate` instead of `bin/migrate`, run this in the tool's folder. It lasts until you close the terminal;
add the line to your shell profile to keep it.

```bash
alias migrate="$PWD/bin/migrate"
```

## The window: the easy way

```bash
migrate
```

To continue a migration, give its working folder:

```bash
migrate ~/migrations/my-store
```

### What it asks, in order

1. **A working folder**, outside both stores. It asks before creating it or writing in it.
2. **Three database files.** It makes them; you fill in the database name and user, then type `done`.
3. **Passwords**, typed hidden. They are never saved.
4. **Permission to use MySQL**, after listing what it will do. It never drops a database.
5. **The old store's code folder.** It only reads it.
6. **The new store's folder:** an installed Magento Open Source. Its `app/etc/env.php` must name the database in
   `new.yaml`.

Then it shows your checklist and asks to begin.

### What a session looks like

The store and names are invented.

```
Where the migration stands   (checked just now, 2 s)
  + done     1. Read the old project
  + done     2. Old custom code
  . to do    3. Copy the database
  . to do    4. Convert the copy
  ...

Next: Copy the database, about 19 min. Shall I run it? (yes/no)
> stauts
Did you mean "status" (show the checklist, checked again just now)? (yes/no)
```

### What you can type

| Word | Does |
|---|---|
| `yes`, `no` | Answer the question on screen |
| `hints` | Show this list |
| `status` | Check again and show the checklist |
| `next` | Why this step is suggested |
| `show` | What the next step will change |
| `log` | Output of the last step |
| `questions` | Decisions waiting for you |
| `check` | Run the full check of the latest finished step, where it has one |
| `back` | Change a set-up answer |
| `quit` | Leave. Progress is saved |

- These words answer at once.
- You may also type a sentence. A model on your computer picks from the words above and asks "did you mean". This
  can take up to a minute. It cannot run anything by itself.
- A request to delete or drop something gets no suggestion: the tool has no such action.

### Signs and colors

| Shown | Color | Means |
|---|---|---|
| `+ done` | Green | Passed, and still as it was |
| `. to do` | Plain | Not run yet |
| `! changed` | Yellow | Changed after it passed. Later steps must run again |
| `x failed` | Red | Did not pass. Type `log` |
| `? unknown` | Yellow | Could not be looked at, for example a server is off |

### Decisions that are yours

A step may stop because the business has to decide something, such as what a company status may do. Type
`questions`. For company statuses the local model can draft an answer from the old store's code. You see:

```
Answer        label, can log in, can order
In short      the answer in plain words
Why           how the model got there
Not sure      what it says it did not see
Proof         the lines of your code it used
Your choice   yes, no, change, or type a question
```

Nothing is written until you type `yes`. The quoted lines are checked to exist, but the model can still read them
wrongly, so compare the answer with what the business says. Some statuses may get no draft; answer those yourself
with `change`.

## Settings

Everything the tool reads, and where it lives. The window creates the first two for you.

### In your working folder

| File | What it holds | You edit it? |
|---|---|---|
| `databases/old.yaml`, `copy.yaml`, `new.yaml` | Where each database is | Yes, once |
| `guide.yaml` | Your folders and file paths | Use `back` instead |
| `journal.yaml` | What was asked, answered and run | No |
| `status.yaml` | Which steps passed | No |
| `handover.yaml` | Decisions waiting and answered | No |
| `logs/` | Output of each step. **May hold store data** | No |

### Database files

```yaml
host: 127.0.0.1
port: 3306
database: shop_copy
user: migrate_user
password_env: MIGRATE_COPY_PASSWORD
```

| Key | Meaning |
|---|---|
| `host`, `port`, or `socket` | Where the MySQL server is |
| `database` | `old.yaml`: must exist. `copy.yaml` and `new.yaml`: must **not** exist yet; the tool creates them |
| `user` | For `old.yaml` use a login that can only read |
| `password_env` | Name of an environment variable holding the password. The window asks for it if it is not set |
| `table_prefix` | Stores with a prefix are refused today |

Do not write a password into these files.

### In the new store

`migration/company.yaml` answers what each company status may do. `questions` can write it, or you can:

```yaml
statuses:
    4: {label: On hold, can_login: true,  can_order: false}
    5: {label: Closed,  can_login: false, can_order: false}
websites:
    second_website:
        statuses:
            4: {can_login: false}
```

### Optional files

| File | When | Give it with |
|---|---|---|
| Your own tables that use `row_id` | `convert` asks for it | `back` in the window, or `--definitions=` |
| Accepted gaps | You decide to go without a feature or some code | `back` in the window, or `--accept=` |

An accepted gap names who decided and why:

```yaml
accepted:
    the_feature_name:
        by: Your Name
        reason: We stopped using this last year.
```

The store check writes a ready-made `accept-template.yaml` for missing code. Differences in data cannot be
accepted.

### The local model

The tool uses `gpt-oss:20b` through Ollama on your own computer, and refuses any other address. It drafts
decisions, reads typed sentences and, with `--patches`, proposes code changes. Without it everything else works.

```bash
ollama pull gpt-oss:20b
```

With `--patches` the tool remembers, per project, what its checks rejected, and tells the model when it asks again about a place that failed.
After you merge changes you have read, `bin/migrate remember /path/to/old-store` lets a later run reuse them
([page 39](docs/areas/39-failure-memory.md)). `--no-memory` switches memory off.

To switch off Ollama's own cloud features, start it like this:

```bash
OLLAMA_NO_CLOUD=1 ollama serve
```

Why this model, and what it is given: [Your data: where it goes](docs/data-safety.md).

### Opening a test copy

```bash
bin/migrate serve /path/to/new-store --port=8080
```

Use this to look at a store that `upgrade` built for testing. Run `upgrade` with
`--base-url=http://localhost:8080/` first. While served this way:

- The server cannot connect to other machines, so no module can send mail or call a live system.
- The browser loads nothing from other hosts, such as payment or tracking scripts.

`upgrade` also runs `bin/magento` cut off in the same way. The server block needs **macOS**. On other systems the
tool says it is not blocked: block outgoing connections with that machine's firewall. A store served any other
way (nginx, Apache) is not covered.

### Rules for test copies

`config/safety.yaml` lists what is switched off so a test store cannot email or charge anyone. Change it there,
not in the code.

## The same steps as commands

The window runs these for you. Use them for scripts, or to run one step alone. `bin/migrate list` shows all of
them. `bin/migrate start --run=FOLDER` is a shorter guided run without the conversation.

Outside the window, you set the passwords yourself before you start, one for each name used in your database
files. Before step 5, set the database name in the new store's `app/etc/env.php` to the one in `new.yaml`.

```bash
export MIGRATE_COPY_PASSWORD='the test server password'
```

In the commands below, replace the paths with your own. `source.yaml`, `copy.yaml` and `new.yaml` are
[database files](#database-files). If `mysql` and `mysqldump` are not found on their own,
add `--mysql-path=/folder/that/holds/them` to `copy` and `upgrade`.

### Step 1. Look at the old store

```bash
bin/migrate assess /path/to/old-store --db=$HOME/migration/source.yaml --target=/path/to/new-store
```

**You get:** a report folder listing the old store's packages, own code, patches and data, and what needs a
decision. **Do:** read it with your developer before going on. Nothing has been changed.

### Step 2. Prepare the new store's code

```bash
bin/migrate code /path/to/old-store
```

**You get:** a proposed `composer.json` for the new store. Nothing is applied.

Add `--target=/path/to/new-store` so replaced Magento packages are checked against the new store. The report also
says what happens to each patch of the old store.

This step is optional help for your developer. With `--patches` it also asks an AI model that runs on your own
computer (through Ollama) to suggest code changes. A developer reviews them and puts the chosen ones on a new
branch with `bin/migrate apply`. Nothing is applied without that command.

### Step 3. Copy the database

```bash
bin/migrate copy --source=$HOME/migration/source.yaml --copy=$HOME/migration/copy.yaml
```

**You get:** a new database and a list of checks, each `passed` or `FAILED`.
**Go on when:** all are `passed`.

To check the copy again later:

```bash
bin/migrate verify --source=$HOME/migration/source.yaml --copy=$HOME/migration/copy.yaml
```

### Step 4. Convert the copy

Run it first without approval. It only **lists** what it would remove and what stops it:

```bash
bin/migrate convert --copy=$HOME/migration/copy.yaml --open-source=/path/to/new-store
```

Read the list. Old, unused versions of pages, products and so on are saved to a file before they are removed.
When you agree, run it again with approval:

```bash
bin/migrate convert --copy=$HOME/migration/copy.yaml --open-source=/path/to/new-store --approve-removals
```

**Go on when:** every check is `passed`.

### Step 5. Upgrade into the new store

```bash
bin/migrate upgrade --from=$HOME/migration/copy.yaml --to=$HOME/migration/new.yaml --project=/path/to/new-store
```

**What happens:** the tool duplicates the converted copy and first makes the duplicate **safe to test**: emails,
scheduled jobs, live payment methods and outside connections are switched off. Then it adds the replacement
modules your data needs, updates the database and rebuilds the indexes. This is usually the longest step.

To browse the new store afterwards, add the address it will answer on, for example
`--base-url=http://localhost:8080/`.

It may stop and ask you to approve something. Read what it lists, and only then run it again with the option it
names (`--approve-drops` or `--approve-classes`).

**Company accounts (B2B):** if it asks what each company status may do, answer in
[`migration/company.yaml`](#in-the-new-store). Or let the model draft it; `status.yaml` is the record file the
tool names at the end of a step:

```bash
bin/migrate questions --status=/path/to/status.yaml
```

```bash
bin/migrate draft --status=/path/to/status.yaml --source=/path/to/old-store
```

```bash
bin/migrate approve company.status.7 --status=/path/to/status.yaml --project=/path/to/new-store --by="Your name"
```

To change a draft, add `--can-login=no`, `--can-order=no` or `--label="Name"`. To refuse it, add `--reject="why"`.

To copy the store's own code and themes into a plain Open Source project and fix what stops it (early version,
[page 40](docs/areas/40-build-the-new-project.md)):

```bash
bin/migrate build /path/to/old-store /path/to/new-store
```

It copies `app/code`, adds the replacement modules the code asks for, uses our class names where a module has the
same class, and compiles. While compile fails, the local model changes one method at a time; a change is kept only
if the step gets past the error. Then it copies `app/design` and `app/i18n` and deploys static content. Each step is
a commit in the new project, so read them. Errors with one right answer, such as a command that returns no exit code, are fixed by rule without the model;
`--no-model` fixes only those.

**What cannot be fixed does not stop the run:** its module is switched off in the new project and listed in the
report as a blocker. Third-party files are never edited. `--stop-on-error` stops there instead. A later run leaves the same modules off;
delete `app/etc/build-switched-off.json` in the new project to try them again.

Install your Composer packages in the new project first. It does not override third-party code, run the database
upgrade or open pages yet. Building runs the old store's code.
**The model's fixes have only been tried with scripted answers**, not yet with the model on a real project.

### Step 6. Check the features

```bash
bin/migrate components --from=$HOME/migration/copy.yaml
```

**You get:** one line per Commerce feature that holds data: `ok` or `BLOCKER`.

A `BLOCKER` means the new store has no replacement yet. Either get it built, or decide to do without it and
record that in a file, saying who decided and why:

```yaml
accepted:
    the_feature_name:
        by: Your Name
        reason: We stopped using this last year.
```

```bash
bin/migrate components --from=$HOME/migration/copy.yaml --accept=$HOME/migration/accepted.yaml
```

### Step 7. Check the new store

```bash
bin/migrate verify-store --from=$HOME/migration/copy.yaml --to=$HOME/migration/new.yaml --project=/path/to/new-store
```

Add `--url=http://localhost:8080/` when the new store is running on your computer, so its pages are opened too.
Add `--original=` (the `source.yaml`) and `--old-project=` to compare with the old store.

**Own and third-party code.** The check fails while the new store lacks an extension or a class of the old one. Add
the code, or decide to go without it. To record that decision, the check writes a file named `accept-template.yaml`
in its report folder. Copy it, delete the lines you do not accept, give your name under `by` and why under
`reason`, and pass it as `--accept=`. Only missing code can be accepted, never a difference in the data.

**Then look yourself:** open the new store and try the things your business depends on: search, a product, the
cart, checkout, an account and the admin screens.

### See where you are

At any time:

```bash
bin/migrate status work/shop_copy/status.yaml
```

(`shop_copy` is the database name from `copy.yaml`.)

## Practise: run everything twice

Before going live, run steps 3 to 7 in one go. Write a plan file, `plan.yaml`, with the same choices you used
above:

```yaml
steps:
    copy: {source: /home/you/migration/source.yaml, copy: /home/you/migration/copy.yaml}
    convert: {copy: /home/you/migration/copy.yaml, open-source: /path/to/new-store, approve-removals: true}
    upgrade: {from: /home/you/migration/copy.yaml, to: /home/you/migration/new.yaml, project: /path/to/new-store}
    components: {from: /home/you/migration/copy.yaml}
    verify-store: {from: /home/you/migration/copy.yaml, to: /home/you/migration/new.yaml, project: /path/to/new-store}
```

Add to a step any other option you needed, for example `approve-classes: true`.

The tool never deletes a database. Before each practice run, **you** remove the two it made last time
(`shop_copy` and `shop_new`, never the source), and the matching note file
`work/shop_copy/upgrade/duplicated-shop_new`. Ask your developer if unsure. Then:

```bash
bin/migrate replay --plan=$HOME/migration/plan.yaml
```

**You are ready when it passes twice in a row.** If the tool, the new store's code or your decision files change
between the two runs, the count starts again.

## Go live

Do this with your developer. The full go-live run has not yet been tried from start to finish, so rehearse it
fully first.

1. See what is still open (for a run made in the window, use the working folder's `status.yaml`):

```bash
bin/migrate ready work/replay/plan/DATE-TIME/status.yaml
```

   (Use the folder of your last practice run.)

2. Check that the new store has every published security patch. Put the patch files in one folder, then:

```bash
bin/migrate security /path/to/new-store --patches=/path/to/patches
```

   Add `--apply` to apply the missing ones. Run it again after every `composer install`. Also run `composer audit`
   in the new store and update each library that has an allowed fix. After go-live, follow the
   [patch routine](docs/patch-routine.md).

3. Put the old store into maintenance, take a fresh backup, and run steps 3 to 7 again on the latest data. Use
   new database names, and a new store folder that was never used for testing. In step 5 add `--for-cutover`, which
   keeps the real email, payment and address settings.

   The tool moves the database, not files. Copy the old store's `pub/media` into the new store, then run
   `bin/magento setup:upgrade` there. That moves quote attachments into `var`, where customers cannot open them
   by address.

4. Switch your domain and live passwords to the new store, place one real order per payment method, and only
   then end maintenance. Keep the old store until you are sure. Also:
   - Change the encryption key and the passwords of outside systems, as the security bulletins ask. Keep the
     old key in the list, so stored data still opens.
   - Keep `var/negotiable_quotes_attachment` and `var/rma_item` between releases and include them in backups.
     They hold files customers uploaded.
   - Before switching, check the new server: it meets the 2.4.9 system requirements, cron runs, search is
     reindexed, and a load test with your normal traffic passes.

## When a step stops

A stop is normal: the tool stops instead of guessing. In the window type `log`. The last lines say why and often
what to do.

| It says | What to do |
|---|---|
| The copy database already exists | Remove that test database yourself, or use another name in `copy.yaml` |
| Duplicated rows under these unique keys | The old data is broken there. Run `copy` again with `--accept-non-unique=<key>` for each key it names |
| `declare it with --definitions` | Your developer describes them in a file and passes it with `--definitions` |
| The project's env.php does not point at the database | Set the database name in the new store's `app/etc/env.php` to the one in `new.yaml` |
| Nothing was upgraded. Run again with `--approve-drops` | Read what would be removed. Approve only if it is expected |
| The project has to decide these in `migration/company.yaml` | Type `questions` in the window, or fill in [the file](#in-the-new-store) |
| Too little disk space | Free space on the database server, then run the step again |
| `BLOCKER` | See step 6 |
| `bin/magento ... failed. See ... magento.log` | Send that log file to your developer |

Reports and logs are in the `work` folder, under the copy database's name. They can hold data from your store:
keep them private.

## What it cannot do yet

- Databases whose table names have a **prefix** are refused. Nothing is changed.
- Moving only new orders and customers at go-live (to shorten downtime) is not built. The whole run happens
  during maintenance.
- `build` cannot yet replace every Commerce class that custom code uses. Modules that need a missing one are
  switched off.
- In the window, the copy, convert and upgrade steps have not yet been started on a real store. Those commands
  themselves have passed.
- The model does not draft every company status, and its explanation can be wrong.
- It does not replace testing. You and the business confirm that the new store behaves as expected.

## For developers

- [All documents and design pages](docs/README.md)
- [How it works, in diagrams](docs/diagrams.md)
- [Architecture](docs/architecture.md)
- [Module guides](docs/modules/README.md): one per replacement module, and where business logic goes
- [AI boundaries](docs/boundaries.md)
- [Your data: where it goes](docs/data-safety.md)
- [Evals](evals/README.md): check the model step after changing a rule, the prompt or a check
- [Existing tools review](docs/existing-tools-review.md)

## Licence

[Open Software License 3.0](LICENSE).
