---
id: 174
type: bug
title: "A link inside the Settings form loses the unsaved settings"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: false
risk: low
severity: P2
estimate: ""
---

# A link inside the Settings form loses the unsaved settings

## Description

An owner fills in the Settings page. In the Key Takeaways Agent section they click "Create a pattern". The browser leaves the page for the pattern editor, in the same tab and without a word. Everything they typed and had not saved yet is gone when they come back. The same happens with the other links inside the form.

## Reproduction

1. On a Pro site with no pattern that qualifies for the picker, open PostQuality → Settings.
2. Change several settings on any tab (for example the Blog Profile text) and do not save.
3. In the Key Takeaways Agent section, at "Pattern to use", click "Create a pattern".
4. The pattern editor opens in the same tab. Go back to Settings.

Actual: the page shows the stored settings; every change from step 2 is lost, and nothing warned before leaving.

Expected: following a link in the Settings form does not lose unsaved changes without the owner being told first.

## Cause Hypothesis

The link is a plain anchor to `post-new.php?post_type=wp_block` with no `target`, inside the one Settings form, and the page has no guard for unsaved changes (no `beforeunload` handler, no dirty flag). Confirmed by reading the code, not run in a browser. It is one of a class: "Edit pattern" and "Manage patterns" on the same row, the links to the n8n Workflow page on the General tab, and the plan links ("Get Pro", "Renew Pro", "Open the Account page") all leave the form in the same tab.

## Acceptance Criteria

1. **A link in the form does not lose unsaved changes silently**
   **Given** the Settings page with at least one unsaved change
   **When** the owner follows any link inside the Settings form
   **Then** the unsaved changes are still there for them to save, or the owner was told before leaving that they would be lost and could stay
2. **No warning without a change**
   **Given** the Settings page with no unsaved change, or just after Save
   **When** the owner follows a link, switches tab or saves
   **Then** nothing warns or blocks them
3. **Tests cover the condition found and fixed**
   **Given** the fix
   **When** the tests run
   **Then** a test fails on the defect and passes on the fix, for "Create a pattern" and for one link of each other kind (pattern row, n8n Workflow page, plan)
4. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current build
   **Then** proof that unsaved changes survive supersedes criteria 1 to 3

## References

- parent — none
- copy rules — `docs/brand.md` (any text a fix shows)
- memory — `memory/insert-into-post.md` (story 24: the picker's Edit, Manage and Create links, Pro only)
- lessons — `memory/lessons.md`, 2026-07-23 ("Save is the commit point": no `confirm()` on an in-form change that is not saved yet)

## Notes

- Fact (`main`, 2026-12-21, read by an agent): the pattern row is rendered in `postquality/admin/class-pqm-admin.php` (L1216–L1244) for the Takeaways and Sources agents, with links on Pro sites only. "Create a pattern" (L1243) shows when no pattern qualifies; "Edit pattern" and "Manage patterns" (L1240–L1242) show when one does. None has a `target`. The form's other same-tab links: the n8n Workflow page (L920, L937, L945) and the plan links (L891, L903, L909). Tab switching is client-side and loses nothing. `postquality/admin/js/pqm-admin.js` has no unsaved-changes guard.
- Fact (same read): `tests/harness/render-matrix-harness.php` checks the pattern row's markup, "Manage patterns" by its exact anchor; no test covers the "Create a pattern" branch or any `target`.
- Open question: which way does the fix go: the form's links open in a new tab, the page warns before leaving with unsaved changes (the browser's own leave warning, as the post editor does), or both? The 2026-07-23 lesson rules out a `confirm()` on an in-form change; a warning on leaving the page is another case. The owner decides at refinement.
- Open question: does the fix cover every link in the form, or the pattern row only? Default: every link, since the cause is the same.
- Assumption: severity P2. Work is lost, with a workaround (save before following a link). Risk low: a wrong fix shows at once and reverts cleanly.
- Assumption: no person is needed beyond the merge; `hitl: false`.
- Filed 2026-12-21 at the owner's report during the dbi services blog setup: "if the user clicks on the Create a pattern button, he is redirected and he lost all the settings previously set."
