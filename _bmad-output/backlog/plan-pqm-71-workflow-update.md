---
title: 'PQM-71, 73, 74, 85, 86: one workflow update: the author''s voice, a takeaways proposal, the next step first, no apply, refused calls answered'
type: 'feature'
ticket: 'PQM-71'
created: '2026-12-23'
status: 'in-progress'
route: 'full'
route_source: 'pinned'
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context: []
baseline_revision: '83efd4f'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Five items touch the n8n template and should reach a site as one update. The prompts send a house tone when the blog set none and call the Editorial Standards "rules" (PQM-71); Takeaways scores a post down for lacking a block in a fixed place and count (PQM-74); the run toast and the chat report lead with the score, on a /10 scale (PQM-73); `apply` is accepted everywhere and routed nowhere (PQM-85); a call without a command or a post id is told "ok" and fails in n8n's log only (PQM-86).

**Approach:** One template change at version 12, revision 1 → 2 (decision 1), with the plugin's matching copy, toast and registry changes; one commit per item.

**Decisions taken by default (2026-12-23, recorded; the owner may overturn):**
1. **Revision, not version.** PQM-58's rule: the version rises when the plugin needs the new workflow for commands to work, the revision for a fix that needs no re-import. Every change here is inside the workflow or reads what 4.3.0 already sends: a site that keeps its v12 rev 1 workflow keeps working with this plugin (only `apply`, which no screen sends, is refused by WordPress), and a site that updates the workflow while on plugin 4.3.0 keeps working (same immediate reply for valid calls, same callback fields; 4.3.0 reads a higher revision as current, `class-pqm-admin.php` L1703; a Takeaways row with score 0 and an empty status is stored and shown as done by 4.3.0's code, as Rewrite's are). So `POSTQUALITY_WORKFLOW_REVISION` 2, version 12 unchanged; sites see the optional update line.
2. **Refused at once** (PQM-86, extended for PQM-85): Parse Input marks `refused` a call no site could store: no `command`, no `post_id` (not `ping`), or a command no PostQuality template knows (`apply` included). A Respond to Webhook node answers it `400 {"ok":false,"error":"<plain message>"}`; no callback. A paid command on the Free template keeps today's stored error row (bug 178), since the site knows it. Valid calls get `{"ok":true,"workflow_version":12,"workflow_revision":2}` from a second Respond node before Route Command (the trigger's response mode becomes "Using Respond to Webhook node").
3. **Takeaways proposes** (PQM-74): the reply keeps `block_found`, `current_items`, `rewritten_items` (Insert reads it) and replaces the checks with `notes`; Parse stores score 0 and status `''`; a reply without a non-empty `rewritten_items` is "no usable result" (bug 121's rule, applied to the proposal).
4. **Standards reach Takeaways and SEO prompts** under the advice heading (PQM-74 AC1, PQM-71 AC4): `brand_voice` is already in every payload; the privacy page already names the settings text as sent to the provider. No new payload field.
5. **Toast** (PQM-73): Review and Audit: "Review done — next: <first top edit>. Score 72." Without a top edit: "Review done. Score 72." Other agents unchanged.

## Boundaries & Constraints

**Always:** prompts niche-agnostic, no site value in the template; the Editorial Standards stay in the system prompt under "THE BLOG'S EDITORIAL ADVICE (follow where it fits the author's voice)", the post only in the user message; the pillars, weights and each agent's JSON shape the screens read unchanged (Review, Audit; Takeaways' `rewritten_items`); respond before any AI call; never echo the token or the payload; Free template only by `php bin/derive-free-template.php`.

**Never:** a version raise; a new payload field; touching the Audit prompt, Format Score, Rewrite's write path, `readme.txt`, `vendor/freemius/`, `docs/release-notes/unreleased.md`, the PQM-29 profile layer.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|---|---|---|---|
| Valid command | `{command: review, post_id: 7, …}` | 200 `{"ok":true,"workflow_version":12,"workflow_revision":2}` (Free adds `workflow_variant`), run continues, callback as today | — |
| Ping | `{command: ping}` | same 200 reply, ping round trip as today | — |
| No command | `{post_id: 7}` | 400 `{"ok":false,"error":…}`, no callback | — |
| No post id | `{command: review}` | 400, no callback | — |
| `apply` or unknown | `{command: apply, post_id: 7}` | 400, no callback; through WordPress: `/trigger-review` refuses `apply` (invalid parameter) | old workflow: "ok", then its ❌ notification; the site refuses the callback |
| Paid command, Free template | `{command: audit, post_id: 7}` | 200, Error Fallback, stored error row (unchanged) | — |
| No standards | `brand_voice` `''` | no tone and no advice heading in any prompt | — |
| Standards set | `brand_voice` text | advice heading + text in Review, Rewrite, Takeaways, SEO | — |
| Takeaways, no block | reply with `block_found: false`, proposal | score 0, status `''`, proposal stored, no ✅/❌ table | — |
| Takeaways, no proposal | `rewritten_items` absent or `[]` | "Takeaways Agent returned no usable result." | error row |
| Review toast | row with `top_edits` | "Review done — next: <edit>. Score 72." | no edit: "Review done. Score 72." |

</frozen-after-approval>

## Code Map

- `postquality/templates/n8n-workflow.json` -- Webhook Trigger (`responseMode`, drop `options.responseData`); Parse Input (refusals, `knownCommands`, no `apply`, revision 2); new `Call Accepted?` (IF v2), `Respond Accepted`, `Respond Refused` (respondToWebhook v1.1); Build Review/Rewrite/SEO/Takeaways Body prompts; Parse Takeaways Result; Parse Review/Audit Result chat report.
- `bin/derive-free-template.php` -- the variant goes into `Respond Accepted`'s body instead of the trigger's Response Data.
- `postquality/postquality.php` L100 -- `POSTQUALITY_WORKFLOW_REVISION` 2.
- `postquality/includes/class-pqm-features.php` L119 -- drop `apply`.
- `postquality/admin/class-pqm-admin.php` L1092, L1095, L1139 -- voice hints and the empty line (another agent edits other parts of this file).
- `src/setup/config-steps.js` L140, L153 -- setup copy.
- `src/kit/runs.js` `outcomeToast()` -- the toast; `src/kit/review-summary.js` `reviewData()` to reuse (export).
- Tests: `template-failure-harness.php` (prompts on both templates, Takeaways parse, chat report, Parse Input refusals), `template-guard-harness.php`, `rest-reviews-harness.php`, `free-build-harness.php` (reply moved), registry rows in `caps-`, `free-build-`, `post-rights-`, `rest-posts-harness.php`; Jest `result-labels`, `meta-box`, `post-reviews-table`.
- Docs: `n8n/webhook-contract.md` §§ 1–5, 8; `n8n/workflow-diagram.md`; `memory/llm-options-architecture.md`; `memory/insert-into-post.md`; release note `docs/release-notes/unreleased/pqm-71-workflow-update.md`.

## Tasks & Acceptance

**Execution:** one commit per item, in this order: PQM-85 (registry, Parse Input list, harness rows, contract), PQM-86 (respond nodes, derive script, revision 2, harness, contract, diagram, memory), PQM-71 (prompts, Settings, setup), PQM-74 (Takeaways), PQM-73 (chat report, toast), then the release note and docs.

**Acceptance Criteria:** the items' own, as written in Jira PQM-71, 73, 74, 85, 86, with "the workflow version is raised (or PQM-58's path)" met by the revision (decision 1).

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's word of 2026-12-23, model Claude Opus 5.5.

## Plan Change Log

## Review Triage Log

## Design Notes

Separation of advice and post: the advice is in the `system` field under its own heading; the post is only in the `messages[0]` user content, introduced by "Full article:" or "Raw HTML:". Text inside a post therefore never reaches the system prompt and cannot stand in for the blog's advice. n8n behaviour from its docs (Respond to Webhook, read 2026-12-23): one output with the node's input data; no Respond node run = 200 standard message; an error before the first Respond node = 500. [VERIFY] the run goes on after Respond Accepted (n8n's known behaviour, not stated on that page).

## Verification

**Commands:**
- `php bin/derive-free-template.php`; every harness in `tests/harness/` -- fail 0
- `php -l` on touched PHP; `npm run test:unit`, `npm run lint:js`, `npm run build` -- green

**Manual checks (owner's look, a real n8n):** the walk in the pull request.
