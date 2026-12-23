---
title: 'Post Reviews: posts per page (PQM-56) and a column choice (PQM-48)'
type: 'feature'
ticket: 'PQM-56, PQM-48'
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

**Problem:** Post Reviews shows a fixed 20 posts and a fixed set of columns.

**Approach:** A "Posts per page" select (20, 50, 100) and a "Columns" menu (six optional columns plus a new, off-by-default Published), both remembered per user in WordPress's preferences store, scope `postquality/post-reviews`, keys `perPage` and `hiddenColumns`. The acceptance criteria of the two Jira items are the definition of done.

## Boundaries & Constraints

**Always:** a stored value is checked against the fixed lists on every read (unknown reads as the default); the server keeps its cap of 100 per page; Post, Actions and the selection checkbox cannot be hidden; a hidden column is not rendered.

**Never:** a new route, a new stored name beside the scope, a new column other than Published, an author column, a page-size or column key in the page address, a change to `GET /posts`' fields.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Default | nothing stored | per_page=20, today's columns | none |
| Pick 100 | select 100 | per_page=100, page 1, filters and sort kept, preference written | none |
| Bad stored size | 7, "50", null | reads 20 | none |
| Hide Agents run | menu | header and cells gone, colSpan follows | none |
| Published on | menu | date shown, sorts `orderby=date` | none |
| Uninstall | users with the scope | scope removed, other scopes and the meta kept | none |

</frozen-after-approval>

## Code Map

- `src/post-reviews/view-prefs.js` -- the preferences hook, the fixed lists, the readers.
- `src/post-reviews/columns-menu.js` -- the Columns menu (native checkboxes).
- `src/post-reviews/pagination.js` -- the select; `src/post-reviews-table.js` -- the wiring, `visible` set, colSpan.
- `postquality/includes/class-pqm-activator.php` -- `remove_view_preferences()`; `class-pqm-rest-api.php` -- one post-cache priming for 100 rows.
- `src/post-reviews/bulk-bar.js` -- the confirmation names the time of a long batch (over 30 posts).

## Tasks & Acceptance

- [x] Everything above, with `tests/js/post-reviews-table.test.js`, `tests/js/bulk-bar.test.js`, `tests/harness/stored-names-harness.php`, `tests/harness/rest-posts-harness.php`.

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5. The plan was written after the first build pass, not before.
- The stories name WordPress's preferences store, so no new route or nonce is added: core's own preferences route persists the user meta; values are validated on read in the client against the fixed lists, and the server's cap of 100 is the server-side rule for the page size.
- The release-note paragraphs are in the pull request description, not in `unreleased.md` (the brief's correction of 2026-12-23).
- Second-model review (Opus 5.5, 2026-12-23), patched on the replacement branch `feat/pqm-56-48-post-reviews-list-2` (the first commit's subject carried the item keys and could not be amended; it was cherry-picked onto main with a clean subject): (1) uninstall asked for every user holding `persisted_preferences` and loaded each one's meta; it now asks only for the copies naming the scope, among every user of the database (`blog_id` 0); (2) Published left under a fixed 116.5em, so most laptop screens never showed it even with other columns off; the table now names its limit from the columns kept (`publishedLimit()`, rounded up to 4em steps in style.css), still leaving first; (3) the batch time sentence goes through `_n()`. Left as notes: the bulk confirmation's time line goes beyond PQM-56 AC 4 ("unchanged") but is true to `START_GAP_MS` and follows PQM-67; WordPress's preferences store also keeps a copy in the browser (`localStorage`), which deletion of the plugin cannot reach.
