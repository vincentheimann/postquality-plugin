---
title: 'A writer who may edit only their own posts sees only their own posts\' scores, never another author\'s name next to a score'
type: 'feature'
ticket: 'PQM-69'
created: '2026-12-23'
status: in-progress
route: 'full'
route_source: 'permissions'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Any holder of `postquality_view_reviews` (Author by default) lists every author's posts with scores and names, filters by colleague, reads colleagues' stored reviews, and the counts include everyone.

**Approach:** One rule on the server: a viewer without `edit_others_posts` gets only posts whose `post_author` is themselves, from every route that lists, counts or reads one post's score or review. Editors and Administrators are unchanged. Acceptance criteria: Jira PQM-69.

</frozen-after-approval>

## Inventory (every surface where a score, a review or an author's name beside one reaches a person)

| Surface | Who reaches it today | What they see today | After (viewer without `edit_others_posts`; others unchanged) |
|---|---|---|---|
| `GET /posts` (`list_posts_callback`, `PostQuality_DB::get_all_posts_with_scores`), `check_view_reviews` | any `postquality_view_reviews` holder | every publish/pending post of type post: score, status, `author`, `author_id`, `can_read` | own posts only: `p.post_author = <current user>` in the SQL, over `author`, `mine`, `post_id`, `search`, `editable`, sorts, pages; `total` and `pages` from the same query |
| `GET /posts` `counts` block (`count_posts_by_status`) | same | counts of every author's posts | counts of own posts (prepared `p.post_author = %d`) |
| `GET /posts` `author` argument (PQM-47) | same | narrows to any colleague | ignored (replaced by the current user) |
| `GET /posts` `post_id` argument | same | one post of anyone | another author's id answers the empty list, byte for byte as a missing id |
| `GET /posts` `viewer` block | same | rights, quota | adds `can_see_others` (false = no author name, button or chip on the page) |
| `GET /posts` `mine=1` (PQM-30 Your posts) | same | own posts | unchanged |
| `GET /reviews/{id}` (`check_read_reviews`) | view holder who may read the post | stored review of any readable post | 403 `rest_forbidden` for a post not theirs, nothing read; same answer as for a missing post |
| `DELETE /reviews/{id}` (`check_delete_reviews`) | view holder with `edit_post` | own posts, or all for editors | unchanged: `edit_post` already means own posts only for them |
| `GET /post-score` (`post_score_callback`), `check_view_reviews` | view holder, post readable | content, excerpt, Yoast scores of any readable post | 404 `pqm_not_found` for a post not theirs (the answer for a slug that does not exist) |
| `GET /dashboard` (`dashboard_callback`) | view holder | blog average and trend, `multi_author` yes/no, feedback flags | unchanged (item's decision: figures about the blog, no person); tile counts and Fix next come from `GET /posts` and follow the rule |
| `POST /dashboard/feedback` | view holder | a flag of the viewer | unchanged, no post data |
| Post Reviews page (`src/post-reviews-table.js`, filter bar) | view holder | author name and button under titles, author chip | none of the three when `can_see_others` is false |
| Dashboard cards and tiles (`src/dashboard.js`, Your posts, Fix next) | view holder | from `GET /posts` | follow the rule through `GET /posts` |
| Post editor meta box (`PostQuality_Meta_Box::enqueue`, inline data) | editor of one post | that post's id, status, link | unchanged (one post the viewer edits) |
| `wp_localize_script('postquality-admin')` | admin pages | settings, nonces, labels | unchanged, no post data |
| AJAX `postquality_test_connection`, `postquality_workflow_status` | settings holders | connection and workflow state | unchanged, no post data |
| `/trigger-review`, `/insert-block` | `edit_post` holders | start a run, insert a block | unchanged (who may run an agent stays) |
| Settings and n8n routes | `postquality_manage_*` | settings | unchanged |
| Danger Zone export (`export_rows`) | `postquality_manage_settings` | all stored rows, for the administrator | unchanged (administrator tool, outside the item) |
| Cron (`get_posts_needing_review`), notices, e-mails, chat reports | the system / none | no per-person report exists | none exists; nothing to change |
| Token routes `/save-review`, `/ping`, `/workflow` | n8n (token) | the workflow's own data | unchanged; no call of the new rule |

## Implementation Notes

- Functions touched in `class-pqm-rest-api.php`: `check_read_reviews`, new `sees_every_author` and `may_see_scores_of`, `post_score_callback` (the not-found test only), `list_posts_callback` (author forcing, counts, viewer flag). In `class-pqm-db.php`: `count_posts_by_status` (optional author argument). In `src/post-reviews-table.js`: `PostRow`, `PostReviewsTable`.
- Defaults taken (the item's): test is `edit_others_posts`; average and trend stay blog-wide; the `author` argument is ignored, not refused. By this plan: a refused read of a post of another author answers like a missing post (404 for `/post-score`; 403 for `/reviews/{id}`, where a missing post already gave 403), so a refusal never confirms a post exists.
- Known limits: a plugin that grants `edit_post` on another's post through a filter without `edit_others_posts` gets the own-posts view; `author` and `author_id` of a viewer's own rows stay in the answer (the viewer's own name).
- Built from the workspace root by a delegated agent, bmad-build skill not rendered (plan and inventory written directly), plan checkpoint passed by default on the owner's word of 2026-12-23, model Claude Sonnet 5.5.

## Plan Change Log

## Review Triage Log

- 2026-12-23, second-model security review (Claude Opus 5.5): (1) medium, patched: a viewer granted `edit_post` on another author's post by a plugin (a co-author) could run an agent on it and delete its results but got 403 on `GET /reviews/{id}`, so the post editor's meta box failed ("Must not change: the meta box"); `may_see_scores_of()` now also allows a post the viewer may edit, which for core roles is their own posts only. The list stays by `post_author`. (2) medium, patched: with no signed-in user holding the view capability (only through a site filter), `counts` fell back to every author's; it is now all 0. (3) docs patched: README route table and the access matrix's Author cell. Rows added to `own-posts-harness.php`, each seen failing on the code before the patch.
