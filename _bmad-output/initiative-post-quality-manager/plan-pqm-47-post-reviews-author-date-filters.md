---
title: 'Post Reviews filters by author and by update date'
type: 'feature'
ticket: 'PQM-47'
created: '2026-12-23'
status: 'in-review'
route: 'full'
route_source: 'auto'
review: 'none'
review_source: 'pinned'
lenses_ran: []
review_loop_iteration: 0
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On a blog with many posts, Post Reviews cannot be narrowed to one author or to a period.

**Approach:** Two server-side arguments of `GET /posts` (`author`, `updated`), a click-the-name author button, an Updated select, both kept in the page address. The acceptance criteria are those of Jira PQM-47.

## Boundaries & Constraints

**Always:** prepared SQL in the count and items queries; `counts` site-wide; no per-author figure; the `p.ID` tie-breaker; rights unchanged (`check_view_reviews`).

**Never:** an author column or list of authors, a title search, workflow template, version, readme.txt, Freemius.

## I/O & Edge-Case Matrix

| Scenario | Input | Behavior |
|---|---|---|
| author absent/0/negative/text | `author=…` | no clause |
| author N | `author=7` | `p.post_author = %d` in count and items |
| updated 30d/12m/older-12m | `updated=…` | prepared GMT cut-off on the Updated date |
| updated bad | `updated=bogus` | ignored |

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-db.php` `get_all_posts_with_scores()`: new args `author`, `updated_cutoff`, `updated_mode`.
- `postquality/includes/class-pqm-rest-api.php`: `list_posts_args()`, `updated_window()`, `list_posts_callback()`, item `author_id`.
- `src/post-reviews-table.js`, `src/post-reviews/filter-bar.js`, `style.css`.
- Tests: `tests/harness/rest-posts-harness.php`, `tests/js/post-reviews-table.test.js`.

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5.
- Default decision: the row needs the author's user id to filter, so items gain `author_id` (the criteria said no new field was needed, but the name alone cannot filter). It is the id of the user already named in `author`.
- The active-author label reads its name from a listed row; when none is listed (reload to an empty result) it says "Author: one author".
- Review route `none`: single session, no second model dispatched.
