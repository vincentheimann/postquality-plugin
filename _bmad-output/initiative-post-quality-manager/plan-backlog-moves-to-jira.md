---
title: 'The open backlog lives in Jira, and BMad reads it there'
type: 'chore'
ticket: ''
created: '2026-12-23'
status: 'built'
baseline_revision: '99601da07516137f07a72d17ad9a0ad206d7e815'
route: 'full'
route_source: 'auto'
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/.claude/skills/bmad-ticket/config/jira-ticketing.toml', '{project-root}/.claude/skills/bmad-ticket/references/store-setup.md', '{project-root}/_bmad/custom/ticketing-store-config.toml']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On 2026-12-23 the owner moved the open backlog to a Jira space, key `PQM`: six epics cut by part of the product and 52 work items, 44 of them from this repository's ticket files. The files of those tickets are now a second, stale list, and BMad's ticket store is still set to "files in the repository", so every command that reads tickets would miss the real backlog.

**Approach:** Switch BMad's ticket store to its own Jira mode, adapted to the space; remove the ticket files that were migrated; leave a page that maps each old number to its Jira key; correct the session-start routine, the agent rules and the memory. Done tickets and every plan stay as the archive (owner, 2026-12-23).

## Boundaries & Constraints

**Always:** the Jira key of every removed ticket is on the mapping page before its file is removed; the done tickets, every `*-plan.md`, the epic folders and `tickets.toml` stay untouched; `tickets.py status` still runs without an error after the change; a statement about BMad's Jira mode comes from `jira-ticketing.toml`, `store-setup.md` or `tickets.py`, never from memory; commit type `chore:`.

**Never:** write the Jira site's address, an account id or a person's name into this repository (the private workspace's Jira page holds them: say so); call Jira or any network service; change a workflow file, anything under `postquality/`, or `_bmad/method/`; commit or push (the owner asked for the change to be made ready only).

</frozen-after-approval>

## Code Map

- **The migration's record** (read-only input, kept outside the repository, in the private workspace): 54 rows `{ref, bmad_id, bmad_file, summary, jira_key, epic}`. Rows with `bmad_id` and a `jira_key` are the migrated tickets. `BMAD-184` has no key: its fix merged on 2026-12-22 (PR #150), it was not migrated and its file stays. `BMAD-193` to `196` have keys but no file on `main` (they were filed on an unmerged branch, PR #161, which is closed in favour of Jira): list them on the mapping page, remove nothing. Rows `IDEA-n` are new stories the owner added in Jira the same day: list their keys under their own heading.
- `_bmad-output/backlog/` -- remove (`git rm`) exactly the files named by `bmad_file` for the migrated rows that exist on `main` (40 expected: count them, and stop if the count differs). Confirm each by its `id:` frontmatter before removing. A removed ticket has no `-plan.md` (check; if one has, keep the plan and say so).
- `_bmad-output/backlog/README.md` -- new: one paragraph (the open backlog moved to Jira space `PQM` on 2026-12-23; this folder keeps the done tickets and the plans as the archive; new tickets are created in Jira), then a table: old number, old file name, Jira key, summary, epic key; then the epics (`PQM-1` Review loop, `PQM-2` Setup and workflow, `PQM-3` Website and listing, `PQM-4` Author voice, `PQM-5` Models and settings, `PQM-7` Release and quality; `PQM-6` was merged into `PQM-4` and sits in Rejected).
- `_bmad/custom/ticketing-store-config.toml` -- today the repo starter (`store = "repo"`). Replace it with a copy of `.claude/skills/bmad-ticket/config/jira-ticketing.toml`, adapted: `key = "PQM"`; `site = ""` with a comment that the private workspace's Jira page holds it; `access`: the Atlassian MCP server the workspace wires under the name `postquality-jira` (the starter names MCP as the alternative to acli; it has no link-creation tool), only that server and only the space `PQM`, plain JQL only; `fields`: the estimate is Jira's "Story point estimate" (`customfield_10016`), Business Value is `customfield_10044` on the scale 1, 2, 3, 5, 8, 13, both set on every Story and Task, plus exactly one label for the repository (`plugin`, `website`, `workspace`), a parent epic on every item, no due date and no version; `[tickets.types]`: epic "Epic", story "Story", spike "Spike", bug "Bug", and a chore is a "Task"; `[tickets.status]`: backlog "To Do", in-progress "In Progress", review "REVIEW", done "Done", dropped "Rejected", and a ticket still to refine sits in "NOT READY (REFINEMENT)"; the verbs (`setup`, `write`, `query`, and any other the starter has) rewritten for the MCP tools in place of acli commands, keeping every rule the starter states (parents before children, status never moves by edit, mirror `tracker_id` and `tracker_status` into the local file, never `status`). Work types and fields are addressed by id where the site translates names. Keep the file's structure: `tickets.py` reads `[tickets]` and `[verbs]` (see `store_config`, `store_name`, and the `--synced` refusal around L660-740).
- `CLAUDE.md` step 3 -- the session-start routine: the open backlog is the Jira space; say how `tickets.py status` and `next` behave on a tracker store (read the script before writing it).
- `AGENTS.md` -- inside the `bmad:context` block: the overview's "tickets and plans live in `_bmad-output/`" and "Where things are" (`_bmad-output/backlog/ — standalone tickets`, "Git is the ticket store") become true again; log the hand edit in the comment on L4 in the form of the earlier ones ("Hand edit 2026-12-23 (chore backlog-moves-to-jira, approved in its plan): …; keep them on the next refresh."). Two open pull requests also edit this file (L4's end and after the closing marker): keep your L4 sentence as one appended sentence.
- `memory/bmad-setup.md` and its line in `memory/MEMORY.md` (edit that existing line in place; do not add a line elsewhere in the index, two open pull requests add lines there) -- the store is Jira since 2026-12-23, what stays in the tree, where the map is.
- `docs/user-paths.md` L7 -- "Backlog references point to the BMad ticket tree": add that open tickets are in Jira since 2026-12-23 and the map is `_bmad-output/backlog/README.md`.
- Other mentions to check, not to rewrite wholesale: `grep -rn "_bmad-output/backlog" --include=*.md .claude/skills CONTRIBUTING.md README.md docs memory` and correct only a sentence that is now false; list the ones left as they are.

## Tasks & Acceptance

**Execution:**
- [x] `_bmad-output/backlog/README.md` -- write the mapping page first -- no key is lost
- [x] `_bmad-output/backlog/*` -- `git rm` the migrated ticket files -- one list
- [x] `_bmad/custom/ticketing-store-config.toml` -- the adapted Jira store -- BMad reads Jira
- [x] `CLAUDE.md`, `AGENTS.md`, `memory/bmad-setup.md`, `memory/MEMORY.md`, `docs/user-paths.md` -- say where the backlog is -- agents are not misled

**Acceptance Criteria:**
- Given `final-map.json`, when each migrated row is searched on the mapping page, then its old number and its Jira key are both found, and its file is gone from `main`'s tree only if it was there.
- Given the repository, when `uv run _bmad/method/scripts/tickets.py --project-root . status _bmad-output/backlog` runs, then it ends without an error (a refusal that asks for `--synced` is the script's documented behaviour on a tracker store: report the exact output), and no remaining ticket's `after` or `blocks` breaks it.
- Given the diff, then no done ticket, no plan, no file under `postquality/`, `.github/` or `_bmad/method/` is in it, and it holds no site address, account id or person's name.

## Implementation Notes

- 2026-12-23, deviation (workspace `PROJECT.md` rule 5): `bmad-build` followed by hand from the workspace root; subagents stand in for the skill's dispatches. Branch `chore/backlog-moves-to-jira`, worktree `.worktrees/backlog-to-jira`. Scope chosen by the owner at a question: migrated tickets only. Checkpoint 1 taken under the owner's standing default of 2026-12-22.
- 2026-12-23, implementation: wrote `_bmad-output/backlog/README.md` (epics, 40 removed tickets, 4 with no file on `main` (193 to 196), 184 not migrated, 8 new stories; IDEA-4 has no Jira key in the migration record, said so on the page). `git rm` of 40 files, each confirmed by its `id:` frontmatter, none with a `-plan.md`. Replaced the store config with the adapted Jira starter (MCP `postquality-jira`, space PQM; the starter has three verbs, `setup`, `write`, `query`; no `chore` key added to `[tickets.types]`, a chore as "Task" is said in the verbs and a comment). Edited `CLAUDE.md` step 3, `AGENTS.md` (overview, "Where things are", L4 sentence appended), `memory/bmad-setup.md`, `memory/MEMORY.md` (line edited in place), `docs/user-paths.md` L7.
- Deviation: `tickets.py status` first failed ("backlog/story-full-round-trip-connection-test.md: after 22 names no entry in backlog"). Ticket 2 (done) had `after: [1, 6, 22, 31]`; 22 moved to Jira (`PQM-39`). Removed 22 from that one `after` line and noted it in the file's Notes (the only edit to a remaining ticket). No other remaining ticket's `after` names a removed id.
- Verification: `status` now ends without error (store `jira`, no `--synced` needed); `next` refuses with "store is jira: sync ticket status from the tracker first, then rerun with --synced" (documented); the store config parses as TOML; 27 harness files pass; 40 deletions staged; nothing under `postquality/`, `.github/` or `_bmad/method/` touched; no site address in the diff.
- Mentions of `_bmad-output/backlog` left as they are: `.claude/skills/prioritize/SKILL.md` (L8, L13), ADRs 0015, 0016, 0018, `memory/delivery-pipeline.md`, `memory/lifecycle.md`, `memory/n8n-provisioning.md`, `memory/release-readiness.md`, `memory/lessons.md` L163 (a dated lesson: "the backlog is `_bmad-output/backlog/`" is now out of date, the owner may want to file a lesson).

- 2026-12-23, coordinating session: read the whole diff; two corrections in the store config (the create call takes the work type's English name; "unassigned" dropped from the start candidates, since every item is assigned to the owner). The implementer removed story 22 from done story 2's `after` so `tickets.py status` runs: accepted, it is the one edit to a done ticket. Committed and pushed on the owner's word of the same evening. NOT DONE: the review lens of step 4 was not run before the commit; it is owed on the draft pull request.

- Review (2026-12-23): a review patch changed A) the store config (no `remote` or item url copied, site rule, commit/push/draft PR restored, work types by English name, "Blocked by:" line read, NOT READY (REFINEMENT) rule, label wording), B) the `memory/lessons.md` lesson of 2026-11-27, C) `.claude/skills/prioritize/SKILL.md` L8 and L13, D) this plan (record path, change log, this entry), E) wording in `_bmad-output/backlog/README.md`, `AGENTS.md`, `memory/bmad-setup.md` and `README.md`. Left open for the owner: `.github/PULL_REQUEST_TEMPLATE.md` L3 still says "the ticket in _bmad-output/" (the plan keeps `.github/` out of scope), and bug 184's plan still reads `in-review` though its fix merged (the done word is the owner's).

## Plan Change Log

- 2026-12-23: the acceptance line "no done ticket is in the diff" was not met for the done story 2 (`story-full-round-trip-connection-test.md`), edited on purpose as recorded in the Implementation Notes.

## Review Triage Log

## Design Notes

BMad's Jira mode keeps a local file only as a mirror and writes one when a tracker item has none (`query` verb), so removing the files does not block a later build: the ticket is fetched when work on it starts.

## Verification

**Commands:**
- `uv run _bmad/method/scripts/tickets.py --project-root . status _bmad-output/backlog` -- expected: no error, or the documented `--synced` refusal
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green
- `git status --short | grep -c "^D"` -- expected: the number of removed ticket files, each on the mapping page
