---
title: 'A site that moves to Pro is told to update its Free workflow, and its paid commands wait for it'
type: 'bugfix'
ticket: 177
created: '2026-12-21'
status: 'built'
baseline_revision: '8e23e7a23db498715b90ff84b98ea43e2d54684c'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context:
  - '{project-root}/_bmad-output/backlog/bug-a-site-that-moves-to-pro-is-not-told-to-update-its-free-workflow.md'
  - '{project-root}/docs/brand.md'
  - '{project-root}/memory/llm-options-architecture.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On a licensed Pro site whose stored workflow report says `variant: free`, only the n8n Workflow page reads that report: the gate (`why_not()`) knows role and plan only, so the paid commands are offered, sent, charged to the quota and never answered (the Free template's unknown-command item carries no `callback_url`, so the row stays "running"); no notice reads it elsewhere, and nothing learns the variant at the move when no report is stored.

**Approach:** One predicate on the Pro build, "licensed and the stored report says Free", feeds a third gate reason `workflow` (after role and plan), so REST refuses, the viewer block lists `held_commands`, the detail panel shows them held, cron skips, and a manager-only warning notice on Dashboard and Post Reviews links to the page's fix. The first licensed admin load schedules one WP-Cron test ping when a URL is saved and no report exists.

## Boundaries & Constraints

**Always:** all new PHP in `*__premium_only` methods or `if ( postquality_fs()->is__premium_only() ) { … }` blocks (ADR 0014); order role → plan → workflow, free-tier commands never held; the hold reads only the stored report, so Update workflow, a download, `GET /workflow` or a URL change (which delete it) release it at once; the one check pings with `$diagnose` false (no n8n API call), never records a failure, records a passing answer as a test does; `gate_error()` keeps `pqm_feature_gated` and 403; copy per `docs/brand.md`, through `__()`.

**Never:** no change to `welcome_state()`, `setup_attention()`, the n8n Workflow page's states, sentences or actions, the plan-locked copy, the Free build's behaviour, the template, the DB schema or REST routes/args; Insert into Post is not held; no ping on page load beyond the one scheduled check; no automatic Update workflow.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Held, manager | Pro, licensed, report `variant: free`, `postquality_manage_settings`, Dashboard or Post Reviews | Warning notice, link text by page `fix` (update / key / reimport / test) to the n8n Workflow page — `render-matrix-harness.php` | — |
| Held, elsewhere | same, n8n Workflow or Settings page; or a viewer without manage_settings | no new notice — `render-matrix-harness.php` | — |
| Gate order | role × plan × report over the 8 commands | role → `role`; unlicensed → `plan`; licensed + Free report + paid → `workflow`; free tier never — `caps-harness.php` Row 4 | — |
| Viewer block | `GET /posts`, held site | `held_commands` = the 4 paid; disjoint from gated and hidden — `rest-posts-harness.php` | — |
| Sent anyway | `POST /trigger-review` `sources`, held | 403 workflow copy (manager / other), no `wp_remote_post`, no quota, no row — `quota-harness.php` | role refusal first, as today |
| Insert | stored Sources items, held | `POST /insert-block` inserts — `insert-block-harness.php` | — |
| Schedule | `cron_command` `seo`, held | batch skipped, no webhook; `review` still runs — `cron-gate-harness.php` | — |
| Unknown / Pro | report null or without variant | nothing held, no notice — `caps-harness.php`, `render-matrix-harness.php` | — |
| Released | Update workflow deletes the report | held list empty on the next read — `caps-harness.php` | — |
| The move | first licensed admin load, URL saved, report null | option written, one event scheduled; later loads schedule none — `setup-harness.php` | not licensed: nothing written |
| Check answers | event runs, Free template answers | report stored `variant: free`, via `test` — `setup-harness.php` | — |
| Check fails | event runs, ping fails or times out | report stays null, no `failed` record — `setup-harness.php` | — |
| Free build | stripped tree | no notice, no hook, `why_not()` never `workflow`, `held_commands` `[]`, uninstall deletes the option — `free-build-harness.php` | — |
| Panel | `held_commands: ['sources']`, manager / other | held button (no Run), its title and note; Insert still offered — `tests/js/post-reviews-table.test.js` | — |

**Decided (owner, plan checkpoint 2026-12-21):** the new option `postquality_pro_check` and the one-time cron hook `postquality_check_workflow` are allowed; the plan, its length and the proposed wording are approved. The Free template leaving a paid command unanswered (no callback, the row stays running) is out of scope here and filed as its own ticket.

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-features.php` -- `why_not()` L172–184 (add the premium block after `plan_allows()` L179); `commands_refused_for()` L304, `gated_commands()` L292 (pattern for `held_commands()`).
- `postquality/includes/class-pqm-rest-api.php` -- `check_can_insert()` L331–340 (accept `workflow`); `gate_error()` L346–364 (third copy); `trigger_review_callback()` gate L730–733 runs before quota L738 and webhook L771 (no change needed there); viewer L1072–1084; `save_review` records the variant L599–602; Update deletes the report L1955/L1965.
- `postquality/includes/pqm-functions.php` -- `postquality_workflow_report()` L420–440 (the one reader), `postquality_record_workflow_version()` L451–462 (reuse).
- `postquality/admin/class-pqm-admin.php` -- `admin_notices()` L157–210 (insert after the workflow-page return L165–167); `workflow_page_state()` L1521–1602 (`fix` L1569–1570, reuse); `ping_webhook()` L2315 records a failure L2328–2337 (do not use for the check); `sent_ping()` L2355 (private, wrap it); `ping_reply()` Free-on-Pro branch L2405–2409. Unchanged: `welcome_state()` L134–143, `setup_attention()` L152–155, Free sentence L1694.
- `postquality/includes/class-pqm-cron.php` -- `HOOK` L12, `clear_scheduled_events()` L48–53, `run_scheduled_review()` plan skip L74–76.
- `postquality/postquality.php` -- premium block L133–154 (license hooks L145–147 stay), cron block L196–201.
- `postquality/includes/class-pqm-activator.php` -- `uninstall()` L95–139 (`LAPSED_OPTION` L115, cron hooks L135–138); `postquality/includes/class-pqm-license.php` `LAPSED_OPTION` L24.
- `src/kit/runs.js` `isGated()` L53; `src/kit/copy.js` `LOCKED_*` L113–122; `src/post-reviews/detail-panel.js` `NotRunNote` L69–84, `CommandButton` L119–158, `canInsert` L236–240 (unchanged).
- Tests to update, not just extend: `rest-posts-harness.php` L564–565 (exact viewer keys), `setup-harness.php` L877–886 (counts `admin_init` actions), `caps-harness.php` L475 (uninstall list), `prefix-harness.php` L50/L56 (Row 10 names).

## Tasks & Acceptance

**Execution:**
- [ ] `postquality/includes/class-pqm-license.php` -- `const PRO_CHECK_OPTION = 'postquality_pro_check';` beside `LAPSED_OPTION`, outside any strip -- uninstall on both builds.
- [ ] `postquality/includes/class-pqm-features.php` -- public `workflow_is_free__premium_only()` (`is_pro()` and report variant `free`); in `why_not()` a premium block returning `'workflow'` for a paid entry when it holds; public `held_commands()` = `commands_refused_for('workflow')`; docblocks name the third reason -- one gate.
- [ ] `postquality/includes/class-pqm-rest-api.php` -- `gate_error()` workflow copy, manager or not; `check_can_insert()` treats `workflow` as allowed; viewer `held_commands` after `hidden_commands` -- AC2.
- [ ] `postquality/includes/class-pqm-cron.php` -- skip the batch when `workflow_is_free__premium_only()` and the command is paid; `CHECK_HOOK = 'postquality_check_workflow'`, `check_workflow()` (re-checks licensed, URL saved, report null; calls the admin wrapper; records only `ok`); `clear_scheduled_events()` clears it -- AC2, AC3.
- [ ] `postquality/admin/class-pqm-admin.php` -- `note_pro__premium_only()` on `admin_init`: option unset and `is_pro()` → write the time (autoload on), schedule `CHECK_HOOK` once when a URL is saved and the report is null; `check_ping__premium_only( $url )` = `sent_ping( $url, false )`; `workflow_notice__premium_only( $screen_id )` called from `admin_notices()` in a premium block -- AC1, AC3.
- [ ] `postquality/postquality.php` -- in the premium blocks: `admin_init` → `note_pro__premium_only`, `CHECK_HOOK` → `check_workflow` -- AC3.
- [ ] `postquality/includes/class-pqm-activator.php` -- uninstall deletes `PRO_CHECK_OPTION` and clears `postquality_check_workflow` -- no leftovers.
- [ ] `src/kit/runs.js`, `src/kit/copy.js`, `src/post-reviews/detail-panel.js` -- `isHeld()`; held copy; `CommandButton` held branch (`aria-disabled`, no-op, title and hidden suffix by `viewer.can_manage_settings`); `NotRunNote` held line -- AC2.
- [ ] `tests/harness/` (the eight named in the matrix and Code Map) and `tests/js/post-reviews-table.test.js` -- every matrix row; each `[fix]` row fails on 8e23e7a -- AC7.
- [ ] `docs/policies/privacy.md` L13 -- add "or, once, the move to Pro" to the test list -- truth (the postquality.com copy follows in a site PR).
- [ ] `docs/release-notes/unreleased.md` -- one paragraph (a behaviour existing Pro sites meet); `memory/freemium-and-roles.md` (Gate bullet: third reason) and `memory/llm-options-architecture.md` (Template variant: the hold, the one check, the option).

**Acceptance Criteria:**
- Given the ticket's criteria 1–5 and 7, when the build is done, then each holds on the matrix's rows.
- Given a Local site set up on the Free build, moved to the licensed Pro build, when the owner walks criterion 6, then notice, held command, Update workflow and a paid run follow in that order.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: investigation and plan draft on Opus, the step-03 implementer and its patch round on Sonnet, the quick review lens on Opus, the matrix audit and verification run on Sonnet (owner rule 2026-12-07; "Sonnet build, Opus review", 2026-12-14). Built in a git worktree in parallel with other tickets (owner, 2026-12-21).
- Verification after the patch round (session): `php -l` clean on every touched PHP file; 27 harnesses green; `npm run test:unit` 15 suites, 265 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- Matrix audit: every row has a passing test after the patch round (the re-import link text, a timeout of the one check, Insert offered beside a held command were added).
- Existing assertions changed, all following from the new behaviour: the two bug 144 Free-variant rows in `render-matrix-harness.php` now expect the held warning; the viewer keys in `rest-posts-harness.php` gain `held_commands`; the uninstall and prefix lists gain `postquality_pro_check` and `postquality_check_workflow`; `setup-harness.php` counts the `admin_init` closure only.
- `admin_init` is hooked outside `is_admin()` (WordPress fires it in admin only). `gate_error()` is not a premium block, so the Free tree keeps the workflow refusal sentences, unreachable there because `why_not()` never answers `workflow`; `free-build-harness.php` says so in its check's name.
- The one check is `sent_ping()`, so it waits for n8n's callback as a test does; a site n8n cannot call back stays unchecked. The option is written at the first licensed admin load whether or not a URL is saved; a site that saves its URL later is not checked by this path (its own connect test stores a report).
- Not shown: that each fix row fails on 8e23e7a (not re-run against the baseline).
- Open: the owner's Free-to-Pro walk (criterion 6), in the combined walk after the build run. The policy's copy on postquality.com follows in a site PR after the merge. To file: the Free template answers a paid command with no callback, so its row stays running.

## Plan Change Log

- 2026-12-21, review finding 1 (high): the task telling `clear_scheduled_events()` to clear the check hook was wrong, because `schedule()` reuses that helper on every Settings save. Amended in code, not by re-deriving: `PostQuality_Cron::clear_check_event()` clears it at deactivation, uninstall clears it as planned. Known-bad state avoided: the check hook in any helper the review schedule calls. KEEP: everything else of the build. The method routes a plan-caused finding to a full revert and re-derivation; the session chose a patch because the fix is one small function with its tests and no public surface.

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | Any Settings save cancels the one workflow check for good | high | `clear_scheduled_events()` cleared `CHECK_HOOK`, and `schedule()` (L35) calls it on every write of `postquality_settings`; `postquality_pro_check` is already written, so the check is never scheduled again. Caused by the plan's task ("`clear_scheduled_events()` clears it"); fixed as a patch at the session's decision (a separate deactivation callback, three harness rows), see Plan Change Log | patch |
| 2 | quick | The Panel row's "Insert still offered" has no JS test | low | Both new tests used `reviews: []`, so `InsertBlock` was never reachable | patch |
| 3 | quick | The release note and the privacy line describe the check loosely | medium | The check runs once at the first licensed admin load, only with a URL saved and no report, and a site already on Pro gets it once after the update; both texts now say so | patch |
| 4 | audit | Matrix gaps: the re-import link text, a timeout of the check | low | The session's matrix audit; rows added | patch |

## Design Notes

Proposed wording, for the owner's approval:
- Notice (`notice-warning`): "Your n8n workflow is still the Free one: update it before Sources, SEO, Audit and Rewrite can run. Review and Takeaways keep working." Link: "Update workflow" / "Enter your n8n API key" / "Re-import the workflow" / "See what to fix" (the page's `fix`: update, key, reimport, test).
- REST, manager: "%s needs the Pro workflow, and your n8n workflow is still the Free one. Update it on the PostQuality → n8n Workflow page, then try again." Other: "%s needs the Pro workflow, and the n8n workflow is still the Free one. Ask an administrator to update it, then try again."
- Held button title, manager: "Update the n8n workflow first: it is still the Free one." Other: "Ask an administrator to update the n8n workflow first." Hidden suffix: "(update the n8n workflow first)". Not-run note: "Not run yet — update the n8n workflow first." / "Not run yet — ask an administrator to update the n8n workflow."

The notice is not a first-run message (bug 144): on a site not yet complete, Post Reviews can show the welcome info line beside it. The admin notice, not the React data, owns it: one renderer for both pages, Free build untouched. A report that also carries `failed` or `miswired` keeps its `variant`, so the hold stays and the link reads "See what to fix".

Unverified assumptions: WP-Cron runs the single event on a following request (with `DISABLE_WP_CRON`, at the system cron's pace), so the notice may first show on the next page; `is_pro()` is true on the first admin load after activation; the Free template's unknown-command run sends no callback (read in `n8n-workflow-free.json`, Parse Input and `POST Result to WordPress`, not run on n8n).

Skipped: the Free template's unknown-command item without `callback_url` (an unknown workflow's paid run stays "running") — file it as its own bug, template change.

## Verification

**Commands:**
- `php -l` on each touched PHP file -- expected: no syntax errors.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: every harness 0 failed, `free-build-harness.php` included.
- `npm run test:unit` -- expected: green; `npm run lint:js` -- expected: no errors; `npm run build` -- expected: builds.

**Manual checks (if no CLI):**
- Agent on Local (`docs/local-verification.md`): Free build set up, report `variant: free` and a second state with the report deleted; Pro build licensed; read the options, the scheduled event, `GET /posts` `held_commands`, a refused `POST /trigger-review`, `debug.log` clean.
- Owner on Local: criterion 6's walk, Free → Pro → Dashboard, Post Reviews, a paid command, the notice's link, Update workflow, back, a paid run.

