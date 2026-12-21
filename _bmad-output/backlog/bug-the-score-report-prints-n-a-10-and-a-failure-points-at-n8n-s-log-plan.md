---
title: 'The score report shows an unscored metric as a dash, and the no-details fallback stops pointing at n8n''s log'
type: 'bugfix'
ticket: 165
created: '2026-12-21'
status: 'built'
baseline_revision: 'ba24786'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/_bmad-output/backlog/bug-the-score-report-prints-n-a-10-and-a-failure-points-at-n8n-s-log.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Format Score (the `score` command) turns a raw 0 into "N/A", and both report rows append "/10", so the chat report reads "N/A/10". POST Result to WordPress's fallback for a failure item without a `message` tells the user to check n8n's execution log, a list that marks that run "success".

**Approach:** In Format Score, `getLabel()` returns the whole Score cell: "<x.x>/10" for a score, "—" for none; the rows stop appending "/10". The POST fallback becomes "The workflow could not complete this command. Run it again." Edit the Pro template, then derive the Free one.

## Boundaries & Constraints

**Always:** change only Format Score's `jsCode` and the fallback string in POST Result to WordPress's `body`; the Free file only from `php bin/derive-free-template.php`; the derivation's anchor `workflow_version: $json.workflow_version || 0, ` stays byte-identical; scored rows read as today; every failure item still sends a non-empty `error_message` (an empty one is not stored as a failure: `class-pqm-rest-api.php` L607–610).

**Never:** touch Parse Input or Route Command (bug 178), Error Fallback, Send Notification or the Parse nodes; PHP or JS; reasons already stored on sites; `POSTQUALITY_WORKFLOW_VERSION` or the template's `workflow_version` unless question 1 says so.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Both unscored | `score`, `seo_score` 0, `readability_score` 0; Pro and Free | rows `\| 🔍 Yoast SEO \| — \| ⚪ Not yet scored \|` and `\| 📖 Readability \| — \| ⚪ Not yet scored \|`; no "N/A" in `chat_message` | No error expected |
| One scored | `seo_score` 72, `readability_score` 0 | `\| 🔍 Yoast SEO \| 7.2/10 \| 🟢 Good \|`; Readability row "—" | No error expected |
| Bands unchanged | 55; 40 | "5.5/10 \| 🟠 Needs improvement"; "4.0/10 \| 🔴 Needs work" | No error expected |
| Failure, no message | item `error: true`, `message` absent or ''; Pro and Free | `error_message` = "The workflow could not complete this command. Run it again."; no "execution log" | the site stores it as `error` |
| Failure with message | `error: true`, `message` "Post not found." | `error_message` = the message (unchanged) | as today |
| Success | `error: false` | `error_message` '' (unchanged) | No error expected |

**Decided (session, under the owner's go for recommended options, 2026-12-21):** the plan is approved as written and kept whole (one goal). Question 1: no template version bump; sites get the fix at their next download, setup or Update workflow, and ticket criterion 3 waits for the next change that bumps (the owner may choose 12 in the PR). Question 2: the fallback reads "The workflow could not complete this command. Run it again." Question 3: an unscored cell shows "—". Built beside bug 178, which edits other nodes of the same templates; whichever merges second is rebased.

</frozen-after-approval>

## Code Map

- `postquality/templates/n8n-workflow.json` -- Format Score (`pqm-node-010`, `jsCode` L85): `getLabel` returns `score: 'N/A'` for 0, and the two rows add `'/10'`. Only Route Command's output 0 (`score`) reaches it. Its `chat_message` goes only to Send Notification, never to WordPress: the POST body (L646) carries no `chat_message`, and `result` keeps the raw 0–100 numbers. POST Result to WordPress (`pqm-node-100`), `body` L646: the fallback string. Read, unchanged: Parse Input sends a missing or null Yoast score as 0 (`body.seo_score || 0`; the plugin sends null without Yoast, `pqm-functions.php` L544–545).
- `postquality/templates/n8n-workflow-free.json` -- the same two nodes (Format Score L73, `body` L277). The derivation copies them as they are, except the variant it inserts after the anchor (`bin/derive-free-template.php` L85–90).
- Callers of the fallback: none in the shipped templates. Every failure item carries a non-empty `message`: Parse Input, Format Score, the Build and Parse nodes, Format Rewrite Confirmation, Error Fallback. No Code node has `onError`, so a node that throws ends the run before the callback (harness header L16–18). Only a workflow its user edited reaches the fallback.
- `tests/harness/template-failure-harness.php` -- `run_code()` L70, `post_body()` L83, `parsed_input()` L98 (takes the Yoast scores through `$extra`), `$variants` L393. The score rows L259–263, L281 and L379–391 check prefixes only and stay green.
- Unchanged and still green: `rest-reviews-harness.php` L332–333 (substring `error_message: $json.error ? ($json.message ||`); `template-guard-harness.php` (Free drift).
- `n8n/workflow-diagram.md` L26 and `memory/llm-options-architecture.md` L23 -- both quote the old sentence.
- Bug 178 (uncommitted in `.worktrees/178`) edits Parse Input (L29) and Route Command (up to L82 Pro, L70 Free) in both files, the end of the template-failure harness, memory L23 and diagram L29–31. This fix edits other nodes: Format Score and POST Result to WordPress. Memory L23 is a single line that both fixes edit, so it conflicts: build this fix after 178 merges, or rebase onto it then.

## Tasks & Acceptance

**Execution:**
- [x] `postquality/templates/n8n-workflow.json` -- Format Score: `getLabel` gives "—" for 0 and `s + '/10'` for a score, and the rows drop `+ '/10'`. POST Result to WordPress: the new fallback sentence -- the two defects, in the one template every variant comes from
- [x] `postquality/templates/n8n-workflow-free.json` -- regenerate with `php bin/derive-free-template.php`; never edit it by hand -- no drift
- [x] `tests/harness/template-failure-harness.php` -- a "Bug 165" block before `harness_exit()`: one check per matrix row, on both variants. Report rows: `str_contains` on the full row line, plus no "N/A". Fallback rows: `post_body()` of the review item with `error` true and `message` absent, then '', equals the sentence and holds no "execution log" -- AC4: the unscored and fallback rows fail before the fix
- [x] `n8n/workflow-diagram.md` L26 -- quote the new sentence
- [x] `memory/llm-options-architecture.md` L23 -- quote the new sentence, on top of 178's edit of the same line

**Acceptance Criteria:**
- Given the Pro template edited, when the Free one is derived, then `template-guard-harness.php` finds no drift, and the Free file differs from main only in the two nodes (ticket AC3, second half).
- Given every harness in `tests/harness/`, when it runs before the fix, then the new unscored and fallback rows fail and the scored rows pass; after the fix, all pass (ticket AC4).

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): bmad-build rendered by hand from the workspace root; investigation and plan on Opus, the implementer on Sonnet (owner rule 2026-12-07); built in a git worktree. The plan checkpoint was decided by the session under the owner's go for recommended options (2026-12-21).
- Verification (session): 27 harnesses green (`template-failure-harness.php` 256 checks after the rebase onto bug 178); `npm run test:unit` 15 suites, 335 tests; `npm run lint:js` clean; `npm run build` compiles; both templates parse; every touched file LF.
- Fail before, pass after (implementer): on the baseline templates 8 of the new checks fail (the unscored row, the one-scored row and both fallback cases, on Pro and Free); the band rows and the kept-message row pass on both.
- Review: the session read the template diff word by word (five changed tokens in two nodes, the same in the derived Free file); no lens was dispatched.
- The ticket placed the "N/A/10" row in Review's report; it is in the Score command's chat report, sent only to the notification address. No shipped node can reach the fallback sentence (every failure item carries a message); only an edited workflow can.
- Not shown: a real n8n run, and how a chat tool draws "—" in a table cell. Ticket criterion 3 (sites on the old template are told) waits for the next change that bumps the template version.
- Skipped, seen while reading: in the no-message case the notification would read "❌ undefined"; Review and Audit print "0.0/10" when the model leaves out a dimension.

- Deviation (workspace rule, 2026-10-16): bmad-build was rendered by hand. This plan was investigated and drafted by a subagent (Opus) up to the plan checkpoint. Status stays `draft` until the open questions are answered.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | session | No finding: two nodes, five tokens, the Free file re-derived | false | Read in full by the session; the harness runs the nodes' code | reject |

## Design Notes

**What the ticket claimed, checked:** the cause holds for both lines. Two corrections. The "N/A/10" row belongs to the `score` command's chat report, not to Review: Review's report has no Yoast rows. It shows only where a Notification URL is set (the P016 walk, story 38). And the ticket's step 3 example, a Code node error, never reaches the fallback: n8n ends the run at that node, and the site gets no callback. The sentence is real, but only an edited workflow can reach it today.

**Wording:** the site prefixes a stored reason with "<Command> could not complete: " (`src/kit/runs.js` L161–177), so option (a) of question 2 repeats the phrase. AC2 asks the reason itself to say it. "Run it again." follows bug 141 (`runs.js` L174) and brand.md L36 (errors give a next step).

```js
const getLabel = (raw) => {
  if (raw === 0) return { score: '—', emoji: '⚪', label: 'Not yet scored' };
  const s = (raw / 10).toFixed(1) + '/10';
  // bands as today
};
'| 🔍 Yoast SEO | ' + seo.score + ' | ' + seo.emoji + ' ' + seo.label + ' |',
```

Skipped: Send Notification posts "❌ undefined" for the same item with no message. Add a fallback there when a shipped node can send a failure without one. Skipped: the Review and Audit reports print "0.0/10" for a dimension the model leaves out, a different defect; file it if seen. Skipped: rewording reasons already stored.

**Records:** no line in `docs/user-paths.md`. `unreleased.md` gets a line only if question 1 picks (b).

## Open Questions

1. **Template version bump** (ticket AC3, first half). (a, recommended) No bump: stories 54, 163 and 168 set the precedent, and bug 178 decided the same today. Sites get the fix at their next download, setup or Update workflow, and no release-notes line is needed. AC3's notice then comes with the next change that bumps, as the owner's 2026-12-10 note expects ("ships with the next template version bump"). (b) Bump to 12 here, after 178 merges, so one notice covers both fixes. That changes `postquality.php` L95 and Parse Input's two stamps, which sit on the same JSON line 178 edits. It also changes six checks in `template-failure-harness.php` (L113–172), `rest-reviews-harness.php` L355, the `version => 11` report fixtures in the caps, cron-gate, free-build, insert-block, quota, rest-posts and setup harnesses, and adds one release-notes line. Every site then reads "update available", and manual setups re-import for a cosmetic P3.
2. **Fallback wording.** (a, recommended) "The workflow could not complete this command. Run it again." This is AC2 word for word; the site's message repeats "could not complete". (b) "The workflow sent no details about this failure. Run it again." This reads better after the site's prefix, but the reason no longer says that the command could not complete.
3. **Unscored cell.** (a, recommended) "—", because the Status column already says "Not yet scored". (b) "Not scored".

## Verification

**Commands:**
- `php bin/derive-free-template.php` -- expected: writes the Free file; `git diff --stat` lists both templates
- `php -l tests/harness/template-failure-harness.php` -- expected: no syntax errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green. Before the template edit, the new unscored and fallback rows fail
- `npm run test:unit` -- expected: green (no JS touched)
- `grep -c "N/A\|execution log" postquality/templates/*.json` -- expected: 0 for both files

**Manual checks (if no CLI):**
- None before merging: the harness runs the nodes' own code through Node.js, the proof bugs 31, 97 and 121 used. Unverified: how a chat tool renders "—" inside a Markdown table cell (it is plain text there).
