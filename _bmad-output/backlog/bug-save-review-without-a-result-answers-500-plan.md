---
title: 'A save-review call without a result answers 400, not 500'
type: 'bugfix'
ticket: 155
created: '2026-12-21'
status: 'built'
baseline_revision: 'ba24786'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/_bmad-output/backlog/bug-save-review-without-a-result-answers-500.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** `save_review_callback()` passes `result` to `PostQuality_DB::save_review( …, array $result )` unchecked, and the route declares no type for it. A token-holding call that reports no error and sends no `result`, `null`, a string, a number or a boolean throws an uncaught `TypeError` (a 500). It has already recorded the workflow version by then.

**Approach:** One type check in the callback after the error path and before the version record: anything but an array answers 400 `pqm_invalid_result`. Nothing is stored and no option is written. Every body that reaches the DB today is an array, so the check refuses exactly the calls that fatal today.

## Boundaries & Constraints

**Always:** the check tests the type (`is_array`), never emptiness. `{}` decodes to `[]` and stays accepted. The error path (status `error` or a non-empty `error_message`) still wins over any `result`. The 404 for a missing post still comes first.

**Never:** touch `permission_callback` / `check_webhook_token()`, the route's `args` (no `type` on `result`: it would refuse error calls carrying a stray `result` and answer `rest_invalid_param`), `PostQuality_DB::save_review()`'s signature, the DB, or either n8n template.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| No result | token, post 7, `status` '', no `error_message`, no `result`, `workflow_version` 11 | 400 `pqm_invalid_result` | No row; stored version report unchanged |
| Null result | as above, `result: null` | 400 `pqm_invalid_result` | No row; report unchanged |
| Scalar result | `result` `"done"`, `""`, `42`, `false` | 400 `pqm_invalid_result` | No row; report unchanged |
| Object result | `result` `{…}` | 201, stored as posted (unchanged) | No error expected |
| Empty object | `result` `{}` (decoded `[]`) | 201, `result_data` `[]` (unchanged) | No error expected |
| List | `result` `[1,2]` | 201, stored (unchanged) | No error expected |
| Error, no result | `status` `error` or `error_message` set, no `result` | 201, status `error`, `{error: message}` (unchanged) | No error expected |
| Error, scalar result | `error_message` set, `result` `"done"` | 201, the error row (unchanged) | No error expected |
| Missing post | `post_id` 9, no `result` | 404 `pqm_invalid_post` (unchanged) | No row |
| No token | any body | 401/403 `rest_forbidden` before the callback (unchanged) | No row |

**Decided (session, under the owner's go for recommended options, 2026-12-21):** the plan is approved as written and kept whole (one goal). Question 1: no release-note line (no shipped workflow sends such a body). Question 2: the harness rows are the proof, and one call with the token and no `result` joins the next Local walk.

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-rest-api.php` -- route L55–60 (`permission_callback` `check_webhook_token` L58, body L389–399: `hash_equals` on `X-PQM-Token`, unchanged). `save_review_args()` L546–588: `result` L571–573 has no type (stays). `save_review_callback()` L590–631: post 404 L594–597, `get_param('result')` L604, the error path replaces `$result` L606–610, **the new check goes between L610 and L612**, version record L615–618, `save_review()` L620 (the fault), `pqm_db_error` L622–624.
- `postquality/includes/class-pqm-db.php` -- `save_review()` L25 `array $result` raises the `TypeError` (unchanged). Its other caller, the trigger's placeholder (`class-pqm-rest-api.php` L827–833), passes a literal array.
- `postquality/includes/pqm-functions.php` -- `postquality_record_workflow_version()` L451–462 writes `postquality_workflow_version_seen` (L461): the side effect a refused call must not have.
- `postquality/templates/n8n-workflow.json`, `n8n-workflow-free.json` -- "POST Result to WordPress" sends `result: JSON.parse($json.result || '{}')` (unchanged since `14d68ae`) with `onError: continueRegularOutput`. Every node feeding `Result Ready` sets `result` to `JSON.stringify(<object>)` or `'{}'`, and every failure item sets `error_message`. `template-failure-harness.php` L128–129, L171–172 and L216 assert `result === []` on the ping and failure bodies. No template body is refused. No template change.
- `tests/harness/rest-reviews-harness.php` -- `save_body()` L200–204 (fresh `$wpdb`, returns `[response, inserted row]`). Blocks: failed run L207–220, completed run L251–257, version report L259–325 (`$ping_report` L261). The stub `get_param()` (`lib/wp-stubs.php` L62, `?? null`) treats `null` like core's `isset`.
- `tests/harness/post-rights-harness.php` -- L395–444: token checks on `/save-review`, unchanged, must stay green.
- `memory/llm-options-architecture.md` -- L23, the failure contract.

## Tasks & Acceptance

**Execution:**
- [x] `postquality/includes/class-pqm-rest-api.php` -- after the error-path block (L610), add `if ( ! is_array( $result ) )` returning `WP_Error( 'pqm_invalid_result', 'The result must be a JSON object unless the call reports an error.', [ 'status' => 400 ] )`, with a one-line comment naming bug 155 -- the one place every save goes through, before any write
- [x] `tests/harness/rest-reviews-harness.php` -- after L257, a block "Save without a result (bug 155)": each matrix row from No result to Missing post, with `postquality_workflow_version_seen` preset to a fixed report. A refused row checks `WP_Error`, code `pqm_invalid_result`, status 400, no insert and the report unchanged. Wrap the call in `try { … } catch (TypeError $e)` so the defect prints FAIL lines instead of killing the run. Reset `site_options()` after the block -- AC3: the refused rows fail before the fix, and the accepted rows guard the error path and `{}`
- [x] `memory/llm-options-architecture.md` -- L23: one sentence: a call reporting no error whose `result` is not an object or array answers 400 `pqm_invalid_result` before anything is written (bug 155, 2026-12-21) -- what is true now

**Acceptance Criteria:**
- Given the fix, when every shipped template's body reaches `/save-review` (success, failure, `{}` fallback), then each answers 201 as before (the template harness rows above stay green).
- Given no `X-PQM-Token`, when any body is sent, then the route refuses it before the callback, as today (`post-rights-harness.php` green).

## Design Notes

**Cause confirmed, reproduced on PHP 8.3.32** (the real callback through this harness's stubs, scratch script, nothing committed): no `result`, `null`, `"done"`, `""`, `42` and `false` all throw `TypeError: PostQuality_DB::save_review(): Argument #5 ($result) must be of type array, <type> given, called in …class-pqm-rest-api.php on line 620`, thrown at `class-pqm-db.php:25`, and each wrote the version report first. `{}`, `[1,2]` and the error rows gave 201; a missing post gave 404. PHP never coerces a scalar or null to `array`, even without `strict_types`, so 8.1–8.4 fail the same way. AC4 does not apply.

**Why `is_array`, not "object only":** `{}` and `[]` both decode to `[]`, so an object-only rule would refuse the `{}` fallback rows. The type check is the exact set that fatals today.

**Security.** Who can call is unchanged: the check runs inside the callback, and core runs it only after `check_webhook_token()` passes, so a caller without the token can never see `pqm_invalid_result`. What the 500 exposes today goes only to the token holder (the site's n8n and its execution log). Unverified, from memory of WordPress core, not run: WordPress's fatal-error handler (WP ≥ 5.2) answers a JSON 500 `internal_server_error` with the generic "critical error" text. With `WP_DEBUG_DISPLAY` on, the PHP message with absolute server paths precedes it. Recovery mode may also email the site admin "Your Site is Experiencing a Technical Issue" (rate-limited). The fix removes all three.

**Wording:** the error message is for n8n's execution log, not admin UI. It is untranslated, like `pqm_invalid_post` and `pqm_db_error`.

Skipped: a post-rights row "no token, no result → `rest_forbidden`". The harness's `dispatch()` runs the permission first by construction, so the row would prove the stub, not WordPress.

**Flags:** no new dependency, no schema change, no new stored option, no n8n template change, nothing on the owner's sites.

**Refinement:** the ticket is `refined: false` and its References name the pre-rename folder `post-quality-manager/`; the files are under `postquality/` (story 154).

## Open Questions

1. **Release note.** (a, recommended) None: no shipped template sends such a body, so no site meets the change. Bug 179 set the precedent. (b) One line: "A save-review call with no result now answers 400 instead of an error page. Nothing to do."
2. **Proof on a real WordPress.** (a, recommended) The harness rows, plus one token call with no `result` in the next combined Local walk. That call expects 400 `pqm_invalid_result`, no row and the version report unchanged; it also settles the ticket's question about the 500 body by contrast. (b) A Local walk before merging. (c) Harness only.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): bmad-build rendered by hand from the workspace root; investigation and plan on Opus, the implementer on Sonnet (owner rule 2026-12-07); built in a git worktree. The plan checkpoint was decided by the session under the owner's go for recommended options (2026-12-21).
- Verification (session): `php -l` clean; 27 harnesses green (`rest-reviews-harness.php` 115 checks after the rebase onto bug 178); `npm run test:unit` 15 suites, 335 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- Fail before, pass after (implementer): with only the check undone, the six refused rows fail with PHP's TypeError at the `save_review()` call; the five accepted rows and the missing-post row pass on both.
- Review: the session read the five-line change itself: it sits after the error-path block and before the workflow version is recorded, so a refused call writes nothing; the permission callback and the route's args are untouched; no lens was dispatched.
- The message is not translated, like the neighbouring `pqm_invalid_post` and `pqm_db_error` (its reader is n8n's execution log).
- Not shown: the call on a real WordPress (one call with the token and no `result` joins the next Local walk). A refused callback still leaves the post's `processing` placeholder, as before (bug 142).

- Deviation (workspace rule, 2026-10-16): bmad-build was rendered by hand and followed from the workspace root. A subagent (Opus) did the investigation and this draft in the worktree `.worktrees/155` (branch `fix/155-save-review-400`, base `ba2478627080c34d9b891c20625d0002f561934e`). Route full: about 60 lines in 3 files, but it changes a REST route's answers (house rule). Status stays `draft` until the open questions are answered.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | session | No finding: one type check before any write | false | Read in full by the session; six refused and six accepted rows in the harness | reject |

## Verification

**Commands:**
- `php -l postquality/includes/class-pqm-rest-api.php` -- expected: no syntax errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green. With only the `class-pqm-rest-api.php` change undone, the refused rows of the new block FAIL and the accepted rows pass
- `npm run test:unit` -- expected: green (no JS touched)

**Manual checks (if no CLI):**
- Next combined Local walk: `POST /wp-json/post-quality/v1/save-review` with the token, an existing post, `command` `review` and no `result`. Expected: 400 `pqm_invalid_result`, no new row, and `postquality_workflow_version_seen` unchanged.
