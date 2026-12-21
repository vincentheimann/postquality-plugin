---
title: 'The n8n API key hint names the scopes the setup needs'
type: 'feature'
ticket: 169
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
  - '{project-root}/_bmad-output/backlog/story-the-n8n-api-key-hint-names-the-scopes-the-setup-needs.md'
  - '{project-root}/docs/brand.md'
  - '{project-root}/memory/n8n-provisioning.md'
  - '{project-root}/docs/local-verification.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The n8n API key hint says nothing about n8n's scope choice, and the check tests only 3 of the 10 scopes the setup uses: a Custom key missing read, create, update, deactivate or delete passes, one missing `workflow:list` reads as a proxy, and the refusal steers the owner to the widest key ("without scope limits").

**Approach:** First measure each scope's answer on a disposable n8n and record it. Then the probe tries every testable scope with calls that change nothing, and names all the missing ones. The hint (shared by the setup guide and the page) says to choose Custom, lists the ten scopes, and links to `<origin>/settings/api` as the address is typed.

## Boundaries & Constraints

**Always:** the probe only calls with an id that cannot exist (`PROBE_ID`), or, on the two create routes, with a body n8n must refuse (`CREATE_REFUSED_BODY`: wrong types, not merely empty, so a later n8n that relaxed its required fields still creates nothing): nothing in n8n changes. A create scope whose probe does not answer 400 with that body on both measured versions is listed in the hint and not tested. A missing scope is read only from a JSON 403. Every other answer keeps today's cause (`key`, `unreachable`, `proxy`, `missing_endpoint`, `unexpected`), and the probe stops at it as today. Story 74's stored-probe rules stay (D1, D2, `record_refusal` on `key`/`scoped` for the stored key). Copy goes through `__()` with domain `postquality` and translator comments. The link is built only from an `http(s)` origin that passes the server's rule (https, or http on localhost, 127.0.0.1 or [::1]), with `target="_blank" rel="noreferrer"`.

**Decided (owner, plan checkpoint 2026-12-21):** `docs/policies/privacy.md` and `postquality/readme.txt` are corrected in this PR (the check no longer "checks that two endpoints exist"); the policy's copy on postquality.com follows in a draft PR after the merge. The wording in Design Notes and the plan's length (about 3,300 tokens) are approved.

**Machine rules for the measurement and the walk:** the disposable n8n runs on 127.0.0.1 only; every process the agent starts is recorded by its PID at start and stopped by that exact PID, never by name or pattern; files go in a folder the agent created for this story and only that folder is removed; keys and passwords made there never enter the repository or the output.

**Never:** no REST route, args or reply shape change; no new option; no migration of stored probes (existing sites meet the check at their next Connect or Check again); no call to the owner's n8n; the plugin never creates the key; no hint for an n8n without a scope choice; ADR 0015 is not rewritten; the key-refused (L318), `could_not()` (L1774) and key-required (REST L1604) sentences stay as they are: each sits next to the key field, whose hint now names the scopes.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling | Test |
|---|---|---|---|---|
| All ten / All key | every probe answers its "present" shape | `ok`, "Connected to n8n.", 10 calls in the table's order | — | client harness |
| Read only key | list 200, read 404, 8 × JSON 403 | `scoped`, names the 8 in table order; all 10 calls made | manual path; `failed` recorded | client harness |
| Custom minus `workflow:delete` | that DELETE answers JSON 403 | `scoped` naming `workflow:delete` only | as above | client harness |
| Lacks `workflow:list` | list answers n8n's exact 403 body, at least one route not 403 | probing goes on; `scoped` names `workflow:list` (+ any others) | as above | client harness |
| WAF JSON 403 on list | list 403 with another JSON body | `proxy`, 1 call (as today) | — | client harness (row 124 rebodied) |
| Everything 403 | list and all 9 routes answer n8n's 403 body | `proxy`, not 10 missing scopes | — | client harness |
| 401 / timeout / non-JSON 403 midway | after some 403s | `key` / `unreachable` (passing probe kept, D1) / `proxy`; the probe stops there | as today | client harness |
| Handler 404 "Not Found" on DELETE | `404 {"message":"Not Found"}` | counts as present, never `missing_endpoint` | — | client harness |
| Old n8n | 405 or router "not found" on activate / PATCH | `missing_endpoint` (unchanged) | — | existing rows |
| Stored key re-check, now scoped | passing stored probe | probe replaced by the refusal, not connected, manual reason = the new sentence | — | client + setup harness |
| Hint, no address | url empty, `n8n.example.com`, `http://n8n.example.com`, `javascript:…` | "Settings → n8n API" as plain text, no link | — | Jest |
| Hint, address typed | `https://n8n.example.com/home/workflows`, `http://127.0.0.1:5678/x`, `http://[::1]:5678` | link `<origin>/settings/api`, new tab, follows typing | — | Jest |
| Hint, key stored | `key_hint` set / short key | state sentence first, then the scope block | — | Jest |

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-n8n.php` -- `PROBE_ID` L53, `call()` L328-356 (reuse; a body only on POST/PUT/PATCH), `probe()` L358-393 (rework into one table-driven loop), `route_exists()` L402-406 (keep for the activate and PATCH probes only: it lowercases, so DELETE's handler `"Not Found"` (2.42.3, memory entry 5 line) would read as a missing route), `failure()` L422-458 (the list-403 rule; the `scoped` branch L446-447 takes the missing list), `manual()` L461 (reuse).
- `postquality/includes/class-pqm-rest-api.php` -- `connect_n8n_callback()` L1594-1624: unchanged (`scoped` already recorded at L1617).
- `src/n8n-connection/index.js` -- `keyHelp` L393-413; the key `TextControl` L633-642 (`help` takes a node); `url` state. Link precedent: `src/setup/steps.js` L359-376 (`createInterpolateElement`, the eslint comment, `noreferrer`).
- `src/n8n-connection/style.css` -- the scope lines.
- `tests/js/n8n-connection.test.js` -- the `TextControl` mock L75-91 puts `help` in `data-help` (an element would read "[object Object]"): render it into a `.mock-field-help` sibling; tests L248, L260-262, L344.
- `tests/harness/lib/n8n-world.php` -- the fixtures L226-231, the header L35-39, `SCOPED_SENTENCE` L703.
- `tests/harness/n8n-client-harness.php` -- golden L38-56, shapes L77-95, failures L120-138 (row 124 `WAF: 403` carries n8n's exact body today), L157, L165, L191, L196, L206, L279-298, L360: every queue `[LIST_OK, ROUTE_OK, ROUTE_OK]` becomes `PROBE_OK`; an unscripted call answers `WP_Error`.
- `tests/harness/setup-harness.php` -- `$scoped_reason` L318.
- `postquality/readme.txt` L59 and `docs/policies/privacy.md` L14 -- disclose "checks that two (API) endpoints exist": no longer true. `readme.txt` L30 and `README.md` L51: the key advice.

## Tasks & Acceptance

**Execution:**
- [x] `memory/n8n-provisioning.md` -- FIRST, before any code (owner decision): on a disposable n8n (`docs/local-verification.md` "A disposable n8n", agent-run, 127.0.0.1) at 2.42.3 (`TESTED_VERSION`, the oldest supported) and npm `latest`, record `/rest/api-keys/scopes` and the Read only preset's scopes, then make one key per case through `POST /rest/api-keys` (all ten; each of the ten left out once; Read only). For each of the 10 calls in the Design Notes table, record status + body with the scope held and with it left out. Also record the exact list-403 body, and the workflow and credential counts before and after (they must not change). On the two create routes measure both `{}` and the wrong-type body `{"name":0,"nodes":0,"connections":0,"settings":0}` (credentials: `{"name":0,"type":0,"data":0}`), with the scope held and left out; the probe uses the wrong-type body only if it answers 400 and creates nothing on both versions, else that create scope is dropped from the table. If `{}` is validated before the scope on PUT or PATCH, measure once more with a minimal schema-valid body on `PROBE_ID`; never a valid body on the two create routes. Write one dated findings line with the versions, plus the line that ADR 0015's "a non-Enterprise key is unscoped" describes n8n before 2.14. Adjust the table (drop an untestable scope, with its reason) before the next task.
- [x] `postquality/includes/class-pqm-n8n.php` -- one `SCOPE_PROBES` table (scope, method, path, body) and the loop in `probe()`: collect the scope of each JSON 403, call `failure()` on any other answer that is not "present", and return `scoped` with the missing list when it is not empty. Apply the list rule from the Design Notes. Update the docblocks of `probe()` and `failure()`; add a comment that names the cost of ten sequential calls and points to `memory/n8n-provisioning.md` -- AC 3, 4.
- [x] `src/n8n-connection/index.js` + `style.css` -- a small `apiKeysPage( url )` (`new URL`, the server's origin rule, else `null`); `keyHelp` = state sentence (stored states) + the scope block in every state -- AC 1, 2.
- [x] `tests/harness/lib/n8n-world.php`, `n8n-client-harness.php`, `setup-harness.php` -- `PROBE_OK`, `LIST_FORBIDDEN`, `scoped_sentence(array)`; one row per PHP matrix row; the golden row asserts the ten methods, paths and bodies -- matrix.
- [x] `tests/js/n8n-connection.test.js` -- the mock; one test per Jest matrix row, the ten `<code>` in order, two groups -- matrix.
- [x] `postquality/readme.txt`, `docs/policies/privacy.md` (date line too), `README.md` -- the disclosure and key advice (wording below).
- [x] `docs/release-notes/unreleased.md` -- add a paragraph under the existing heading (wording below) -- AC 6.

**Acceptance Criteria:**
- Given the built zip on a Local site and a disposable n8n of a tested version, when the agent connects with a Read only key, a Custom key without `workflow:delete`, and a key with the ten, then the first two are refused, each naming what is missing, and the third connects and runs a fresh setup and Start over (AC 7).
- Given the ticket's criteria 1-7, when the build is done, then each holds.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: investigation and plan draft on Opus, the step-03 implementer and its patch round on Sonnet, the quick review lens on Opus, the matrix audit and verification run on Sonnet (owner rule 2026-12-07; "Sonnet build, Opus review", 2026-12-14). The review triage was decided by the session under the owner's standing go for recommended options (2026-12-21).
- Verification after the patch round (session): `php -l` clean; 27 harnesses green (the client harness at 224 checks); `npm run test:unit` 15 suites, 274 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- Changed after the checkpoint, for truth: the privacy policy and `readme.txt` say "requests n8n must refuse", not "empty requests" (the two create probes send wrong-type bodies).
- Added beyond the plan (review finding 4): a create probe that n8n answers 2xx stops the check with its own sentence, telling the owner not to check again; on both measured versions n8n answers 400, so it cannot occur today.
- Open: the walk used every `:list` / `:read` scope as a stand-in for n8n's Read only preset, and showed a fresh setup and Start over with the ten-scope key, not Update workflow or a token rotation (by the code, every call falls within the ten scopes); n8n 3 is not measured. The owner reads the hint, its link and one refusal on their Local site. The policy's copy on postquality.com follows in a site PR after the merge.

- Built by hand from the workspace root (owner rule 2026-10-16): the plan was implemented by one subagent, not the skill's own dispatch.
- Task 1 measured first, on a disposable n8n 2.42.3 and `latest` 2.50.17 (127.0.0.1, ports 5688-5691): all ten probes answer as the table says on both versions, the wrong-type bodies answer 400, the counts did not change; no scope dropped. Recorded in `memory/n8n-provisioning.md` (story 169 line). Read only was approximated by every `:list` and `:read` scope offered (the preset's own list was not extracted).
- `SCOPE_PROBES` is a class constant with body kinds ('', 'empty', 'workflow', 'credential'), because a PHP constant cannot hold `(object) []`; `probe_body()` builds the body. `CREATE_REFUSED_BODY` is not a separate constant: the two wrong-type bodies live in `probe_body()`.
- `failure()` lost its `scoped` branch: the scope refusal is read in `probe()` only.
- AC 7 walked on the showcase Local site (Free build of this branch, restored and checked "same" after): Read only key refused naming 8 scopes; Custom without `workflow:delete` refused naming it; the ten-scope key connected, a fresh setup provisioned with a passing ping, and Start over with removal left 0 workflows in n8n. The showcase held a stored connection to another n8n (the owner's, copied with the site): no call was made to it (every connect named the disposable address, D2 kept the stored key; Start over ran map-only before provisioning, as the map was of another instance). The owner's reading of the hint, link and refusal on their own Local site is still open.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | The ten scopes run together as text ("workflow:listworkflow:read…") | medium | Sibling `<code>` elements with no whitespace; the help is the key field's accessible description and what a copy gives | patch |
| 2 | quick | The link shows for three malformed addresses the server refuses | low | `new URL` accepts `https:host`, `https:/host` and `http://127.1`; `origin()` does not (AC 2) | patch |
| 3 | quick | The privacy policy and readme say "empty requests" | medium | The two create probes send non-empty wrong-type bodies; a disclosure must be true | patch |
| 4 | quick | A create probe answered 2xx says "Try again", and each retry would create another object | medium | `failure( $answer, true )` gave `unexpected`; not reachable on the measured versions, but it is the case the "nothing changes" guarantee exists for; one branch and one sentence | patch |
| 5 | quick | `PROBE_SCOPES` is derived from the code under test, so the golden check cannot fail | low | `array_column( SCOPE_PROBES, 0 ) === PROBE_SCOPES` by definition; literals written, and the JS order tied to the PHP one | patch |
| 6 | quick | AC 5 and AC 7 only partly walked | low | A stand-in for the Read only preset; Update workflow and rotation not shown on a real n8n. Not a code defect: recorded as open in the Implementation Notes and the PR | reject |
| 7 | quick | The memory file's story 74 line still quotes the old refusal | low | `memory/n8n-provisioning.md`; corrected | patch |
| 8 | quick | Two labels without translator comments | low | "Workflow:" and "Credential:" in `index.js` | patch |
| 9 | audit | Rows partly asserted: `failed` recorded for Read only, call counts and D1 midway, the stored-key hint's scope list | low | The session's matrix audit; assertions added | patch |

## Design Notes

**Probe table** (`PROBE_ID` = `pqm-probe-unknown-id`; "present" = JSON 400/404/415, any message. The activate and PATCH probes also keep the `route_exists()` version check):

| Scope | Call | Body |
|---|---|---|
| `workflow:list` | GET /workflows?limit=1 | — |
| `workflow:read` | GET /workflows/{id} | — |
| `workflow:create` | POST /workflows | `CREATE_REFUSED_BODY` (wrong types) |
| `workflow:update` | PUT /workflows/{id} | `{}` |
| `workflow:activate` | POST /workflows/{id}/activate | `{}` |
| `workflow:deactivate` | POST /workflows/{id}/deactivate | `{}` |
| `workflow:delete` | DELETE /workflows/{id} | — |
| `credential:create` | POST /credentials | wrong types, as above |
| `credential:update` | PATCH /credentials/{id} | `{}` |
| `credential:delete` | DELETE /credentials/{id} | — |

**The list rule:** a 403 whose JSON is exactly n8n's measured body (expected `{"message":"Forbidden"}`) counts as a scope only when at least one later probe answers something other than 403. When every call answers 403, the result stays `proxy`: AWS API Gateway, for one, answers that same body. Any other 403 on the list is `proxy`, as today.

**Cost:** 10 calls instead of 3, run in sequence, usually 1-3 s. At the 10 s timeout the first `WP_Error` stops the probe, as today. Ceiling: a slow n8n (more than about 3 s a call) could reach PHP's `max_execution_time`. The upgrade path is `Requests::request_multiple()`. Skipped: parallel calls — add them when a slow instance is reported.

**Wording (approved by the owner at the plan checkpoint, 2026-12-21):**
- Hint, every state (`<a>` only when the address passes): "Create one in n8n under <a>Settings → n8n API</a>. Use a key for this site alone, with an expiration date, and choose Custom with these scopes:" then "Workflow: `workflow:list` `workflow:read` `workflow:create` `workflow:update` `workflow:activate` `workflow:deactivate` `workflow:delete`" and "Credential: `credential:create` `credential:update` `credential:delete`". With a stored key, today's "Type a new key to replace it." / "A key is stored. Type a new key to replace it." comes first.
- Refusal: "This API key lacks scopes the setup needs: %s. In n8n under Settings → n8n API, use a key with Custom scopes that include them, then try again." (+ the manual-path sentence, as today)
- Release note: "**The n8n check now asks for the scopes the setup uses.** Connect and Check again now test the ten scopes the setup needs (the n8n API key field lists them) and name any the key lacks. A site keeps its connection until its next check. A key with All scopes, or Custom with the ten, passes. If your key was made with Custom, check it holds them."
- `readme.txt` L59 / `privacy.md` L14: "…list one workflow and check, with IDs that match nothing and empty requests, that the key may make each call the setup needs; nothing on n8n changes." `readme.txt` L30 / `README.md` L51: add "with the scopes the setup guide lists".

**Unverified until task 1:** the scope is checked before the unknown id and the body on 2.42.3 (if not, that scope is listed but not tested); n8n's exact 403 body; an owner key never answers 403 on an id that cannot exist. The probe assumes an owner or admin key, as the activate probe does today. Also unverified: Node 24 runs n8n 2.42.3. n8n 3 (Docker only) is not measured.

`memory/`: task 1's lines plus the probe's ten calls (story 74 line). `docs/user-paths.md`: no line (no value moves from Unrealized to Current).

## Verification

**Commands:**
- `php -l` on `class-pqm-n8n.php` and the three harness files -- expected: no syntax errors.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green.
- `npm run lint:js`, `npm run test:unit`, `npm run build` -- expected: clean, green, built.

**Manual checks (if no CLI):**
- Agent, Local + disposable n8n: the AC 7 walk; the counts in n8n are unchanged after each refused probe; no `debug.log` warning.
- Owner, their Local site: reads the hint (both surfaces), follows the link, reads one refusal, accepts the wording.
