# Evals for the model step

Each case is a small made-up module. The runner copies it, runs `code --patches` on the copy, applies what was
proposed and runs it.

## Run

```bash
php evals/run.php --self-test        # proves the checks with known answers, no model needed
php evals/run.php                    # every case with gpt-oss:20b (Ollama must be running)
php evals/run.php link setup         # only cases whose name starts with these
php evals/run.php --model=name link  # another local model
php evals/run.php --memory=FOLDER    # keep failure memory there; run twice to see what it rescues
```

Run only the cases for the rule, prompt, check or model you changed.

## Outcomes

| Outcome | Meaning |
|---|---|
| `passed` | A proposal was made and it works |
| `left_correctly` | Left for a person, as it should be |
| `missed` | Left for a person, but it could have been done |
| `wrong_accepted` | A proposal was made and it is wrong: fix these first |
| `error` | The model did not answer or the command failed; not a score |

Results are saved in `evals/results/`.

## Add a case

`cases/<name>/` holds:
- `project/app/...`: the made-up files. Use `Acme` names; never paste client code or model output.
- `case.yaml`: `expect` (`proposed` or `for_a_person`) and a `good` and `bad` known answer.
- `check.php`: only for `proposed`. Gets the patched project and the run folder; exit 0 means it works.

Then run `--self-test` for the new case.

## Limits

Made-up cases are cleaner than real code. A high score does not mean that much of a real migration will work.

This repository is public: write every case from scratch. Code copied from a real project, even to show a bug,
must never be added.

## Fix cases

`evals/fixes/` holds errors for the fix loop of `build`: a made-up class and a step that fails until the class is
right **and still does its work**. `missing-method` cannot be fixed that way and must be left. The same command runs
them; name starts filter them too.

