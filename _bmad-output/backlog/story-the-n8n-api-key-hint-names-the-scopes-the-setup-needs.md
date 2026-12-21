---
id: 169
type: story
title: "The n8n API key hint names the scopes the setup needs"
parent: none
covers: [UV4]
after: []
assignee: ""
refined: false
hitl: true
risk: medium
estimate: ""
---

# The n8n API key hint names the scopes the setup needs

## Description

When n8n creates an API key, it asks the owner to choose the key's scopes: All, Read only or Custom. Today the setup guide's step 1 and the n8n connection section say only "Create one in n8n under Settings → n8n API. Use a key for this site alone, with an expiration date." The owner has to guess. If they choose Read only, the check refuses the key. If they choose Custom and leave out a scope, the check can still pass. The gap only shows later, when a failed setup cannot clean up after itself or Start over cannot remove the workflow. The refusal message says "create a key without scope limits", which steers the owner to All, the widest key the site could hold.

After this story, the hint names the ten scopes the setup needs, and it opens n8n's API key page at the address the owner entered. The connection check tests every one of those scopes, and when the key lacks some, the refusal message names them.

## Acceptance Criteria

1. **The hint names the scopes**
   **Given** the setup guide's step 1, or the n8n connection section on the n8n Workflow page, on either build
   **When** the owner reads the n8n API key field's hint
   **Then** the hint says to choose Custom with the scopes the setup needs and lists them: `workflow:list`, `workflow:read`, `workflow:create`, `workflow:update`, `workflow:activate`, `workflow:deactivate`, `workflow:delete`, `credential:create`, `credential:update`, `credential:delete`
   **And** the hint says what to do when n8n offers no scope choice: the key then has full access, so the rest of the advice still applies (a key for this site alone, with an expiration date)
2. **The hint opens n8n's API key page**
   **Given** an n8n address entered in the field above the key
   **When** the owner follows the hint's link
   **Then** n8n's API key settings page opens in a new tab at that address
   **And** with no valid address entered, the hint names the menu path as plain text, with no link
3. **The check tests every scope the setup needs**
   **Given** a key that lacks any of the ten scopes
   **When** the owner connects or checks the connection again
   **Then** the check refuses the key as it refuses a scoped key today (`scoped` cause, the manual path offered)
   **And** the check still changes nothing in n8n, and it still tells a missing endpoint, a proxy answer and a refused key apart, as it does today
4. **The refusal names what is missing**
   **Given** a key refused for its scopes
   **When** the result shows
   **Then** the message names each missing scope and asks for a key with those scopes added, instead of "create a key without scope limits"
5. **A key with all the scopes, or with full access, passes**
   **Given** a key created with Custom and exactly the ten scopes, or a key with All, or a key from an n8n that offers no scope choice
   **When** the owner connects
   **Then** the check passes, and a fresh setup, an Update workflow, a token rotation and Start over each work with that key
6. **Shown on a real n8n**
   **Given** the built zip on the owner's Local site, connected to their n8n
   **When** they connect with a Read only key, then with a Custom key that lacks `workflow:delete`, then with the ten scopes
   **Then** the first two are refused, and each refusal names the missing scopes. The third passes and runs a fresh setup and Start over

## Boundaries

- Must not change: how the check tells a refused key, a disabled API, a proxy and a missing endpoint apart, or the stored probe rules of story 74 (a timeout keeps the passing probe; a new key refused changes nothing stored).
- Must not change: the check makes no call that creates, changes or removes anything in n8n.
- Out of scope: the plugin creating the n8n API key itself. That would need the owner's n8n login on the WordPress site and n8n's internal API (see Notes).
- Owner only: the Local walk on their n8n, the merge.

## References

- records — `memory/n8n-provisioning.md`, Entry 1 (D2: the route probe with an id that cannot exist), the story 74 entry (the `scoped` cause and the stored probe)
- decision — `docs/adr/0015-plugin-provisions-n8n-via-public-api.md` (the stored key and its mitigations: dedicated key, expiration date, Forget key)
- copy rules — `docs/brand.md`
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, UV4 (guided activation)
- how keys are made on the Local n8n — `docs/local-verification.md`, the API key step (`/rest/api-keys/scopes` lists the scopes an instance offers)

## Notes

- Fact (`main`, 2026-12-21): the hint is one string in `src/n8n-connection/index.js` (L397), shared by the setup dialog's step 1 and the page section. The refusal is the `scoped` sentence in `PostQuality_N8n::failure()` (`class-pqm-n8n.php` L447). The probe (`probe()`, L372) checks the key with a one-item workflow list, then only `POST /workflows/{id}/activate` and `PATCH /credentials/{id}`, so a key that lacks a deactivate or delete scope passes today.
- Fact (2026-12-21, from the client): the ten scopes are every n8n endpoint the plugin calls. Workflows: list (probe, leftovers by name, active list), read, create, update (PUT), activate, deactivate and delete (rollback, Start over). Credentials: create, update (PATCH, rotation), delete (rollback). No executions, tags, projects, variables or users.
- Fact: ADR 0015 says "a non-Enterprise key is unscoped". The owner met the All / Read only / Custom choice on 2026-12-21 while connecting a production blog, so scope choice reaches instances the plugin targets. Both cases need a hint that works.
- Open question: the exact scope names and the API key page's path on the tested n8n version. Read them from the Local n8n (`/rest/api-keys/scopes`, the settings page URL) before the copy is fixed. The names above follow n8n's `resource:action` naming and are unconfirmed.
- Open question: does n8n check a key's scope before the route answers 404 for an unknown id, so a probe with an id that cannot exist tells a missing scope (403) from a present one? Settle it on the Local n8n for each of the ten scopes. `workflow:create` and `credential:create` need a body that fails validation, not one that creates something. A scope the check cannot test without changing n8n is listed in the hint and left out of criterion 3; record which, with the reason.
- Assumption: the plugin does not create the key itself. The only route is n8n's internal `/rest/login` and `/rest/api-keys`. It would put the owner's n8n password (and MFA) through the WordPress site, and it rests on an API n8n does not publish. The hint and the named refusal are the safer way to make this step easier.
- Assumption: risk medium. The probe decides whether every setup path can start; a wrong reading of a 403 would refuse good keys. The client harnesses cover the probe's answers.
- Assumption: a release-notes line is not needed: an existing site's stored key keeps its passing probe until it is checked again. Revisit if criterion 3 refuses keys that pass today (a Custom key without a delete scope). Then one line in `docs/release-notes/unreleased.md` says why.
- hitl: the owner approves the Local walk with three keys on their n8n, and merges.
- Filed 2026-12-21 at the owner's word ("yes, file the scopes hint as a ticket"), after the owner met the scope choice during the dbi services blog setup.
