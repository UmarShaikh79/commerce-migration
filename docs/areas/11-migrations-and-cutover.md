# 11. Migrations and cutover

Status: **approved** (2026-12-27). Follows [page 0](00-governance-and-code-format.md).

## 1. Scope
In: the whole run from first assessment to live, media files, rehearsal and replay, the maintenance window,
go-live checks, rollback and the first days after.
Out: server sizing and hosting, themes and storefront work, and SEO changes; see section 9.

This page puts the other pages in order. Where one of them says more about a step, it applies.
Nothing here has been run.

## 2. Principles
1. The Commerce store is never changed by the migration and stays usable until you switch.
2. Production is only read, apart from maintenance mode and pausing its jobs at cutover.
3. What goes live is what was rehearsed.
4. Nothing tested goes live (page 2).
5. Go-live is your decision, made on a checklist with no open blockers.

## 3. Stages

| Stage | What is done | Page | Ready for the next when |
|---|---|---|---|
| `copy` | Copy the source database | 2 | The copy matches the source |
| `assess` | Read code, database, settings, integrations | All | Every finding has a rule |
| `code` | Make code work on both editions | 4 | Tests pass on the Commerce copy |
| `convert` | Convert a database copy | 2 | Data checks pass |
| `upgrade` | 2.4.9, security release, Open Source packages | 3, 9 | Store opens; checks pass |
| `components` | Replace Commerce and B2B features | 1 | Parity lists pass |
| `verify` | Full test on a test copy | All | No open blockers |
| `replay` | Timed rehearsals of the whole run | 2 | Two in a row pass with no manual step |
| `live` | Cutover | Section 6 | Checks of section 7 pass |

**The gate:** a stage that changes data runs its own verification and is recorded as done only when it passes.
The next stage refuses to start otherwise. Running a stage again cancels the results built on it.

**Capture before it is gone:** golden scenarios (page 1), shipping rates (page 8), integration samples (page 10)
and screens (page 4) are recorded on Commerce early, while the licence is active.

## 4. Media and files

| Item | How |
|---|---|
| `pub/media` | Copy once early, then only what changed during maintenance; compare file counts and sizes |
| Files used by own modules and import or export folders | Listed at assessment; copied the same way |
| Generated files and image cache | Not copied; rebuilt |

Uploaded customer files stay as private as they were.

## 5. Rehearsal
- Each rehearsal starts from a fresh snapshot and runs the recorded steps (page 2).
- Every step is timed. The window is the longest rehearsal plus a margin you set.
- Code and settings are frozen before the last two.
- If the window is longer than the business can close, use the two phases of page 2.
- Practise the rollback once.

## 6. Cutover

| Order | Step | Who |
|---|---|---|
| 1 | Check for new security bulletins (page 9); confirm no open blockers | You |
| 2 | Tell customers and outside systems | You |
| 3 | Capture or void open payments where you can (page 7) | You |
| 4 | Maintenance on; empty queues; stop cron and consumers; record integration positions (page 10) | Tool, you |
| 5 | Final database snapshot and media changes; back up both | Tool |
| 6 | Replay (page 2) | Tool |
| 7 | Read checks: counts, totals, checksums, media, admin and storefront pages that write nothing | Tool |
| 8 | **Go or no-go** | You |
| 9 | Live credentials, DNS or server switch, enable cron and integrations one at a time | You, tool |
| 10 | One live payment per method, one label, first exchange with each system | You |
| 11 | Maintenance off | You |

A failed step stops the run. It is not fixed by hand on the live copy: fix, rehearse, try again.
If the window is about to run out, roll back.

## 7. Go-live checklist
- Every blocker closed or accepted by you in writing.
- Data checks match; skipped or removed rows are exported and listed.
- Parity, shipping, integration and security checks passed in the last rehearsal.
- Admin users with restricted roles handled (page 6).
- Licences for extensions confirmed (page 5).
- Backups of the old store made and a restore of them tried.

## 8. Rollback

| When | How | Lost |
|---|---|---|
| Before maintenance off | Point back to the old store, restart its jobs | Nothing |
| After the store has taken orders | Stop, export the new orders, return to the old store, enter them there | Manual work; order numbers must not clash |

The old store and its final backup are kept, switched off from outside systems, for a period you set. After the
first new order, fixing forward is normally safer than going back.

## 9. Not covered by these pages
Each needs its own page or a named person before a real migration:

| Item | Why it matters |
|---|---|
| Storefront themes and templates | A theme may depend on Commerce modules |
| Server, search engine, cache and queue setup | 2.4.9 needs newer versions than the current stores use |
| Load and performance test | A converted store has not been measured |
| URL rewrites and SEO | Addresses must not change; checked, not yet designed |

## 10. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Cutover method | Replay; two phases only if the window is too long |
| 2 | Rehearsals needed | At least two passing in a row on recent snapshots |
| 3 | May anyone fix data by hand on the live copy? | No |
| 4 | Who decides go or no-go? | The approver named for the client project |
| 5 | How long is the old store kept? | 30 days, unless the client needs longer |
| 6 | Themes | A separate page, before a real migration |

## Change log
- 2026-12-27: first draft.
- 2026-12-27: approved by the owner.
- 2026-12-27: added the copy stage and the verification gate between stages; status back to draft.
- 2026-12-27: approved by the owner.
- 2026-12-29: the owner removed the client or lawyer sign-off before release.
- 2026-12-30: the store check takes `--accept`, a file naming missing extensions and classes a person accepts, with
  their name and reason. Data differences cannot be accepted. To be reviewed.
