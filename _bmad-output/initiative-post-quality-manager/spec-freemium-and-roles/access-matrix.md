# Access matrix — role × feature × tier

Effective access = plugin capability (role columns) **and** plan tier, both read by `PQM_Features::can()` / `why_not()`. On an unlicensed site every Paid row refuses regardless of role. Role refusal is checked first (hidden); plan refusal renders locked with upgrade copy.

## Capabilities (default map)

| Capability | Administrator | Editor | Author | Contributor |
|---|---|---|---|---|
| `pqm_view_reviews` | ✓ | ✓ | ✓ | — |
| `pqm_run_free_agents` | ✓ | ✓ | ✓ | — |
| `pqm_run_paid_agents` | ✓ | ✓ | — | — |
| `pqm_manage_agents` | ✓ | ✓ | — | — |
| `pqm_manage_settings` | ✓ | — | — | — |

Defaults only: role editors remap any capability, per role or per user, and every check follows. Activation and `CAPS_VERSION` bumps (`maybe_upgrade()` on `init`) grant a capability's defaults only while no `manage_options` role holds it (story 42); deactivation keeps caps; uninstall strips them from every role and every user's direct grants.

## Features

| Feature | Tier | Capability | Administrator | Editor | Author | Contributor |
|---|---|---|---|---|---|---|
| Dashboard, Post Reviews, read endpoints (`/posts`, `/reviews`, `/dashboard`, `/post-score`) | Free | `pqm_view_reviews`; `/reviews` and `/post-score` also `read_post` on the post, and `edit_post` when it has a password (bug 153) | ✓ | ✓ | ✓ (own posts only, PQM-69: `/posts` rows and counts by `post_author`; `/reviews`, `/post-score`: a post they wrote or may edit. A role without `edit_others_posts` follows the same rule) | — |
| Trigger Review / Key Takeaways | Free | `pqm_run_free_agents` + `edit_post` on the post (bug 153) | ✓ | ✓ | ✓ (quota, own posts) | — |
| Trigger Score / Apply | Free | `pqm_run_free_agents` + `edit_post` on the post (bug 153) | ✓ | ✓ | ✓ (quota, own posts) | — |
| Trigger Rewrite / Sources / SEO / Audit | Paid | `pqm_run_paid_agents` + `edit_post` on the post (bug 153) | ✓ | ✓ | — | — |
| Insert into Post (Takeaways free, Sources paid) | per command | command's cap + `edit_post` on the post | ✓ | ✓ | Takeaways, own editable posts | — |
| Settings page (open + save) | — | `pqm_manage_settings`, else `pqm_manage_agents` | ✓ | ✓ | — | — |
| Settings: License, n8n Connection, AI Model, AI Prompts & Context, Monthly Quota | — | `pqm_manage_settings` | ✓ | — | — | — |
| Settings: Agent-Specific Overrides, Automated Reviews (render + save) | Paid | `pqm_manage_agents` | ✓ | ✓ | — | — |
| Dashboard cron nudge + dismiss | Paid | `pqm_manage_agents` | ✓ | ✓ | — | — |
| n8n Workflow page, workflow download, webhook save, connection-test `ping` | — | `pqm_manage_settings` | ✓ | — | — | — |
| `POST /save-review`, `POST /ping/{id}` (n8n callbacks) | — | `X-PQM-Token` only; no signed-in path since bug 153 | — | — | — | — |
| `GET /workflow` (n8n import) | — | `pqm_manage_settings` (WP auth) or token | ✓ | — | — | — |

## Command rules

- Registry = whitelist: `review`, `takeaways`, `score`, `apply` (free), `rewrite`, `sources`, `seo`, `audit` (paid). REST `command` enums are its keys (400 otherwise); an unknown command is refused for every caller, cron included. `apply_*` has no entry.
- `POST /trigger-review` is the one trigger path; its route admits any registry capability on a post the user may edit (core's `edit_post`, bug 153), the exact decision runs in the callback, which runs posts only.
- Outside the gate by design: `ping` (runs no agent, `pqm_manage_settings` only); cron (plan half only — no user, no quota; a plan-gated stored `cron_command` skips the whole batch, no fallback).

## Quota

- Subject: anyone lacking `pqm_run_paid_agents` — free-site Editors are exempt though plan-blocked.
- Per user, per calendar month (site timezone), visible; Admin-configured `author_quota`, shipped default 20 (existing installs included), `0` = unlimited.
- Checked after the gate; spent only when n8n answers 2xx to a manual trigger, `score`/`apply` included. Refusals, unreachable n8n, non-2xx answers, Insert into Post and cron never spend.
- Stored as self-resetting user meta `pqm_monthly_usage` (no table, no schema change).

## Plan-locked sections and cron

- On a free site the agent sections render visible but locked (disabled fieldset), for Admins too; stored cron settings keep running.
- Exception: while stored cron is on, the Enable toggle stays live outside the lock as an off-switch only, for `pqm_manage_agents` holders, plan-independent.
- Saves carry every section the saver could not post — role-hidden, plan-locked, or absent from a pro-site POST — from stored values, never defaults.

## Roles tab — the rights matrix (CAP-6, story 42)
- Where: Settings → Roles; rendered and saved for core `manage_options` holders only (never a `pqm_` capability). Pro: editable. Free: the roles' current grants, locked with upgrade copy; Save writes no role; a lapsed license reverts nothing.
- Rows: every role `wp_roles()` returns, custom roles included. Rows of roles holding `manage_options` are fixed with every capability and re-granted on Save (capability-keyed, no role-name check). Columns: the five capabilities above under plain-action labels (View reviews · Run Review and Key Takeaways · Run paid agents · Manage agents · Manage settings), `pqm_` slugs never shown; headline "What each role can do"; nothing finer.
- Save: part of the one Settings form; the roles are written directly with `add_cap`/`remove_cap`, only for the cells the Administrator changed on the form, so a role change made elsewhere after the page loaded survives; nothing is stored in `pqm_settings`. Per-user direct grants are never touched. A save by someone who cannot see the tab, or a programmatic option write, changes no role.
- Activation and upgrade: `register_capabilities()` grants a capability's shipped defaults only when no role holding `manage_options` has it yet (fresh install, capability new in a version); a role set on the tab is never reset.
- Copy: removing `pqm_view_reviews` shows an inline hint that the role loses the plugin menu (no confirm); the paid-agents column notes that holding it lifts the monthly quota.
- Retired by the same story: "View as" (class, toolbar nodes, handler, `user_has_cap` filter, harness); uninstall keeps deleting `pqm_view_as` meta for one release.
