---
title: "The setup guide's n8n errors name the Set up by hand section"
type: 'bugfix'
ticket: 124
created: '2026-12-21'
status: 'built'
baseline_revision: 'ba24786'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/_bmad-output/backlog/bug-n8n-errors-name-a-section-the-page-no-longer-has.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Every n8n check failure that offers the manual path ends with "Or set up the workflow by hand with the Workflow File section." (`class-pqm-n8n.php` L561). That section was renamed **Set up by hand** in story 67; nothing on the page or in the guide is called Workflow File.

**Approach:** Change that one sentence, built in one place (`manual()`), to name Set up by hand. Update the harness constant and checks that pin it, and the comments and test labels that still use the old name.

## Boundaries & Constraints

**Always:** `message` stays the cause sentence + " " + the manual sentence; `reason` (the bare cause, stored by `record_failure()`) does not change; the `key` cause gets no manual sentence, as today.

**Never:** change which causes offer the manual path, the stored options, the REST payloads, the page's states or disclosures, the n8n template; rename identifiers (`render_workflow_file()`, `onShowWorkflowFile`) or files (`tests/js/workflow-file-copy.test.js`); edit ADR 0015, `CHANGELOG.md` or dated memory lines.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Each manual-path cause | probe fails: unreachable, missing_endpoint, api_disabled, proxy, unexpected (HTTP status), unexpected (a create accepted), scoped | `message` = cause + " " + new sentence; `reason` = cause alone | No error expected |
| Key refused | 401 | key sentence only (unchanged) | No error expected |
| Stored key refused for scopes | Check again, cause scoped | stored probe message ends with the new sentence; later n8n calls answer it | 400 `pqm_n8n_not_connected` (unchanged) |
| After a reload | `failed` recorded | page and guide show the bare cause in "On %1$s, the n8n connection check did not pass: %2$s" (unchanged) | No error expected |

**Decided (session, under the owner's go for recommended options, 2026-12-21):** the plan is approved as written and kept whole (one goal). Question 1: the wording is "Or set up the workflow by hand: the steps are under Set up by hand on this page." (the owner reads it in the PR and may change it). Question 2: the string, the comments, the test labels and `docs/user-paths.md`. Question 3: no release-note line. Question 4: the case where the Set up by hand section is hidden is left to bug 147, named in the PR.

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-n8n.php` -- `manual()` L560–564 builds the sentence (L561). Callers: `failure()` L524–557 (unreachable L526, missing_endpoint L536, api_disabled L546, proxy L549, unexpected L552) and `probe()` L441 (create accepted) and L459 (scoped). `record_refusal()` L245 stores the full message of a stored key's scoped refusal; `not_connected()` L337–345 returns it for every later n8n call (provision, update, rotate, adoption, start over). Comments with the old name: L156, L219, L1167.
- Where the full message shows: `src/n8n-connection/index.js` L363–372 (failure Notice) and L1053–1064 (stored refusal Notice). The island is mounted in the guide's Connect your n8n step (`src/setup/steps.js` L165), in Set up by hand's "Connect by key instead" (L512–519), and in the page's n8n connection section (`postquality/admin/class-pqm-admin.php` L1919–1925).
- What the user sees: page disclosures "Set up by hand" (`#pqm-by-hand`, L1913–1918, open in the manual state; rendered per L1863), "n8n connection" L1921, "Webhook" L1928; the "Set up by hand instead" link L1867–1868 (states not-set-up and connected). Guide: step titles `steps.js` L534–556, the "Set up by hand instead" button L174, Set up by hand's line L497 ("The steps are under <a>Set up by hand</a> on this page: …").
- Comment only: `class-pqm-rest-api.php` L1779, `pqm-functions.php` L656, `src/setup/steps.js` L145.
- Tests that pin the old text: `tests/harness/lib/n8n-world.php` L317 `MANUAL_SENTENCE`, used by `n8n-client-harness.php` L163 (the failures table L134–155), L304 and L417; L96 has it as a literal. L437–441 (create accepted) check only `reason`. Labels: `n8n-client-harness.php` L307, `free-build-harness.php` L616. Fixture: `setup-harness.php` L320 (not compared). `tests/js/workflow-file-copy.test.js` L2, L39, L103 (text only). No Jest test holds the sentence: the island shows the server's text as it is.
- `docs/user-paths.md` L37 -- A4 names the old section. L39 is dated evidence and stays.

## Tasks & Acceptance

**Execution:**
- [x] `postquality/includes/class-pqm-n8n.php` -- L561 gets the approved wording (Design Notes); L156, L219, L1167 say "Set up by hand section" -- the one place every cause goes through
- [x] `postquality/includes/class-pqm-rest-api.php`, `postquality/includes/pqm-functions.php`, `src/setup/steps.js` -- the comment lines above only
- [x] `tests/harness/lib/n8n-world.php` -- `MANUAL_SENTENCE` = the new wording -- every check that uses it fails before the fix (AC2)
- [x] `tests/harness/n8n-client-harness.php` -- L96: the literal becomes `'… 2.42.3 or later. ' . MANUAL_SENTENCE`; L439 and L441 add `$p['message'] === $p['reason'] . ' ' . MANUAL_SENTENCE`, so all seven causes are covered; L307 label "Set up by hand"
- [x] `tests/harness/setup-harness.php` L320 fixture, `tests/harness/free-build-harness.php` L616 label, `tests/js/workflow-file-copy.test.js` L2, L39, L103 -- the new name
- [x] `docs/user-paths.md` L37 -- "follow Set up by hand"

**Acceptance Criteria:**
- Given the fix, when `grep -rn "Workflow File" postquality/includes postquality/admin src tests` runs, then nothing matches (ticket AC1).
- Given the new `MANUAL_SENTENCE` on the old `class-pqm-n8n.php`, when `n8n-client-harness.php` runs, then the checks for each of the seven causes fail; after the fix they pass (ticket AC2).

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): bmad-build rendered by hand from the workspace root; investigation and plan on Opus, the implementer on Sonnet (owner rule 2026-12-07); built in a git worktree. The plan checkpoint was decided by the session under the owner's go for recommended options (2026-12-21).
- Verification (session): 27 harnesses green (`n8n-client-harness.php` 224 checks); `npm run test:unit` 15 suites, 335 tests; `npm run lint:js` clean; `npm run build` compiles; `grep -rn "Workflow File" postquality/includes postquality/admin src tests` finds nothing; every touched file LF.
- Fail before, pass after (implementer): with only the sentence undone, 23 checks of `n8n-client-harness.php` fail, the two new message checks for the accepted-create case among them.
- Review: the session read the whole diff itself (one sentence, comments, test labels, one docs line; 18 lines each way); no lens was dispatched for a copy change.
- Left to bug 147: the sentence can show while the Set up by hand section is not rendered (a site the plugin set up, or the connected state, where the page shows only the "Set up by hand instead" link); `readme.txt` L30 names a "Set up the workflow" button that reads "Set up n8n"; the 409 hint that says to paste the n8n Webhook URL while that field is not on screen.
- Open: the owner reads the new sentence in the PR; one look on Local in the next walk.

- Deviation (workspace rule, 2026-10-16): bmad-build was rendered by hand and steps 1–2 followed by a subagent (Opus) in the worktree; status stays `draft` until the open questions are answered.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | session | No finding: the diff is the sentence, comments, labels and one docs line | false | Read in full by the session | reject |

## Design Notes

**Wording (proposal; the owner approves):**

| Where | Now | Proposed |
|---|---|---|
| `class-pqm-n8n.php` L561, after every manual-path cause | Or set up the workflow by hand with the Workflow File section. | Or set up the workflow by hand: the steps are under Set up by hand on this page. |

It repeats the guide's own line (`steps.js` L497). "This page" holds: every route that returns the sentence is called from the n8n Workflow page or its dialog. This is the only user-facing string in scope: every other section, step or button that the page and guide copy names exists in the state where it shows (checked: `class-pqm-n8n.php` L342, L1833, L1854, L1867; `class-pqm-admin.php` L1774, L2130; `class-pqm-rest-api.php` L1972, L2127; `src/setup/first-review.js` L169).

**Found, from code (not seen in a browser):** on a site with no key, a failed connect changes `probe`, so the guide re-reads GET /setup (`src/setup/index.js` L73–80, L377–382). `manual` is then true (`class-pqm-rest-api.php` L1509), and the guide moves to its Set up by hand step (L144–151). The full message shows only for that re-read, and the step then shows the bare cause. The sentence stays on screen after a retry under "Connect by key instead", in the page's n8n connection section, after Change on a connected site, and after a stored scoped refusal.

**Not fixed (same with either wording):** where the page hides Set up by hand (a setup the plugin made with no re-import fix, L1863; state connected shows only the "Set up by hand instead" link), the sentence still offers it. Making it depend on the page state would make the probe read that state.

**Left to bug 147:** the ping's Free-variant and older-version sentences (`class-pqm-admin.php` L2476, L2497); "active" in `class-pqm-rest-api.php` L1972–1980; "Set up n8n" against "Set up the workflow", including `postquality/readme.txt` L30, which says the page's button is "Set up the workflow" when it is "Set up n8n" (L1825); step 4's "Save the workflow" (L2187); and, beyond 147's list, the 409 hint `class-pqm-n8n.php` L1133 ("paste … as the n8n Webhook URL", a field not on screen when the hint shows).

**Flags:** no new dependency, schema change, stored option, n8n template change or owner-site step. The msgid changes: the repository has no translation files; translate.wordpress.org is unverified.

Skipped: a standing harness scan for "Workflow File" — add it when a second stale section name turns up.

## Open Questions

1. **Wording.** (a, recommended) "Or set up the workflow by hand: the steps are under Set up by hand on this page." (b) "Or choose Set up by hand instead.": shorter, and the same as the button and link; it reads oddly inside the guide's own Set up by hand step. (c) "Or set up the workflow by hand instead.": names no section, which AC1 asks for.
2. **Scope of the rename.** (a, recommended) The string, the comments, the test labels and user-paths L37 (10 files, about 25 lines, so the full route). (b) The string and its three harness files only (oneshot); the comments keep the old name.
3. **Release note.** (a, recommended) None: copy only, nothing for a site to do (bug 179). (b) One line in `docs/release-notes/unreleased.md`.
4. **The hidden-section edge.** (a, recommended) One line in the bmad-ticket batch (or added to bug 147). (b) Fix it here: this widens the bug into the probe reading page state.

## Verification

**Commands:**
- `php -l` on every touched PHP file -- expected: no syntax errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green; with only `n8n-world.php` changed, `n8n-client-harness.php` fails at L96, L163 (each cause), L304, L417, L439, L441
- `npm run test:unit`, `npm run lint:js`, `npm run build` -- expected: green
- `grep -rn "Workflow File" postquality/includes postquality/admin src tests` -- expected: no match

**Manual checks (if no CLI):**
- In the next Local walk, one load: in the n8n connection section, connect to an address that answers 404 on `/api/v1/`. The Notice ends with the new sentence.
