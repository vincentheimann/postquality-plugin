---
id: 168
type: story
title: "The Anthropic credential in n8n names its site"
parent: none
covers: [UV7]
after: []
assignee: ""
refined: false
hitl: true
risk: medium
estimate: ""
---

# The Anthropic credential in n8n names its site

## Description

The plugin names the n8n credential that holds the Anthropic key "Anthropic - Claude" on every site, while the workflow and the other credentials carry the site's host ("PostQuality — <host>", "PostQuality webhook - <host>", "WordPress - <host>"). Two sites set up on one n8n therefore leave two credentials with the same name, and the owner cannot tell which site each belongs to. After this story a new setup names that credential after its site, on both builds, in the downloaded workflow file and in the steps for setting n8n up by hand, as story 163 did for the workflow and the webhook credential.

## Acceptance Criteria

Verify: a new setup on the owner's Local showcase against his n8n shows the Anthropic credential under the site's name and a review lands; the downloaded file and the hand-setup steps name the same credential; a site set up before keeps working (review, test ping, token rotation, Update workflow when offered); every harness and `npm run test:unit` green. Numbered criteria are written at refine.

## References

- precedent — `_bmad-output/backlog/story-the-n8n-names-read-postquality.md` (story 163: the same change for the workflow and the webhook credential, its decisions on existing setups, the template version and the release notes)
- records — `memory/n8n-provisioning.md`, Entry 4 (the deterministic names, nodes linked to credentials by name), Entry 5 (Skipped: "Anthropic - Claude" is shared by every site on an instance), Entry 9 (D2: Update workflow keeps the names n8n shows)
- records — `memory/local-verification.md`, "States a `.local` site cannot reach" (walks find what they created by id, never by name)
- copy rules — `docs/brand.md`
- requirements — `docs/user-paths.md`, the UV table's row 7 (Distribution)

## Notes

- Fact (`main` f43bcae, 2026-12-14), where "Anthropic - Claude" ships: `PostQuality_N8n::credential_names()` in `postquality/includes/class-pqm-n8n.php` (L1073), the one source provisioning and Update workflow read; the Pro template `postquality/templates/n8n-workflow.json` (six nodes) and the Free template `n8n-workflow-free.json` (two nodes, written by `php bin/derive-free-template.php`); four translators comments in `postquality/admin/class-pqm-admin.php` (L2050, L2059, L2177, L2187) around the hand-setup steps. The harnesses and JS tests that carry the name are found at build time.
- Fact (story 163): the template's credential names tie each node to a role, so the templates and `credential_names()` change together; a mismatch fails every setup and every Update. The plugin finds its n8n objects by id, never by this name.
- Open question: the new name. Default "Anthropic - <host>", the pattern of "WordPress - <host>".
- Assumption: as in story 163, existing setups keep their names (Update workflow renames nothing), no template version bump, and one line in `docs/release-notes/unreleased.md` says new setups name the credential after the site.
- Assumption: risk medium, for the reason story 163 gives: the change touches the linking every setup and every Update share; the harnesses catch a mismatch.
- Assumption: `covers: [UV7]` as story 163.
- hitl: the owner approves the Local walk on his n8n and merges; after the release he renames the credential of his own setups by hand, if he wants the new name there.
- Filed 2026-12-14 at the owner's word ("yes, file the credential name ticket"), the question first offered on 2026-12-10 after story 163. Not refined yet.
