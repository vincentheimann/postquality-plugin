---
title: 'PQM-52: a writer deletes a post''s review results'
type: 'feature'
ticket: 'PQM-52'
created: '2026-12-23'
status: 'built'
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

**Problem:** No way to remove what PostQuality stored about a post (rows of `<prefix>postquality_reviews`, which quote the post).

**Approach:** `DELETE /post-quality/v1/reviews/<post_id>` deletes that post's rows; a "Delete results" button with a confirmation Modal in the detail panel. The acceptance criteria of Jira PQM-52 are the definition of done; its recorded defaults are decided (delete for good, all agents, `edit_post` + view reviews, quota not given back).

## Boundaries & Constraints

**Always:** permission on the server (`postquality_view_reviews` and `edit_post` on the post), 409 while a command is in flight, `$wpdb->delete()` with `%d`, the setup flag recorded first for a site that counts as set up, the post never changed.

**Never:** a schema change, hiding, deleting one run or many posts, a button in the editor box, touching the n8n template, the workflow version, `readme.txt` or the Freemius SDK.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected | Error |
|---|---|---|---|
| Own post | Author, own post | 200 `{deleted:n}`, rows of that post only | none |
| Other's post | Author, another's post | 403, nothing deleted | rest_forbidden |
| No capability | view-reviews revoked | 403 | rest_forbidden |
| Wrong nonce | no user | 401 | rest_forbidden |
| In flight | a `processing` row younger than 15 min | 409, nothing deleted | pqm_reviews_in_flight |
| Set up by a Review row | no flag, Review result stored | `complete` written, then delete | none |

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-rest-api.php` -- second `register_rest_route` of `/reviews/(?P<post_id>\d+)` (DELETABLE), `check_delete_reviews()`, `delete_reviews_callback()`; reuses `setup_progress()`, `check_view_reviews()`.
- `postquality/includes/class-pqm-db.php` -- `delete_for_post()`; reuses `get_in_flight_for_posts()`.
- `src/post-reviews/delete-results.js` (new), `detail-panel.js` (button at the foot), `post-reviews-table.js` + `kit/use-single-run.js` (`refetch` exposed, `title`/`onDeleted` passed), `style.css`.
- Tests: `rest-reviews-harness.php`, `post-rights-harness.php`, `tests/js/delete-results.test.js`.

## Tasks & Acceptance

- [x] PHP route, permission, DB method, in-flight and setup rules
- [x] React button, Modal, refresh
- [x] Harness rows, Jest tests, privacy policy L23, release note, user paths, memory

**Acceptance Criteria:** Jira PQM-52 criteria 1–11.

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Sonnet 5.5. The website's `privacy.md` copy is a separate pull request of the website repository (PROJECT.md rule 10): not done here. Known limit: a command started between the in-flight check and the delete is not caught (sub-millisecond window).

Rebuilt on main of 2026-12-23 (f1a7d59) by a second agent (Claude Opus 5.5) on `feat/pqm-52-delete-post-results-2`, replacing draft PR #201, which conflicted with main: the original commit cherry-picked, the one conflict (`docs/release-notes/unreleased.md`) resolved by keeping main's notes and appending this item's paragraph; the code merged without conflict and PQM-66's partial-read sentence and Rewrite refusal are unchanged. Security review of the result (permission, deletion scope, in-flight rule, late results, screen, policy, tests): pass with patches. Patched: focus fell to the top of the page after a delete (now the panel takes it). Added test rows: drafts, a private post, a result arriving after the delete, the Modal's own close, the button disabled while a command runs. Not patched, recorded: Post Reviews lists published and pending posts only, so the results of a draft reviewed from the editor box (PQM-46) can be deleted through the route but have no button until the post is listed.
