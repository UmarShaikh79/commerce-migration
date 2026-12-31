# 10. Third party integrations

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: every outside system that exchanges data with the store: systems that call the store's APIs, the store's own
calls out, file exports and imports, queues and scheduled jobs that do either.
Out: payment gateways (page 7), carriers (page 8), extension versions (page 5), server and firewall (page 11).

Evidence: **R** = read in two Commerce 2.4.x projects and databases; only names and counts. No credentials, data
or logs were read. Nothing has been run.

## 2. What we found (R)
- Each store has a handful of active API integrations.
- Scheduled order export profiles, a search service, an email marketing service, a tax service and mail delivery
  through extensions.
- Own modules add REST and GraphQL endpoints and scheduled jobs.
- Many own module files make outbound calls (a text match, so approximate). None of them mentions `row_id`.
- One cron job syncs negotiable quotes to the email service, so that integration depends on a B2B component.

## 3. Principles
1. Outside systems keep working without changes on their side: same URLs, payloads and credentials.
2. Ids that outside systems may hold (`entity_id`, SKU, order numbers) do not change (page 1).
3. Nothing is sent twice and nothing is missed at cutover.
4. A test copy cannot reach any outside system except a sandbox you name.
5. The agent never calls an outside system and never reads a credential.

## 4. Finding them

| Source | Shows | Misses |
|---|---|---|
| Admin integrations, tokens, admin users | Who may call the API | Whether they still do |
| Code: endpoints, jobs, consumers, outbound calls | What the store can do | Whether it is configured |
| Configuration | What is switched on | |
| Web server access logs, if you provide them | Endpoints really called, by path and count | Calls outside the log period |
| You | Systems that read the database or a file share directly | |

The tool reduces logs to endpoint paths and counts before anything else sees them. Its list is shown with what it
could not see. You add the systems only you know about.

## 5. Journey of one integration

| Step | Code (our tool) | Agent | You |
|---|---|---|---|
| 1. Find | Sources in section 4 | Groups findings into one system each | Add missing systems |
| 2. Record | Direction, endpoints, schedule, data, owner | | Name the owner |
| 3. Capture | Saves sample API requests and responses, and sample export files, from the Commerce copy | | Provide sandbox access |
| 4. Adapt | Code changes under page 4 | Proposes a patch | Review patches |
| 5. Compare | Runs the same requests and exports | Explains a difference | |
| 6. Cutover | Section 7 | | Tell the other side; check the first exchange |

Captures use test data or have personal fields masked, and stay in the run folder.

## 6. Rules

| Finding | Rule | Action | Class |
|---|---|---|---|
| Built-in API or queue | `integration.core.keep` | Keep; compare responses | `automatic` |
| Endpoint provided by Commerce or B2B | `integration.component.api` | Our component provides the same path and fields; go-live blocker until it does | `automatic` |
| Vendor connector | `integration.vendor.version` | Page 5 | `automatic` |
| Own module | `integration.custom.port` | Page 4 | `ai_assisted` |
| Outside system reads the database | `integration.direct_db` | Check its queries for `row_id` and Commerce tables; its owner changes them | `unsupported` |
| Response cannot be kept the same | `integration.contract.change` | Agree the change with the other side | `decision` |
| Owner or purpose unknown | `integration.unknown` | Keep disabled on test copies; go-live blocker until identified | `unsupported` |
| No longer needed | `integration.retire` | Only if you ask for it | `decision` |

## 7. Cutover

| Order | What happens |
|---|---|
| 1 | Maintenance on. Stop cron and consumers on the old store after queues are empty |
| 2 | Ask outside systems to pause their calls |
| 3 | Record the last item sent and received for each integration |
| 4 | Take the snapshot and replay (page 2) |
| 5 | Check the recorded positions on the new store before enabling any job |
| 6 | Enable one integration at a time and check its first exchange |

Outside systems that push stock, prices or orders while the store is closed must hold them and send them again.
The old store stays switched off from outside systems, so it cannot send after the new one is live.

## 8. Verification

| Check | Passes when |
|---|---|
| API | Saved requests give the same fields and values |
| Authentication | Existing tokens work on the converted copy |
| Exports | Same rows and columns for the same data |
| Jobs and queues | Every job and consumer the old store ran is running, or has a recorded reason |
| No duplicates | The first run after cutover sends nothing already sent |
| Test copy | No outbound connection except to named sandboxes |

## 9. Code format
One descriptor per integration as a data object, mapped from an integrations file (`integrations.yaml`, not built yet) in the client repository.
Finders share an interface and are collected in a pool.

```php
interface IntegrationFinderInterface
{
    /**
     * @return IntegrationFinding[]
     */
    public function find(Project $project): array;
}
```

## 10. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Approval of the integration list? | None; you only add what the tool cannot see |
| 2 | Replace an integration during migration? | No |
| 3 | How is a connector proven? | Saved requests and exports, before and after |
| 4 | Test copies and outside systems? | Blocked unless you name a sandbox |
| 5 | Access logs? | Optional; reduced to paths and counts by code |
| 6 | New credentials for outside systems? | No, unless page 9 finds a compromise |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: approved by the owner.
- 2026-12-31: a store's own payment methods, carriers and web API routes are found by their settings and listed. To be reviewed.
