# 0. Common governance and code format

Status: **approved** (2026-12-27). Applies to every area page.

## 1. Scope
How decisions are made, what may change what, and how code and rules are written.
Area-specific rules belong on that area's page.

## 2. Governance

### Who decides
1. You approve area pages, decisions, patches, commits, pushes and downloads.
2. The code enforces boundaries and validators.
3. A model only proposes. There is no second model as referee; a failed case comes to you.

### Life of an area page
`draft` → `approved` → `built` → `verified`
- No code for an area before its page is `approved`.
- Changing an approved page puts it back to `draft`, with a line in its change log.
- One area is worked on at a time.

### Life of a rule
- Every rule has an id `area.topic.action`, for example `database.row_id.rekey`.
- Every rule belongs to one area page and has at least one test.
- Each finding ends in exactly one class:

| Class | Meaning |
|---|---|
| `automatic` | A script does it, and a check proves it |
| `ai_assisted` | A model proposes, validators check, you approve |
| `decision` | You choose; the choice is recorded |
| `unsupported` | Reported, never changed |

Anything that matches no rule is reported as `unsupported`. The tool does not guess.

### Never automatic
Changing or deleting money held for customers, payment data, credentials or keys; deleting data or code;
Composer changes. These need a recorded decision, and a model never touches them.

Reading them and keeping them unchanged needs no approval. The test copy rules on page 6 are approved with that
page, not on every run.

### Records
Each run keeps: rule id, what changed, who approved it, and for AI patches the model, prompt hash and check results.

## 3. Data handling
- Work only on a disposable copy. The original is never written to.
- No client code, client data or Adobe code in this project.
- No credentials in logs, reports or prompts.

## 4. Design patterns

Taken from your `MageTips_Odoo` module.

| Layer | Folder | Does | Does not |
|---|---|---|---|
| Entry point | `Command/` | Read input, call one service, print | Hold logic |
| Service | `Service/<Domain>/` | One job, usually `execute()` | Run queries |
| Data object | `Data/<Domain>/` | Hold values with typed getters and setters | Hold logic |
| Mapper | `Mapper/<Domain>/` | Take an object, return an object | Query, save, decide |
| Validator | `Validator/` | Check, one private method per check, throw | Change anything |
| Resource model | `ResourceModel/` | All database access | Hold business rules |
| Exception | `Exception/` | A permanent or transient base, then one per domain | |
| Varying behaviour | interface plus a pool | One class per case, such as one per payment method | Grow an `if` chain |

## 5. Code format

### Early exit
- Check the empty, invalid or not-applicable case first, then `return` or `throw`.
- No `else` after an exit. No nesting where an exit would do.
- No compound condition to decide a branch; write two checks. Simple ternaries and nested calls are fine.

### Data objects
- Values move between classes as data objects, never as associative arrays.
- Each has `private const` field names and nullable typed getters and setters, with no constructor arguments.
- Lists are arrays of data objects, documented as `Type[]`.

### Mappers
- Their only purpose is mapping: object in, object out, through `map()`.
- At an edge (YAML, JSON, a database row) the input is the decoded array, and the output is still an object.
- A mapper builds the object with `new`, then setters. No queries, saving or business decisions.

### Database
- No direct queries in services, commands, mappers or validators.
- Every read and write goes through a resource model. SQL and the query builder appear only there.
- A service may open a transaction through the resource model; it never writes the query.

### Files and classes
- PHP 8.3 or later, PSR-12, `declare(strict_types=1)`.
- Doc block on every file (module, copyright, author, OSL-3.0), class and method.
- Dependencies are private properties with `/** @var \Full\Class */`, assigned in the constructor. No promotion.
- Objects are created on their own line, then passed or returned.
- Unit tests mirror the source folders; integration tests cover services and commands.

### Example

```php
class StagedRowMapper
{
    /**
     * Turn one database row into a data object.
     *
     * @param array $row
     * @return StagedRow
     */
    public function map(array $row): StagedRow
    {
        $stagedRow = new StagedRow();
        $stagedRow->setRowId((int)$row['row_id']);
        $stagedRow->setEntityId((int)$row['entity_id']);

        return $stagedRow;
    }
}

class RekeyTableService
{
    /**
     * Re-key one table.
     *
     * @param Table $table
     * @return void
     */
    public function execute(Table $table): void
    {
        if (!$this->resource->hasRowId($table)) {
            return;
        }

        $this->resource->rekey($table);
    }
}
```

Rule files are YAML, one rule per file, in `rules/<area>/`.

## 6. Verification
A page is `verified` when its rules have passing tests and its own checks have run on a test project.

## 7. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Approvers | Only the owner |
| 2 | Licence header | OSL-3.0 |
| 3 | Enforce the format with PHPCS (PSR-12) and PHPStan | Yes |
| 4 | Where run records are kept | A folder beside the project copy, outside git |
| 5 | `ai_assisted` in the first version | Yes, for custom code only |
| 6 | Database access in the standalone tool | Its own `ResourceModel/` layer |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: added early exit, data objects, mappers and resource models, following `MageTips_Odoo`.
- 2026-12-27: approved with the suggested answers.
- 2026-12-27: approval is needed to change or delete, not to keep; status back to draft.
- 2026-12-27: approved by the owner.
