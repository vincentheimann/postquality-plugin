---
id: 187
type: story
title: "A workflow fix reaches existing sites without a forced re-import"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: false
risk: medium
estimate: ""
---

# A workflow fix reaches existing sites without a forced re-import

## Description

A fix to the n8n workflow template that does not bump the template version reaches no existing site through the product: a site whose workflow reports the current version is told "Your workflow answers" and is offered no update. After this story, a site with a current-version workflow can learn that a newer revision of the template exists. When the setup is wizard-made, the user takes the revision in one step; a by-hand site is told, and is not blocked, because the revision is optional. A template change that needs a re-import keeps bumping the version as it does today.

## Acceptance Criteria

(Written before the option is chosen, so they state the outcome, not the mechanism. Refinement completes them once the option is chosen.)

1. **A newer template revision is announced**
   **Given** a site whose workflow reports the plugin's current version, built from an older revision of the template than the one the plugin now ships
   **When** the user opens the n8n Workflow page
   **Then** the page says a newer revision of the workflow exists and that it is optional
2. **A wizard-made setup takes it in one step**
   **Given** the site in criterion 1, set up by the wizard
   **When** the user takes the update
   **Then** the workflow in n8n is the shipped revision, the page no longer announces a newer one, and no command is blocked meanwhile
3. **A by-hand site is told and not blocked**
   **Given** the site in criterion 1, set up by hand
   **When** the user opens the n8n Workflow page and leaves the update alone
   **Then** the page names the way to take the revision, and every command keeps working
4. **A current revision announces nothing**
   **Given** a site whose workflow is the shipped revision
   **When** the user opens the n8n Workflow page
   **Then** the page says as today that the workflow answers and offers no update
5. **The version rules stay**
   **Given** a workflow older than the plugin's version, or the Free workflow on a Pro site, or a mis-wired one
   **When** the user opens the n8n Workflow page
   **Then** the page behaves as today: the update is required, with the same notice and button

## Boundaries

- Must not change: the update notice for an older version, the Free-workflow notice on a Pro site (bug 177) and the mis-wired notice.
- Must not change: what a test ping, a command report and the version handshake say about the version number.
- Must not change: a by-hand site is never forced to re-import for a fix the version does not require.
- Must not change: the template's behavior for any command.

## References

- parent: none
- bug 178 (a command the workflow has no step for reports back; commit 9dd5dcd; its plan `_bmad-output/backlog/bug-a-paid-command-sent-to-the-free-workflow-leaves-its-row-running-plan.md`)
- bug 165 (the score report shows a dash, a failure without details says to run again; commit d7821ab; its plan `_bmad-output/backlog/bug-the-score-report-prints-n-a-10-and-a-failure-points-at-n8n-s-log-plan.md`)
- bug 177 (the hold on a Pro site that runs the Free workflow; its notice already covers that one case)
- the bump rule: `memory/llm-options-architecture.md`, the "Version handshake" paragraph
- release 4.2.0's release notes: no line for bugs 178 and 165 (decision in Notes)

## Notes

- Fact (2026-12-22, main at bd62c2a): the version is one integer, `POSTQUALITY_WORKFLOW_VERSION` = 11 (`postquality/postquality.php` L95). The n8n Workflow page decides its problem in `workflow_page_state()` (`postquality/admin/class-pqm-admin.php` L1584-1660): `failed`, `miswired`, `outdated` (`$report['version'] < POSTQUALITY_WORKFLOW_VERSION`, L1616) or, on Pro, `free` (L1620-1623). Without a problem the state is `set-up` (L1646). A mis-wired workflow takes the update as a secondary only when also older (L1635).
- Fact (2026-12-22): the buttons are `fix_button()` (L1813-1820): "Update workflow" (`pqm-update-workflow`, L1816) when the setup is managed, else "Re-import the workflow" (L1819). At `set-up` the page reads "Your workflow answers." (L1730) and the primary action is Test, Open Post Reviews or Run your first review (L1827-1838); no update is offered.
- Fact (2026-12-22): at equal version a wizard-made setup does not see the download either. The "Set up by hand" disclosure, which holds the download, shows at `set-up` or `needs-attention` only when there is no setup map (a by-hand setup) or when a re-import is due (L1863, L1913-1916).
- Fact (2026-12-22): nothing compares template content. The ping's reply and every `/save-review` callback carry the version integer only; `ping_webhook()` compares it with `>=` (L2467) and the REST side with `<` (`postquality/includes/class-pqm-rest-api.php` L1965). No hash or revision number exists in the template or the options.
- Fact (2026-12-22): release 4.2.0 holds two fixes in this case. Bug 178 (9dd5dcd): "Question 2: no template version bump; existing Free workflows get the fix at their next download, setup or Update workflow." (its plan, Decided block, L44) and "Skipped: a release-notes line — no site meets it without a new serve." (L121). Bug 165 (d7821ab): "Question 1: no template version bump; sites get the fix at their next download, setup or Update workflow, and ticket criterion 3 waits for the next change that bumps" (its plan, Decided block, L42) and "Ticket criterion 3 (sites on the old template are told) waits for the next change that bumps the template version." (L76). Both plans deferred "sites on the old template are told" to the next bump. This story is where that is decided otherwise.
- Fact (2026-12-22): a bump has two costs, which is why small fixes avoid it: every site reads "update available", and a by-hand site must re-import (`memory/llm-options-architecture.md`, the "Version handshake" paragraph: the version "must be bumped whenever `templates/n8n-workflow.json` changes in a way that needs a re-import").
- Decision (session, 2026-12-22, under the owner's default-recommended rule, keeping both plans' recorded decision): release 4.2.0's notes carry no line for the two fixes.
- Decision (2026-12-22): this ticket takes id 187, because 185 and 186 belong to tickets on an open PR that is not on main yet; `tickets.py status` here shows 184 as the highest.
- Options to weigh at refinement, none chosen:
  - (a) A template revision number or content hash stamped beside `workflow_version`, reported the same way and compared the same way, shown as an optional update.
  - (b) "Update workflow" always available for a wizard-made setup, whatever the reported version.
  - (c) Keep as is, and bump the version for every template fix.
- Open question (owner): which option? Does (c) suffice, given its two costs, or is a fix worth an optional path?
- Open question (owner): is an optional update shown as a notice (where?) or only on the n8n Workflow page?
- Open question: how a by-hand site takes the revision (the download only, as today). Depends on the option.
- Assumption: risk medium. It touches the version handshake, which every site's workflow status depends on, and the template or its reports may change under option (a). Confirm or correct.
- Assumption: no UX document records an optional-update state; refinement decides whether `bmad-ux` runs first, since the ticket is user-facing.
- Assumption: the ticket is not hitl. The owner's choice of option is a decision at refinement, not work during the build.
