---
title: 'The privacy policy says the workflow reads the post through the REST API, and it does not'
type: 'bugfix'
ticket: 'PQM-33'
created: '2026-12-23'
status: 'built'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: []
baseline_revision: 'e32f14f3622e4b4948d5e8b945a27add9a509e1b'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** `docs/policies/privacy.md` (lines 11 and 13) and `postquality/readme.txt` (line 57) say the n8n workflow reads, or can read, the post through the plugin's REST API. It does not: the plugin puts the post in the webhook call, and the workflow the plugin provides only writes to the site. The policy's field list also leaves out `post_type` and `post_rest_url`.

**Approach:** Replace the false sentences with the wording recorded in PQM-33, name the two missing fields, date the policy, announce it in `docs/release-notes/unreleased.md`, and add a harness that ties the policy's field list to `postquality_n8n_payload()` and refuses the false claim.

## Boundaries & Constraints

**Always:** every statement about what leaves the site is read from `postquality_n8n_payload()` and the two workflow templates; sentences this change writes about the workflow's calls say "the workflow the plugin provides"; plain words, no new promise.

**Never:** change the payload, the templates, the REST routes, stored data, the in-plugin privacy text, the rest of the policy, or any readme line other than the privacy line 57 (a sibling build edits `readme.txt`'s wording); name the character caps.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Every payload key named | keys of `postquality_n8n_payload()` for a post | each key has a phrase in the harness map, and the policy's "To your n8n instance" bullet holds that phrase | a key without a map entry, or a phrase missing from the bullet, fails |
| No stale map entry | the harness map | every mapped key is a key the payload returns | a mapped key the payload does not send fails |
| False read claim | a sentence of `privacy.md` or `readme.txt` holding "through the plugin's REST API" and "read" | none exists | the sentence is printed and the harness fails |
| Today's `main` | `post_type`, `post_rest_url` unnamed; both false sentences present | the harness fails | — |

</frozen-after-approval>

## Code Map

- `postquality/includes/pqm-functions.php` L511–554 -- `postquality_n8n_payload()`, the one payload builder (callers: `class-pqm-rest-api.php` L793, `class-pqm-cron.php` L141, neither adds a key). Read, never changed.
- `postquality/templates/n8n-workflow.json`, `n8n-workflow-free.json` -- HTTP nodes: Claude agents POST to api.anthropic.com; "POST Result to WordPress" POSTs to `callback_url`; "Send Notification" POSTs to `notification_url`; Pro only, "Update WP Post (Rewrite)" PATCHes `post_rest_url` with `content`, `excerpt`, `status: pending`, Basic auth. No node reads from the site; no Code node calls `helpers.httpRequest`.
- `docs/policies/privacy.md` L3, L11, L13 -- the date, the false sentence, the field list and the second false sentence.
- `postquality/readme.txt` L57 -- the readme's privacy paragraph.
- `docs/release-notes/unreleased.md` -- missing; created with the house heading `## Upgrading from an earlier version` and a bold lead line.
- `tests/harness/rest-reviews-harness.php` L28–56, L104–105 -- the stub set that runs the real `postquality_n8n_payload()` through the bootstrap; reuse it.

## Tasks & Acceptance

**Execution:**
- [ ] `docs/policies/privacy.md` -- L11 second sentence, L13 list and sentence, L3 date, as worded in PQM-33 -- the fix.
- [ ] `postquality/readme.txt` -- L57: the list and the false sentence, as worded in PQM-33 -- same claim on the listing.
- [ ] `docs/release-notes/unreleased.md` -- create; one line announcing the corrected policy -- the policy's § 5 promises it.
- [ ] `tests/harness/policy-payload-harness.php` -- new harness for the matrix -- keeps the policy and the payload in step.

**Acceptance Criteria:**
- Given the branch, when every harness in `tests/harness/` runs, then all pass, and `policy-payload-harness.php` fails when run against `main`'s `privacy.md` and `readme.txt`.
- Given the diff, then nothing outside the four files above (and this plan) changes.

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5. Route `full` by the workflow's rule (four files), although the ticket's build notes say `oneshot`; the step-03 coding subagent is replaced by this agent building directly.

## Plan Change Log

## Review Triage Log

- Pass 1 (quick lens): 3 findings; high 0, medium 0, low 3, false 0, maybe-false 0.
  1. low, patch -- `tests/harness/policy-payload-harness.php`: without the "SEO title." end marker the list check widened to the whole bullet, where "excerpt", "the callback" and "the webhook token" also occur, and passed a list that dropped "excerpt" (reviewer's probe, 70/0). Patched: a missing marker now fails a check and the list is empty; branch 71/0, main 67/4.
  2. low, defer -- four pre-existing sentences say "your workflow"/"the workflow" about the workflow's calls (privacy.md L13, L16, L17; readme.txt L57), against the ticket's acceptance 3 read widely; acceptance 7 forbids changing the rest of the policy. Not caused by the change; deferred-work entry and an owner question at the pull request.
  3. low, patch -- `postquality/readme.txt` L57: the list read as complete but left out the post's ID and slug, which `postquality_n8n_payload()` sends. Patched to "the post's ID, title, slug, type, excerpt, content, link and REST address" (a two-word addition to the ticket's proposed wording, for the owner's approval).

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" > /dev/null || echo "FAIL $f"; done` -- expected: no FAIL line.
- `php -l tests/harness/policy-payload-harness.php` -- expected: no syntax errors.
- The new harness with `main`'s two text files swapped in -- expected: exit 1.

**Manual checks (if no CLI):**
- Owner's look: the diff of `docs/policies/privacy.md` and `readme.txt` L57 against the facts in PQM-33; the owner approves the wording at the pull request.
