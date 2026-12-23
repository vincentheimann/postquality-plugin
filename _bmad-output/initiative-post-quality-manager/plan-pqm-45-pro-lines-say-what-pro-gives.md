---
title: 'An administrator on the Free plan meets Pro where its value shows, without nagging (PQM-45)'
type: 'feature'
ticket: 'PQM-45'
created: '2026-12-23'
status: 'built'
baseline_revision: 'b4300484fa4e70a8e300a86562eb43fa7a1d37a5'
route: 'oneshot'
route_source: 'pinned'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Where Pro already appears, the copy says little about what Pro gives ("Review and Key Takeaways are included. Get Pro", "Scheduled reviews are available with Pro."), so an administrator cannot judge whether Pro is worth it at that point (PQM-45, its acceptance criteria and its recorded defaults are decided).

**Approach:** Reword the four existing lines, and only them, so each says by outcome what Pro gives at that point and offers one action to `POSTQUALITY_PRICING_URL`: (1) the License line on the Free plan (`Get Pro`), (2) the setup guide's scheduled-reviews notice on a Pro build without a working license (`Get Pro`), (3) the License line of a lapsed Pro license (`Renew Pro`), (4) the link sentence the Pro build appends to the SDK's expired-license notice (`Renew Pro`). No new notice, place, option or user meta. On the Free build no paid agent is named (case-sensitive `\b(Rewrite|Sources|SEO|Audit)\b`); the Pro build's lapse lines may name them, since it holds them.

**Decisions (taken by default, owner's rule of 2026-12-22; the owner may overturn them at the wording look):**
- The words, all true for the code as of the baseline:
  - (1) "Current plan: Free — Review and Key Takeaways are included. Pro adds a rewrite of the post's text, saved as Pending Review until you publish it, a check of the post's claims for sources, a suggested search keyphrase and meta description, reviews on a schedule, and a choice of what each role may do. **Get Pro**"
  - (2) on a site with no schedule: "With Pro, scheduled reviews run every day or every week: first on the posts not reviewed yet, then on those that score low or were reviewed long ago. **Get Pro**"; with a stored schedule: "Scheduled reviews are set up on this site. With Pro you choose how often they run and which posts they pick. **Get Pro**"
  - (3) "Current plan: Free — your Pro license has lapsed. Renewing brings back Rewrite, Sources, SEO and Audit; your overrides, schedules and role settings are kept and apply again. **Renew Pro**"
  - (4) the SDK's own text, then "Renewing brings back Rewrite, Sources, SEO and Audit, with your overrides, schedules and role settings. **Renew Pro**"
- The setup step keeps **Get Pro** on a lapsed site too: its state carries no lapse flag, and adding one is a REST payload change outside this item.

</frozen-after-approval>

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5. Route `oneshot` as the Jira item pins it (four strings in three code files; the tests and harness files that follow the strings are counted apart).

Found while planning (verified in the code, not in the item):
- The setup guide's schedule step is **not shown on the Free build** (`src/setup/steps.js` L577, test "the Free build (story 54): … no schedule step"; `setup_state()` sends no `cron_*` field there). Its Pro line (2) shows on the Pro build while `is_pro` is false: before a license is activated, or after one lapsed. On the Free build the License line (1) is the only place Pro appears (ADR 0014: "One 'Get Pro' section on the Settings page").
- Who sees each line: (1) and (3) sit in the Connection tab's License section, rendered only for `postquality_manage_settings`; (2) is in the setup dialog, mounted only on the n8n Workflow page (capability `postquality_manage_settings`), whose state route `GET /setup` is gated by `check_manage_settings` (setup-harness L155); (4) is the SDK's own sticky notice on the Pro build: the vendored SDK shows sticky notices only to users with `manage_options` (`class-fs-admin-notice-manager.php` `_admin_notices_hook()`, L228–234), on every admin screen, dismissible by default (`add_sticky()`, L480). So (4) is an existing site-wide notice, not in-page copy; this item adds one sentence to it, as AC 1 asks for the four lines, and does not change where or to whom the SDK shows it. Its audience is `manage_options`, an administrator on a default site, not `postquality_manage_settings`: a point for the owner's look.

WordPress.org Detailed Plugin Guidelines, read on 2026-12-23 at developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ (page "Last modified: March 11, 2026"):
- 5 (trialware): "Plugins may not contain functionality that is restricted or locked, only to be made available by payment or upgrade." Upselling is acceptable if it does not hijack the admin experience (guideline 11). Line (1) describes features the Free zip does not contain; nothing in the Free build is locked or greyed (free-build-harness "no locked section, no disabled control").
- 7 (no tracking without consent): the lines are plain links; nothing is sent or counted.
- 11 (no hijacking of the admin dashboard): upgrade prompts "limited, used sparingly", shown in context or mainly on the plugin's settings page; site-wide notices must be dismissible or go once resolved. Line (1) is in-page copy on the plugin's own Settings page; no notice, nothing dismissed, nothing that comes back.
- Lines (2), (3), (4) exist only in the Pro build, which WordPress.org does not host. (2) and (3) are in context, for `postquality_manage_settings` only, one link; (4) is the SDK's existing site-wide notice, dismissible, for `manage_options` (guideline 11: a site-wide notice must be dismissible).

## Plan Change Log

- 2026-12-23, after the quick review: decision (1)'s Rewrite phrase "a rewrite that waits for you to publish it" read as if the post stayed as it was; the template's write-back replaces the text and excerpt and sets Pending Review (readme L53, `src/kit/runs.js` L285). Amended to "a rewrite of the post's text, saved as Pending Review until you publish it", which keeps the decision's own rule (every word true for the code). KEEP: no paid agent named on the Free build.

## Review Triage Log

Quick review (one context-free reviewer, Claude Opus 5.5), four findings:
- medium, patch: line (1)'s Rewrite phrase hid that the post's text is replaced and set to Pending Review. Reworded (Plan Change Log), in the admin line, both harnesses and the release notes.
- low, patch: render-matrix's new AC3 check was named "no Pro line" while an Editor on a Pro build without a license still sees the feature gate's "Available with Pro…" notes (pre-existing, rows above it). Check renamed and scoped to the License lines, its comment corrected. The gate's notes are outside this item ("Must not change: the feature gate"); the Free build has none.
- medium, record: line (4) is a site-wide SDK notice for `manage_options`, closed the `[VERIFY]` above with the SDK's lines. Kept the sentence (AC 1 owns the four lines; no new notice); named for the owner's look.
- low, patch: the Jest Free-build comment said more than its assertion; comment narrowed to the step list and the last step.

## Verification

**Commands:**
- `php -l` on the three touched PHP files -- expected: no syntax errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: every harness passes, with free-build-harness's Pro count at 2 and render-matrix/setup-harness on the new strings
- `npm run test:unit`, `npm run lint:js` -- expected: green, with the setup step's Pro line shown to an administrator without Pro, absent on a Pro site and for a role without `postquality_manage_agents`
- `php bin/build-free.php build/free` -- expected: the Free build strips (2)'s state, (3) and (4); CI's Plugin Check on the Free build stays green

**Manual checks (owner's look):**
- The four lines on a Free and a Pro build, on a Local site the owner names; the owner approves the wording (AC 7).
