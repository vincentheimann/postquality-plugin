---
id: 174
type: bug
title: "A link inside the Settings form loses the unsaved settings"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: false
risk: low
severity: P2
estimate: ""
---

# A link inside the Settings form loses the unsaved settings

## Description

An owner fills in the Settings page. In the Key Takeaways Agent section they click "Create a pattern". The browser leaves the page for the pattern editor, in the same tab and without a word. Everything they typed and had not saved yet is gone when they come back. The same happens with the form's other links, with the WordPress admin menu, with the browser's back button and when the tab is closed. After the fix, leaving the Settings page with unsaved changes asks first, with the browser's own prompt, as the WordPress post editor does.

## Reproduction

1. On a Pro site with no pattern that qualifies for the picker, open PostQuality → Settings.
2. Change several settings on any tab (for example the Blog Profile text) and do not save.
3. In the Key Takeaways Agent section, at "Pattern to use", click "Create a pattern".
4. The pattern editor opens in the same tab. Reopen Settings from the admin menu (the back button can restore typed values in some browsers and hide the loss).

Actual: the page shows the stored settings; every change from step 2 is lost, and nothing warned before leaving.

Expected: the browser asks before leaving; staying keeps every typed change in the form.

The same loss happens at step 3 with any other link of the form, a WordPress admin menu item, or closing the tab; with the back button or a reload it depends on the browser. Those need no Pro site.

## Cause Hypothesis

The Settings page has no guard for unsaved changes: no `beforeunload` handler and no record that a field changed. "Create a pattern" is a plain same-tab link inside the one Settings form, as are "Edit pattern", "Manage patterns", the links to the n8n Workflow page and the plan links. Confirmed by reading the code, not run in a browser.

## Acceptance Criteria

1. **Leaving with unsaved changes asks first**
   **Given** the Settings page after the owner changed any setting on any tab, the Roles tab included (for example typed in a field, picked a preset, ticked a box, used Reset to Defaults), and did not save
   **When** they leave the page by any way: a link in the form, the admin menu, the back button, a reload, closing the tab
   **Then** the browser asks whether to leave, and choosing to stay keeps the page with every change still in the form
2. **Once changed, it asks until saved**
   **Given** the owner changed a setting and then put the old value back by hand, or used Reset to Defaults on a form that already held the defaults
   **When** they leave the page
   **Then** the browser still asks; the page does not compare the form with the stored settings
3. **No prompt without a change**
   **Given** the Settings page as it loaded, or as it reloaded after a save, with no change since
   **When** the owner leaves the page
   **Then** nothing asks
4. **Saving does not ask, and a save that does not go through keeps the protection**
   **Given** the Settings page with unsaved changes
   **When** the form is submitted, by the Save button or the Enter key
   **Then** nothing asks and the save goes through as today
   **And** when the browser stops the submit because a field is not valid, the page stays, and leaving it still asks
5. **Moving inside the page, and the plugin's other pages, never ask**
   **Given** the Settings page with unsaved changes, or any other PostQuality page
   **When** the owner switches between the Settings tabs or follows a link to a section of the same page, or leaves one of the other pages
   **Then** nothing asks and nothing is lost (a guard: this holds today and must still hold)
6. **Tests cover the condition found and fixed**
   **Given** the fix
   **When** the tests run
   **Then** a test fails on the defect and passes on the fix: a change of each kind of control of criterion 1 makes the page ask on leaving, and the page does not ask before any change, on a submit, or on the other pages
7. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current build
   **Then** proof that the browser already asks supersedes criteria 1 to 6

## References

- parent — none
- copy rules — `docs/brand.md` (the prompt's text is the browser's own; the plugin writes none)
- memory — `memory/insert-into-post.md` (story 24: the picker's Edit, Manage and Create links, Pro only)
- lessons — `memory/lessons.md`, 2026-07-23 ("Save is the commit point": no `confirm()` on an in-form change that is not saved yet)

## Notes

- Fact (`main`, 2026-12-21, read by an agent): the pattern row is rendered in `postquality/admin/class-pqm-admin.php` (L1216–L1244) for the Takeaways and Sources agents, with links on Pro sites only. "Create a pattern" (L1244) shows when no pattern qualifies; "Edit pattern" and "Manage patterns" (L1240–L1242) show when one does. None has a `target`. The form's other same-tab links: the n8n Workflow page (L920, L937, L945) and the plan links (L891, L903, L909), which lead to the pricing and Account pages. The Settings page is one form posted to `options.php` with one Save button. Tab switching is client-side (`initSettingsTabs()` in `postquality/admin/js/pqm-admin.js`) and loses nothing. That file has no unsaved-changes guard, and it is loaded on every PostQuality page, not only Settings. Reset to Defaults sets most fields from script without any event and fires a change event on the pattern and model selects only. When a field is not valid, the script opens its tab and the form is not posted. After a save, WordPress reloads the page from the stored settings, so a failed save leaves no unsaved state to protect.
- Fact (same read): `tests/harness/render-matrix-harness.php` checks the pattern row's markup; `tests/js/settings-tabs.test.js` covers tab switching. No test covers leaving the page.
- Decision (owner, 2026-12-21): the fix is a warning before leaving with unsaved changes, by the browser's own prompt, on every way out. The form's links keep opening in the same tab. A new tab was declined: it does nothing for the admin menu, back or closing the tab, and a pattern created in another tab is not in the picker until the page reloads.
- Decision (owner, 2026-12-21): the bug covers every way of leaving the Settings page, not the pattern row only.
- Decision (owner, 2026-12-21): this does not break the 2026-07-23 lesson. The lesson bars gating a change inside the form behind a `confirm()`; it does not bar warning before the whole form is discarded. The browser's prompt on leaving is what WordPress uses in the post editor, and a page cannot replace it with a component.
- Decision (owner, 2026-12-21): severity P2 (work is lost; saving first is the workaround), risk low (a wrong guard shows at once and reverts cleanly), and no walk by the owner: the tests and the agent's check on Local cover it; the owner merges.
- Decision (owner, 2026-12-21, proposed by the agent): once any setting is changed the page asks until it is saved or reloaded, even if the old value is put back, and a click on Reset to Defaults always counts as a change (criterion 2). Comparing the form with the stored settings is more code and can misfire.
- For the plan: a test can check that the page would ask, not the browser's prompt itself, and the prompt's wording cannot be set by a page.
- Filed 2026-12-21 at the owner's report during the dbi services blog setup: "if the user clicks on the Create a pattern button, he is redirected and he lost all the settings previously set." Refined 2026-12-21: cause confirmed in the code, validated by an agent outside the conversation, approved by the owner.
