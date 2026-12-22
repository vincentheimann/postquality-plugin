---
title: 'Skipping the first review is announced to screen readers'
type: 'feature'
ticket: 180
created: '2026-12-22'
status: 'built'
baseline_revision: 'a6db9022aefedd86a6fb5712d851e4bfd8cb1797'
route: 'oneshot'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context:
  - '{project-root}/_bmad-output/backlog/story-skipping-the-first-review-is-announced-to-screen-readers.md'
  - '{project-root}/docs/brand.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On Skip in the setup guide's first-review step the step changes on screen, but nothing is announced at the moment of the click: the status line that holds the skipped text is not on the page yet.

**Approach:** After a saved skip, call WordPress's own `speak()` (`@wordpress/a11y`) once, politely, with the reopened step's own translatable line. Nothing is announced when the save fails, when a skipped step is reopened, or when the first review runs later. Nothing else changes.

</frozen-after-approval>

## Implementation Notes

- Oneshot: estimate about 30 lines in 1 source file plus about 95 lines of tests in 2 test files (3 files, no REST, schema or template change); the work is 1 import, 1 string helper, 1 call.
- Built from the workspace root with the workflow rendered by hand; a Sonnet agent implemented, the session reviewed (owner rule 2026-12-07).
- `src/setup/index.js`: `import { speak } from '@wordpress/a11y'`; the skipped line moved to one helper `skippedLine()` (one translatable string, used by the reopened step's status line and by the announcement); the Skip handler calls `speak( skippedLine(), 'polite' )` only when `save()` resolved with the fresh state, then `next()`. A failed save resolves `false`, so nothing is announced.
- `@wordpress/a11y` is a core-served external (eslint `WP_EXTERNALS` covers `@wordpress/*`); no `package.json` or lockfile change. The built `index.asset.php` now lists `wp-a11y`, so WordPress loads it before the island.
- Tests: `tests/js/setup-provision.test.js` (new `describe 'Story 180'`, 4 tests); `tests/js/setup-config.test.js` only gains the virtual mock, since it loads the island. `setup-connect` and `setup-first-review` import `steps` and `first-review` only, so they do not load the new import.
- Release notes: no line in `docs/release-notes/unreleased.md` (an existing site meets no change without acting; the announcement only adds speech). Memory: no `memory/*.md` fact.
- Review round, 1: the Story 180 tests reuse `SKIPPED_LINE`, `skippedState` and the published-post reply (`PUBLISHED_POSTS`), hoisted to file scope from Story 172's describe; 172's tests are unchanged in behaviour.
- Review round, 2: criterion 2 is tested with a real later state change: after the skip, skipping the Blog Profile step posts `{ step: 'profile', done: true }` through `save()` → `setState`, and the skipped step is shown again; `speak` stays at one call.
- Review round, 3: the run-later test lets the review land (fake timers, a scored GET /reviews reply, `POLL_INTERVAL`), asserts `POST /setup { complete: true }` was sent, and that `speak` was not called.
- Mutation check (reverted, `git diff src/` identical afterwards): `speak` moved outside `if ( ok )` → the failed-save test fails; `speak` added to the skipped branch of `StepStatus` → the once-only test, the reopen test and the run-later test fail.
- Open: the owner's listen with NVDA or Narrator in the open dialog (hitl); if the dialog keeps the announcement from being heard, the ticket's fallback is a live region of its own.

## Plan Change Log

## Review Triage Log

- medium, recorded: the oneshot route was taken although the change with its tests is over the 100-line limit (about 118 lines at first), so there was no plan checkpoint. Not redone: the design was fixed in the ticket the owner merged on 2026-12-22 (#140), and production code is 1 file, about 25 lines. The session should have routed it full.
- low, patch: the Story 180 tests copied Story 172's helpers. `SKIPPED_LINE`, `skippedState()` and the published-post reply are now shared at file scope.
- medium, patch: criterion 2 was not tested (the steps after the Skip only navigated). The test now saves another step after the Skip, reopens the skipped step and still expects one announcement.
- medium, patch: the run-later test never let the review land. It now settles the review, asserts the `complete` save ran, and expects no announcement.
- Mutation check after the patches: the announcement moved outside the saved branch fails test 3; an announcement added to the reopened step's status fails three tests. Both reverted.

## Verification

**Commands:**
- `npm run lint:js` -- expected: no errors
- `npm run test:unit` -- expected: all green, the Story 180 tests included
- `npm run build` -- expected: compiles; `index.asset.php` lists `wp-a11y`
