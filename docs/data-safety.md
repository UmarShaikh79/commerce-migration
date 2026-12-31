# Your data: where it goes

For anyone who has to decide whether this tool may run near customer, order or payment data.

**This is a description of how the tool is built, with ways to check it yourself. It is not a certificate, an audit
or a guarantee.** Nobody outside the project has audited it. The licence gives no warranty.

## Short answer

- The AI model runs on your own computer. No cloud AI is used, and no account or API key is needed.
- The tool sends no usage data, crash reports or update checks.
- Your database **is** copied, in full, to the MySQL server **you** name. Keep that server on the same machine, or
  treat it like your live one.

## Why a local model, and why `gpt-oss:20b`

A hosted AI service would receive your source code, and could receive whatever that code contains. A local model
receives it in memory on your own machine.

| Reason | Detail |
|---|---|
| Runs offline | Needs a network only for the first download |
| Open weights | Published under Apache 2.0 |
| Fits a developer laptop | Runs in 16 GB of memory, slowly |

It is the default, not the only choice: `--model=` takes another model installed in Ollama. It must still be local.

## What the model sees

| When | It receives | It does not receive |
|---|---|---|
| `code --patches` | A rule, one code file (or one function), the marked lines and what was rejected before | The database |
| Theme templates | The theme's template and the replacement's template | The database |
| `draft` and follow-up questions | Lines of your code about one company status, and your question | The database |
| A sentence typed in the window | The sentence and the list of words it may choose from | The database |

Passwords, keys and tokens that match known patterns are masked first. The masking is pattern based and **will not
catch every secret**. The model cannot open files, run commands or connect to anything: it only answers text.

## What the tool connects to

| Connection | Where | Carries |
|---|---|---|
| Ollama | This machine only. Other addresses and cloud models are refused | The text above |
| MySQL | The servers named in your database files | All of your store's data |
| Store pages (`verify-store --url`) | Addresses on this machine only, redirects included | A page request |

The tool does not set up encryption for database connections. Use one machine, a socket or a private tunnel.

## What is outside the tool

- **Installing** (`composer install`, `ollama pull`) needs the internet.
- **Ollama** is separate software. Start it with `OLLAMA_NO_CLOUD=1` to switch off its cloud features.
- **The new store** is a full Magento store. While run by `upgrade` or `serve` on macOS it cannot connect to other
  machines. Run any other way, or on another system, it can: use a firewall.
- **Your MySQL copies, `work/` folder and logs** hold real store data. Data is not anonymised. `work/memory/` holds
  lines of your code and the model's answers ([page 39](areas/39-failure-memory.md)).

## Check it yourself

1. Do the whole run with the network cut off (Wi-Fi off, or an outgoing firewall), after installing.
2. Watch outgoing connections with a firewall that lists them, such as Little Snitch or `lsof -i`.
3. Read the guard: `src/Service/Ai/LocalEndpointGuard.php`, and the only model client,
   `src/Service/Ai/OllamaClient.php`.

## Before you run it on real data

- [ ] Use a machine with disk encryption that is not the live server.
- [ ] Give the old store's database a login that can only read.
- [ ] Keep the copies on that machine, and delete them and `work/` when the migration ends.
- [ ] Get the approval your own payment, privacy and contract rules require.

## Reporting a problem

Report a suspected security problem privately, not in a public issue. See [SECURITY.md](../SECURITY.md).
