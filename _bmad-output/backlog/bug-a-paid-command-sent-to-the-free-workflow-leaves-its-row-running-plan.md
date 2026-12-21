---
title: 'A paid command sent to the Free workflow ends with an error the site stores'
type: 'bugfix'
ticket: 178
created: '2026-12-21'
status: 'built'
baseline_revision: '1c81179'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 1
context:
  - '{project-root}/_bmad-output/backlog/bug-a-paid-command-sent-to-the-free-workflow-leaves-its-row-running.md'
  - '{project-root}/memory/llm-options-architecture.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The Free template's Parse Input rejects a command outside its list with a bare `{error, message}` item, so POST Result to WordPress has no callback address, token, post or command, and the `processing` placeholder stays the latest row. Root cause: bug 31's contract (a rejected command is one `/save-review` refuses anyway) broke when story 54 cut the paid commands from the Free list.

**Approach:** Parse Input builds its command item first and rejects by returning that item with `error: true`, so Error Fallback's sentence reaches `/save-review` with the Free variant: the row ends as an error, and the stored report says `variant: free`, which bug 177's hold and notice read. Edit the Pro template, derive the Free one.

## Boundaries & Constraints

**Always:** one `workflow_version` stamp line, in the command item (the derivation adds the variant under it); no literal paid command key in the Free file; the Free file only from `php bin/derive-free-template.php`; items of commands a workflow holds unchanged.

**Never:** no `POSTQUALITY_WORKFLOW_VERSION` bump, no PHP or JS change, no server expiry of `processing` rows (bug 142), no quota change, no new option, no schema change; the missing `command`/`post_id` rejection stays (nothing to store).

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Paid on Free [fix] | Free template; `sources`, `seo`, `audit`, `rewrite` with callback, token, post 7 | item keeps them, `error: true`, version 11, variant `free`; body `error_message` 'This workflow has no step for the "sources" command.' — `template-failure-harness.php` | — |
| Notification | same, `notification_url` set | Error Fallback's `chat_message` is sent — same harness, Free loop | — |
| Site stores it | `/save-review` with that body | row `error` with the sentence; report `variant: free` — `rest-reviews-harness.php` | — |
| Pro, unknown | Pro template, `foo` | item keeps the callback fields, no variant | `/save-review` refuses by enum, as today |
| Held commands | `score`, `review`, `takeaways`, `apply`, `ping` | items as today — existing rows | — |
| Derivation | `php bin/derive-free-template.php` | Free file = fresh derivation — `template-guard-harness.php` | — |

**Decided (session, under the owner's standing go for recommended options, 2026-12-21):** the plan is approved, kept whole. Question 1: option A, the template only; the ticket's criterion 3 (the site settles a row that never reported back) belongs to bug 142. Question 2: no template version bump; existing Free workflows get the fix at their next download, setup or Update workflow. Question 3: the quota rule stays (a run n8n accepted costs one action). No stored option, no schema change, nothing on the owner's sites. The owner reads these in the PR and may change them before merging.

</frozen-after-approval>

## Open Questions

1. **The fix.** (A, recommended) the template, as above: smallest, removes the cause, and the first such run teaches the site the variant. (B) the site settles a `processing` row past a lifetime: that is bug 142's criterion 2, whose lifetime question is open; a 3-minute cutoff would fail a running Audit or Rewrite (180 s nodes). (C) both. With A, the ticket's criterion 3 moves to bug 142.
2. **Version bump.** (No, recommended) existing Free workflows keep the hole until their next download, provisioning or Update workflow; stories 54, 163 and 168 changed templates without one. (12) every site, Free and Pro, reads "update available" and manual sites re-import, for a case only an unchecked Free workflow on a Pro site meets.
3. **Quota.** (Keep, recommended) the accepted run costs one action; bug 177's hold stops the next. (Refund) a quota write on the callback.

## Code Map

- `postquality/templates/n8n-workflow.json` -- Parse Input `jsCode` L29: missing-fields return, `validCommands`, the bare rejection, the item with the stamp; Route Command (Switch `typeVersion` 2) rules L44–71, eight `value2` entries ending with `ping` (L68), `fallbackOutput: 8` L72 → connection output 8 → Error Fallback (L607, its own sentence when `message` is absent); POST body L646. [changed: Route Command added]
- `postquality/templates/n8n-workflow-free.json` -- generated (Route Command L44–60 with `fallbackOutput: 4`, Parse Input L29, Error Fallback L238, POST body L277).
- `bin/derive-free-template.php` -- unchanged. It cuts rules by `value2` in `PQM_PAID_COMMANDS` (L31) and their outputs (L62–63), and L64 lowers `fallbackOutput` by the paid rules before it, so a last rule stays the fallback (8 → 4); L66–79 need one `validCommands` and one whole-line stamp. [changed: read for Route Command]
- `tests/harness/template-guard-harness.php` -- `REVIEWED_NODE_TYPES` L50–57 (`switch@2` stays: no new node type); Free Route Command checks L311–317, of which L314 asserts `fallbackOutput === count($rules)`, the shape n8n refuses; `rules_outside_parse_input()` L324–336 (review addition, kept). [changed: added]
- Unchanged, read: `class-pqm-n8n.php` checks no node type, version or Switch parameter (credentials by `api.anthropic.com` URL and the trigger only, L630–660, L714), so Update workflow PUTs the new rule as is; `class-pqm-features.php` L119 keeps `apply` in the registry, so REST `/trigger-review` (enum L717) and `/save-review` (enum L555) accept it, while no template has an `apply` rule; `class-pqm-rest-api.php` `save_review_callback()` L590–631 (error L607–610, variant L615–618), placeholder L811–835; `class-pqm-db.php` `get_in_flight_for_posts()` L133–163 (a newer row ends it); `class-pqm-features.php` `why_not()` L188–190 (bug 177).
- Tests: `template-failure-harness.php` `parsed_input()` L98–109 (takes `$nodes`), unhandled row L265–274, Free loop L393, bug 178 block L516–539 (runs node code in Node.js, never the Switch); `rest-reviews-harness.php` `save_body()` L199–203, variant rows L262–276, stamp count L350–351.

## Tasks & Acceptance

**Execution:**
- [x] `postquality/templates/n8n-workflow.json` -- Parse Input: `const item = { … }` before the check; reject with `{ ...item, error: true }`; else return `item` -- AC1, AC2. Done, KEEP.
- [x] `postquality/templates/n8n-workflow.json` -- Route Command: append one last rule `{ "value2": "FALLBACK" }` after `ping` (index 8); `fallbackOutput` stays 8; connections unchanged (output 8 already goes to Error Fallback) -- n8n's Switch v2 accepts a fallback only on an existing rule's output; Parse Input lower-cases every command, so no command equals `FALLBACK`. [changed: added]
- [x] `postquality/templates/n8n-workflow-free.json` -- re-run `php bin/derive-free-template.php` after the Route Command edit (rules score, review, takeaways, ping, FALLBACK; `fallbackOutput: 4`) -- never by hand. [changed: re-run]
- [x] `tests/harness/template-guard-harness.php` -- (a) in the `['Pro' => $pro, 'Free' => $free]` loop at L332, both variants: `fallbackOutput` is an integer from 0 to `count(rules) - 1` (n8n's range check), its rule's `value2` is `FALLBACK`, and that output's only connection is Error Fallback; one negative row: a copy with `fallbackOutput = count(rules)` (the v11 shape) fails -- AC4, fails on the baseline. (b) L313–317: Free rules are score, review, takeaways, ping, FALLBACK; replace the `fallbackOutput === count($rules)` check by (a). (c) `rules_outside_parse_input()`: leave out the fallback rule (it leads to Error Fallback, not to an agent); its negative row stays. [changed: added]
- [x] `tests/harness/template-failure-harness.php` -- Free rows for the four paid commands, notification, Pro `foo` -- AC4. Done, KEEP.
- [x] `tests/harness/rest-reviews-harness.php` -- the Free error body stored as `error`, variant `free` -- AC1. Done, KEEP.
- [x] `memory/llm-options-architecture.md` L23 and `n8n/workflow-diagram.md` L29 -- a rejection now reaches `/save-review`. Done, KEEP.
- [x] `memory/llm-options-architecture.md` L21 and `memory/n8n-provisioning.md` (new bullet) -- Route Command's last rule `FALLBACK` is its fallback; Switch v2 refuses a fallback past its rules ("The ouput 4 is not allowed. It has to be between 0 and 3!", n8n 2.50.17, 2026-12-21), so v3–v11 workflows never ran Error Fallback. [changed: added]

**Acceptance Criteria:**
- Given ticket criteria 1, 2 and 4, when the build is done, then each holds on the matrix rows.
- Given a licensed Pro site on a Free workflow from this build, with no stored report, when a paid command runs, then its row ends as an error and the next page load shows bug 177's notice.
- Given each template from this build imported into a disposable n8n, when the webhook gets a command the workflow has no rule for (Free: `sources`, `seo`, `audit`, `rewrite`, `apply`; Pro: `foo`, `apply`), then the run executes Route Command, Error Fallback, Result Ready and POST Result to WordPress, the callback receives exactly one POST whose `error_message` is the sentence (Free: `workflow_variant` `free`), the notification gets the ❌ message, and no Claude node runs. [changed: added]

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand; subagents stood in for the skill's dispatches: investigation, plan and its amendment on Opus, the implementer and its rounds on Sonnet, the quick review lens on Opus, the two n8n measurements on Sonnet (owner rule 2026-12-07). Built in a git worktree. Checkpoints and triage were decided by the session under the owner's go for recommended options (2026-12-21).
- Verification after the last round (session): 27 harnesses green (`template-guard-harness.php` 90 checks, `template-failure-harness.php` 244, `rest-reviews-harness.php` 97); `npm run test:unit` 15 suites, 335 tests; `npm run lint:js` clean; `npm run build` compiles; both templates parse as JSON; every touched file LF.
- The acceptance run on a real n8n: the Route Command node of both templates in this build is identical, object for object, to the node measured on n8n 2.50.17 (the session compared them); Parse Input was the worktree's own. The run is recorded in the Plan Change Log. It was not repeated after the guard tests were added, since no template byte changed.
- Fail before, pass after (implementer): on the baseline templates 14 rows of `template-failure-harness.php` fail (three per paid command on Free, two for Pro `foo`) and three checks of `template-guard-harness.php` fail (the rule list and the range check on both variants).
- One call left this machine during the first measurement: a `review` control with a made-up key and made-up text reached api.anthropic.com once and was refused (401). The second measurement sent no command that could call Anthropic.
- Behaviour change to know: a rejected command now also sends the site's notification address the line "❌ This workflow has no step for the "<command>" command." (it was silent, because the run died).
- Not shown: any n8n older than 2.50.17; a licensed Pro site on a Free workflow end to end (the license is the owner's to enter): the site side rests on the `rest-reviews-harness.php` row and on bug 177's own tests.
- Open for the owner: the template version stays 11 here; installed workflows keep the dead error path until their next download, setup or Update workflow. AGENTS.md L55 and the initiative document say pre-ping workflows "route ping to the Error Fallback"; on a real n8n they die at Route Command (not corrected here).

## Plan Change Log

- 2026-12-21, re-approval (session, under the owner's go for recommended options): the amended plan is approved with option A4, kept whole. A4 was measured before approval on a disposable n8n 2.50.17 (agent, 127.0.0.1, capture listener as the callback): with the `FALLBACK` rule as the last rule and `fallbackOutput` unchanged, Free `sources`, `seo`, `audit`, `rewrite`, `apply` and Pro `foo`, `apply` each produced one callback with `This workflow has no step for the "<cmd>" command.` and the notification; executed nodes Webhook Trigger, Parse Input, Route Command, Error Fallback, Result Ready, POST Result to WordPress, Has Notification URL?, Send Notification; no Build, Claude or Anthropic node ran; `score` and `ping` routed as before; a body without `post_id` made no callback. Template version stays 11 (recommended; the owner may choose 12 in the PR). The old Open Questions are answered in the frozen block.

- 2026-12-21, loop 1 (bad_plan, from the acceptance run in real n8n, not from a lens). **Assumed** (Design Notes, "Unverified"): Switch v2 sends an unmatched command to its fallback, so Parse Input's richer item would reach the callback. **Measured** (agent, disposable n8n 2.50.17 from npm on 127.0.0.1, both templates imported over the public API, curl to the webhook, a local capture as callback): Free `sources`, `seo`, `audit`, `rewrite` die at Route Command with NodeOperationError `The ouput 4 is not allowed. It has to be between 0 and 3!` (Webhook Trigger, Parse Input, Route Command executed; zero callback POSTs); the baseline Free template (HEAD) dies the same way on `sources`; `review` and `score` route and call back. Cause: Route Command is Switch `typeVersion` 2 with N rules and `fallbackOutput: N` (Free 4, Pro 8); v2 takes a fallback only on an existing rule's output (0 to N-1), so the connection to Error Fallback on output N never fires, on every template since the fallback existed. A scratch Free variant with Route Command as Switch `typeVersion` 3 and `options.fallbackOutput: "extra"` sent each of the four commands to Error Fallback and posted one callback with the sentence, version 11, variant `free`, and the ❌ notification. **Amended:** Code Map, Tasks (Route Command rule, re-derivation, guard), Acceptance Criteria (the n8n run), Design Notes, Verification. The frozen block is unchanged: its Approach ("edit the Pro template, derive the Free one") and boundaries (no version bump, no PHP or JS change) hold, and no matrix row changes. **Known-bad state avoided:** a fix proven only in the Node.js harness that leaves every run without a rule ending at Route Command, row `processing`. **KEEP:** Parse Input's `const item` and `{ ...item, error: true }`; the template-failure and rest-reviews harness rows; `rules_outside_parse_input()` and its negative row; the memory L23 and diagram L29 edits. The uncommitted build of these stays in the worktree; re-derivation adds only the unchecked tasks.

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | Nothing ties Route Command's rules to Parse Input's list; a rejected item now keeps its content | medium | Safe today; a later rule without a list entry would send a rejected item to an agent; guard check added on both variants | patch |
| 2 | quick | The `...item` exemption in `rest-reviews-harness.php` is too wide | low | Narrowed to Parse Input's one return line | patch |
| 3 | quick | The tests skip the route's own args | low | One check on the `/save-review` enums added | patch |
| 4 | quick | A rejection now sends a notification | false | Intended (a matrix row); recorded in the notes | reject |
| 5 | quick | A memory sentence says "no step" where `apply` also has none | low | Reworded | patch |

- Acceptance run (n8n 2.50.17, 2026-12-21): high, bad_plan -- Route Command's fallback output does not exist in Switch v2; no unmatched command reaches Error Fallback (measured on the fixed and the baseline Free template). Routed to this plan's loop 1.

## Design Notes

The rejection spreads the item so the derivation's one variant line reaches it: a second stamp would carry no variant, and `/save-review` would record the Free workflow as Pro, lifting bug 177's hold.

Route Command keeps Switch v2 and gains a last rule, `FALLBACK`, that the fallback points to: the node's own fallback mechanism, one rule in the Pro file, no new node type, no derivation change (L64's renumbering already keeps a last rule as the fallback). Even a command equal to it would land in Error Fallback. Rejected: Switch v3 with an extra fallback output (measured, but every rule becomes a conditions block, the derivation and three guard reads change, and `switch@3` needs a source read for `REVIEWED_NODE_TYPES`); an IF node before Route Command for `error: true` items (`apply` and any command Parse Input accepts without a rule would still die at Route Command). If the n8n run below shows the `FALLBACK` rule does not reach Error Fallback, this plan returns to step 2 with Switch v3 as the measured alternative.

What reaches Error Fallback once fixed, and what a site sees today: a Free workflow's paid command (row left `processing`; bug 177 now holds it unless no report is stored); `apply` on either template (REST only, no UI sends it; row left `processing`, after the fix an `error` row, since `/save-review` accepts `apply`); an unknown command (REST enum refuses it first; by hand, `/save-review` refuses it, as the matrix says); a missing `command` or `post_id` (no callback address, the run fails at the POST, log only, as before); `ping` on workflows from before 2026-07-22 (AGENTS.md L55; "junk execution" in n8n's log matches the death at Route Command). No walk in `memory/`, `_bmad-output/` or `docs/` records the fallback's sentence arriving from real n8n; bug 31 and bug 97 proved it in the harness only.

Version: no bump (the frozen decision holds, re-weighed): the dead fallback is in every installed workflow, but a site meets it only with an unreported Free workflow on a Pro site, or `apply` sent over REST by hand; a bump would show "update available" on every site and make manual sites re-import. The owner may still choose 12 in the PR.

Unverified: the `FALLBACK` rule's routing in n8n (inferred from the measured error text: the range is the rules' own outputs; n8n's source not read, no copy in the repo folders) until the run below; Switch v2 behaviour on n8n older than 2.50.17 (the owner's 2.42.x runs the same v2 node today); Free v11 workflows in owners' n8n are not read.

Skipped: a release-notes line — no site meets it without a new serve. Skipped: a template version bump — see Version.

## Verification

**Commands:**
- `php bin/derive-free-template.php`, then `git diff --stat` -- expected: in the two templates only Parse Input and Route Command's added rule; the harnesses, memory and the diagram as tasked. [changed]
- `php -l` on touched PHP; `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: 0 failed each; the new range check fails when run against the baseline templates.
- `npm run test:unit` -- expected: green.

**Manual checks (if no CLI):**
- Acceptance step, agent, disposable n8n 2.50.17 or npm `latest` on 127.0.0.1 (`docs/local-verification.md` "A disposable n8n"), templates from this build imported over the public API, webhook driven by curl, a local capture listener as `callback_url` and `notification_url`. Free: `sources`, `seo`, `audit`, `rewrite`, `apply`. Pro: `foo`, `apply`. Each: executed nodes include Error Fallback, Result Ready, POST Result to WordPress; exactly one callback POST with the token header and `error_message` = the sentence (Free adds `workflow_variant` `free`), one ❌ notification, no Claude node. Controls on both: `score` and `ping` call back as before; a body without `post_id` sends no callback. Record version, executions and results in Implementation Notes; delete what the run created. [changed: added]
- Agent, disposable n8n (`docs/local-verification.md`): Free workflow from this build, licensed Pro showcase, report deleted; Sources ends `error` with the sentence, report `variant: free`, notice on reload.
