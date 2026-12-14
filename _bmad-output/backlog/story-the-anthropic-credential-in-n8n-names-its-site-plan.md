---
title: 'The Anthropic credential in n8n names its site'
type: 'feature'
ticket: 168
created: '2026-12-14'
status: 'built'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
baseline_revision: '5d7a76f040552d18efd2e3ac33cce4378fc37d36'
context:
  - '{project-root}/docs/brand.md'
  - '{project-root}/memory/n8n-provisioning.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The plugin names the n8n credential holding the Anthropic key "Anthropic - Claude" on every site, so two sites on one n8n leave two credentials with the same name; the workflow and the other credentials already carry the site's host.

**Approach:** Rename the Anthropic credential to "Anthropic - <host>" in the Pro template (re-derive the Free one) and in `PostQuality_N8n::credential_names()` together, as story 163 did for the webhook credential. New setups get the new name; existing setups keep "Anthropic - Claude" because the plugin finds its objects by id and Update keeps n8n's names (Entry 9, D2). Owner decisions of 2026-12-14 (ticket Notes): "Anthropic - <host>", existing setups keep their names, no version bump (stays 11), one release-notes line.

## Boundaries & Constraints

**Always:** Templates and `credential_names()` change in the same commit (a mismatch fails every setup and Update with `pqm_template_link`). Objects are found by stored id; the adoption by webhook path and the credentials on its nodes; the leftovers search by workflow name plus credential ids. The literal stays spelled in one place in the client (the story 77 pin).

**Never:** Rename an existing n8n object from code; bump `POSTQUALITY_WORKFLOW_VERSION`; change "PostQuality — <host>", "PostQuality webhook - <host>", "WordPress - <host>", the production URL, the webhook path or the token; add or change a node or prompt; touch the website.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| New setup, Pro and Free | no setup, API provisioning | credential "Anthropic - <host>" with the key; every Claude node linked to it; ping passes | No error expected |
| Two sites, one n8n | two hosts | two credentials with two different names | No error expected |
| Downloaded file + by-hand steps | n8n Workflow page, either build | every Claude node in the file and every step and copy row name "Anthropic - <host>" | No error expected |
| Update on a pre-168 setup | n8n holds "Anthropic - Claude" | Update links the Claude nodes by stored id, keeps "Anthropic - Claude", same production URL | No error expected |
| Pre-168 setup, no Update | version 11 reported | page does not call it outdated; review, ping, rotation work by id | No error expected |
| Adoption of a hand-made pre-168 workflow | Claude nodes carry "Anthropic - Claude" | adopted as before: roles by node, the name shown, never matched | No error expected |

</frozen-after-approval>

## Code Map

- `postquality/templates/n8n-workflow.json` L146, 214, 282, 350, 418, 486 -- the six Claude nodes' credential `name` → "Anthropic - __PQM_SITE_HOST__"; then `php bin/derive-free-template.php` writes `n8n-workflow-free.json` (L134, 202). `template-guard-harness.php` checks the two stay in sync.
- `postquality/includes/class-pqm-n8n.php` L1072–1074 `credential_names()` -- anthropic entry → `'Anthropic - ' . $host`. Callers (unchanged): `provision()` L973/976, `update_workflow()` L1574 (`$carried` keeps n8n's names), admin `render_workflow_file()` L2039 (hand steps + copy rows read `$names['anthropic']`). `linked_template()` L1097 matches template names to these keys. Adoption (`propose_adoption()` ~L714, `credential_of`) and `orphan_id()` L1247: do not change.
- `postquality/admin/class-pqm-admin.php` L2050, L2059, L2177, L2187 -- translators examples → "Anthropic - example.com".
- `tests/harness/n8n-client-harness.php` L384–385 -- story 77 pin: count the new source spelling once in the client (e.g. `"'Anthropic - ' . $host"`), still absent elsewhere.
- `tests/harness/lib/n8n-world.php` -- template-following names to "Anthropic - example.com": L317 `WIRED` keys, L583, L590 `HAND_NAMES`. Keep L315 `ANTHROPIC_CRED` as what n8n holds for a pre-168 setup where it stands for one; add a new-name constant if needed.
- Harness lines that follow the template (to the new name): provisioning L67, L77, L518, L631; render-matrix L523, L569, L576, L624, L641; free-build L425, L441, L446–447, L459, L485, L549–550, L620, L624. Adoption L44, L48, L234, L300 stand for a hand-made pre-168 workflow: keep "Anthropic - Claude" where they are n8n's answer, follow the template where they assert the template. No JS test carries the name.
- Records: `docs/brand.md` L132 row (add the Anthropic credential; existing setups keep "Anthropic - Claude"); `memory/local-verification.md` L22; `memory/n8n-provisioning.md` Entry 4 (L10) and Entry 5's Skipped line (L11); `docs/release-notes/unreleased.md` one entry under the existing `## Upgrading from an earlier version`.

## Tasks & Acceptance

**Execution:**
- [x] `postquality/templates/n8n-workflow.json` -- rename the six names; run `php bin/derive-free-template.php` -- new setups' name, Free in sync.
- [x] `postquality/includes/class-pqm-n8n.php` -- `credential_names()` anthropic entry -- must match the template.
- [x] `postquality/admin/class-pqm-admin.php` -- four translators examples.
- [x] `tests/harness/*` -- template-following lines to the new name, the story 77 pin to the new spelling; pre-168 fixtures stay "Anthropic - Claude"; add in `n8n-managed-harness.php` (beside story 163's old-names Update check) an Update where n8n holds "Anthropic - Claude" and the template says "Anthropic - example.com": nodes linked by id, the old name kept; add in `n8n-provisioning-harness.php` a two-host check that the two anthropic names differ -- matrix rows 2 and 4.
- [x] Records in the Code Map -- brand row, two memory files, release-notes entry: new setups name the Anthropic credential after the site, existing setups keep "Anthropic - Claude", nothing to do.

**Acceptance Criteria:**
- Given the built zip on the owner's Local showcase with his n8n, when the existing setup runs a review and then a fresh setup runs, then the old credential keeps "Anthropic - Claude", the fresh one reads "Anthropic - <host>", and a review lands through each (owner walk, ticket criterion 5).

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: the step-03 implementer on Sonnet, the quick lens on Opus (owner's standing pick, 2026-12-14).
- 2026-12-14 (implementer): built as the Code Map says. Kept "Anthropic - Claude" where a fixture stands for what n8n holds for a pre-168 setup (`ANTHROPIC_CRED`, the provisioning leftovers record's stored name); the provisioning leak-scan matches the prefix `{"name":"Anthropic - `. New checks: `n8n-managed-harness.php` (Update over a pre-168 setup: six Claude nodes linked by id, "Anthropic - Claude" kept, the new name in no node) and `n8n-provisioning-harness.php` (two hosts, two names).
- 2026-12-14 (session, after the review patches): every harness passes with no warning; `php -l` clean on both PHP files; `npm run test:unit` 261/261 and `lint:js` clean (no JS changed); `grep "Anthropic - Claude" postquality/ src/` empty; template diff = the eight names only. Matrix audit: rows 1 (provisioning L67, free-build L440), 2 (the two-host check), 3 (render-matrix copy rows and step 3, free-build L619/L623, the template names list), 4 (the managed check), 5 (version unchanged at 11, the existing by-id harnesses), 6 (adoption harness: roles by node, hand-named credentials) each covered by a passing check.
- 2026-12-14, Local walk (showcase, agent-run at the owner's word "run the Local walk when the review is done"; Sonnet walker, session checked the end state): the site ran 4.0.9 Free with a wizard-made setup on the owner's n8n (workflow "PostQuality — post-quality-showcase.local", its two Claude nodes on "Anthropic - Claude"). The Free build of b5f16c7 installed in place kept the map, the old credential name and version 11; Test again was accepted by n8n (the .local callback message), and the page said failing, not outdated. Start over with the box ticked removed the workflow (GET by the old id: 404) and the map. A fresh setup (`POST n8n/provision`, the owner's key from `.secrets`, never printed) created "PostQuality — post-quality-showcase.local", the trigger on "PostQuality webhook - post-quality-showcase.local" and both Claude nodes on "Anthropic - post-quality-showcase.local" (`GET /credentials/{id}` read the same name back). No plugin line in `debug.log`. Restored: the 4.0.9 zip, `wp-config.php` byte-identical, no debug.log, no session left; the fresh setup stays on the showcase. Not shown: a review landing (n8n cannot call a .local site back), left to the post-release check on production, as for story 163.

## Plan Change Log

## Review Triage Log

- 2026-12-14, pass 1 (quick lens, Opus): 5 findings — medium 2, low 2, rejected 1 (plus 1 part-rejected).
  - medium, patch: `n8n-client-harness.php` L384, the story 77 needle double-quoted, `$host` interpolated (session ran it: "Warning: Undefined variable $host … line 384"; the pin passed on the shrunken prefix). Fix: a non-interpolating needle.
  - medium, patch: `docs/release-notes/unreleased.md`, "Anthropic - <your site>" goes into the GitHub Release body (`release.yml`, NOTES file) where Markdown drops `<your site>`; 4.1.0.md L7 uses a concrete example. Fix: "Anthropic - example.com".
  - low, patch: `class-pqm-admin.php` L2050, L2059, translators examples lack "e.g." for a name that now varies per site. Direct correction.
  - low, patch: `n8n-provisioning-harness.php` L521, the post-163 `$late` orphan answers "Anthropic - Claude" and its alignment broke; no assertion depends. Direct correction. Part rejected: changing `ANTHROPIC_CRED` in `lib/n8n-world.php`, which stands for what n8n holds; the story 168 Update check relies on it as the pre-168 name, and the fresh-run read-back asserts no name.
  - rejected (not a code finding): the acceptance criterion's Local walk is still to run; the owner asked for it after the review.

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: every harness passes
- `php -l` on the two touched PHP files -- expected: no syntax errors
- `npm run test:unit` and `npm run lint:js` -- expected: green (no JS changes)
- `grep -rn "Anthropic - Claude" postquality/ src/` -- expected: no match outside the build
- `git diff --stat postquality/templates/` -- expected: both templates changed, nothing but the names

**Manual checks (if no CLI):**
- Owner walk on Local (ticket criterion 5); the agent sets up the showcase and records it in Implementation Notes.
