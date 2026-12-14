---
id: 168
type: story
title: "The Anthropic credential in n8n names its site"
parent: none
covers: [UV7]
after: []
assignee: ""
refined: true
hitl: true
risk: medium
estimate: ""
---

# The Anthropic credential in n8n names its site

## Description

The plugin names the n8n credential that holds the Anthropic key "Anthropic - Claude" on every site, while the workflow and the other credentials carry the site's host ("PostQuality — <host>", "PostQuality webhook - <host>", "WordPress - <host>"). Two sites set up on one n8n therefore leave two credentials with the same name, and the owner cannot tell which site each belongs to. After this story a new setup names that credential after its site, on both builds, in the downloaded workflow file and in the steps for setting n8n up by hand, as story 163 did for the workflow and the webhook credential.

## Acceptance Criteria

1. **A new setup names the Anthropic credential after its site**
   **Given** a site with no n8n setup, on either build
   **When** an administrator sets up the workflow through the n8n API
   **Then** n8n holds a credential named "Anthropic - <site host>" carrying the Anthropic key, every node that calls Claude is linked to it, and the test ping passes
   **And** a second site set up on the same n8n gets its own credential under its own host, so no two credentials share the name
2. **The downloaded workflow and the set-up-by-hand steps name the same credential**
   **Given** the n8n Workflow page on either build
   **When** an administrator downloads the workflow file and reads the steps for setting it up by hand
   **Then** every node of the file that calls Claude names "Anthropic - <site host>", and every step and copy button that names that credential names it the same way
3. **A site set up before this story keeps working and keeps its names**
   **Given** a site whose n8n setup was made before this story, by the plugin, adopted, or by hand
   **When** the site runs a review, a test ping, a token rotation, and Update workflow whenever the page offers it
   **Then** each works as before, linked to the same workflow and credentials, with the same production URL
   **And** its Anthropic credential keeps the name "Anthropic - Claude" in n8n, and the n8n Workflow page does not call the workflow outdated (the template version stays 11)
4. **Existing sites are told what they will meet**
   **Given** `docs/release-notes/unreleased.md` in the build's pull request
   **When** an owner of an existing site reads it
   **Then** one line under "Upgrading from an earlier version" says that new setups name the Anthropic credential after the site and that existing setups keep their names
5. **Shown on a real n8n**
   **Given** the built zip on the owner's Local showcase, connected to his n8n
   **When** the existing setup runs a review after the upgrade, and then a fresh setup runs
   **Then** the existing setup's credential keeps "Anthropic - Claude", n8n shows "Anthropic - <host>" for the fresh one, and a review lands on the site through each

## Boundaries

- Must not change: how the plugin finds its n8n objects: by the ids the setup stored; an adoption by the workflow's webhook path and the credentials on its nodes, never by name. The production URL, the webhook path and the token.
- Must not change: Update workflow keeps the names n8n shows for the workflow and its credentials (it renames nothing); an earlier failed setup's leftovers are still found and removed after the upgrade.
- Must not change: the other names ("PostQuality — <host>", "PostQuality webhook - <host>", "WordPress - <host>"), and the template's behaviour: no node added, no prompt changed, no version bump.
- Out of scope: the names the owner gave his n8n objects by hand; the website.
- Owner only: the walk's approval, the merge, and renaming his own setups' credentials in n8n.

## References

- precedent — `_bmad-output/backlog/story-the-n8n-names-read-postquality.md` (story 163: the same change for the workflow and the webhook credential, its decisions on existing setups, the template version and the release notes)
- records — `memory/n8n-provisioning.md`, Entry 4 (the deterministic names, nodes linked to credentials by name), Entry 5 (Skipped: "Anthropic - Claude" is shared by every site on an instance), Entry 9 (D2: Update workflow keeps the names n8n shows)
- records — `memory/local-verification.md`, "States a `.local` site cannot reach" (walks find what they created by id, never by name)
- copy rules — `docs/brand.md`
- requirements — `docs/user-paths.md`, the UV table's row 7 (Distribution)

## Notes

- Fact (`main` f43bcae, 2026-12-14), where "Anthropic - Claude" ships: `PostQuality_N8n::credential_names()` in `postquality/includes/class-pqm-n8n.php` (L1073), the one source provisioning and Update workflow read; the Pro template `postquality/templates/n8n-workflow.json` (its six Claude nodes of 31) and the Free template `n8n-workflow-free.json` (two Claude nodes of 16, written by `php bin/derive-free-template.php`); four translators comments in `postquality/admin/class-pqm-admin.php` (L2050, L2059, L2177, L2187) around the hand-setup steps, whose examples become "Anthropic - example.com".
- Fact (2026-12-14, ticket check), tests that carry the name: `tests/harness/n8n-client-harness.php` L384–385 pins the literal "Anthropic - Claude" to exactly one place in the client (the pin moves to the new spelling, still one place); `n8n-provisioning-harness.php` L67 and L631 pin the creation body (they change with the name; L41–44 already follow `credential_names()`); `render-matrix-harness.php` L523, L569, L576, L624, L641 and `free-build-harness.php` L425–L624 (the "Pick …" sentences and copy rows) expect the new name. Fixtures that stand for a setup made before keep "Anthropic - Claude": `lib/n8n-world.php` (L315 `ANTHROPIC_CRED`, L317 `WIRED`, L583, L590) and `n8n-adoption-harness.php` (L44, L48, L234, L300). No JS test carries it. Model for criterion 3: story 163's harness case where Update keeps the names n8n holds; add one where the template says "Anthropic - <host>" and n8n holds "Anthropic - Claude".
- Fact (2026-12-14, ticket check), records the build updates: `docs/brand.md` L132 (the row on the names a new setup creates: add the Anthropic credential, existing setups keep "Anthropic - Claude"), `memory/local-verification.md` L22 ("named 'Anthropic - Claude' on every site"), `memory/n8n-provisioning.md` Entry 4 and Entry 5's Skipped line.
- Fact (story 163): the template's credential names tie each node to a role, so the templates and `credential_names()` change together; a mismatch fails every setup and every Update. The plugin finds its n8n objects by id, never by this name.
- Fact (`main` c4c1478, 2026-12-14): the hand-setup steps and their copy buttons read `credential_names()`, as do provisioning and Update workflow; the templates carry the host as `__PQM_SITE_HOST__`, so the new name is "Anthropic - __PQM_SITE_HOST__" there. An adoption ties the credentials to roles by the nodes that carry them, not by their names. Update workflow links each role by the map's id and keeps the name the published node carries.
- Fact: a site set up by hand that downloads the file again after this story is told to use "Anthropic - <host>", while its n8n holds "Anthropic - Claude". That is the one place an existing site meets the change, as in story 163.
- Decision (owner, 2026-12-14, "refine 168 with the defaults"): the new name is "Anthropic - <host>", the pattern of "WordPress - <host>".
- Decision (owner, 2026-12-14, the same word): as in story 163, existing setups keep their names (Update workflow renames nothing), no template version bump, and one line in `docs/release-notes/unreleased.md`.
- Assumption: risk medium, for the reason story 163 gives: the change touches the linking every setup and every Update share; the harnesses catch a mismatch.
- Assumption: `covers: [UV7]` as story 163.
- hitl: the owner approves the Local walk on his n8n and merges; after the release he renames the credential of his own setups by hand, if he wants the new name there.
- Filed 2026-12-14 at the owner's word ("yes, file the credential name ticket"), the question first offered on 2026-12-10 after story 163.
- Decision (owner, 2026-12-14): refined with the defaults; criteria 1–5 written from them.
- Checked 2026-12-14 (validate.md single-ticket checks, a fresh Sonnet agent): every reference opens and every fact in Notes matches the code; applied: the Claude-node counts, the tests and records lists above, the translators-comment examples. Not taken: a criterion on a very long host (the webhook and WordPress credentials already carry the host).
