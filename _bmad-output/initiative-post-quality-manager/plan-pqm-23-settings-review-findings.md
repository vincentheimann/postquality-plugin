---
title: 'Findings: PQM-23, the tabbed Settings page, UX and behaviour review'
created: '2026-12-23'
note: 'Companion of plan-pqm-23-settings-review.md, not a plan. Shape of story-ai-prompts-context-ux-review-findings.md. Status: proposed; the owner approves it (criterion 1).'
---

# Findings: the tabbed Settings page (PQM-23)

One read-only pass from the code on 2026-12-23, on `origin/main` at `d26af72` (pull request #212 merged: the License line and the model list are read there). No WordPress site was opened, no screenshot was taken and no AI call was made, so every row's evidence is a file and a line. Paths are relative to the repository root; `admin` is `postquality/admin/class-pqm-admin.php` with this branch's line numbers. Read with `docs/north-star.md` (it wins), `docs/brand.md` and the audit of PQM-11 (`_bmad-output/backlog/spike-north-star-findings.md`), whose findings are cited here, not repeated.

**Severity:** *blocks* = a person cannot do what they came for; *misleads* = the screen says or does something other than what the person expects; *polish* = works, could read or behave better. **Type:** *defect* = the code is wrong against its own words or a standard; *design* = a choice for the owner.

## Sanitisation and permissions (read first)

- **No permission hole.** The sanitizer carries every section the saver could not see or that the plan locks (admin L523-559, L572-610), the Roles tab writes roles only for `manage_options` on a Pro site with the tab's marker (L651-655), and `options.php` asks the same capability that opens the page (L489-502). `tests/harness/sanitize-matrix-harness.php` covers each case.
- **Three sanitisation holes, fixed here** (S1-S3). Each needs a forged request from a user who may save Settings, with a valid nonce; nothing leaks, but S2 can spend money and S3 can stop an agent from running.

## The page as each role sees it (from `render_settings()`, admin L859-1191; locked by `render-matrix-harness.php`)

| Build, plan | Administrator | Editor (default caps) | Administrator whose role lost the plugin caps |
|---|---|---|---|
| Free build | Connection, AI, Usage & Limits | no Settings page (menu needs `manage_options`) | the page opens with no tab and a Save button (T4) |
| Pro build, no license | Connection, AI (overrides locked), Automation (locked; an off-switch while a free-runnable schedule is on), Usage & Limits, Roles (locked) | AI (overrides locked), Automation (locked) | Roles (locked) |
| Pro build, licensed | the five tabs, all live | AI (overrides only), Automation | Roles |

This matches the access matrix; nothing here proposes to change it.

## Findings

| # | Tab | Seen as | Element | What is wrong | Evidence | Severity | Fix in one sentence | Type | Disposition |
|---|---|---|---|---|---|---|---|---|---|
| S1 | all (save) | Admin, any plan | `blog_profile`, `notification_url`, `custom_model` | A field posted as an array (`name="…[blog_profile][]"`) made `array_key_exists()` or `esc_url_raw()` throw a TypeError: the save answered 500. | admin L521, L536-537, L547 | polish (forged request only) | Read a non-scalar field as empty. | defect | **Fixed here**, sanitize-matrix rows |
| S2 | Automation | Admin or Editor, Pro | Batch Size, Min Score Threshold, Max Result Age | The sanitizer did not hold the ranges the fields declare (1-20, 0-100, 1-365): a forged batch of 5,000 starts 5,000 paid runs per schedule, an age of 0 re-runs every post every time. | admin L586-592; fields L1410-1442; `class-pqm-cron.php` L123-133 | polish (forged request only) | Clamp each value to its field's range. | defect | **Fixed here**, sanitize-matrix rows |
| S3 | AI | Admin or Editor, Pro | Temperature | Not held to 0-1: a forged 5 is refused by the provider on every run of that agent; a forged `1e999` is stored as INF and breaks the payload's JSON. Reached only on models that take a temperature (Sonnet 4.6, Haiku 4.5). | admin L628; `pqm-functions.php` L236-238 | polish (forged request only) | Clamp to 0.0-1.0. | defect | **Fixed here**, sanitize-matrix rows |
| F1 | AI | Admin, both builds | "What Each Agent Sends to Claude", Reasoning Effort column | Showed the stored key (`xhigh`, `max`) while the select above says "Extra high — most thorough". | admin L2065-2066 (was `$params['output_config']['effort']`) | polish | Print the select's label from one `effort_labels()`. | defect | **Fixed here**, render-matrix rows |
| F2 | AI | Admin, Free build | AI Prompts & Context intro | "so reviews and rewrites fit your site": the Free build has no Rewrite. | admin L1064 | misleads | Say the texts go with "the commands named under each one", which the hints below name per build. | defect | **Fixed here**, render-matrix row |
| F3 | Automation | Admin or Editor, Pro | Command hint | "Posts are picked by their latest result" hid that a run takes published posts never run first, only from the Posts list, oldest result next. | admin L1424; `class-pqm-db.php` L577-605 | misleads | Say which posts a run takes, as the query does. | defect | **Fixed here**, render-matrix row |
| A1 | AI | Admin or Editor, Pro | Agent box `<summary>` | `outline: none` removed the keyboard focus ring; nothing replaced it (WCAG 2.4.7). | `admin/css/pqm-admin.css` L39 | blocks (a keyboard user) | Drop it and add a `:focus-visible` outline like the page's other frames. | defect | **Fixed here**, render-matrix CSS row |
| A2 | AI | Admin or Editor, Pro | Agent box icon | The dashicon span was exposed to screen readers. | admin L1224 | polish | `aria-hidden="true"`, as the lock icons have. | defect | **Fixed here**, render-matrix row |
| B1 | all (save) | Admin or Editor, Pro, schedule on | Save | Every save that changes the option re-schedules Automated Reviews from now: a batch starts at once and the daily or weekly clock restarts, even when only the notification URL or an agent's instructions changed. Up to Batch Size paid runs, unannounced. | admin L739-752; `class-pqm-cron.php` L46-61 | misleads | Re-schedule only when a `cron_*` value changed. | design | Proposed item 1 |
| B2 | Automation | Admin or Editor, Pro | Min Score Threshold | A post below the threshold is reviewed again on every schedule even when nobody edited it: paid runs that cannot say anything new, and the same low score confirmed again and again ("without anyone feeling watched", North Star vision). | `class-pqm-db.php` L577-605 (no `post_modified` test) | misleads | Skip a post not modified since its latest result. | design | Proposed item 2 |
| B3 | AI | Admin | Default Model, Custom | Custom with an empty ID saves without a word and runs Sonnet 5.5; no Settings save ever raises a notice (L913 prints errors no code adds), so every correction is silent. | admin L544-548, L913; `pqm-functions.php` L199-202 | misleads | Refuse or flag the empty ID with a settings error. | design | Proposed item 3 |
| B4 | AI | Admin | "What Each Agent Sends to Claude" | Shows the saved values; after a model change it is stale until Save. | admin L2040-2075 | polish | — | design | **Declined:** Save is the commit point (plugin `AGENTS.md`, lesson 2026-07-23), and the table says what is sent now. |
| B5 | all | any | Save notice | "they apply on the next command. No n8n re-import needed." also after a Roles change, which applies at once. | admin L908 | polish | One plain line that holds for every tab. | design | Proposed item 4 |
| L1 | AI | Admin, both builds | "Agnostic Scoring Framework" notice | Jargon ("Agnostic", "E-E-A-T" never spelled out) and "All posts are evaluated" frames the post as graded: fails the North Star test (principle 4). Not covered by PQM-11. | admin L1065-1068 | misleads | Say what the four pillars help the author see, in plain words. | design | Proposed item 4 |
| L2 | AI | Admin | Editorial Standards hint and empty fallback | "The voice and rules every post follows", fallback "professional yet accessible". | admin L1083, L1086, L1130 | misleads | — | design | Covered by PQM-11 F2 (its proposed item 2) |
| L3 | Usage & Limits | Admin, Pro | Quota hint | "users without the paid-agents capability" names a capability; the Roles tab calls it "Run paid agents". Who is capped at all is PQM-11 F6. | admin L1170 | polish | Name the Roles tab's column. | design | PQM-25 (copy names what the user does not see); policy: PQM-11 F6 |
| L4 | Connection | Admin | Webhook Token hint | Header names and "Header Auth credential" on a row that is only a link. | admin L1021 | polish | — | design | PQM-25 |
| L5 | Connection | Admin | Notification URL hint | Does not say what is posted (title, link, grade) nor that scheduled runs post too; "Teams" not checked against the report's format. | admin L1030 | misleads | — | design | PQM-11 F8 (its proposed item 4) |
| L6 | Automation | Admin or Editor, Pro | Heading "Automated Reviews (Cron)" | "Cron" is a developer word. | admin L1361 | polish | — | design | PQM-25 |
| L7 | AI | Admin or Editor, Pro | Additional Instructions hint | "Added to the agent's core JSON instructions." | admin L1283 | polish | — | design | PQM-25 |
| L8 | AI | Admin or Editor, Pro | Effort "Max — no limits" | The request still carries `max_tokens`; "no limits" overstates. | admin L2031; `pqm-functions.php` L231-260 | polish | Describe what Max does, not a limit it lacks. | design | Proposed item 4 |
| L9 | AI, Automation, Roles | any, Pro without license | Locked notes | "Upgrade to …" with no link. | admin L1207, L1365-1367, L1465 | polish | — | design | **Declined:** the License line is the one upsell (story 44 decision, admin L948-949) |
| T1 | tab order | Admin | Connection first | The first tab opens on read-only rows (License, URL, Token) and one field; AI, the most edited, is second. | admin L877-895 | polish | — | design | Owner's choice, no item |
| T2 | AI | Admin, Pro | Tab length | Four sections in one tab (AI Model, AI Prompts & Context, the agent table, Overrides); the Editorial Standards, a writing matter, sit under "AI". PQM-28, PQM-22 and PQM-24 change this tab again. | admin L1037-1146 | polish | — | design | Owner's choice; re-check after PQM-28 (this item is linked "blocked by" it) |
| T3 | all | Editor or Admin, Pro without license | Save button | On an Editor's page every control is locked, yet Save shows; Save also posts every tab, so a change left on another tab is saved unseen. | admin L1188; L1211, L1383 | polish | Hide or explain Save when nothing on the page can change. | design | Proposed item 5 |
| T4 | — | Admin whose role lost `postquality_manage_settings`, Free build | the page | The page opens (`manage_options`) with no tab and a Save button, no sentence. | admin L489-502, L877-895 | blocks (rare) | One sentence: which role can change these settings. | design | Proposed item 5 |
| T5 | tabs | any | tab bar | Roving tabindex, arrows with RTL, Home and End, `aria-controls`, a panel opens for an invalid field, the hash survives the save. | `admin/js/pqm-admin.js` L46-118 | — | — | — | No finding (kept) |
| T6 | tabs | any | unsaved changes | Switching tabs keeps every change (one form); leaving the page asks first. Nothing marks which tab holds an unsaved change. | `pqm-admin.js` L129-153 | polish | — | design | Owner's choice, no item |
| T7 | tabs | any | page opened with a `#tab-…` hash | An inline script hides every panel until `pqm-admin.js` runs; if that file fails to load or throws first, the page shows no panel at all. | admin L937-940; `admin/css/pqm-admin.css` L17 | blocks (edge) | Let the panels show again when the script has not run, for example with a CSS animation delay. | defect | Proposed item 5 |
| A3 | AI | Admin | Custom model ID field | Its hint is not tied to it (`aria-describedby`). | admin L1050-1056 | polish | — | defect | Proposed item 6 |
| A4 | AI, Automation, Roles | any, Pro without license | Locked fieldsets | No legend: a screen reader meets dimmed controls without the reason, which sits above, outside. | admin L1211, L1383, L1466 | polish | — | defect | Proposed item 6 |
| A5 | AI | Admin or Editor, Pro | Effort and Temperature after a model change | The rows lock and their hints swap without any announcement. | `pqm-admin.js` L260-283 | polish | — | design | Proposed item 6 |
| P2 | AI | Admin, fresh site | Default Model | The default, Sonnet 5.5, sits under "Earlier models" since #212. | `pqm-functions.php` L38, L129 | misleads | — | design | Recorded by PQM-42 (default kept, decision of 2026-12-22); no item |

**Counts:** 32 rows with a finding (T5 is a pass): 3 *blocks*, 9 *misleads*, 20 *polish*. Fixed here: 8 (S1-S3, F1-F3, A1, A2). Declined with a reason: 2 (B4, L9). Covered elsewhere: 8 (L2-L7 by PQM-11 or PQM-25, T2 by PQM-28, P2 by PQM-42). Owner's choice without item: 2 (T1, T6). The rest go to the six proposed items.

## North Star test (criterion 3)

Every label and hint was read against "after this, will the author want to write more, or less?" and the five refusals. The ones that fail are L1 (grading frame), L2 and L5 (PQM-11 F2, F8), B2 (the same post re-scored without a change) and the quota policy (PQM-11 F6). The rest are neutral setup words.

## Proposed new Jira items (none created; the session files them)

1. **Saving Settings starts no scheduled batch unless the schedule changed.** B1. Estimate 2.
2. **Scheduled reviews skip a post unchanged since its latest result.** B2; a product choice. Estimate 3.
3. **Settings says when it corrected or refused a value** (Custom with no ID first). B3. Estimate 2.
4. **The Settings page's own words pass the North Star test** (the pillars notice, "Max — no limits", the save notice). L1, L8, B5. Estimate 1.
5. **A Settings page with nothing to change says so, and never shows no panel.** T3, T4, T7. Estimate 2.
6. **Settings screen-reader pass** (Custom ID hint, locked-section legends, announced lock changes). A3, A4, A5. Estimate 1.

## What could not be judged without the screen

Narrow screens and how each tab wraps; another language (German labels in the tab bar, the long License line of #212 on a phone); contrast of the locked sections at 55 % opacity; what a screen reader actually announces; the visual tab order; the notification's format in Teams. These are the owner's walk (criterion 4): Administrator and Editor, Free build and licensed Pro build, a site in another language.

## Owner's approval

- Findings approved, changed or rejected, with the date: _pending_
- Items filed from the list above, with their keys: _pending_
- Walk on the built zips (criterion 4): _pending_
