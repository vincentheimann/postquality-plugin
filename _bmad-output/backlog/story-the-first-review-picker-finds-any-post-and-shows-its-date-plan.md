---
title: 'The first-review picker finds any post and shows its date'
type: 'feature'
ticket: 171
created: '2026-12-21'
status: 'built'
baseline_revision: 'f9907bfbb92b8768a767816e4393e6adb9c75f0f'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context:
  - '{project-root}/_bmad-output/backlog/story-the-first-review-picker-finds-any-post-and-shows-its-date.md'
  - '{project-root}/docs/brand.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The first-review picker offers the first 100 listable posts by title, filtered on the client, so the newest posts are missing, nothing says how old a post is or who wrote it, and titles show raw entities (also in Post Reviews and the Dashboard).

**Approach:** `GET /posts` gains a title search, `orderby=date`, a published-only filter, a rights filter applied before paging, an in-flight filter, and per item a decoded `title`, `published_display` and `author`; the picker becomes a `ComboboxControl` that searches the server as the owner types, newest first.

## Boundaries & Constraints

**Always:** new args declare `type` only and are sanitized in the callback (lesson 2026-10-05); decoding is `html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' )` in the route, never `get_the_title()`; titles render as text; rights = `current_user_can( 'edit_post' )`; `__()`, domain `postquality`.

**Never:** a request naming no new arg changes order, paging, `total`, `pages`, `counts` or `viewer`; no change to the run path, the wait, `onComplete`, the step's no-URL / no-post / first-load-error states, Post Reviews' or the Dashboard's requests, the meta box; no core posts route; no new npm dependency; no n8n template change (it never calls `/posts`).

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| A. Old request | no new arg | SQL, order, keys as today plus `published_display`, `author`; title decoded (harness) | — |
| B. Picker list | `post_status=publish&orderby=date&order=desc&editable=1&per_page=20` | published only, `p.post_date DESC, p.ID DESC`, page 1 only, `total` = items returned (harness); newest preselected (Jest) | — |
| C. Search | `search=&` / `search=AMP` | stored `A &amp; B` found by "&", not by "amp"; case and accents ignored; `%`/`_` escaped (harness) | — |
| D. Rights | 150 matches, viewer edits 1 (the last) | that one post offered: batches of 100 until `per_page` filled or rows end (harness) | none editable → empty `items` |
| E. Running review | `in_flight=review` | only posts whose latest `review` row is `processing` (harness); the picker selects it and waits even when not among the newest (Jest) | — |
| F. Items | empty title; deleted author; `<b>x</b>` | "(no title)"; no author; markup as text (harness + Jest) | — |
| G. Typing | "a", "ab" before the first answers | one request per pause; the answer to "a" is dropped (Jest) | — |
| H. Search fails | request rejects | "posts could not be loaded" line, selection kept, next keystroke retries (Jest) | — |
| I. No match | `items: []` | "No published post matches …" (Jest) | — |
| J. Story 172 G | `setup-provision.test.js` row G | still green with `ComboboxControl` in its mock | — |

**Decided (session, under the owner's standing go for recommended options, 2026-12-21):** the plan, its length (about 2,500 tokens) and the proposed wording are approved; the owner reads the wording in the combined Local walk and may change it then.

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-db.php` -- `get_all_posts_with_scores()` L275-387: `$where_clauses` L295, order map L327-335, SELECT L356-365 (add `p.post_author`, `p.post_date_gmt`); `get_in_flight_for_posts()` L133-155: reuse its MAX(id) per post+command join for `in_flight`. `latest_review_subquery()` L210 unchanged.
- `postquality/includes/class-pqm-rest-api.php` -- `list_posts_args()` L871-926 (precedent `post_id` L919-924); `list_posts_callback()` L991-1086: orderby whitelist L998, item `title` L1042, docblock L957-990; `display_date( $gmt, false )` L655 (reuse). Unchanged: L513 (n8n payload, own decode), L824 (raw title in the run message, never shown: `requestRun()` returns `''` on success, `src/kit/runs.js` L199).
- `src/setup/first-review.js` -- `PICK_PATH` L32-37, load effect L97-133 (client filter L104-107 kept as a guard, in-flight pick L112-120), `SelectControl` L213-223; other states L149-190 unchanged.
- `src/setup/style.css` -- `.pqm-setup-run` L62-74; `.pqm-muted` from `src/kit/style.css` L130.
- Title renders, all text, no change: `src/post-reviews-table.js` L246-260, `src/dashboard/fix-next-queue.js` L46/79/96, `src/post-reviews/bulk-bar.js` L31.
- Tests: `tests/harness/rest-posts-harness.php` (stub `$wpdb` queues, `current_user_can` L61, `get_post` L68, item-keys row L261); `tests/js/setup-first-review.test.js` (mocks L16-35: `addQueryArgs` drops the args, `SelectControl` null); `tests/js/setup-provision.test.js` (mock L20, L66; story 172 row G L1378).

## Tasks & Acceptance

**Execution:**
- [ ] `postquality/includes/class-pqm-db.php` -- args `search` (prefilter fragment: `p.post_title LIKE %s` via `esc_like`, skipped when empty), `post_status` (`'publish'` → `p.post_status = 'publish'`), `in_flight` (command → `p.ID IN (…processing…)`), orderby `date` → `p.post_date {dir}, p.ID {dir}`; SELECT the two columns -- AC 1, 2, story 176 reuses the map.
- [ ] `postquality/includes/class-pqm-rest-api.php` -- args `search`, `post_status`, `in_flight` (string), `editable` (boolean), type only; callback: `sanitize_text_field` + 200-char cap on `search`, its prefilter = longest run without `& < > " '`; accept `date`; `in_flight` only a registry key; when `search` or `editable` is set, read batches of 100 (`_prime_post_caches()` per batch), keep rows whose decoded title holds the term (`mb_stripos` on `remove_accents()` of both) and, with `editable`, that the viewer may edit, until `per_page`; then `total` = count, `pages` = 1; every item: decoded `title`, `published_display`, `author` (`cache_users()`, display name or `''`); docblock -- AC 2, 4, 5; one comment names the ceiling (a viewer editing few of many matches costs one batch per 100 rows).
- [ ] `src/setup/first-review.js` -- `ComboboxControl` (`allowReset={ false }`, `onFilterValueChange`, `__experimentalRenderItem`: title line + muted date/author line, `title` attribute); options = results plus the selected post when absent; effect on the typed text, 300 ms pause, cleanup flag drops stale answers; mount also asks `in_flight=review&per_page=1`; searching, error, no-match and full-list lines in one `role="status"` -- AC 1-3, 6, 7.
- [ ] `src/setup/style.css` -- row ellipsis, highlighted row wraps, list height for about ten rows -- AC 3.
- [ ] `tests/harness/rest-posts-harness.php` -- rows A-F, plus every new arg's declared shape (no `sanitize_callback`) -- matrix.
- [ ] `tests/js/setup-first-review.test.js` -- working `ComboboxControl` mock, `addQueryArgs` keeping args; rows B, E-I -- matrix.
- [ ] `tests/js/setup-provision.test.js` -- `ComboboxControl: () => null` in its mock -- row J.
- [ ] `memory/admin-ui-rebuild.md` -- the `/posts` args and fields, the picker -- durable facts.
- [ ] `docs/user-paths.md` -- A5 CV: the picker finds any published post (story 171).

**Acceptance Criteria:**
- Given criteria 1-7, when built, then each matrix row has a passing test.
- Given the built zip on Local with about 150 generated posts, when the owner walks criterion 8, then newest selected, an old post found, its title as written, its review runs.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: investigation and plan draft on Opus, the step-03 implementer and its patch rounds on Sonnet, the quick review lens on Opus, the matrix audit and verification run on Sonnet (owner rule 2026-12-07; "Sonnet build, Opus review", 2026-12-14). Built in a git worktree. The plan checkpoint and the review triage were decided by the session under the owner's standing go for recommended options (2026-12-21).
- Verification after the patch rounds (session): `php -l` clean; 27 harnesses green (`rest-posts-harness.php` at 248 checks); `npm run test:unit` 15 suites, 287 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- `ComboboxControl`, read in WordPress's shipped `wp-includes/js/dist/components.js` on Local sites at 6.6 and 7.2 (read only, 2026-12-21; identical unless said): it filters `options` itself on `label` (accent-folded, lowercased substring) and shows labels starting with the typed text before labels containing it, each group in the prop's order; it has no `disabled` prop, only a per-option one; `__experimentalRenderItem( { item } )` gets the whole option; the list renders inline (`ul.components-form-token-field__suggestions-list`, highlighted row `is-selected`); `onFilterValueChange` fires on every keystroke and with `''` on focus, and the typed text survives new options; `isLoading` and `placeholder` exist in 7.2 only and are not used. So the fallback to a one-line label is not needed.
- Consequence, decided by the session: a search shows titles starting with the typed text first, then titles containing it, each group newest first, where the ticket says "newest first"; keeping WordPress's component was preferred to a hand-made one. With nothing typed the list is newest first. Each option's `label` is the decoded title exactly (the date and author only in the rendered row), because the component filters on it.
- Changed from the plan's task (review finding 8): the route returns an empty title as empty; "(no title)" is the picker's label only, as the ticket's Boundary asks.
- New status line beyond the approved wording (review finding 9, session's wording): "Showing the 20 newest matches. Type more of the title to narrow it down."
- Open: the agent's Local run with about 150 generated posts (the harness asserts the new SQL by shape only); the owner's walk (criterion 8) and reading of the wording, in the combined walk after the build run.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | An unscoped `.components-form-token-field__suggestions-list` rule restyles WordPress's own token fields | medium | `style-index.css` also loads in the post editor; the list renders inline, so the rule is scoped under `.pqm-setup-run` | patch |
| 2 | quick | A search holding "<" never matches | medium | `sanitize_text_field()` encodes a lone "<" and strips `%xx`; titles are compared decoded; replaced by `wp_check_invalid_utf8()` plus whitespace collapse | patch |
| 3 | quick | `ComboboxControl` reorders the server's results | low | Confirmed in WordPress's source (prefix matches first); kept as the component's behaviour, recorded in the Implementation Notes, comments corrected | reject |
| 4 | quick | `disabled={ running }` is ignored | medium | Confirmed: the component has no `disabled` prop; every option is `disabled` while a review runs | patch |
| 5 | quick | A failed in-flight lookup enables a second paid run | high | `.catch( () => null )` read a failure as "nothing running"; `POST /trigger-review` has no guard of its own; a failed lookup is a failed load again | patch |
| 6 | quick | The batch path runs and discards a `COUNT(*)` per batch; an entity-only search scans every post | medium | `get_all_posts_with_scores()` counted on every call; new `count` arg; the ceiling comment names the entity-only case | patch |
| 7 | quick | A stale failure line stays under a correct list | low | `searchFailed` was not cleared when the text returned to the shown query | patch |
| 8 | quick | "(no title)" on every `/posts` answer crosses the ticket's Boundary | medium | The plan's task said every item; the ticket limits a no-new-arg request to decoded titles and two fields; moved to the picker's label | patch |
| 9 | quick | A search that fills 20 says nothing about older matches | low | The full-list line showed only with nothing typed; one more status line | patch |
| 10 | quick | The plan's records are missing; the Local run is not shown | false | Its fix edits this build's plan (rejected by rule); the session filled the notes; the Local run is open and named there | reject |
| 11 | audit | Row A did not assert `counts` and `viewer`; row B not "page 1 only" | low | The session's matrix audit; assertions added | patch |

## Design Notes

**Unverified (session, at approval):** `__experimentalRenderItem` is an experimental prop of `ComboboxControl`; if it is missing at the WordPress 6.6 floor or behaves differently, fall back to a plain one-line label ("title — Published date by author") and record it in the Implementation Notes.

**Proposed wording (for the owner's approval):**
- Intro: "Pick a published post, or type part of its title to find it, and run its review. It usually takes a minute or two; this dialog waits for the score."
- Field label: "Post" (unchanged). Second line of a choice: "Published %1$s by %2$s"; no author: "Published %s". Empty title: "(no title)".
- Searching: "Searching…". No match: "No published post matches “%s”." List full (20 returned): "Showing the 20 newest. Type part of a title to find any other post." Search failed: "The posts could not be loaded. Check your connection, then type again."
- The result count and "No results." are `ComboboxControl`'s own announcements.

Why PHP paging for the picker: rights come from `map_meta_cap` and its filters, and "as written" needs the decoded title, so neither fits SQL; the LIKE prefilter keeps the scan small. `in_flight` is added because the running post may sit outside the newest page. New component: `ComboboxControl` (served by WordPress). Left for 176: the order map with an `ID` tie-break to extend with `modified`, `author` on every item, `published_display` beside a future `modified_display`. No release-notes line: nothing for existing sites to do. Skipped: search on Post Reviews — add when asked.

Unverified assumptions: on WordPress 6.6 (components 28.0.3) `__experimentalRenderItem` receives the whole option, the highlighted row carries `is-selected`, the typed text survives new options; else a `SearchControl` and a list replace it (builder checks on a 6.6 site). Stored titles keep non-ASCII as UTF-8 and entity-encode only `& < > " '`. The posts table's collation is case- and accent-insensitive (WordPress default), so the LIKE prefilter is a superset.

## Open Questions

None: the Notes decide the data source, the decoding, the layout and the walk; the wording above is the one approval asked.

## Verification

**Commands:**
- `php -l` on the two PHP files -- no syntax errors.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- all green, new rows included.
- `npm ci` (no `node_modules` in this worktree), then `npm run test:unit` -- all green; `npm run lint:js` -- clean; `npm run build` -- builds.

**Manual checks (if no CLI):**
- Agent on Local (`docs/local-verification.md`): about 150 WP-CLI posts over several years, a few titles with "&", quotes, brackets; `GET /posts` with and without the new args as admin and as an author.
- Owner's Local walk (criterion 8) and look at the picker, keyboard and screen reader included.
