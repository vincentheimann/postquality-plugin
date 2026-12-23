---
title: "The privacy policy says what deleting the plugin leaves of Freemius's record"
type: 'feature'
ticket: 'PQM-18'
created: '2026-12-23'
status: 'built'
route: 'oneshot'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: []
baseline_revision: '4ba5f23650e77e5985e2a41ce2ba81d36af89c5e'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** `docs/policies/privacy.md` (§ 1, "What the plugin stores on your site") says what deleting the plugin removes but not what it leaves: Freemius's record `fs_accounts`, one WordPress option shared by every Freemius-powered plugin or theme on the site, which the plugin leaves alone on purpose (owner, 2026-11-11).

**Approach:** Right after the sentence on what deleting removes, two short sentences say that `fs_accounts` stays, that every Freemius-powered plugin or theme on the site shares it, that after an opt-in or a license activation it holds the name and email address of the connected Freemius account and the license key if one was activated (option (b), recommended in PQM-18, taken by default), and that the site owner can delete it once no other such product is installed. "Freemius", never "SDK"; nothing says the plugin or Freemius deletes it. The "Last updated" date stays the day of the change (2026-12-23, set by PQM-33 in the same branch) and `docs/release-notes/unreleased.md` gets one line.

</frozen-after-approval>

## Implementation Notes

- Oneshot: two text files (`docs/policies/privacy.md`, `docs/release-notes/unreleased.md`), a few lines, no code, schema, REST or template change.
- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5. Built on the same branch as PQM-33, right after it, so the date and the release-notes file are written once.
- Each thing the sentences say, read in the vendored SDK 2.13.5 (`postquality/vendor/freemius/includes/`) on 2026-12-23:
  - one option for every product: `config.php` L247–250 names it `fs_accounts`; `class-fs-garbage-collector.php` L84–111 keys each product inside it by slug, id or file.
  - name and email after an opt-in or a license activation: `class-freemius.php` `_store_user()` L19942–19953 stores the connected user under `users`; `entities/class-fs-user.php` L20–32 (`email`, `first`, `last`).
  - the license key: `_store_licenses()` (`class-freemius.php` L19877–19931) stores, under `all_licenses`, the license entity, whose `secret_key` is `entities/class-fs-plugin-license.php` L83.
  - deletion leaves it: `_uninstall_plugin_hook()` L9837–9880 and `_uninstall_plugin_event()` delete nothing (L9773: "@todo Decide if we want to delete plugin information from db"); `PostQuality_Activator::uninstall()` touches no `fs_*` option.
- Not said, on purpose: the account's API keys and the install's keys (option (c), not taken); the deactivation answer (the plugin's `forget_feedback_unless_sharing` removes it at deletion unless the site shares usage data; option (b) leaves it out); the garbage collector that removes this plugin's entries four weeks after its last load when another Freemius product stays active (`class-fs-garbage-collector.php` L226–231): acceptance 1 says nothing claims the record is deleted.
- Freemius's own documentation: its GDPR page (`/help/documentation/wordpress-sdk/gdpr-compliance/`, read 2026-12-23) says nothing about what the SDK keeps on a site. Every statement rests on the SDK's source; the gap is an owner question at the pull request.

## Plan Change Log

## Review Triage Log

- Pass 1 (quick lens): 2 findings; high 0, medium 0, low 2, false 0, maybe-false 0.
  1. low, defer -- the in-plugin Policy Guide text and readme.txt L65 do not carry the new fact; PQM-18's acceptance 3 forbids changing them here. Deferred-work entry; owner question at the pull request.
  2. low, rejected (wording for the owner's look) -- "you can delete it" does not say how (WP Admin has no screen for an option; WP-CLI `wp option delete fs_accounts` or a database tool). Saying how is a new instruction the item does not ask for; raised as an owner question at the pull request.

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" > /dev/null || echo "FAIL $f"; done` -- expected: no FAIL line (the policy is read by `policy-payload-harness.php`).

**Manual checks (if no CLI):**
- Owner's look: the two sentences after "Deleting the plugin (not just deactivating it) removes …" in `docs/policies/privacy.md`; the owner approves the wording at the pull request.
