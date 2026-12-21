---
id: 169
type: story
title: "The n8n API key hint names the scopes the setup needs"
parent: none
covers: [UV4]
after: []
assignee: ""
refined: true
hitl: true
risk: medium
estimate: ""
---

# The n8n API key hint names the scopes the setup needs

## Description

When n8n creates an API key, it asks the owner to choose the key's scopes: All, Read only or Custom. Today the setup guide's connect step and the n8n connection section say only "Create one in n8n under Settings → n8n API. Use a key for this site alone, with an expiration date." The owner has to guess. If they choose Read only, the check refuses the key. If they choose Custom and leave out a scope, the check can still pass. The gap only shows later, when a failed setup cannot clean up after itself or Start over cannot remove the workflow. The refusal message says "create a key without scope limits", which steers the owner to All, the widest key the site could hold.

After this story, the hint says to choose Custom and names the ten scopes the setup needs, and it opens n8n's API key page at the address the owner entered. The connection check tests those scopes, and when the key lacks some, the refusal names them. The owner reads the new hint and refusal on their Local site; an agent walks the keys on a disposable n8n.

## Acceptance Criteria

1. **The hint names the scopes**
   **Given** the setup guide's connect step, or the n8n connection section on the n8n Workflow page, on either build
   **When** the owner reads the n8n API key field's hint
   **Then** the hint says to choose Custom and lists the scopes the setup needs: `workflow:list`, `workflow:read`, `workflow:create`, `workflow:update`, `workflow:activate`, `workflow:deactivate`, `workflow:delete`, `credential:create`, `credential:update`, `credential:delete`
   **And** it still says to use a key for this site alone, with an expiration date
2. **The hint opens n8n's API key page**
   **Given** an n8n address entered in the field above the key
   **When** the owner follows the hint's link
   **Then** n8n's API key settings page opens in a new tab at that address's domain, the part the plugin keeps. The link follows the field as it is typed, before any save
   **And** while the field holds no address the connection would accept (https, or http for a local n8n), the hint names the menu path as plain text, with no link
3. **The check tests the scopes the setup needs**
   **Given** a key that lacks any of the scopes the check tests (all ten, unless the build's measurement shows one cannot be tested without changing n8n)
   **When** the owner connects or checks the connection again
   **Then** the check refuses the key as it refuses a scoped key today, with the manual path offered
   **And** a key that lacks `workflow:list` is refused for its scopes too when n8n itself answers the refusal; any other refusal of the first call still reads as a proxy or firewall, as today
   **And** the check still changes nothing in n8n, and it still tells a missing endpoint and a refused key apart, as it does today
4. **The refusal names what is missing**
   **Given** a key refused for its scopes
   **When** the result shows
   **Then** the message names every tested scope the key lacks, not only the first one found, and asks for a key with those scopes added, instead of "create a key without scope limits"
5. **A key with the ten scopes, or with All, still passes**
   **Given** a key created with Custom and exactly the ten scopes, or a key created with All
   **When** the owner connects
   **Then** the check passes, as today, and a fresh setup, an Update workflow, a token rotation and Start over each work with that key: the ten scopes are enough, and the stricter check refuses neither key
6. **An existing site meets the stricter check only when it checks again**
   **Given** a site connected before this story with a key that lacks one of the ten scopes
   **When** the plugin updates
   **Then** the site stays connected, as today, until the owner connects or checks again; that check then refuses the key and names what is missing
   **And** the release notes say that a key must now hold the ten scopes
7. **Shown on a real n8n**
   **Given** the built zip on a Local site, connected to a disposable n8n of a tested version
   **When** the agent connects with a Read only key, then with a Custom key that lacks one scope the check tests (`workflow:delete` when it is one), then with a Custom key holding the ten scopes
   **Then** the first two are refused, and each refusal names the missing scopes. The third passes and runs a fresh setup and Start over
   **And** the owner reads the hint, its link and one refusal on their Local site and accepts the wording

## Boundaries

- Must not change: how the check tells a refused key, a disabled API, a proxy and a missing endpoint apart, with one deliberate change: n8n's own scope refusal of the first call (the workflow list) reads as a scope problem. Nor the stored probe rules of story 74 (a timeout keeps the passing probe; a new key refused changes nothing stored).
- Must not change: the check makes no call that creates, changes or removes anything in n8n.
- Out of scope: the plugin creating the n8n API key itself; a hint for an n8n that offers no scope choice (see Notes).
- Owner only: reading the copy on their Local site, the merge. The agent never touches the owner's n8n for this story.

## References

- records — `memory/n8n-provisioning.md`, Entry 1 (the route probe with an id that cannot exist, as n8n 2.42.3 answered it), the story 74 entry (the `scoped` cause and the stored probe), the n8n 3 line (a PUT on a published workflow needs `workflow:activate`)
- decision — `docs/adr/0015-plugin-provisions-n8n-via-public-api.md` (the stored key and its mitigations: dedicated key, expiration date, Forget key)
- copy rules — `docs/brand.md`
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, UV4 (guided activation)
- the disposable n8n and its keys — `docs/local-verification.md`, "A disposable n8n" and its step "n8n 5. Owner account and API key" (`/rest/api-keys/scopes` lists the scopes an instance offers; a key with a subset is made by passing that subset)
- design — none. The layout guide in Notes is the builder's guide; the owner judges the result on their Local site

## Notes

- Fact (`main`, 2026-12-21, checked against the code at refinement): the hint is one string in `src/n8n-connection/index.js` (L397), shared by the setup dialog's connect step and the page section; it is a plain string today, so a link needs an interpolated element (precedent in `src/setup/config-steps.js`). `tests/js/n8n-connection.test.js` pins its text. The refusal is the `scoped` sentence in `PostQuality_N8n::failure()` (`postquality/includes/class-pqm-n8n.php` L447). The probe (`probe()`, L372) checks the key with a one-item workflow list, then only `POST /workflows/{id}/activate` and `PATCH /credentials/{id}` with an id that cannot exist. A JSON 403 on those two is `scoped`; a 403 on the list call is `proxy`. So a key that lacks a read, create, update, deactivate or delete scope passes today, and one that lacks `workflow:list` reads as a proxy problem.
- Fact (same check): the ten scopes are every n8n endpoint the client calls. Workflows: list (probe, leftovers by name, active list), read (diagnosis, Update workflow, Start over), create, update (PUT), activate, deactivate and delete (rollback, Start over). Credentials: create, update (PATCH, rotation), delete (rollback). No executions, tags, projects, variables or users, and no credential read, list or schema call.
- Fact (same check): the stored probe is read by `PostQuality_N8n::connected()` and re-run only on `POST /n8n/connection` (Connect, Check again). No page load or cron re-runs it. A `scoped` refusal of the stored key replaces its passing probe (story 74), so the site then shows as not connected.
- Fact (2026-12-21, read by an agent in n8n's public source and docs, not measured on a running n8n): the ten names above are the scope strings n8n declares on those routes. n8n's docs table lists only `workflow:activate` for activating and deactivating; the code needs the separate `workflow:deactivate`. The API key settings page is `/settings/api` in every version read. Since n8n 2.14.0 every instance enforces key scopes, on every plan; before, only Enterprise instances did. The All / Read only / Custom choice appears between 2.20 and 2.30; Read only gives the list and read scopes only. The plugin's oldest supported n8n is 2.42.3, so every supported n8n shows the choice. A key's missing scope answers `403 {"message":"Forbidden"}`.
- Fact (same read): in n8n's current source the key's scope is checked before the unknown id is looked up and before the body is validated, so a probe with an id that cannot exist, or with an empty body, tells a missing scope (403) from a present one without changing anything. In the older router (seen at 2.1.2) the body was validated first. Which order n8n 2.42 to 2.5x has was not pinned.
- Fact (same check): the old wording lives in more places than the two above. The sentence "create a key without scope limits" is pinned in `tests/harness/lib/n8n-world.php` and `tests/harness/setup-harness.php`; `postquality/includes/class-pqm-rest-api.php` (L1604) and the key-refused sentence in `class-pqm-n8n.php` (L318) say "Create one in n8n under Settings → n8n API" with no word on scopes. The build decides for each whether it names the scopes or points at the hint.
- Layout guide (no design): the hint keeps its sentence form for the advice and the link. The ten scopes follow as a short list in code style, grouped as n8n groups them (workflow, credential), not as one run-on sentence.
- For the plan: the probe stops at its first refusal today; criterion 4 needs every tested scope tried, so the plan says what that costs in calls and time and how the stored probe rules apply. On the first call, n8n's own refusal is the JSON answer recorded in the Facts above; a firewall that answers JSON could be misread, so the plan pins the test to n8n's exact answer.
- Open question: what does each of the ten routes answer, on the disposable n8n at the tested versions, to a key that lacks its scope and to one that holds it, with an id that cannot exist or an empty body? The build measures this first and records it in `memory/n8n-provisioning.md` before it changes the probe. A scope the check cannot test without changing n8n is listed in the hint, left out of criterion 3, and recorded with its reason.
- Decision (owner, 2026-12-21): the check refuses a key that lacks any of the ten scopes, and the refusal names them. Existing sites meet it when they check again; `docs/release-notes/unreleased.md` gets one line saying why.
- Decision (owner, 2026-12-21): the measurement above is the build's first step, not part of the refinement.
- Decision (owner, 2026-12-21): the agent walks criterion 7 on a disposable n8n, making the three keys there. The owner reads the hint, the link and a refusal on their Local site, and merges. Nothing touches the owner's n8n.
- Decision (owner, 2026-12-21): the plugin does not create the key itself. The only route is n8n's internal login and API key routes. It would put the owner's n8n password (and MFA) through the WordPress site, and it rests on an API n8n does not publish.
- Decision (owner, 2026-12-21): risk medium. The probe decides whether every setup path can start; a wrong reading of a 403 would refuse good keys. The client harness covers the probe's answers.
- Decision (owner, 2026-12-21): the hint carries no sentence for an n8n without a scope choice; every supported n8n offers it. The build records the scope facts in `memory/n8n-provisioning.md`, with a line saying that ADR 0015's "a non-Enterprise key is unscoped" describes n8n before 2.14. The ADR's decision stands and is not rewritten.
- hitl: the owner reads the copy on their Local site and merges.
- Filed 2026-12-21 at the owner's word ("yes, file the scopes hint as a ticket"), after the owner met the scope choice during the dbi services blog setup. Refined 2026-12-21: checked against the code and n8n's public source and validated by agents outside the conversation, approved by the owner.
