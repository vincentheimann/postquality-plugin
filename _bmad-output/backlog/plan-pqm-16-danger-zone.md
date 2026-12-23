---
title: 'A Danger Zone on Settings lets an Administrator delete the plugin data without uninstalling'
type: 'feature'
ticket: 'PQM-16'
created: '2026-12-23'
status: 'in-progress'
route: 'full'
route_source: 'pinned'
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** An Administrator who keeps the plugin has no way to start over (drop reviews, reset settings, wipe everything); deletion cleanup runs only through Freemius's `after_uninstall`.

**Approach:** A last Settings tab "Danger Zone" (`manage_options` only, both builds) with three actions over three POST routes under `post-quality/v1/danger-zone/`, each behind a `@wordpress/components` Modal; the full wipe reuses `PostQuality_Activator::uninstall()` then `activate()`.

## Boundaries & Constraints

**Always:** the server checks `manage_options` and the REST nonce in the route's `permission_callback`; the typed site host is checked on the server too; one removal list (`uninstall()` is called, never copied); Freemius's own options and the license stay.

**Never:** a GET that deletes; `window.confirm()`; touching n8n without the unticked-by-default checkbox and a same-instance setup map; changing `uninstall()`'s list; a second per-post delete (PQM-52, PR #212 is separate).

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected | Error |
|---|---|---|---|
| Editor / Author / logged-out | any of the 4 routes | 403, nothing changes | - |
| Administrator without the REST nonce | any route | 403, nothing changes | - |
| Delete reviews, wrong host typed | confirm != host | 400, nothing changes | - |
| Delete reviews, twice | second call | 200, 0 deleted | none |
| Reset settings | Pro / Free | defaults written, token and URL kept, setup guide progress gone, cron rescheduled (Pro) | - |
| Delete all data, box ticked, map of another instance or no map | start_over refuses | error returned, nothing deleted | 409 |
| Delete all data | typed host | uninstall(), activate(), caps reloaded; fs_* untouched | - |

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-activator.php` -- `uninstall()` / `activate()` reused unchanged.
- `postquality/includes/class-pqm-db.php` -- new `count_all()`, `delete_all()` (one `DELETE`), `export_batch()` after `has_result()`.
- `postquality/includes/class-pqm-n8n.php` -- `start_over( true )` reused.
- new `postquality/includes/class-pqm-danger-zone.php` -- routes, permission, actions, export.
- `postquality/admin/class-pqm-admin.php` -- the tab, local additions only.
- new `src/danger-zone/` -- Modal island; mounted by `src/index.js`.

## Tasks & Acceptance

**Execution:**
- [x] PHP class, DB methods, wiring, tab, island, harness, Jest, privacy policy, local-verification, PR description release note.

**Acceptance Criteria:**
- Given the item's twelve points, when the harness and Jest run, then the permission cases, the exact removed/kept sets and the disabled-until-typed confirm are proven.

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Sonnet 5.5. The release-note line goes in the pull request description, not in `unreleased.md` (sprint brief).

## Plan Change Log

## Review Triage Log
