# 39. Failure memory

Status: **built, to be reviewed** (2026-12-31). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope

The model runs with a fixed seed, so a place that failed once tends to fail the same way on the next run. The tool
now remembers what happened and uses it. **The model itself learns nothing**: its weights do not change.

In: the link field and setup patch proposals of `code --patches`.
Out: theme templates, drafts and typed sentences; sharing memory between projects.

## 2. What is remembered

In `work/memory/<project>-<code>.jsonl`, readable only by its owner. Passwords and keys that match known patterns
are masked before writing.

| Field | Meaning |
|---|---|
| `rule` | The rule the place falls under |
| `place` | A fingerprint of rule, file, function, marked lines and where they sit in the function |
| `stamp` | A fingerprint of the model's name, the system prompt and the rule text |
| `source`, `result` | Fingerprints of the whole file before the change and with it |
| `outcome` | `rejected` by a check, `held` because of another line, `declined`, `proposed`, or `applied` |
| `code`, `problem` | The answer, and why it was refused |

A line is added when something new happens at a place, not when it repeats what is known. A reply that could not be
read at all is not stored.

## 3. How it is used on a later run

| Found for this place, newest first | Then |
|---|---|
| `applied`, and the file is exactly as it was then | The change is used again without asking the model, after every check |
| `rejected`, with no answer that passed since | The request says what was rejected and why |
| Anything else, nothing, or a different `stamp` | Asked exactly as before |

So memory changes only the requests for places that got no usable answer. Reasons from other places are not passed
on: that was tried, and on a real module it rescued two places and lost five.

A later `rejected` of the same file cancels an earlier `applied`. A reused change does not count against `--limit`.

## 4. Confirming a change

Nothing is reused until you say so. Apply the patches, **read the branch**, merge what you accept, then:

```bash
bin/migrate remember /path/to/old-store
```

A change counts only when its file in the project is **exactly** as proposed. A file you corrected by hand, a branch
you did not merge and a dropped patch are not counted. If you later find a confirmed change is wrong, delete the
memory file.

## 5. Rules

1. Memory never skips a check, and nothing is applied without a person.
2. The model's own explanations are not reused.
3. Stored text reaches the model marked as data, cut to a short length.
4. The memory file is chosen from the project or given by you with `--memory`. It is never read from a patches
   folder, never inside the project, never a link, and an existing file that is not a memory file is left alone.
5. A change of model name, system prompt or rule text makes old entries stale. A change to a check or to the
   model's weights under the same name does not; the checks still run on every reused change.

## 6. Use

```bash
bin/migrate code /path/to/old-store --patches
bin/migrate code /path/to/old-store --patches --memory=/path/to/memory.jsonl
bin/migrate code /path/to/old-store --patches --no-memory
```

The default file is named after the project's folder: a fresh copy elsewhere starts empty, unless you pass
`--memory` to both `code` and `remember`. Do not give one project's file to another; the tool cannot tell.

## 7. Limits

- It only learns from what a check can see. A wrong change that passes every check stays wrong.
- `remember` trusts that you read what you merged.
- The file holds lines of your code. Delete it with the rest of `work/`.
- Whether a hint rescues a failed place has not been measured on a real module.

## Change log

- 2026-12-31: built.
