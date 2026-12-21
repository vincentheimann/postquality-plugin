---
title: 'A link inside the Settings form loses the unsaved settings'
type: 'bugfix'
ticket: 174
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
  - '{project-root}/_bmad-output/backlog/bug-a-link-inside-the-settings-form-loses-the-unsaved-settings.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The Settings page never records that a field changed and has no `beforeunload` handler, so any way out (a link in the form such as "Create a pattern", the admin menu, back, reload, closing the tab) drops unsaved changes without a word.

**Approach:** One guard in `pqm-admin.js`, bound to the Settings form only: the first user change (an `input` or `change` event reaching the form, or a click on Reset to Defaults) arms a `beforeunload` listener that asks through the browser's own prompt; the form's `submit` disarms it. No comparison with stored values (criterion 2); links keep opening in the same tab.

## Boundaries & Constraints

**Always:** the browser's own prompt, no plugin text (the page cannot set it); one function covers every way out, keyed on `.pqm-wrap form[action="options.php"]`, so no other page arms it; the listener is added only once the form is changed and removed on submit, so an untouched page behaves as today; vanilla JS, no global, no dependency.

**Never:** no `confirm()` or modal on any in-form change (`memory/lessons.md` 2026-07-23; the owner ruled the leave prompt is not one); no `target="_blank"` or other change to the links or to `class-pqm-admin.php`; no comparison with stored settings; no guard on the n8n Workflow page or the React pages; no change to the tabs, the presets, Reset to Defaults' fill or the invalid-field handler.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Untouched | page as loaded; tab clicks, arrow keys, an agent box opened | `beforeunload` not prevented (Jest) | — |
| Typed | text, url, number, textarea, custom model id (`input`) | prevented (Jest, `test.each`) | — |
| Picked | preset radio, Roles checkbox, select, range (`change`/`input`) | prevented (Jest, `test.each`) | — |
| Reset to Defaults | click on `.pqm-reset-agent`, fields already default | prevented (Jest) | its own `change` events do not bubble, so the click itself arms |
| Put back by hand | type, then restore the old value | still prevented (Jest) | — |
| Save / Enter | `submit` on the form after a change | not prevented (Jest) | — |
| Invalid field | change, then `invalid` on a field, no `submit` | still prevented (Jest) | the browser fires no `submit` when validation fails |
| Other page | n8n Workflow fixture (`form.pqm-webhook-form`), typed | not prevented (Jest) | — |
| Real browser | Local, Pro: change, then Create a pattern / admin menu / reload / back | prompt shows; Stay keeps every value; Save shows none | manual (Verification) |

</frozen-after-approval>

## Code Map

- `postquality/admin/js/pqm-admin.js` -- boot L20-33 (add the call after `initSettingsTabs()`); `initSettingsTabs()` L44-116 uses the same form selector (L48) and its `invalid` listener L92-103 (no submit follows, so the guard stays armed); Reset to Defaults L140-164 dispatches `new Event('change')` on the pattern and model selects (L157, L161): not bubbling, so a form listener never hears them; the REST `submit` handler L526-535 matches `form[data-pqm-post]` only and never touches the Settings form. Header comment L1-13: add the guard.
- `postquality/admin/class-pqm-admin.php` -- read only. The script loads on Settings and n8n Workflow, not on Dashboard or Post Reviews (L225-228). Settings form L870-1113; links out L848 (above the form), L891, L903, L909, L920, L937, L945, L1241-1244; tabs L856 are hashes; locked fieldsets (L1135, L1313, L1396) fire no events.
- `tests/js/settings-tabs.test.js` -- reuse `renderPage()`, `PANEL_BODY`, `boot()`; add one control of each kind to `PANEL_BODY` and a Reset button.

## Tasks & Acceptance

**Execution:**
- [ ] `postquality/admin/js/pqm-admin.js` -- add `initUnsavedGuard()`: find the Settings form (return when absent); `arm()` once adds `window` `beforeunload` → `e.preventDefault(); e.returnValue = '';`; form listeners: `input` and `change` → arm, `click` whose target is inside `.pqm-reset-agent` → arm, `submit` → remove the listener; a comment naming bug 174 and the owner's ruling that this prompt is not a `confirm()` gate; call it from boot; one header line -- the root cause, once for every way out.
- [ ] `tests/js/settings-tabs.test.js` -- extend the fixture; add `describe('Unsaved changes (bug 174)')` with one test per matrix row except the last; record `window.addEventListener` calls and remove every `beforeunload` listener in `afterEach` (the window outlives each `boot()`); update the header comment -- criterion 6: these fail on today's code.

**Acceptance Criteria:**
- Given the built plugin on Local (Pro), when the owner's reproduction runs, then the browser asks before the pattern editor opens and Stay keeps the typed Blog Profile text.
- Given the ticket's criteria 1-6, when the build is done, then each holds.

## Open Questions

None: the ticket's Notes decide the mechanism (browser prompt), the scope (every way out of Settings, no other page) and criterion 2's rule.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: investigation and plan draft on Opus, the step-03 implementer and its patch round on Sonnet, the quick review lens on Opus, the matrix audit and verification run on Sonnet (owner rule 2026-12-07; "Sonnet build, Opus review", 2026-12-14). Built in a git worktree in parallel with other tickets (owner, 2026-12-21).
- Verification after the patch round (session): `node --check` clean; 27 harnesses green; `npm run test:unit` 15 suites, 276 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- Criterion 6: with the `initUnsavedGuard()` call commented out, 12 of the suite's tests failed (implementer's run), so the new tests fail on today's code.
- Matrix audit: every row but "Real browser" has a passing test after the patch round (agent box opened and custom model id added).
- Design Notes correction: the typed and picked tests, not the first test, show that jsdom honours `preventDefault()` on `beforeunload`.
- Open: the real-browser check on Local (the prompt itself; that no browser fires `input` or `change` at load), in the combined walk after the build run.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | The "Untouched" row's "an agent box opened" is not tested | low | The fixture had no `details.pqm-agent-box`; the guard does not hear `toggle`, but the row was unproven | patch |
| 2 | quick | The "Typed" row's custom model id has no case | low | The fixture had no `#pqm_default_model` / `#pqm_custom_model`, so `initModelControls` never ran beside the guard | patch |
| 3 | quick | Implementation Notes empty, task boxes unticked | false | Its fix edits this build's plan (rejected by rule); the session filled the notes as the workspace rule asks | reject |
| 4 | quick | A Design Notes sentence names the wrong test as proof | false | Its fix edits this build's plan (rejected by rule); corrected in the Implementation Notes | reject |

## Design Notes

Rung 4: `beforeunload` is the browser's own mechanism, as in the post editor. Adding the listener only after a change keeps an untouched page as today (such a listener can keep some browsers from caching the page for back). A failed save reloads from the stored settings (ticket Notes), so disarming on submit loses nothing.

Unverified assumptions: no browser fires `input`/`change` here at load without the user (autofill, form restore): the Local check confirms; jsdom honours `preventDefault()` on a cancelable `beforeunload` `Event`: the first test shows it. Chrome prompts only after a real user gesture, so the Local check types with real input events.

Skipped: a guard on the n8n Workflow page's webhook field — add it when a ticket asks (criterion 5 forbids it here). No release-notes line (a fix, nothing to do for existing sites) and no `memory/` line (no new durable fact).

## Verification

**Commands:**
- `node --check postquality/admin/js/pqm-admin.js` -- expected: no output.
- `npm run lint:js` -- expected: no errors in `tests/js/settings-tabs.test.js`.
- `npm run test:unit` -- expected: all suites green, the new rows included; they fail with the guard removed.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green (no PHP changes; `prefix-harness.php` and `free-build-harness.php` read `pqm-admin.js`).
- `npm run build` -- expected: builds (sanity; no `src/` change).
- `php -l` -- not applicable: no PHP file changes.

**Manual checks (if no CLI):**
- Local (`docs/local-verification.md`), Pro, no qualifying pattern: type in Blog Profile Custom, click Create a pattern → prompt; Stay → text kept; admin menu, reload, back → prompt; Save, then leave → none; untouched Settings and n8n Workflow → none. Console clean.
