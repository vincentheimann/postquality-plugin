# Plan PQM-89 + PQM-96: deleting the plugin's data clears every scheduled event, and on a network only the site's own part

Route: full (deleting data is never a small change; more than three files). Files: `postquality/includes/class-pqm-activator.php`, `class-pqm-danger-zone.php`, `src/danger-zone/index.js`, `tests/harness/stored-names-harness.php`, `danger-zone-harness.php`, `tests/js/danger-zone.test.js`, `docs/policies/privacy.md`, `docs/local-verification.md`, `memory/freemium-and-roles.md`, one release note.

## What the code does today (read on origin/main at 83efd4f)
Every hook the plugin can schedule: `postquality_cron_review_posts` (recurring, no arguments; old name `pqm_cron_review_posts`), `postquality_check_workflow` (single, no arguments), `postquality_cron_send_next` (single, arguments `[ post ids, command ]`). `uninstall()` cleared the first two; the third was cleared by deactivation only (and, since PQM-16, by the Danger Zone before it called `uninstall()`). WordPress: `wp_clear_scheduled_hook` "Unschedules all events attached to the hook with the specified arguments" and "If the arguments do not match exactly, the event will not be found"; `wp_unschedule_hook` "Unschedules all events attached to the hook."
User meta is one table for a whole network. Core registers the view-preferences meta as `$wpdb->get_blog_prefix() . 'persisted_preferences'`, so each site has its own key (this corrects the item's wording: it is per site, not one network-wide meta). Keys with no site prefix (`postquality_monthly_usage`, `postquality_feedback_dismissed`, `postquality_cron_nudge_dismissed`, the retired `pqm_view_as`, old names) are shared by all sites. Capabilities and roles are per site; term meta is a per-site table.

## Steps
1. PQM-89: `uninstall()` calls `wp_unschedule_hook( 'postquality_cron_send_next' )`; the Danger Zone's own call goes (the one removal list is the activator's). Harness: premise row (clearing by name alone finds nothing), every hook gone, another plugin's events stay, old review name gone.
2. PQM-96: `uninstall()` (network-wide, unchanged result) and new `uninstall_site()` share one private `remove_all( $network_user_meta )`. `uninstall_site()` passes `! is_multisite()`, so on a network the per-user meta without a site prefix stays. The Danger Zone calls `uninstall_site()`.
3. The screen says what it does on a network: description, the "stays" list, the count line, and the success message (`summary()` gains `multisite`; no counter is claimed cleared).
4. Harness rows: single site unchanged; network, two sites and one shared user (site A's delete leaves site B's scope, the user's other scopes, the network-wide meta); network deletion removes all; malformed meta; legacy names; no unbounded user load.
5. Privacy policy sentence, memory note, owner's-look line, release note.

## Decisions taken by default (the owner may overturn)
- Network-wide user meta is never removed by a site's action, not even when it is the last site cleaned (needs a count of sites; safe side: delete less). Only plugin deletion removes it.
- The action is not refused on a network and does not need `manage_network_options`: its site-scoped effect is the least-privilege answer the item allows (criterion 1, first option).
- Multisite stays unsupported (readme unchanged); no multisite walk (no network sandbox).

## Out of scope
When events are scheduled (PQM-76/77), multisite support as a whole, removing the view preferences of the other sites on a network deletion (named, not built).

## Implementation Notes
Built from the workspace root by a delegated agent, skill rendered by hand: not rendered, this plan follows the repository's plan format by hand; plan checkpoint passed by default on the owner's word of 2026-12-23, model Sonnet 5.5.
