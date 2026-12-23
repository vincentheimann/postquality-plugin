---
title: 'PQM-30: an author sees which of their own posts to strengthen next'
type: 'feature'
ticket: 'PQM-30'
created: '2026-12-23'
status: 'in-review'
route: 'full'
route_source: 'auto'
review: 'quick'
baseline_revision: 'ff553afe352b817e3ab090f6e9b66921852b6a8b'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On a blog with several authors the Dashboard shows every author's posts; a writer cannot tell which are theirs, so a review's next step does not reach the person who would take it.

**Approach:** Jira PQM-30's acceptance criteria 1-9 are the definition of done. `GET /posts` gains `mine` (current user's posts, chosen on the server, no user id taken) and `reviewed` (successful latest review only); `mine` rows carry `next_step` (first `top_edits` of the stored review, no AI call); `GET /dashboard` carries the yes/no `multi_author`; a "Your posts" card above Fix next shows up to five rows, hidden on a single-author blog or with no row.

</frozen-after-approval>

## Code Map
- `postquality/includes/class-pqm-db.php`: the `reviewed` argument in `get_all_posts_with_scores()` (additive; the author is PQM-47's `author` argument), new `get_next_steps_for_posts()`, `has_several_authors()`.
- `postquality/includes/class-pqm-rest-api.php`: `mine`, `reviewed` in `list_posts_args()`; `list_posts_callback()`; `dashboard_callback()`.
- `src/dashboard/your-posts.js` (new), `src/dashboard.js`, `src/dashboard/style.css`.
- Tests: `tests/harness/your-posts-harness.php` (new), `tests/harness/rest-posts-harness.php` (key list), `tests/js/your-posts.test.js` (new).

## Tasks & Acceptance
Done: all of the above; every harness and `npm run test:unit` green; `php -l`, `node --check`, `lint:js` clean.

## Implementation Notes
- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5.
- Deviation: the two-author flag is on `GET /dashboard` (`multi_author`), not in the list's `viewer` block, to leave `list_posts_callback()` (PQM-47's ground) and its query order untouched; the Dashboard already reads that route.
- Deviation: `reviewed` is a second boolean argument (the card needs only successful reviews; filtering client-side after a 5-row page would starve the card behind failed and never-reviewed posts, which lead the priority order).
- No release-note edit in unreleased.md (brief): the paragraph is in the pull request description.
- Rebuilt on main after PQM-47 (#216) by a second model (Opus 5.5), on branch `feat/pqm-30-your-posts-card-2` (replaces #218): PQM-30's own `author_id` DB argument is gone; `mine` sets PQM-47's `author` from `get_current_user_id()` and wins over a client-sent `author`; `mine` with no signed-in user answers an empty list.
- Review patches: `next_step` only for posts the viewer may read today (`can_read_content()`, bug 153's rule); the lead no longer says "Only you see this list." (Editors and Administrators read every review on Post Reviews); a shipped post says it is ready and its step is optional; a row the viewer may not read shows no step.
