---
title: 'PQM-66: a long post is never shortened by Rewrite, and a result says when its agent read only the start'
type: 'bugfix'
ticket: 'PQM-66'
created: '2026-12-23'
status: 'built'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: []
baseline_revision: 'c41f01f03f78571e8f520f96b66ade4d6ab893d1'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** `postquality_n8n_payload()` sends the first 15,000 characters of the plain text and the first 20,000 of the HTML. Rewrite writes its answer over the whole post (the template's `Update WP Post (Rewrite)` PATCHes `content` with what the model wrote from the cut HTML), so a post over 20,000 HTML characters loses its end, and every other agent reads only the start of a long post without saying so.

**Approach:** In the plugin only: `POST /trigger-review` refuses Rewrite, before any webhook call, for a post whose HTML is over the limit, with a plain message; `POST /save-review` adds `partial_read: true` to a result whose agent read only the start of the post, and the result screens show one plain sentence for it.

## Boundaries & Constraints

**Always:** the limits stay 15,000 / 20,000 characters (named constants now); the measure is characters, as `mb_substr` cuts; the refusal costs no quota and sends nothing; stored results stay as the agent wrote them apart from the one added key.

**Never:** no change to `postquality/templates/n8n-workflow*.json` or `POSTQUALITY_WORKFLOW_VERSION` (PQM-65 changes the workflow); no limit raised; no addition to `postquality/readme.txt` (7 bytes under its cap); no new setting.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Payload over both limits | text 15,001+, HTML 20,001+ characters | `content` 15,000, `content_html` 20,000 characters | — |
| Rewrite, HTML over limit | post HTML 20,001 characters | 400 `pqm_post_too_long`, plain message with both counts; no webhook call, no quota, no placeholder | refused |
| Rewrite at the limit | HTML exactly 20,000 | runs as today | — |
| Review/Sources/SEO, text over limit | stored result | `partial_read: true` added | — |
| Takeaways, HTML over limit | stored result | `partial_read: true` | — |
| Audit, HTML over 12,000 (template's own cut) or text over 15,000 | stored result | `partial_read: true` | — |
| Short post, any command; Score | stored result | no `partial_read` key | — |
| Error row of a long post | `error_message` set | stored as today, no key | — |
| Multibyte text | 15,000 accented characters (more bytes) | not partial: characters counted, not bytes | — |
| Result screens | `partial_read: true` | one sentence under the result: "<Agent> read only the beginning of this post…"; ResultView shows no "Partial read" row | — |

</frozen-after-approval>

## Code Map

- `postquality/includes/pqm-functions.php` -- `postquality_n8n_payload()` L511–560: the cuts at L548–549. Add the limit constants, `postquality_longer_than()` (byte check first, so the CLI harnesses without mbstring never reach `mb_strlen`; WordPress polyfills it), `postquality_post_texts()` (HTML + plain text, shared with the payload) and `postquality_read_is_partial()`.
- `postquality/includes/class-pqm-rest-api.php` -- `trigger_review_callback()` L735: the refusal after the draft checks (L794–810), before the payload. `save_review_callback()` L590: the key after the `is_array` check (L613).
- `postquality/templates/n8n-workflow.json` -- read only: Build Review/Sources/SEO Body read `content` (L101, L237, L305), Takeaways and Rewrite `content_html` (L169, L441), Audit `content_html.substring(0, 12000)` + `content` (L373); `Update WP Post (Rewrite)` PATCHes `content` = `rewritten_html` (L538–565).
- `src/kit/review-summary.js` -- `ReviewSummary` and a new exported `PartialReadNote`; `src/post-reviews/detail-panel.js` `AgentTab` done state; `src/post-reviews/result-view.js` skips the key.
- Do not touch: `class-pqm-cron.php` (never runs Rewrite: `cron_commands__premium_only()`), the templates.

## Tasks & Acceptance

**Execution:**
- [ ] `postquality/includes/pqm-functions.php` -- constants + three helpers; payload uses them -- one home for the limits.
- [ ] `postquality/includes/class-pqm-rest-api.php` -- refusal + `partial_read` -- the two behaviours.
- [ ] `src/kit/review-summary.js`, `src/post-reviews/detail-panel.js`, `src/post-reviews/result-view.js` -- the sentence, no raw row.
- [ ] `tests/harness/long-post-harness.php` -- every matrix row on the PHP side.
- [ ] `tests/js/review-summary.test.js` -- the sentence on a Review and on an agent result; no "Partial read" row.
- [ ] `docs/release-notes/unreleased.md` -- one paragraph.

**Acceptance Criteria:**
- Given a post with more than 20,000 HTML characters, when Rewrite is run from any screen, then nothing is sent and the writer reads why.
- Given a stored result with `partial_read`, when the writer opens it in Post Reviews or the editor box, then one sentence says the agent read only the beginning.

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5.
- Implemented directly by the build agent from the plan (it held the investigation; a fresh implementer would have re-read the same files).
- Verified before the fix (step 2 of the brief): `Update WP Post (Rewrite)` (template L538-565) PATCHes `content` with `rewritten_html`, which Parse Rewrite Response takes from the model's answer to `Build Rewrite Body` (L441), whose prompt is `content_html`, cut at 20,000 by the payload. A post over 20,000 HTML characters therefore lost its end on every Rewrite (the post went to Pending; a revision, where enabled, kept the old text). A truncated model answer is not a loss path: without `<<<END_CONTENT_HTML>>>` the Parse node returns an error and nothing is written.
- The paid command keys live inside `if ( postquality_fs()->is__premium_only() )` blocks: `free-build-harness.php` refuses a quoted paid key in the Free build's PHP.
- `postquality_longer_than()` reads the byte length first, so the harnesses without mbstring (and short posts) never call `mb_strlen()`.
- Review patches (triage below): the pre-v3 failure shape is never flagged; Rewrite is never flagged (its callback comes after it replaced the post); the plain text is rendered only for the agents that read it; the refusal names a next step; the sentence sits under the agent's result.

## Plan Change Log

## Review Triage Log

Pass 1 (quick lens, Opus 5.5): 6 findings: high 0, medium 1, low 4, false 0, maybe-false 0, rejected 1 (low).
- medium, patch: save-review flagged the pre-v3 failure shape (`status ''`, `result {}`), turning it into a done row on a long post (`isFailedRow()` reads it failed only while empty). Fixed: no flag when status is empty and the result empty; harness row added.
- low, patch: a Rewrite result was measured on the post Rewrite had just replaced (the template PATCHes before the callback), so a correct rewrite could be flagged. Fixed: `rewrite` removed from the map; harness row says it is never flagged.
- low, patch: the refusal gave no next step (`trigger_review_callback()`'s own rule, `docs/brand.md`). Fixed: "Your post is unchanged: Review and the other agents still run on it."
- low, patch: `the_content` was rendered on every callback, Score included. Fixed: the HTML is read first, the plain text rendered only for agents that read it.
- low, patch: in `AgentTab` the sentence sat above the result, the matrix says under it. Moved under `ResultView`.
- low, rejected: Audit's template cut counts UTF-16 units (an emoji counts twice), `mb_strlen` counts code points; a post near 12,000 characters full of emoji could be cut with no flag. Rare in everyday use, and the fix adds a counting branch.

## Design Notes

The flag is computed at callback time from the post as it is then: the template does not echo payload fields back, and the plugin cannot change the template here. A post edited between the run and its callback can be judged on its new length; accepted (minutes apart, and the sentence only informs). Audit's 12,000 is the template's own cut, mirrored by a constant that names the template node.

## Verification

**Commands:**
- `php -l` on each touched PHP file -- no syntax errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- all green
- `npm run test:unit` and `npm run lint:js` -- green

**Manual checks (if no CLI):**
- Owner's look on Local: Rewrite on a long post shows the refusal; a Review of it shows the sentence.
