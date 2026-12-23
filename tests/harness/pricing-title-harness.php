<?php
/**
 * PQM-26 — the SDK's hidden pricing page gets a title. The page is registered under no menu
 * (menu config 'pricing' => false), so core finds no title and admin-header.php passes null to
 * strip_tags() (PHP 8.1 deprecation). The Pro-only guard sets the title on that page's own load
 * hook. WP stubs, no WP install, no Freemius SDK. Rows: the hook is registered for that page
 * only; the title is set when core found none and left alone when it did; the slug matches the
 * menu config; postquality.php hooks the guard on admin_menu inside the premium block.
 * Run: php pricing-title-harness.php
 */

define('ABSPATH', __DIR__ . '/');

$GLOBALS['tw'] = ['hooks' => []];
function add_action($tag, $cb, $priority = 10, $args = 1) { $GLOBALS['tw']['hooks'][] = [$tag, $cb, $priority]; }
/* Core's own rule for a page registered with an empty parent: 'admin_page_' . slug. */
function get_plugin_page_hookname($slug, $parent) { return 'admin_page_' . $slug; }

require __DIR__ . '/lib/wp-stubs.php';
require dirname(__DIR__, 2) . '/postquality/includes/class-pqm-license.php';

$main = (string) file_get_contents(dirname(__DIR__, 2) . '/postquality/postquality.php');

/* ─── Row 1: the load hook is registered for the pricing page, and only it ─ */
echo "Row 1 — register_pricing_title__premium_only() hooks the pricing page's load hook\n";
PostQuality_License::register_pricing_title__premium_only();
$hooks = $GLOBALS['tw']['hooks'];
check('exactly one hook', count($hooks) === 1);
check("on load-admin_page_postquality-dashboard-pricing", ($hooks[0][0] ?? '') === 'load-admin_page_postquality-dashboard-pricing');
check('its callback is the title setter', ($hooks[0][1] ?? null) === [PostQuality_License::class, 'set_pricing_title__premium_only']);

/* ─── Row 2: the title ───────────────────────────────────────────────── */
echo "Row 2 — the title is set where core found none, and kept where it did\n";
unset($GLOBALS['title']);
PostQuality_License::set_pricing_title__premium_only();
check('a non-empty string title', isset($GLOBALS['title']) && is_string($GLOBALS['title']) && $GLOBALS['title'] !== '');
check('it names the page', str_contains($GLOBALS['title'], 'Pricing'));
check('strip_tags() on it raises nothing', is_string(strip_tags($GLOBALS['title'])));
$GLOBALS['title'] = 'Already there';
PostQuality_License::set_pricing_title__premium_only();
check('an existing title is left alone', $GLOBALS['title'] === 'Already there');

/* ─── Row 3: the slug is the SDK's ───────────────────────────────────── */
echo "Row 3 — the slug is the menu slug plus -pricing, as postquality.php configures it\n";
preg_match("/'menu'\\s*=>\\s*\\[\\s*(?:\\/\\/[^\\n]*\\n\\s*)*'slug'\\s*=>\\s*'([^']+)'/", $main, $m);
check('menu slug found in postquality.php', !empty($m[1]));
check('PRICING_PAGE = menu slug . -pricing', ($m[1] ?? '') . '-pricing' === PostQuality_License::PRICING_PAGE);
check("the SDK's pricing item stays hidden ('pricing' => false)", (bool) preg_match("/'pricing'\\s*=>\\s*false/", $main));
check('the pricing_url filter still answers null for the SDK probe', str_contains($main, "null === \$url ? null : POSTQUALITY_PRICING_URL"));

/* ─── Row 4: wired on admin_menu, inside the premium block ───────────── */
echo "Row 4 — postquality.php hooks the guard on admin_menu inside is__premium_only()\n";
$wire = "add_action('admin_menu', ['PostQuality_License', 'register_pricing_title__premium_only']";
$pos  = strpos($main, $wire);
check('the guard is hooked on admin_menu', $pos !== false);
$open = strrpos(substr($main, 0, (int) $pos), 'if ( postquality_fs()->is__premium_only() ) {');
$close = strpos($main, "\n}\n", (int) $pos);
check('inside the premium block (opened before, not yet closed)', $open !== false && $close !== false && $open < $pos
    && !str_contains(substr($main, $open, $pos - $open), "\n}\n"));

harness_exit();
