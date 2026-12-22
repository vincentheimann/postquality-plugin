---
id: 188
type: story
title: "Accepted Plugin Check warnings carry their reason at the line"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: false
risk: low
---

# Accepted Plugin Check warnings carry their reason at the line

## Description

The release's Plugin Check scan of the Free build reports 0 errors and 22 warnings, and the owner has accepted every one: 21 direct-database findings (`WordPress.DB.DirectDatabaseQuery.DirectQuery` and `.NoCaching`) on the plugin's own reviews table, and 1 `PluginCheck.CodeAnalysis.AIProvider.DirectIntegration` on the one-time Anthropic key check. Today the reason sits only in a plan file, so the scan's warning list never shrinks and a new finding hides among the 22. This chore puts each accepted finding's reason on its line as a `phpcs:ignore <sniff> -- <reason>` comment, the style the file already uses for other sniffs, so the warning list shows only new findings and a reviewer reads the reason where the code is. No query and no behaviour changes.

## Acceptance Criteria

1. **The accepted warnings are gone from the scan**
   **Given** the Free build of this change
   **When** Plugin Check scans it with the settings CI and the release already use
   **Then** it reports 0 errors and 0 warnings from `DirectQuery`, `NoCaching` and `AIProvider.DirectIntegration`
2. **Every ignore says why**
   **Given** the changed lines
   **When** they are read
   **Then** each `phpcs:ignore` names one or more sniffs and a reason after ` -- `, with no bare `phpcs:ignore`, no `phpcs:disable`, and no file-level or block-level ignore; a line that already ignored another sniff keeps it in the same comment
3. **Nothing else changes**
   **Given** the diff
   **When** it is compared with main
   **Then** only comments differ: no query, no behaviour and no other line changes
4. **The gates stay green**
   **Given** the change
   **When** `php -l` runs on every touched file and the `tests/harness` sweep runs
   **Then** each passes
5. **The scan is not blinded**
   **Given** a scratch copy with one new direct query that has no comment
   **When** Plugin Check scans its Free build
   **Then** that query shows as a warning

## Boundaries

- Must not change: any query, any caching behaviour, the scan's severity settings and inputs in `ci.yml` and `release.yml`, and `vendor/`.
- Out of scope: a caching layer, rewriting a query onto a WordPress API, `wp_ai_client_prompt()` (needs WordPress 7.0, above the 6.6 floor).
- The Free build's line numbers differ from the source's, and Freemius re-prints the code (comments before a ternary branch or an array item are dropped, a trailing `// …` moves to the next line): the builder identifies each call by its method name, and puts each comment on its own line above the statement.

## References

- record — _bmad-output/backlog/story-free-build-meets-the-directory-rules-before-submission-plan.md (W1, W2, D3: the acceptance)
- record — memory/delivery-pipeline.md (Plugin Check jobs, accepted warnings, the Free build re-print rules)
- record — docs/distribution.md (the release order and the scan step)

## Notes

- Fact (2026-12-22, main at c053df8): release 4.2.0, run 51106840060, Plugin Check 2.2.0 on the Free build: 0 errors, 22 warnings. `DirectQuery` at lines 58, 86, 108, 134, 182, 209, 409, 438, 472, 519, 601 of the built `class-pqm-db.php`; `NoCaching` at the same lines except 58; `AIProvider.DirectIntegration` at `class-pqm-n8n.php` line 1393 of the built file.
- Fact (2026-12-22, main at c053df8): the source's `class-pqm-db.php` has the same line numbers for the 11 `$wpdb->` calls. Method, source line, existing ignore:
  - `save_review` L58 `insert` (DirectQuery only: an insert is not cacheable), none.
  - `get_reviews_for_post` L86 `get_results`, none.
  - `latest_id` L108 `get_var`, none.
  - `get_commands_for_posts` L134 `get_results`, ignore on L135 for `WordPress.DB.PreparedSQL` inside the call (the new sniff goes on its own line above the statement).
  - `get_in_flight_for_posts` L182 `get_results`, ignore on L183 for `PreparedSQL` inside the call.
  - `has_result` L209 `get_var`, ignore on L208 for `PreparedSQL` (same comment).
  - `get_all_posts_with_scores` L409 `get_var` (the count), ignore on L408 for `PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- …` (same comment).
  - `get_all_posts_with_scores` L438 `get_results`, ignore on L437 for `UnescapedDBParameter -- …` (same comment).
  - `count_posts_by_status` L472 `get_results`, ignore on L471 for `PreparedSQL, UnescapedDBParameter -- …` (same comment).
  - `get_score_trend` L519 `get_results`, none.
  - `get_posts_needing_review` L601 `get_results`, ignore on L602 for `PreparedSQL` inside the call.
- Fact (2026-12-22, main at c053df8): the AI finding is the Anthropic key check, `wp_remote_get( 'https://api.anthropic.com/v1/models?limit=1', … )` at source `class-pqm-n8n.php` L1239 (the only call to that host; L714 only compares a string). The built file's line 1393 does not match a source line; the mapping to L1239 is not established until the scan runs on the source.
- Fact (2026-12-22, `git blame`): the count went from 20 at submission (Plugin Check 2.1.0, 2026-10-29: 10 `DirectQuery`, 9 `NoCaching`, 1 AI) to 22 because of one new query: `latest_id()` (L108, commit 9e1af92, 2026-11-18, "a run that fails within a second shows its result"), which adds one `DirectQuery` and one `NoCaching`. The class had 10 query calls at e59cb73 (2026-10-29) and has 11 now. Bug 142 (046394b, 2026-12-22) only changed the arguments of the L182 call; it is not the source. The scanner also moved from 2.1.0 to 2.2.0, which this does not rule out as a second cause.
- Fact (2026-12-22): CI's `plugin-check` and `free-build` jobs and the release's `scan` job run `wordpress/plugin-check-action` v1.1.9 with `exclude-directories: vendor`; an error fails the job, a warning never does. No `phpcs.xml*` and no `.distignore` exist in the repo, so the scan reads the `phpcs:ignore` comments in the code. `memory/delivery-pipeline.md` already records that composed queries carry a precise `phpcs:ignore … -- reason`.
- Fact (2026-12-22, repo docs read): the repo's docs say nothing on whether WordPress.org discourages ignores; `docs/distribution.md` records only the scan's place in the release order.
- Owner's request (2026-12-22): "file a chore ticket for the ignore comments".
- Assumption: the WordPress.org directory team accepts reasoned, single-line ignores for these sniffs and does not read them as hiding findings. Check at refinement.
- Assumption: one ignore comment per call, each with its own reason (the plan's wording: the plugin's own reviews table has no WordPress API; admin reads of live review state; the key check sends no prompt).
- Id note: 187 is taken by a ticket on an open PR not yet on main; `tickets.py status` here lists 186 as the highest.
