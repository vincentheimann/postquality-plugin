---
id: 178
type: bug
title: "A paid command sent to the Free workflow leaves its row running"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: false
risk: medium
severity: P2
estimate: ""
---

# A paid command sent to the Free workflow leaves its row running

## Description

When a paid command (Sources, SEO, Audit or Rewrite) is sent to an n8n workflow that is the Free one, the run never reports back. Post Reviews shows the row as Processing until the 3-minute give-up, and the row never settles on the site. The owner sees no error that says the workflow is the wrong one. Expected: the run ends with an error the owner can read, and the row stops showing as running.

Bug 177 stops such a run before it is sent when the plugin already knows the stored workflow is the Free one. This ticket is the remaining case: that check has not run yet, or the stored fact is stale.

## Reproduction

1. A site on the Pro build whose n8n workflow is still the Free template, and where the plugin does not yet hold the fact that the workflow is the Free one (the workflow check has not run since the move, or the stored result is out of date).
2. In Post Reviews, run Sources (or SEO, Audit, Rewrite) on a post.
3. Actual: the request is accepted ("started"), a Processing row appears, and nothing else happens. After 3 minutes the table gives up waiting. The stored row stays `processing` and no result or error row follows. One run of quota is spent.
4. Expected: the owner is told the workflow has no step for this command, and the row ends as an error instead of running.

Not run end to end against a live n8n; the steps follow from reading the template and the plugin (see Notes).

## Cause Hypothesis

The Free template's first step rejects a command it does not hold, but the item it returns carries no callback address and no token. The step that would report the error to the site has nothing to call, so the plugin's callback is never reached. The plugin has written its `processing` placeholder on n8n's 2xx answer to the webhook, which the template sends before the run is done, so nothing replaces the placeholder.

## Acceptance Criteria

1. **A paid command sent to the Free workflow ends with a readable error**
   **Given** a site whose stored workflow is the Free one, with the plugin not yet knowing it
   **When** the owner runs a paid command on a post
   **Then** the row ends as an error that says the workflow has no step for that command, and the table stops showing it as running without waiting for the give-up
2. **The Free workflow answers every command it does not hold**
   **Given** the Free workflow template
   **When** it receives a command it has no step for
   **Then** it reports an error to the site's callback, as it does for a command it holds that fails
3. **A row left running by a run that never reports back settles on the site**
   **Given** a `processing` row whose run never called back
   **When** enough time has passed that the table would give up
   **Then** the row no longer reads as running on the site's side, after a reload as well
4. **Tests cover the condition found and fixed**
   **Given** the test suite
   **When** it runs
   **Then** a test that fails on the defect and passes on the fix covers each outcome chosen under Open question
5. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current code and a live n8n
   **Then** the row already settles, or the report was mistaken, with the evidence recorded in Notes — this supersedes 1 to 4

## Boundaries

- Must not change: bug 177's behavior when the plugin knows the workflow is the Free one (the run is stopped before it is sent).
- Must not change: a run of a command the Free workflow holds, and a Pro workflow's runs.
- Must not change: the quota rule that a failed trigger costs nothing; whether a run that can only fail should cost a run is part of the open question.

## References

- parent — none
- found by — bug 177, `_bmad-output/backlog/bug-a-site-that-moves-to-pro-is-not-told-to-update-its-free-workflow.md` (and its plan on the branch `fix/177-pro-move-update-workflow`)

## Notes

- Fact (read on main, 2026-12-21): `postquality/templates/n8n-workflow-free.json`, node "Parse Input", accepts `score`, `review`, `takeaways` and `apply`, and for any other command returns only `error` and `message`, with no `callback_url` or `auth_token`. The node "Route Command" sends that item to "Error Fallback", then "Result Ready", then "POST Result to WordPress", whose URL is the item's `callback_url`, which is empty here.
- Fact (read on main): the webhook answers with a fixed 2xx body at once (the node's `responseData`), so the plugin sees the trigger as accepted. In `postquality/includes/class-pqm-rest-api.php` (the trigger callback), the quota is spent and the `processing` placeholder is written on that 2xx. The table's give-up is `GIVE_UP_AFTER` (3 minutes) in `src/kit/use-polling.js`. `in_flight` in `postquality/includes/class-pqm-db.php` reads the latest row per post and command, so a placeholder with no newer row stays in flight.
- Not verified: the error item's missing callback address, by running the template in n8n (read from the node's code only). Older Free workflow versions already installed in owners' n8n are not read.
- Open question (for the owner): what the fix should be. The workflow can report the error with the callback it was given; the site can settle a row that has stayed `processing` past the give-up; or both. Whether such a run should cost quota is part of it.
- Assumption: severity P2. A workaround exists (open the n8n Workflow page and update the workflow), and no data is lost. Risk medium: it touches the callback, the template and stored rows.
