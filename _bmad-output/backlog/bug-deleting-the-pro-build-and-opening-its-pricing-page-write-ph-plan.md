---
title: 'The SDK pricing page gets a title (no strip_tags() deprecation)'
type: 'bugfix'
ticket: 'PQM-26'
created: '2026-12-23'
status: in-review
route: 'oneshot'
route_source: 'pinned'
review: 'none'
review_source: 'auto'
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** With debugging on, opening `admin.php?page=postquality-dashboard-pricing` on PHP 8.1 logs `strip_tags(): Passing null` from core's `admin-header.php`, and the tab has no title. The acceptance criteria are those of Jira PQM-26.

**Approach:** A Pro-only guard in the plugin's own code sets `$title` on that page's load hook. The one-request deletion warnings are accepted and reported upstream.

## Boundaries & Constraints

**Never:** edit `vendor/freemius/`; change the `pricing_url` filter, the uninstall's clean-up, or any permission or nonce check; suppress with `@` or change error reporting.

</frozen-after-approval>

## Root cause (traced before the change)

- **Pricing page.** `Freemius::add_submenu_items()` (class-freemius.php ~19002) registers the page through `add_submenu_item()` with `show_submenu` false (`'pricing' => false`, postquality.php). `embed_submenu_items()` (~19076) then calls `add_submenu_page( '', $page_title, ... )` with an EMPTY parent slug. Core's `get_admin_page_title()` finds a title only through a parent's menu or submenu entry, so `$title` stays null and `admin-header.php` hands null to `strip_tags()`. The SDK does pass a page title; core cannot use it for a parentless page. Not an SDK bug to patch: the plugin can supply `$title` on the page's `load-` hook, which runs before the header.
- **One-request deletion** (`wp plugin uninstall <pro> --deactivate`): inside the SDK only (`Freemius::remove_sdk_reference()` -> `fs_fallback_to_newest_active_sdk()` leaves `$fs_active_plugins` without `plugins`; the uninstall in the same request then loops over it). The plugin's own `PostQuality_Activator::uninstall()` is not in the trace. Accepted on the record, per the item's default, once the Plugins-screen path is clean; that path could not be run by this agent (no Local run), so it stays the owner's look.

## Code Map

- `postquality/includes/class-pqm-license.php` -- `PRICING_PAGE`, `register_pricing_title__premium_only()`, `set_pricing_title__premium_only()`.
- `postquality/postquality.php` -- one `add_action( 'admin_menu', ... , 99 )` inside the existing `is__premium_only()` block.
- `tests/harness/pricing-title-harness.php` -- new; fails without the guard.

## Implementation Notes

Built from the workspace root by a delegated agent, skill not rendered (a oneshot of under 100 lines; this plan follows the house format by hand), plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5. The Local runs of acceptance 1 were not possible for an agent: they are the owner's look.
