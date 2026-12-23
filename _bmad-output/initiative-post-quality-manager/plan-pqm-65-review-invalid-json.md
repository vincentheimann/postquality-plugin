---
title: 'PQM-65: a Review that cannot be read says why, and long posts finish'
type: 'bugfix'
ticket: 'PQM-65'
created: '2026-12-23'
status: 'draft'
route: 'full'
route_source: 'pinned'
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md', '{project-root}/memory/llm-options-architecture.md', '{project-root}/docs/local-verification.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On a Local copy of a real blog, a Review of some posts is stored as "Review could not complete: Review Agent returned invalid JSON." The Parse nodes never read the API's `stop_reason`, so an answer cut off at `max_tokens`, a refusal and a malformed object all end in that one sentence, which tells the writer neither what happened nor what to do.

**Approach:** Phase 1 (this plan, code only) names the candidate causes and the fix; phase 2 measures the reported posts on the Local copy and settles the conditional parts. The fix: each Parse node reads `stop_reason` before parsing and says, in plain words, what happened and what to do; the Review budget is raised to what the long posts measure; structured outputs only if phase 2 shows a complete but malformed object.

## Boundaries & Constraints

**Always:** the six Parse nodes keep one shared shape (bug 117 rule); template version 12 in every stamp, the Free template re-derived; one release-notes paragraph; LF files; messages follow `docs/brand.md` ("explain errors gently with actionable solutions", Settings only for administrators); no post title, author, ID, address or sentence of the Local copy in any public record (posts are "post A–E" with counts only).
**Never:** a symptom patch (retrying silently, storing a made-up score); scope beyond the item (the 15,000-character cut of the Review input and the Rewrite input cut are reported, not fixed here); more than 20 Review runs on the Local copy without the owner's yes; the live site, reads included.

## I/O & Edge-Case Matrix

| Scenario | Reply (HTTP 200) | Stored | Message (Review shown; same shape for the other agents) |
|---|---|---|---|
| Complete object | `end_turn`, bare or fenced JSON | result | — |
| Cut off | `stop_reason: "max_tokens"`, text ends mid-object (or thinking only) | error | "Review Agent's answer was cut off before it ended, so nothing was saved. Run the command again; if it stops again, the post may be too long for one review." |
| Refused | `stop_reason: "refusal"`, empty or partial text | error | "Claude declined to review this post, so nothing was saved. Run the command again, or ask an administrator to pick another model in Settings → AI." |
| Malformed | `end_turn`, text with no parsable object | error | "Review Agent's answer could not be read, so nothing was saved. Run the command again." |
| Parses, no result | as v11 (bug 121) | error | unchanged |
| API error / timeout | `resp.error` | error | unchanged ("could not get an answer from the model: …") |
| Rewrite cut off | `max_tokens`, no end delimiter | error, post untouched | "Rewrite Agent's answer was cut off before it ended, so your post was not changed. Run the command again." |

</frozen-after-approval>

## Code Map

- `postquality/templates/n8n-workflow.json` L159–226 `Parse Review Result` -- reads `(resp.content||[]).find(b=>b.type==='text')?.text`, drops leading `<thinking>` passages, slices first `{` to last `}`, `JSON.parse`; any throw → "Review Agent returned invalid JSON." `resp.error` (HTTP error, timeout) is handled before, with its own message. No `stop_reason` read anywhere in the template. Same lines in Parse Takeaways (L227), Sources (L295), SEO (L363), Audit (L431); Parse Rewrite Response (L499) needs both delimiters, so a cut answer gives "could not find CONTENT_HTML delimiter."
- `…n8n-workflow.json` L104 `Build Review Body` -- `{...d.llm.review, system, messages}`; prompt-only JSON ("Return ONLY valid JSON, no markdown"); no prefill, no `output_config.format`; input is `d.content` (plain text, cut at 15,000 characters by the plugin). `d._guidelines` is never set (always empty).
- `…n8n-workflow.json` L140 `Claude - Review Agent` -- timeout 120 s, `onError: continueRegularOutput`.
- `…n8n-workflow.json` L10, L29 -- version stamps 11 (trigger reply, ping item, command item).
- `postquality/includes/pqm-functions.php` L194–210 `postquality_agent_max_tokens()` -- review 2,500 (takeaways 1,000, sources 3,000, seo 1,000, audit 8,000, rewrite 12,000); L225–264 `postquality_llm_params()` -- default Sonnet 5.5 at Review effort `high` sends `thinking: between_tools` (no thinking, no reserve, `max_tokens` 2,500); Opus 5.5 / Fable 5.2 and xhigh/max add the 12,000 reserve. L542–543 the 15,000 / 20,000-character cuts.
- `postquality/postquality.php` L95 `POSTQUALITY_WORKFLOW_VERSION` 11.
- `bin/derive-free-template.php` -- re-derive after any template edit.
- `tests/harness/template-failure-harness.php` -- runs the nodes' real code through Node.js; rows "Unparseable output", "Reply with no text block" (pins today's message), "Reply shapes (bug 117)". `tests/harness/model-registry-harness.php` L84, L135–136, L157, L171, L215 pin the 2,500 budget. `tests/harness/rest-reviews-harness.php` L264–315 pin version 11.
- `docs/cost-example.md` L14, L26 and `postquality/readme.txt` L43 -- cost upper bound charges the full 2,500 cap: a budget change moves these figures (and the site's copies).
- `memory/llm-options-architecture.md`, `n8n/workflow-diagram.md` -- reply shapes and version history to extend.

## Tasks & Acceptance

**Execution (order = smallest first):**
- [ ] `postquality/templates/n8n-workflow.json` -- in the six Parse nodes, before the parse: `stop_reason === 'max_tokens'` → cut-off message; `'refusal'` → refusal message; the parse failure → the malformed message (matrix). Version 12 in the three stamps -- tell a cut-off apart from a malformed object, AC 2.
- [ ] `postquality/postquality.php` -- `POSTQUALITY_WORKFLOW_VERSION` 12; `php bin/derive-free-template.php` -- version handshake.
- [ ] `postquality/includes/pqm-functions.php` -- **phase 2 decides:** raise `review` (and any agent phase 2 shows near its cap) to about 1.5× the largest complete output measured; plugin-side, so every site gets it without a re-import -- the root cause if phase 2 confirms `max_tokens`.
- [ ] `postquality/templates/n8n-workflow.json` `Build Review Body` -- **only if phase 2 shows a complete but malformed object:** `output_config: {...llm.output_config, format: {type: 'json_schema', schema}}` (all properties required, `additionalProperties: false`), status compared case-insensitively (enum casing is not guaranteed on 5.5 and earlier models).
- [ ] `tests/harness/template-failure-harness.php` -- rows: truncated answer (`max_tokens`, cut object; thinking only) per agent; fenced complete answer parses; refusal; malformed; update the rows that pin "returned invalid JSON." and version 11. `model-registry-harness.php`, `rest-reviews-harness.php` -- new pins.
- [ ] `docs/release-notes/unreleased.md` -- one paragraph: what the writer now reads, "needs workflow version 12": Update workflow or Re-import the workflow; an older workflow keeps working. If the budget changes: the cost line.
- [ ] `docs/cost-example.md`, `postquality/readme.txt` -- only if the budget changes: the upper-bound figures (site copies: a follow-up PR in `postquality.com`).
- [ ] `memory/llm-options-architecture.md`, `n8n/workflow-diagram.md` -- v12 and the stop-reason contract.

**Acceptance Criteria:**
- Given a reply with `stop_reason: "max_tokens"`, when any Parse node runs, then the item is an error with the cut-off message and no score.
- Given a fenced complete object, when Parse Review Result runs, then the review is stored (no regression on bug 117's shapes).
- Given phase 2's failing posts, when reviewed on the fixed build, then each completes, or shows a message that says why and what to do.

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Opus 5.5. Phase 1 only (code analysis, no site, no paid run); status stays `draft` until phase 2's evidence settles the conditional tasks.
- API facts read 2026-12-23 (platform docs "Structured outputs", "Structured outputs on Claude 5.5 and earlier", "Handling stop reasons"; the `claude-api` reference): stop reasons `end_turn`, `max_tokens`, `stop_sequence`, `tool_use`, `pause_turn`, `refusal`, `model_context_window_exceeded`, `server_timeout` (beta), `schema_enforcement_failed` (models after 5.5 only). Thinking counts toward `max_tokens`. `between_tools` on Sonnet 5.5 = no thinking before the answer. Prefill is a 400 on every 4.6+ model. Structured outputs (`output_config.format`, `json_schema`) are listed for every model in the registry; they do not prevent a `max_tokens` cut, and on 5.5 and earlier models enum casing is not guaranteed.

- **Part 1 built (fix 1 only), 2026-12-23:** built from the workspace root by a delegated agent, skill not rendered (the fix was fully specified by this plan), plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5. Workflow version 12; messages reworded without apostrophes (JS string quoting) and `model_context_window_exceeded` treated like `max_tokens` (the API's docs say to treat it as truncated); the refusal and cut-off messages of Rewrite say the post was not changed. Fixes 2 (budget) and 3 (structured outputs) wait for phase 2's measurements.

### Phase 1 findings (hypotheses, likelihood, evidence)

- **(a) cut off at `max_tokens` -- likely, first suspect.** No `stop_reason` check; `lastIndexOf('}')` on a cut object yields an unbalanced slice, `JSON.parse` throws, "invalid JSON". Story 101's proof measured Sonnet 5.5 Review at 1,637 of 2,500 tokens (65 %) on an average fixture post; a long technical post (more code, more to say per pillar) can pass 2,500. Opus 5.5 / Fable 5.2 have 14,500, so the risk is on the default model.
- **(b) fences or prose around the JSON -- unlikely.** Handled since v10 (bug 117), except prose after the object that holds a brace.
- **(c) unescaped characters -- possible.** The JSON is written by the model with no schema; code samples quoted in `issues` can carry a stray `"` or `\`.
- **(d) refusal or empty text -- possible.** HTTP 200, `stop_reason: "refusal"`, no text → "invalid JSON" (story 164 kept that message). Sonnet 5.5's classifiers include `cyber`: a security-topic post can trip it.
- **(e) the request fails -- ruled out for this message.** HTTP errors and timeouts reach `resp.error` and read "could not get an answer from the model"; the input is capped at 15,000 characters.
- **(f) other:** a 200 whose body is not JSON (proxy page) → "invalid JSON" (unlikely). Out of scope, reported: the Review sees only the first 15,000 characters with no word to the writer; Rewrite receives `content_html` cut at 20,000 characters and PATCHes the whole post with its rewrite, so a longer post would lose its tail (to the Pending revision).

### Phase 2 protocol (Local copy, at most 20 Review runs, count every run)

1. Gate: the lead session names the Local site; `bin/local-wp.py --site "<name>"` answers. Walk step 1 of `docs/local-verification.md` (export, checksums) before anything.
2. Read, no cost: plugin version, workflow version seen, `default_model`, `agent_prompts.review` (model, effort), `notification_url`, cron settings. Blank `notification_url` and keep cron off for the walk (a Local copy carries the production one); the restore brings them back.
3. Per post (A–E, the five reported, all first, one run each = 5): characters and words of the plain text, whether it passes 15,000, block count, code blocks (`wp:code`, `<pre>`).
4. Trigger each Review (walk step 7's `rest_do_request()`), then read the n8n execution through the plugin's own client (`PostQuality_N8n::request('GET', '/executions?…')` and `/executions/<id>?includeData=true`, never printing the key): the `Claude - Review Agent` output's `stop_reason`, `usage.input_tokens`, `usage.output_tokens`, the text's length and last 200 characters, the content block types. Raw responses stay in the scratchpad, never in a commit. If no n8n key is stored or n8n kept no data, one owner's-look prompt to read the same fields in n8n.
5. Then, as the evidence requires: 1–2 control posts that review fine (≤ 7); the fixed build on the same five (≤ 12); the rest kept for reruns. Stop at 20.
6. Restore and check (walk steps 10–11); delete the scratchpad files.

## Plan Change Log

## Review Triage Log

## Design Notes

Why `stop_reason` first: a cut object and a malformed one look the same to `JSON.parse`; only the API's field tells them apart, and it is read from the same reply with no new request. Raising the cap costs nothing on posts that fit (output is billed as generated); it moves only the published upper bound. Structured outputs fix (b) and (c) for good, but not (a): they wait for evidence.

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green, the new rows included.
- `php bin/derive-free-template.php` then `git diff --exit-code postquality/templates/n8n-workflow-free.json` after committing -- expected: no drift.
- `php -l` on every touched PHP file; `npm run test:unit` -- expected: green.

**Manual checks:**
- Phase 2 on the Local copy (protocol above); owner's look: the three new messages in Post Reviews.
