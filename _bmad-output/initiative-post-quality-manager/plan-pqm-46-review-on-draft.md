---
title: 'A writer runs Review on a post that is still a draft, from the post editor (PQM-46)'
type: 'feature'
ticket: 'PQM-46'
created: '2026-12-23'
status: 'in-review'
baseline_revision: 'e32f14f3622e4b4948d5e8b945a27add9a509e1b'
route: 'full'
route_source: 'pinned'
review: 'quick'
review_source: 'pinned'
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Review runs only on published and pending posts, so a writer still drafting gets no second reader (North Star, principle 1).

**Approach:** `POST /trigger-review` also accepts a post of type `post` with status `draft`, for the command `review` only; the editor box offers Review on a saved draft. Nothing else changes (PQM-46 is the source: its acceptance criteria and its recorded defaults are decided).

## Boundaries & Constraints

**Always:** published and pending behave as today for every command; who may run what is unchanged (`check_can_trigger_post()` = a plugin capability plus core `edit_post`; plan gate; Author quota on n8n's 2xx); a draft run writes only a row in the reviews table; lists, counts, trend and cron keep reading published (and pending) posts only.

**Never:** another command on a draft (Rewrite included: the template's write-back sends `status: pending`); `auto-draft`, `future`, `private` or any other status; a template change; an edit of the policy files (PQM-33 corrects the same paragraph; the sentence goes in the pull request); a new credential or a weaker check.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected | Error handling |
|---|---|---|---|
| Own draft | author, draft with title and text, `review` | 200, one webhook call, one `processing` row, one action spent | none |
| Others' draft, Editor | Editor, same | 200 as above | none |
| Others' draft, Author | another Author | 403 `rest_forbidden` from the permission callback; reviews route 403 too | nothing sent, stored or spent |
| Other command on a draft | draft + `takeaways`/`rewrite`/… | 400 `pqm_review_only_on_draft` "Only Review runs on a draft." | before n8n, quota untouched |
| Empty draft | title or text empty after tags are stripped | 400 `pqm_draft_empty` "Add a title and some text, then run the review." | before n8n, no quota |
| Other statuses | auto-draft, future, private | 404 `pqm_invalid_post` (as today) | none |
| Box | saved draft | Review / Save and review, result in the box, no "Open full review" | — |
| Box, new post | auto-draft | block editor: Save and review (saves as draft, runs only if the saved status is reviewable); Classic: "Save the draft first, then run the review." | — |

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-rest-api.php` -- `trigger_review_callback()` status check (about line 784): the only PHP change.
- `postquality/includes/pqm-functions.php` -- `postquality_n8n_payload()`: reused as is.
- `src/meta-box/editor.js` -- `REVIEWABLE` (+ `draft`), `saveBlockEditor()` check; `src/meta-box/meta-box.js` -- action, sentence, link.
- `tests/harness/post-rights-harness.php` -- the route as WordPress runs it (permission callback, then callback, webhook calls, rows, quota): draft rows go here, because `rest-reviews-harness.php` stubs `get_post()` for one post without status and never calls the trigger route (deviation from the item's wording, recorded below).
- `tests/js/meta-box.test.js` -- line 323 test rewritten, new draft tests.
- `docs/release-notes/unreleased.md` -- new file.

## Security and privacy (read from the code, 2026-12-23)

- **Who may trigger:** `check_can_trigger_post()` = `check_can_trigger()` (any plugin capability) AND `current_user_can('edit_post', post_id)`; core maps `edit_post` on a draft to `edit_posts` for the author and `edit_others_posts` for anyone else. Unchanged and not weakened. Cookie-authenticated REST requests carry core's `X-WP-Nonce` (`wp.apiFetch`); no new route, no new arg. Own posts versus others': an Author reaches only own drafts, an Editor/Administrator any.
- **Who may read:** `GET /reviews/{id}` = `postquality_view_reviews` AND `can_read_content()` (`read_post`, mapped to `edit_post` for a non-public status, plus `edit_post` when a password is set). A draft's reviews are therefore readable by those who may edit it. `GET /posts` and the Dashboard read published and pending only (`class-pqm-db.php`), so no draft title or review appears there. `/post-score` looks up `publish`/`pending` only: a draft is not found.
- **What leaves the site:** the payload of any post (`postquality_n8n_payload()`), except the notification address for a draft: title, slug (may be empty), permalink (not the final address for a draft), `post_rest_url` (needs a login, unused by Review), excerpt, text up to 15,000 characters, HTML up to 20,000, settings text, model options, the webhook token, Yoast fields when active. **New: unpublished text now leaves the site, to the owner's n8n and the AI provider, on the writer's own request.** Pending posts, also unpublished, already do so. No field is added, and one differs: for a draft `postquality_n8n_payload()` sends `notification_url` as an empty string, because the template's `Has Notification URL?` (notEquals "") then takes its empty branch and `Send Notification` would otherwise post the draft's title, link and top edits to the team channel (patch round, reviewer's finding). The template is unchanged; the review shows in the editor box only.
- **How the workflow gets the content:** from the payload, not from WordPress: no node of the Review path calls the REST API (only Rewrite's write-back does, and Rewrite stays refused on drafts). So no credential or public-readability is needed. The policy's sentence that the workflow "reads the post through the plugin's REST API" is PQM-33's correction.
- **Check order:** the gate and the quota check run before the status rule, as today; a refused command on a draft returns before `wp_remote_post`, and the quota is spent only on n8n's 2xx, so a refusal costs nothing.
- **Not changed:** cron (`post_status === 'publish'`), the template, `save-review` (token-only, takes any post id, as today).

## Tasks & Acceptance

**Execution:**
- [ ] `class-pqm-rest-api.php` -- accept `draft` for `review`; refuse other commands and empty drafts before the webhook; reword the 404 sentence
- [ ] `editor.js`, `meta-box.js` -- REVIEWABLE + draft; Save and review for an auto-draft in the block editor; Classic note; link only for publish/pending; reworded sentence
- [ ] `post-rights-harness.php` -- drafts A3 (own), P4 (other Author's), empty draft, auto-draft, future, private: run/read rows for A, B, E, Adm; status rule; no post change
- [ ] `meta-box.test.js` -- rewrite line 323; saved draft offers Review and shows the result; no link; auto-draft in both editors
- [ ] `docs/release-notes/unreleased.md` -- one line

**Acceptance Criteria:**
- Given a saved draft, when its author runs Review, then n8n is called once, the draft is unchanged and the box shows the result without a link to Post Reviews.
- Given a draft of another Author, when an Author runs or reads it, then both are refused with 403 and nothing is sent.
- Given any command but Review on a draft, then it is refused before n8n and the quota is untouched.

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model claude-sonnet-5-5. The item asks for the two policy sentences (criterion 9); by the sprint brief the policy files are not edited here (PQM-33 is correcting that paragraph on its own branch): the sentence is in the pull request. `[VERIFY]` whether core's `savePost()` turns an `auto-draft` into a `draft` (owner's look); the box starts a run only when the saved status is reviewable, and the server refuses any other status.

## Plan Change Log

## Review Triage Log

Patch round (Opus security review, pass with patches): (1) `notification_url` blanked for a draft in `postquality_n8n_payload()` (`pqm-functions.php`), harness rows added; (2) "Save and review" on an empty new post now shows "Add a title and some text, then run the review." when the status is still `auto-draft` after the save (`blockEditorIsNew()`), the false code comment corrected, Jest assertion added.

Self-review by the builder (no subagent), one pass: (1) `GET /posts?post_id=<draft>` returns no item (the list's SQL reads publish and pending only), so the box's `viewer` read leaks no title; (2) `/insert-block` and `/save-review` are untouched, and the box offers neither on a draft; (3) the status rule sits after the plan gate and the quota check, as the old rule did, and the draft rules return before `wp_remote_post`; (4) a Contributor granted Run on their own draft passes `edit_post` (`edit_posts`), as on their own pending post: core decides, no role is excluded (item default). No finding to patch. Tests: harness 26 files green (`post-rights-harness.php` 77 → 122 rows), Jest 361, `lint:js` clean, build compiles.

## Verification

**Commands:**
- `npm ci`, `npm run lint:js`, `npm run test:unit`, `npm run build` -- green
- every `tests/harness/*.php` (not `lib/`), `php -l` on each touched PHP file -- green
