---
title: 'PQM-40: A Categories pass proposes categories for published posts from the names a site gives each category (proposals only)'
type: 'feature'
ticket: 'PQM-40'
created: '2026-12-23'
status: 'in-review'
route: 'full'
route_source: 'auto'
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context: []
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On a blog that has grown for years, older posts sit in a broad category and in none of its precise ones; finding which belong where by hand is too slow, so it never happens.

**Approach:** Pro only. A person with `manage_categories` gives a category the names that point to it (term meta `postquality_names`). A Categories pass, run in PHP on the site in batches driven by the screen, reads published posts and stores, per matching post, the categories it lacks (with the names found, where, and a reason) in the existing reviews table. A "Categories" page lists the proposals. No AI, no n8n, no cost; no post, term or relationship changes.

## Boundaries & Constraints

**Always:** the pass changes nothing but the plugin's own table; every route refuses (403) in its `permission_callback` before anything is read; the list shows only posts the viewer may `edit_post`, no author column, count, ranking or score; all Pro code lives in a `@fs_premium_only` file and behind `__premium_only` markers, so the Free build holds no trace; the PQM-63 and PQM-64 storage rules hold from the start (below).

**Never:** accept, reject or apply a proposal (PQM-63); a later pass of new or changed posts (PQM-64); a schema change, a new option, a cron hook; a call to n8n or an AI; touching the workflow templates, `readme.txt`, `vendor/freemius/`, `docs/release-notes/unreleased.md` (the release note goes in the pull request description).

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Whole word, any case | name `word press`, text "WordPress and WORD  PRESS" | matches "WORD  PRESS" (whitespace run), not "WordPress" (no stemming, variants are written out) | none |
| Unicode word edge | name `café`, text "cafés", "le café." | matches "café." only | none |
| Three places | name in title / h2 / body | `where` counts per place; reason names them | none |
| Already in category | post has the term | no proposal for it | none |
| No match, never read | post matches nothing, no earlier row | no row | none |
| No match, re-read (PQM-63 crit 7) | post has an earlier `categories` row, nothing matches now | a NEW row with empty `proposals` (the list shows each post's latest row) | none |
| Marker (PQM-64 crit 1) | last batch of a complete pass, nothing unread | one row: post_id 0, `categories`, `pass`, score 0, `reviewed_at` = pass start, `result_data` kind + three counts | `started_at` outside the past 24 h or in the future: 400, no marker |
| Interrupted pass | client stops after batch n | rows of the read posts only, no marker, state clean | none |
| Unread post | invalid UTF-8 content | listed as `not_read` with reason; no marker until "Run again" reads it | other posts keep their rows |
| Permission | no Pro / no `postquality_run_paid_agents` / no `postquality_view_reviews` | 403 before any read | nothing written |
| Viewer without `edit_post` on a post | list | the post's proposals are absent | none |
| Slow batch | a batch exceeds its time budget | returns early with `next_after_id`, `done` false | none |

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-categories.php` (NEW, `@fs_premium_only`) — names field, sanitising, matcher, batch pass, marker, list, REST routes + permission callbacks, menu page and assets. Everything new lives here so PR #216 (`list_posts_args`, `list_posts_callback`, `get_all_posts_with_scores`, `src/post-reviews-table.js`) and the day's other edits do not collide.
- `postquality/postquality.php` — one header path, one `require_once` and the hook lines inside the existing `is__premium_only()` block.
- `postquality/includes/class-pqm-db.php` — `get_reviews_for_post()`, `get_commands_for_posts()`, `get_in_flight_for_posts()` leave `categories` rows out (criterion 6; they stay in the Free build because a downgraded site keeps its rows).
- `postquality/includes/class-pqm-activator.php` — `uninstall()` deletes the term meta (premium-wrapped call).
- `src/categories/` (NEW: `index.js`, `categories-page.js`, `style.css`), built as entry `pro__premium_only/categories` (a folder named `__premium_only` is stripped from the Free build by `bin/build-free.php`); `package.json` build/start scripts.
- `tests/harness/categories-harness.php` (NEW), `tests/js/categories-page.test.js` (NEW), `docs/policies/privacy.md`, `docs/user-paths.md`, `memory/`.

## Tasks & Acceptance

**Execution:**
- [ ] `class-pqm-categories.php` — names field and saving (nonce, `manage_categories`)
- [ ] same — matcher, selection SQL (published, `post`, no password, keyset by ID), batch with time budget, rows, marker
- [ ] same — routes `POST /categories/pass`, `GET /categories/proposals`; menu page; assets
- [ ] `class-pqm-db.php`, `class-pqm-activator.php`, `postquality.php` — exclusions, uninstall, wiring
- [ ] `src/categories/*` — screen: run in batches with progress, not-read list, "Run again for the posts not read", list with category filter, load more
- [ ] harness + Jest + free-build check + privacy + user-paths + memory

**Acceptance Criteria:**
- Given the Jira acceptance criteria 1–13 of PQM-40, when built, then each holds and is proved by the harness, Jest or the Free build harness.
- Given the PQM-63 criterion 7 and PQM-64 criterion 1, when a pass runs, then re-read posts get a new row even with no match (rejections copied forward under `rejected`) and a complete pass ends with the marker row, which every review screen excludes.

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5.

Decisions by default:
- Batch size 25 posts and a 10-second time budget per request (constants).
- Names: at most 50 per category, 100 characters each (bounds the regex work; stated in the field's help text).
- The marker is written only when no post is left unread; counts come from the screen's running totals (informational).
- The pass reads every published post whoever runs it; what a viewer sees is cut per `edit_post` at read time.

## Plan Change Log

## Review Triage Log

## Design Notes

Storage in `wp_postquality_reviews`, no schema change:
- proposal row: `post_id` = the post, `command` `categories`, `status` `proposed`, score 0, `reviewed_at` = pass start (UTC); `result_data` = `{ "proposals": [ { "term_id", "names": [ { "name", "where": { "title", "headings", "text" } } ], "reason" } ], "rejected": [term ids] }`. The latest row per post is the highest id, as everywhere (bug 137).
- marker row: `post_id` 0, `status` `pass`, `result_data` = `{ "kind": "full", "read", "not_read", "with_proposals" }`.

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green
- `npm run test:unit`, `npm run lint:js`, `npm run build` -- expected: green
