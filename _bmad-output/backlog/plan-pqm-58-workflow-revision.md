---
title: 'PQM-58: a workflow fix reaches existing sites without a forced re-import'
type: 'feature'
ticket: 'PQM-58'
created: '2026-12-23'
status: 'built'
route: 'full'
route_source: 'pinned'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: []
baseline_revision: 'd26af72c32073a3a5fd6764f2adf75109841918b'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** A template fix that does not raise `POSTQUALITY_WORKFLOW_VERSION` reaches no existing site: a workflow reporting the current version reads "Your workflow answers." and is offered no update (bugs 178 and 165 in 4.2.0 were in this case).

**Approach:** A plain integer revision beside the version (owner, 2026-12-23): the templates stamp `workflow_revision` where they stamp `workflow_version`, the plugin carries `POSTQUALITY_WORKFLOW_REVISION`, the stored report keeps it (absent = 0), and at equal version a lower revision shows one optional line and a secondary button in the status block. The version rules stay exactly as they are.

## Boundaries & Constraints

**Always:** nothing changes in a site's n8n without a click by a person with `postquality_manage_settings` (the existing `POST /n8n/workflow`, REST nonce, `managed_blocked()` gate); an adopted workflow keeps story 76's confirmation before it is replaced; a wizard-made one is told in words that its nodes are replaced; a site with no map or no working key is sent to the download (Set up by hand) or to the key field, as the outdated notice does; a refused PUT leaves the published version live (n8n docs, below); one `.button-primary` per state; the update stays secondary.

**Never:** no version raise (the template stays at 12); no silent update on upgrade, no cron writing a workflow; no new stored secret, no key in a reply or log; no change to the outdated, Free-variant or mis-wired notices, the ping's messages about the version, or `postquality/readme.txt`, `vendor/freemius/`, `docs/release-notes/unreleased.md` (release note goes in the pull request).

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|---|---|---|---|
| Behind, managed | URL saved, report v12 rev 0, map, key passes | "set-up" state, primary unchanged; one line "A newer revision…optional" + nodes-replaced sentence; secondary **Update workflow** | — |
| Behind, adopted | same, map `wizard_created` false | as above, the button carries `data-pqm-confirm="update"` | island asks first (story 76) |
| Behind, by hand | no map | line + "download it again in Set up by hand"; secondary **Re-import the workflow**; Set up by hand disclosure shown | — |
| Behind, map without key | map, key refused | line + the key sentence; secondary **Enter your n8n API key** | — |
| Current | report v12 rev 1 | "Your workflow answers.", no line, no update | — |
| Older version / Free on Pro / mis-wired | report v11, or variant free, or a sentence | needs-attention exactly as today | — |
| Update passes | PUT ok, ping answers rev 1 | report rev 1, page shows no line | — |
| Update in the window | ping answers v12 rev 0, then rev 1 | retried like an older version (bug 99); after 3 tries "still switching", nothing recorded | — |
| Update refused | PUT 4xx/5xx | 502 `pqm_update_failed`, report untouched, line stays | n8n keeps the old published version |
| No key / wrong capability / wrong nonce | `POST /n8n/workflow` | 400 `pqm_n8n_not_connected` / 403 / 403 `rest_cookie_invalid_nonce` [harness: route's permission_callback], zero n8n calls | existing gates |
| `/save-review`, ping | body or reply with/without `workflow_revision` | stored beside the version; absent reads 0 | — |

</frozen-after-approval>

## Code Map

- `postquality/postquality.php` L95 -- `POSTQUALITY_WORKFLOW_VERSION` 12; add `POSTQUALITY_WORKFLOW_REVISION` 1 beside it.
- `postquality/templates/n8n-workflow.json` -- Webhook Trigger `options.responseData`, Parse Input's ping item and command item (`workflow_version: 12,` line), `POST Result to WordPress` body; result nodes spread Parse Input's item, so the stamp reaches the callback as the version does.
- `bin/derive-free-template.php` -- regex anchors on the `workflow_version: N,` line and `workflow_version: $json.workflow_version || 0, `: unchanged; run it after the template edit.
- `postquality/includes/pqm-functions.php` L438–480 -- `postquality_workflow_report()` (add `revision` only when > 0, like `variant`), `postquality_record_workflow_version()` (optional 5th arg `int $revision = 0`, so no existing caller breaks).
- `postquality/admin/class-pqm-admin.php` -- `ping_reply()` L2467–2500 (read `workflow_revision`, add `revision` to the three passing returns; messages unchanged), `ajax_test_connection()` L2612, `workflow_page_state()` L1650 (set-up: `also` = the redo fix when behind), `print_workflow_body()` L1731 (one detail line), `$fix_button`/`also` already render the secondary and open Set up by hand.
- `postquality/includes/class-pqm-rest-api.php` -- `save_review_args()` L594 (optional `workflow_revision` integer, default 0), `save_review_callback()` L650, `answered_older()` L2070 (equal version, lower revision = the window), `finish()` L2119.
- `postquality/includes/class-pqm-cron.php` L109 -- the Pro check's record call.
- Not changed: `class-pqm-n8n.php` (`update_workflow()` already PUTs the build's template), `pqm-admin.js` (the `[data-pqm-post]` handler and `data-pqm-confirm` already serve the button).
- Tests: `tests/harness/rest-reviews-harness.php` (three-way agreement row, save-review rows), `free-build-harness.php` L400 (Free reply), `render-matrix-harness.php` (optional state rows), `n8n-managed-harness.php` (update window on revision, refused PUT keeps the line), `template-guard-harness.php` (Free = fresh derivation, unchanged).

## Tasks & Acceptance

**Execution:**
- [ ] `postquality/postquality.php` -- the constant -- AC 6.
- [ ] both templates -- stamp `workflow_revision: 1` (Pro edit, then `php bin/derive-free-template.php`) -- AC 6.
- [ ] `pqm-functions.php`, `class-pqm-rest-api.php`, `class-pqm-cron.php`, `class-pqm-admin.php` -- record and read the revision; the optional line and secondary -- AC 1–5, 7.
- [ ] harness rows for the matrix; `npm run test:unit` -- AC 8.
- [ ] `memory/llm-options-architecture.md` "Version handshake", `n8n/webhook-contract.md`, `n8n/workflow-diagram.md`, `docs/user-paths.md` B5 -- AC 9 (release note in the pull request: owner's correction of 2026-12-23).

**Acceptance Criteria:** the item's nine, as written in Jira PQM-58.

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5.

What existed before this story (read on origin/main d26af72): the one-click **Update workflow** (`POST /n8n/workflow`, `postquality_manage_settings`, REST nonce, `managed_blocked()` gate, one GET then one PUT of `{name, nodes, connections, settings}`, credentials by id and the map's path kept), story 76's confirmation on an adopted workflow, the outdated notice with Update or Re-import, bug 99's retry of an old answer after the PUT, bug 143's key fix. So every hard limit of the brief already held for a version raise; the gap was only that a fix without a raise was never announced.

n8n's public API, `docs.n8n.io/connect/n8n-api/build-and-run/workflows.md` (read 2026-12-23): PUT "Update a workflow. If the workflow is published, the updated version will be automatically re-published unless `publishIfActive` is set to `false`", requires `workflow:update` and, to republish, `workflow:activate`; "A blocked re-publication still saves the update as a draft" (409). The GET carries `versionId` ("Current version identifier used for optimistic locking") and `updatedAt`.

[VERIFY] A refused PUT (400 credential check, 403 scope, 409) leaves the previously published version answering: memory/n8n-provisioning.md records it for the 400 on 2.46.6; the 403 and 409 cases rest on the docs' "saved as a draft" wording.
[VERIFY] Hand edits are not detected: the plugin does not store n8n's `versionId` after its own write, so a wizard-made workflow edited in n8n is replaced on Update; the page says the nodes are replaced. Detecting it would need the `versionId` stored and compared before the PUT, and proof that an editor save changes it (not built: beyond the item).

Deviations: step 03 implemented by this agent directly, not by a fresh implementation subagent (it held the whole investigation; the brief allows it); the release note is in the pull request, not in `docs/release-notes/unreleased.md` (the sprint brief's correction of 2026-12-23: every pull request that edits that file conflicts with the next merge; the session adds the line at merge). Harness stubs that stood for "the current workflow" now answer `workflow_revision` too (n8n-world, adoption, managed, render-matrix, setup, free-build), since a current reply without it is now the optional state.

Files: `postquality/postquality.php`, both templates, `includes/pqm-functions.php`, `includes/class-pqm-rest-api.php`, `includes/class-pqm-cron.php`, `admin/class-pqm-admin.php`; harnesses above plus `rest-reviews-harness.php` ("Template revision (PQM-58)") and `template-failure-harness.php`; `memory/llm-options-architecture.md`, `n8n/webhook-contract.md`, `n8n/workflow-diagram.md`, `docs/user-paths.md` B5.

## Plan Change Log

## Review Triage Log

Pass 1 (quick lens, Opus 5.5): high 0, medium 1, low 2, false 1, maybe-false 0.
- false — AC 9's `unreleased.md` line missing: the sprint brief's correction of 2026-12-23 forbids editing that file in a pull request; the line is in the pull request's "Release note" section and the session adds it at merge. Rejected.
- low, patch — `n8n/webhook-contract.md` said an older workflow "sends 0"; it sends no key (read as 0). Wording corrected.
- medium, patch — the Test button and the Pro cron check recorded the revision without a row proving it: rows added (`render-matrix-harness.php`, `setup-harness.php`), with and without `workflow_revision` in the reply.
- low, patch — the no-key row checked only "a WP_Error": now 400 `pqm_n8n_not_connected`. The nonce stays WordPress core's (`rest_cookie_check_errors`), unasserted by design of the plan's matrix.

## Design Notes

The optional state reuses `also`, the slot that already renders a secondary fix beside a primary and opens Set up by hand when it is the re-import: one key in the state, no new button code. The retry after the PUT treats an equal version with a lower revision as "the replaced version answering", so AC 2 holds through n8n's publication window.

## Verification

**Commands:**
- `php -l` on every touched PHP file -- no errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- every harness green
- `php bin/derive-free-template.php` then `git diff --exit-code postquality/templates/n8n-workflow-free.json` after commit -- no diff
- `npm run test:unit`, `npm run lint:js` -- green

**Manual checks (owner's look, a real n8n):** no released workflow is v12 without the stamp, so the optional state is made by hand: on a wizard-made site, remove `workflow_revision` from the workflow in n8n (trigger reply and Parse Input) and publish, then Test again. Expected: "Your workflow answers.", the revision line, Update workflow secondary; one click → "Workflow updated. …", the line gone, the n8n workflow carrying `workflow_revision: 1`. On a by-hand site the same edit shows Re-import the workflow secondary and every command keeps working.
