---
title: 'The Anthropic key hint says which Console options to choose'
type: 'feature'
ticket: 170
created: '2026-12-21'
status: 'built'
baseline_revision: '8e23e7a23db498715b90ff84b98ea43e2d54684c'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context:
  - '{project-root}/_bmad-output/backlog/story-the-anthropic-key-hint-says-which-console-options-to-choose.md'
  - '{project-root}/docs/brand.md'
  - '{project-root}/memory/n8n-provisioning.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Both Anthropic key helps (guided workflow step, by-hand steps) say only "Create one on the API keys page of the Anthropic Console", link an old address, and leave the Create key dialog's choices to guesswork; an Organization-scoped key passes setup today (or gets "Could not check…") and then fails every review.

**Approach:** One shared text in both places: the link sentence (Claude Console, `https://platform.claude.com/keys/api-keys`, new tab), then a four-line list. `check_provider_key()` recognises Anthropic's documented 400 "This API key is not scoped to a workspace" and refuses with the plugin's own scope sentence; every other answer keeps today's handling. Console names in the messages become "Claude Console … API keys".

## Boundaries & Constraints

**Always:** the key is checked before any n8n call; never stored, logged, or echoed; Anthropic's answer is read only to match the case (status 400, `error.type` `invalid_request_error`, `error.message` starting "This API key is not scoped to a workspace") and never repeated; strings through `__()`/`esc_html__()`, domain `postquality`; the four list strings identical in JS and PHP; no inline style.

**Never:** no `anthropic-workspace-id` anywhere; no template change; no new outgoing call (the one `GET /v1/models?limit=1` stays; only its reply body is now read); no new REST route or error code (the scope refusal reuses `pqm_provider_key_invalid`, 400); no change to the 2xx, 401/403 or could-not-check paths beyond the Console name.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Workspace key | models answers 2xx | setup proceeds as today | — (existing provisioning harness happy paths) |
| Organization key | 400 `{"type":"error","error":{"type":"invalid_request_error","message":"This API key is not scoped to a workspace…"}}` | 400 `pqm_provider_key_invalid`, scope message; `calls() === [MODELS]`, `untouched()` | reply holds neither the key nor Anthropic's text (`n8n-provisioning-harness.php` new rows + `key_leak_scan`) |
| Other 400 | 400 `invalid_request_error`, other message; 400 non-JSON body; 400 empty body | 502 `pqm_provider_unreachable` "(HTTP 400)" as today | provisioning harness new rows |
| Same text, other status | 403 whose message starts with the phrase | refused-key message, not the scope one | provisioning harness new row |
| Wrong/expired key | 401, 403 | refused message naming "Claude Console under API keys" | existing loop L151 extended to pin the message |
| Empty key | `'  '` | empty-key message naming the Claude Console, no call | L159 extended |
| No answer / 5xx | WP_Error, 500, 529 | could-not-check, unchanged | existing L162 |
| Guided help | step 2 open | link sentence + 4 items; href new address, `target="_blank"`; field `aria-describedby` → the help block | `tests/js/setup-provision.test.js` |
| Scope refusal in dialog | REST rejects with the scope message | message + " Enter the key again.", field cleared, step open | `setup-provision.test.js` |
| By-hand help | n8n Workflow page, Free and Pro | same sentence + list, new address, new tab | `render-matrix-harness.php` |

**Decided (owner, plan checkpoint 2026-12-21):** the Organization refusal reuses `pqm_provider_key_invalid`, so the dialog keeps appending "Enter the key again." (option A); the plan, its length and the proposed wording are approved.

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-n8n.php` -- `check_provider_key()` L1133-1158: empty-key string L1135, refused L1150, unchanged could-not-check L1153-1157; add the 400 branch between L1151 and L1153 (`json_decode( wp_remote_retrieve_body( $response ), true )`); docblock L1127-1132 names `memory/n8n-provisioning.md` instead of restating Anthropic's behaviour (lesson 2026-10-16). Only caller: `run()` L963, before `remove_leftovers()`.
- `src/setup/steps.js` -- help `<p id="pqm-setup-key-help" className="pqm-setup-help">` L359-376 (createInterpolateElement, `<a>` L368-372 already `target="_blank" rel="noreferrer"`) becomes a `<div>` with the same id/class holding the `<p>` and a `<ul className="pqm-key-choices">`; field `aria-describedby` L342 unchanged; retype list L286-291 unchanged.
- `src/setup/style.css` -- `.pqm-setup-connect > p` L78-81 (bug 115: full line under the button) must also match the help `div`; zero the inner `p` margin.
- `postquality/admin/class-pqm-admin.php` -- by-hand Anthropic Value `<p>` L2097-2103 (`printf`, translators comment, `esc_url`): new address, `target="_blank" rel="noreferrer"`, "Claude Console", then the same `<ul class="pqm-key-choices">`. Outside any premium block, so Free = Pro.
- `postquality/admin/css/pqm-admin.css` -- one `.pqm-key-choices` rule (disc bullets, small left margin). This sheet loads on the n8n Workflow page (`enqueue` L233-242), the only page that mounts the setup dialog, so one rule serves both.
- `tests/harness/n8n-provisioning-harness.php` -- refused loop L150-159, unreachable L161-167; fixtures via `resp()` (`lib/n8n-world.php` L226), `MODELS` L306.
- `tests/harness/render-matrix-harness.php` -- L604-605 pins today's by-hand sentence.
- `tests/js/setup-provision.test.js` -- help text L528-530, form children tags L531-537 (`P` → `DIV`), refused message L566/L575.
- Do not touch: `n8n-client-harness.php` L392-393 (one `wp_remote_get`, stays true), the templates, `free-build-harness.php` L433.

## Tasks & Acceptance

**Execution:**
- [ ] `postquality/includes/class-pqm-n8n.php` -- update the two Console strings; add the scope branch (400 + type + message prefix, `str_starts_with`) returning `pqm_provider_key_invalid` 400 with the scope message; docblock points to memory -- AC 3, 4.
- [ ] `tests/harness/n8n-provisioning-harness.php` -- matrix rows 2-6 (messages pinned exactly, `calls() === [MODELS]`, `untouched()`, reply free of Anthropic's text) -- proves AC 4 without calling Anthropic.
- [ ] `src/setup/steps.js` -- guided help per Wording -- AC 1-3.
- [ ] `src/setup/style.css` -- help block takes its full line; inner `p` margin 0 -- bug 115 layout kept.
- [ ] `postquality/admin/class-pqm-admin.php` -- by-hand help per Wording, new tab -- AC 1-3.
- [ ] `postquality/admin/css/pqm-admin.css` -- `.pqm-key-choices` -- list readable in both places.
- [ ] `tests/harness/render-matrix-harness.php` -- replace L604-605: new sentence, href, `target="_blank"`, the four items in order, each item's text (entity-decoded) found verbatim in `src/setup/steps.js` -- AC 1-3, guards drift.
- [ ] `tests/js/setup-provision.test.js` -- help text and link attributes, children tags, refused message renamed, new scope-refusal test -- AC 1-4.
- [ ] `memory/n8n-provisioning.md` -- after the walk, one dated line: the check's scope branch (story 170) and what the models call answered an Organization key on the walk (or the fallback taken) -- lesson 2026-10-16.

**Acceptance Criteria:**
- Given the built zip on Local, when the owner follows the hint with a workspace key and an Organization key (3-hour expiry), then the hint matches the dialog, the Organization key gets the scope message with nothing created in n8n, and the workspace key sets up and pings. If the Organization key is not refused that way, the walk stops: a commit on this branch removes the scope branch, its message and tests (the hint's Scope line stays), and Implementation Notes record it.
- Given the ticket's criteria 1-5, when the build is done, then each holds.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: investigation and plan draft on Opus, the step-03 implementer and its patch round on Sonnet, the quick review lens on Opus, the matrix audit and verification run on Sonnet (owner rule 2026-12-07; "Sonnet build, Opus review", 2026-12-14). Built in a git worktree in parallel with other tickets (owner, 2026-12-21).
- Verification after the patch round (session): `php -l` clean; 27 harnesses green; `npm run test:unit` 15 suites, 262 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- Matrix audit: all ten rows have a passing test; the by-hand help is asserted on the Free build too after the patch round.
- Beyond the Code Map: `tests/harness/free-build-harness.php` changed. Its Workflow File row counted every `<li>` (4 steps); the four new list items broke that count, so it now counts the step items (`<li>` followed by `<h3>`), and one new check pins the Free build's key help.
- `memory/n8n-provisioning.md` carries the Organization-key line now, marked as read in Anthropic's documentation and not yet measured; the owner's walk confirms it, or the refusal, its message and its tests are removed (the plan's fallback).
- Open: the owner's walk (two Console keys), the bug 115 layout and the new-tab links on Local, in the combined walk after the build run.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | The guided help's first sentence renders at 13px, the list at 12px | medium | The class moved to a wrapping `div`; core's `p { font-size: 13px }` beats the inherited size (bug 115's review recorded the same) | patch |
| 2 | quick | Matrix row "By-hand help, Free and Pro" asserted on the Pro render only | low | `render-matrix-harness.php` renders Pro; nothing checked the Free build's help | patch |
| 3 | quick | `free-build-harness.php` edited outside the Code Map, unrecorded | false | Its fix edits this build's plan (rejected by rule); the edit is needed and is recorded in the Implementation Notes | reject |
| 4 | quick | The docblock points to a memory line that did not exist | low | `memory/n8n-provisioning.md` had no story 170 line; added, marked documented and not yet measured | patch |
| 5 | quick | A redundant `$replies[]` line double-counts in the leak scan | low | `provision()` in `lib/n8n-world.php` already records every reply | patch |
| 6 | quick | The "worded exactly as in the dialog" check uses `str_contains` over the whole file | low | The Jest test pins the rendered items, so drift in the dialog is caught there; a stricter harness parse adds code for no new proof | reject |

## Design Notes

**Wording (proposal, for the owner's approval):**

Guided: "Create one on the API keys page of the Claude Console. In the Create key dialog:" By-hand: "Value: your Anthropic API key. Create one on the API keys page of the Claude Console. In the Create key dialog:" Then, in both:
- If it first offers other ways to connect, click "Somewhere else".
- Scope: one workspace, not Organization. The workflow cannot use a key scoped to Organization.
- Expires: cannot be changed later, and reviews stop when the key expires.
- Linked account: a key linked to you stops working if you leave the organization. For a site a team runs, an organization admin can link it to a service account. Avoid "Not linked".

Messages: empty "Enter your Anthropic API key. Create one in the Claude Console under API keys."; refused "Anthropic refused this API key. Copy it again from the Claude Console under API keys. Nothing was created in n8n."; new "This API key is scoped to the Organization, and the workflow needs a key scoped to one workspace. Create one in the Claude Console under API keys, with Scope set to a workspace. Nothing was created in n8n." (the dialog appends "Enter the key again.", see Open Questions). Could-not-check unchanged.

The Scope line gives the reason true on both paths (the by-hand path has no check), so it survives the fallback unchanged. Story 169 edits `class-pqm-n8n.php` (the n8n probe) in parallel: different functions; rebase on whichever merges first.

Skipped: an "(opens in a new tab)" cue -- add when the plugin moves outside links to `ExternalLink`.

**Unverified assumptions:** (1) `GET /v1/models` answers an Organization key without the header with 400 and the documented message (docs name no endpoint; the walk proves it); (2) `platform.claude.com/keys/api-keys` opens without redirect for a signed-in owner (seen only signed out, from the old address); (3) the dialog's labels match the docs' Expires / Linked account / Scope / "Somewhere else".

**Records:** no `docs/release-notes/unreleased.md` line (ticket: the key is checked only at setup, no existing site meets it); `readme.txt` and the policies name no Console and the check still sends the same one request, so no line; no `docs/user-paths.md` change (no UV becomes CV); `memory/` per the task above.

## Verification

**Commands:**
- `php -l` on `class-pqm-n8n.php`, `class-pqm-admin.php` and the two harnesses -- expected: no syntax errors.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green, the new rows included.
- `npm run test:unit` -- expected: all green.
- `npm run lint:js` -- expected: no errors on the touched files.
- `npm run build` -- expected: builds; `postquality/admin/build/style-index.css` carries the help-block rule.

**Manual checks (if no CLI):**
- Local (`docs/local-verification.md`), Free and Pro zips: step 2's help and the by-hand Value help show the sentence and four bullets, under the button (bug 115 layout); both links open `platform.claude.com/keys/api-keys` in a new tab; no console error, no `debug.log` warning.
- Owner walk (owner creates and afterwards deletes both keys): per the first Acceptance Criterion above.
