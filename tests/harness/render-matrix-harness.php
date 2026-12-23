<?php
/**
 * Render harness for story 5 — covers the render-level I/O matrix rows:
 * which Settings sections appear per capability set, and the locked
 * fieldsets + upgrade copy per plan state. WP stubs, no WP install.
 */

define('ABSPATH', __DIR__ . '/');

$GLOBALS['tw'] = ['caps' => [], 'pro' => false];

/* ─── Harness-specific WP stubs (the shared world is lib/wp-stubs.php) ── */
/* Ticket 12: add_filter records its calls (WP's real arity) so a hook's callback is asserted, not grepped. */
$GLOBALS['tw_filters'] = [];
function add_filter($hook_name, $callback, $priority = 10, $accepted_args = 1) {
    $GLOBALS['tw_filters'][] = [$hook_name, $callback, $priority, $accepted_args];
    return true;
}
function register_setting($option_group, $option_name, $args = []) {}
function plugin_dir_url($f) { return ''; }
function plugin_basename($f) { return basename($f); }
/* Kept local: the rows mutate two globals the checks read — tw_settings (merged over the stored postquality_settings) and tw_options
   (the other options, written by update_option()/delete_option() below). */
function get_option($k, $d = false) { if (isset($GLOBALS['tw_options'][$k])) { return $GLOBALS['tw_options'][$k]; } return $k === 'postquality_settings' ? array_merge(['n8n_webhook_url' => 'https://n8n.example/webhook'], $GLOBALS['tw_settings']) : $d; }
function get_users($args) { return []; } // PQM-16: the Danger Zone tab counts the quota counters
function current_user_can($cap) { return in_array($cap, $GLOBALS['tw']['caps'], true); }
function apply_filters($tag, $value) { return $tag === 'postquality_is_pro' ? $GLOBALS['tw']['pro'] : ($tag === 'postquality_ping_callback_wait' ? 0 : $value); } // story 2: the stub plays the callback before the reply
function get_locale() { return 'en_US'; }
function switch_to_locale($l) { return false; } // already the site locale
function restore_previous_locale() { return false; }
function esc_textarea($s) { return (string) $s; }
function wp_kses_post($s) { return (string) $s; }
/* Story 27: the tab-hash guard prints inline under the tab bar. */
function wp_print_inline_script_tag($data, $attributes = []) { echo "<script>$data</script>"; }
function admin_url($p = '') { return '/wp-admin/' . $p; }
function settings_fields($g) { echo "<!-- settings_fields:$g -->"; }
function settings_errors($setting = '', $sanitize = false, $hide_on_update = false) { $GLOBALS['tw_settings_errors_for'][] = $setting; }
function submit_button() { echo '<input type="submit" />'; }
function checked($a, $b = true) { if ((string) $a === (string) $b) { echo " checked"; } }
function selected($a, $b = true) { if ((string) $a === (string) $b) { echo " selected"; } }
function disabled($a, $b = true) { if ($a == $b) { echo " disabled"; } }
function rest_url($p = '') { return '/wp-json/' . $p; }
function wp_create_nonce($a = '') { return 'nonce'; }
function get_current_user_id() { return 1; }
function get_user_meta($u, $k, $s) { return ''; }
function update_user_meta($u, $k, $v) { return true; }
function wp_date($f, $ts = null) { return gmdate($f, $ts ?? time()); }
function wp_timezone() { return new DateTimeZone('UTC'); }
function load_plugin_textdomain(...$a) {}
function is_admin() { return true; }
function wp_next_scheduled(...$a) { return false; }
function wp_schedule_event(...$a) { return true; }
function wp_clear_scheduled_hook(...$a) {}
function home_url($p = '') { return 'https://example.com' . $p; }
/* The workflow version report: written by the ping, read by the status block (kept local with get_option(): same tw_options global). */
function update_option($k, $v, $autoload = null) { $GLOBALS['tw_options'][$k] = $v; return true; }
function add_option($k, $v, $deprecated = '', $autoload = null) { return isset($GLOBALS['tw_options'][$k]) ? false : update_option($k, $v, $autoload); }
function delete_option($k) { unset($GLOBALS['tw_options'][$k]); return true; }
define('MINUTE_IN_SECONDS', 60);
function human_time_diff($from, $to = 0) { return round((($to ?: time()) - $from) / 3600) . ' hours'; }

/* Story 23: the Pattern field lists published wp_block posts holding a List. */
$GLOBALS['tw_patterns'] = []; // id => [title, status, content]
$GLOBALS['tw_settings'] = []; // merged over the stored postquality_settings
function get_posts($args) {
    $out = [];
    foreach ($GLOBALS['tw_patterns'] as $id => [$title, $status, $content]) {
        if ($args['post_type'] === 'wp_block' && $status === $args['post_status']) {
            $out[] = (object) ['ID' => $id, 'post_title' => $title, 'post_content' => $content];
        }
    }
    return $out;
}
function parse_blocks($content) {
    $list = ['blockName' => 'core/list', 'innerBlocks' => []];
    return [
        'group-with-list' => [['blockName' => 'core/group', 'innerBlocks' => [$list]]],
        'paragraph-only'  => [['blockName' => 'core/paragraph', 'innerBlocks' => []]],
        'list'            => [$list],
    ][$content] ?? [];
}

/* Story 42: the Roles tab lists the site's roles (display names translated). */
class WP_Role {
    public $name;
    public $capabilities;
    public function __construct($name, $capabilities = []) { $this->name = $name; $this->capabilities = $capabilities; }
    public function has_cap($cap) { return !empty($this->capabilities[$cap]); }
}
$GLOBALS['tw_roles'] = []; // slug => [display name, capabilities]
function wp_roles() {
    $roles = (object) ['role_objects' => [], 'role_names' => []];
    foreach ($GLOBALS['tw_roles'] as $slug => [$name, $caps]) {
        $roles->role_objects[$slug] = new WP_Role($slug, $caps);
        $roles->role_names[$slug] = $name;
    }
    return $roles;
}
function translate_user_role($name, $domain = 'default') { return "[$name]"; } // marks the translated label

require __DIR__ . '/lib/wp-stubs.php'; // runner, WP classes, the common stubs, fs-stub.php

/* ─── Load the plugin bootstrap (defines postquality_* helpers, loads classes) ── */
require dirname(__DIR__, 2) . '/postquality/postquality.php';

/* ─── Helpers ────────────────────────────────────────────────────────── */
function render_for(array $caps, bool $pro): string {
    $GLOBALS['tw'] = ['caps' => $caps, 'pro' => $pro];
    ob_start();
    PostQuality_Admin::render_settings();
    return ob_get_clean();
}

/* 'AI Model' as a bare substring collides with the per-agent option label
 * "Default (use the AI Model above)" — match the section heading instead. */
$admin_sections  = ['n8n Connection', '>AI Model</h2>', 'AI Prompts & Context', 'Monthly Quota'];
$editor_sections = ['Agent-Specific Overrides', 'Automated Reviews (Cron)'];
$locked_fieldset = '<fieldset disabled class="pqm-locked-section">';
$upgrade_overrides = 'Available with Pro. Upgrade to unlock per-agent overrides';
$upgrade_cron      = 'Upgrade to let reviews run on a schedule';
$admin_caps  = ['postquality_manage_agents', 'postquality_manage_settings', 'postquality_run_paid_agents', 'postquality_run_free_agents', 'postquality_view_reviews'];
$editor_caps = ['postquality_manage_agents', 'postquality_run_paid_agents', 'postquality_run_free_agents', 'postquality_view_reviews'];

/* Row: Editor, licensed — exactly the two sections, editable */
echo "Editor, licensed\n";
$html = render_for($editor_caps, true);
foreach ($editor_sections as $s) { check("shows: $s", strpos($html, $s) !== false); }
foreach ($admin_sections as $s) { check("hides: $s", strpos($html, $s) === false); }
check('no locked fieldset', strpos($html, $locked_fieldset) === false);
check('no upgrade copy', strpos($html, $upgrade_overrides) === false && strpos($html, $upgrade_cron) === false);

/* Row: Editor, free site — both sections visible but locked */
echo "Editor, free site\n";
$html = render_for($editor_caps, false);
foreach ($editor_sections as $s) { check("shows: $s", strpos($html, $s) !== false); }
foreach ($admin_sections as $s) { check("hides: $s", strpos($html, $s) === false); }
check('two locked fieldsets', substr_count($html, $locked_fieldset) === 2);
check('both upgrade notes', strpos($html, $upgrade_overrides) !== false && strpos($html, $upgrade_cron) !== false);

/* Row: Admin, free site — all six sections, paid ones locked */
echo "Admin, free site\n";
$html = render_for($admin_caps, false);
foreach (array_merge($admin_sections, $editor_sections) as $s) { check("shows: $s", strpos($html, $s) !== false); }
check('two locked fieldsets', substr_count($html, $locked_fieldset) === 2);

/* Row: Admin, licensed — everything, nothing locked */
echo "Admin, licensed\n";
$html = render_for($admin_caps, true);
foreach (array_merge($admin_sections, $editor_sections) as $s) { check("shows: $s", strpos($html, $s) !== false); }
check('no locked fieldset', strpos($html, $locked_fieldset) === false);

/* Row (story 44): License section — plan from the SDK, no key field, one upsell */
echo "License section (story 44)\n";
$get_pro = '<a href="' . POSTQUALITY_PRICING_URL . '">Get Pro</a>';
$html = render_for($admin_caps, true);
check('Pro: plan line says Pro, no Get Pro, no lapse copy',
    strpos($html, 'Current plan: Pro') !== false && strpos($html, $get_pro) === false && strpos($html, 'has lapsed') === false);
check('no License Key field in any plan', strpos($html, 'postquality_settings[license_key]') === false
    && strpos(render_for($admin_caps, false), 'postquality_settings[license_key]') === false);
postquality_fs()->has_license = false;
$html = render_for($admin_caps, false);
// PQM-45: the line says what Pro adds, by outcome, naming no paid agent (the Free build shows this same line).
$free_copy = 'Current plan: Free — Review and Key Takeaways are included. Pro adds a rewrite of the post\'s text, saved as Pending Review until you publish it, a check of the post\'s claims for sources, a suggested search keyphrase and meta description, reviews on a schedule, and a choice of what each role may do. ';
check('Free: plan line says Free, what Pro adds, then the one Get Pro link to the pricing page',
    strpos($html, $free_copy . $get_pro) !== false && substr_count($html, $get_pro) === 1 && strpos($html, 'has lapsed') === false
    && !preg_match('/\b(Rewrite|Sources|SEO|Audit)\b/', $free_copy));
postquality_fs()->has_license = true; // expired or cancelled: a license the SDK no longer lets unlock Pro
$html = render_for($admin_caps, false);
$renew_pro = '<a href="' . POSTQUALITY_PRICING_URL . '">Renew Pro</a>'; // owner decision on bug 93: the pricing page, not the Account page
$lapse_copy = 'Current plan: Free — your Pro license has lapsed. Renewing brings back Rewrite, Sources, SEO and Audit; your overrides, schedules and role settings are kept and apply again. '; // PQM-45
$shows_lapse = static fn(string $html) => strpos($html, $lapse_copy . $renew_pro) !== false && substr_count($html, $renew_pro) === 1
    && strpos($html, $get_pro) === false && strpos($html, 'Renew on the Account page') === false;
check('Lapsed, license still attached (cancelled): the lapse copy + "Renew Pro" to the pricing page, no Get Pro', $shows_lapse($html));
$editor_lapsed = render_for($editor_caps, false); // the same lapsed state, rendered for an Editor
postquality_fs()->has_license = false;
$editor_free = render_for($editor_caps, false);
check('Editor: no License section', strpos(render_for($editor_caps, true), '>License</h2>') === false
    && strpos($editor_free, $get_pro) === false);
// PQM-45 AC3, scoped to its License lines: the Pro build's locked-section notes ("Available with Pro…", rows above) are
// the feature gate's, which the item must not change, and the Free build has none of them (free-build-harness).
check('PQM-45 AC3, Editor: neither License line on a free or a lapsed site (no "Pro adds", no Get Pro, no Renew Pro)',
    strpos($editor_free . $editor_lapsed, 'Pro adds') === false && strpos($editor_free . $editor_lapsed, '>Get Pro<') === false
    && strpos($editor_free . $editor_lapsed, '>Renew Pro<') === false && strpos($editor_lapsed, 'has lapsed') === false);

/* Rows (bug 93): the SDK's sync detaches an expired license, so the Pro build records the lapse. The hooks are fired
 * as the SDK fires them, in its order, through the callbacks the main file registered on postquality_fs() (WordPress
 * passes one argument: accepted_args 1); the baseline registers none, so nothing is recorded there. $request starts
 * a new request: the note of the SDK's release lives for one request only. */
echo "License section, license detached by the SDK's sync (bug 93)\n";
$fire = static function (string $tag, $arg = ''): void {
    foreach (postquality_fs()->actions[$tag] ?? [] as $cb) { $cb($arg); }
};
$request = static function (): void {
    if (property_exists('PostQuality_License', 'license_deactivated')) {
        (new ReflectionProperty('PostQuality_License', 'license_deactivated'))->setValue(null, false);
    }
};
$expires = static function () use ($fire, $request): void { // the sync on an expired license (L21328–21331): release, then downgraded
    $request();
    $fire('after_license_deactivation', (object) ['id' => 1]);
    $fire('after_license_change', 'downgraded');
};
$expires();
check('Expired, detached by the sync: the lapse copy + "Renew Pro" to the pricing page, no Get Pro', $shows_lapse(render_for($admin_caps, false)));
unset($GLOBALS['tw_options']['postquality_license_lapsed']);
$request();
$fire('after_license_change', 'cancelled');
check('Cancelled, detached: the lapse copy + "Renew Pro" to the pricing page, no Get Pro', $shows_lapse(render_for($admin_caps, false)));
unset($GLOBALS['tw_options']['postquality_license_lapsed']);
$request();
$fire('after_license_change', 'downgraded'); // the unlink branch (L21303): no release before it
$html = render_for($admin_caps, false);
check('Unlinked by Freemius, not expired (downgraded, no release): the Free copy with the one Get Pro, not a lapse',
    substr_count($html, $get_pro) === 1 && strpos($html, 'has lapsed') === false);
$expires();
$before = isset($GLOBALS['tw_options']['postquality_license_lapsed']);
$request();
$fire('after_license_activation');
check('Renewed (after_license_activation): the record is gone; Free copy until the license unlocks Pro', $before
    && !isset($GLOBALS['tw_options']['postquality_license_lapsed']) && substr_count(render_for($admin_caps, false), $get_pro) === 1);
check('... the Pro copy once it does', strpos(render_for($admin_caps, true), 'Current plan: Pro') !== false);
$expires();
$before = isset($GLOBALS['tw_options']['postquality_license_lapsed']);
$request();
$fire('after_license_change', 'activated'); // the sync puts a license back: no activation hook fires
$request();
$fire('after_license_deactivation', (object) ['id' => 1]); // later, the customer deactivates it
$html = render_for($admin_caps, false);
check('License put back by the sync, then deactivated by the customer: the record is gone, the Free copy, not a lapse', $before
    && !isset($GLOBALS['tw_options']['postquality_license_lapsed']) && substr_count($html, $get_pro) === 1 && strpos($html, 'has lapsed') === false);
$request();
$fire('after_license_deactivation', (object) ['id' => 1]);
$html = render_for($admin_caps, false);
check('The customer deactivates the license (only after_license_deactivation fires): the Free copy, not a lapse',
    substr_count($html, $get_pro) === 1 && strpos($html, 'has lapsed') === false);
$request();
unset($GLOBALS['tw_options']['postquality_license_lapsed']);

/* Row (bug 59): every Upgrade link the SDK renders reaches the public pricing page */
echo "Upgrade links (bug 59)\n";
$pricing_cbs = postquality_fs()->filters['pricing_url'] ?? [];
// How the SDK calls this filter (a real URL, or null as a probe): memory/freemium-and-roles.md.
$through_pricing = static fn($url) => array_reduce($pricing_cbs, static fn($u, $cb) => $cb($u), $url);
check('the SDK pricing_url filter is hooked', $pricing_cbs !== []);
$upgrade_url = $through_pricing(postquality_fs()->get_upgrade_url());
check('an Upgrade URL becomes the public pricing page, never an admin page',
    $upgrade_url === POSTQUALITY_PRICING_URL && !str_contains($upgrade_url, '/wp-admin/'));
check("the SDK's null probe stays null: its hidden pricing page and the renewal checkout stay registered",
    $through_pricing(null) === null);
check('Settings Get Pro and the SDK Upgrade links share one address',
    str_contains(render_for($admin_caps, false), 'href="' . POSTQUALITY_PRICING_URL . '"'));
check("the setup dialog's Get Pro link uses the same address (src/setup/config-steps.js)",
    str_contains((string) file_get_contents(dirname(__DIR__, 2) . '/src/setup/config-steps.js'),
        "const PRICING_URL = '" . POSTQUALITY_PRICING_URL . "';"));

/* Row (ticket 16): settings-only role — the agent sections need
 * postquality_manage_agents: no heading, no fieldset, no field; admin sections stay */
foreach ([[true, 'licensed'], [false, 'free site']] as [$pro, $plan]) {
    echo "Settings-only (postquality_manage_settings), $plan\n";
    $html = render_for(['postquality_manage_settings'], $pro);
    foreach ($admin_sections as $s) { check("shows: $s", strpos($html, $s) !== false); }
    foreach ($editor_sections as $s) { check("hides: $s", strpos($html, $s) === false); }
    check('no locked fieldset', strpos($html, $locked_fieldset) === false);
    check('no upgrade copy', strpos($html, $upgrade_overrides) === false && strpos($html, $upgrade_cron) === false);
    check('no agent or cron field', strpos($html, 'postquality_settings[agent_prompts]') === false
        && strpos($html, 'postquality_settings[cron_') === false);
}

/* Ticket 13: free-site off-switch — the Enable toggle leaves the lock only
 * while stored cron is on; the rest of Automated Reviews stays locked */
$cron_checkbox = 'type="checkbox" name="postquality_settings[cron_enabled]"';
$cron_hidden   = 'type="hidden" name="postquality_settings[cron_enabled]" value="0"';
$off_note      = 'On the free plan, scheduled reviews can be switched off but not back on.';
/** [cron section start, its locked fieldset open, that fieldset's close] or false. */
function cron_fieldset(string $html, string $locked_fieldset) {
    $h2 = strpos($html, 'id="pqm-cron-settings"');
    $open = $h2 === false ? false : strpos($html, $locked_fieldset, $h2);
    return $open === false ? false : [$h2, $open, strpos($html, '</fieldset>', $open)];
}
foreach (['Editor' => $editor_caps, 'Admin' => $admin_caps] as $who => $caps) {
    echo "$who, free site, stored cron on (ticket 13)\n";
    $GLOBALS['tw_settings'] = ['cron_enabled' => true];
    $html = render_for($caps, false);
    [$h2, $open, $close] = cron_fieldset($html, $locked_fieldset) ?: [false, false, false];
    $box    = strpos($html, $cron_checkbox);
    $hidden = strpos($html, $cron_hidden);
    check('still two locked fieldsets', substr_count($html, $locked_fieldset) === 2);
    check('exactly one cron_enabled checkbox', substr_count($html, $cron_checkbox) === 1);
    check('the checkbox is checked and sits outside (before) the locked cron fieldset',
        $box !== false && $box > $h2 && $box < $open
        && (bool) preg_match('/type="checkbox" name="postquality_settings\[cron_enabled\]" value="1" checked/', $html));
    check('the hidden 0 precedes the checkbox', $hidden !== false && $hidden < $box && $hidden > $h2);
    check('the off-switch line sits under the toggle, outside the lock',
        ($note = strpos($html, $off_note)) !== false && $note > $box && $note < $open);
    $inside = substr($html, $open, $close - $open);
    $other_cron = ['cron_frequency', 'cron_batch_size', 'cron_command', 'cron_min_score', 'cron_max_age_days'];
    check('the other cron inputs remain inside the locked fieldset', array_filter($other_cron,
        static fn($k) => str_contains($inside, "name=\"postquality_settings[$k]\"")) === $other_cron
        && substr_count($html, 'name="postquality_settings[cron_') === 2 + count($other_cron));
    check('locked note says the scheduled reviews keep running (not "upgrade to let them run")',
        strpos($html, 'Available with Pro. Your scheduled reviews keep running; upgrade to change their settings.') !== false
        && strpos($html, $upgrade_cron) === false);
}
echo "Admin, lapsed (license detached, the record set: bug 93), stored cron on, cron command free (ticket 13)\n";
$GLOBALS['tw_settings'] = ['cron_enabled' => true, 'cron_command' => 'review'];
$GLOBALS['tw_options']['postquality_license_lapsed'] = 'downgraded';
$html = render_for($admin_caps, false);
[$h2, $open, $close] = cron_fieldset($html, $locked_fieldset) ?: [false, false, false];
$box = strpos($html, $cron_checkbox);
check('the checked Enable off-switch sits outside the locked cron fieldset, after the hidden 0, with the off-switch line',
    $box !== false && $box > $h2 && $box < $open && ($hidden = strpos($html, $cron_hidden)) !== false && $hidden < $box
    && strpos($html, $off_note) !== false
    && (bool) preg_match('/type="checkbox" name="postquality_settings\[cron_enabled\]" value="1" checked/', $html));
unset($GLOBALS['tw_options']['postquality_license_lapsed']);
echo "Editor, free site, stored cron off (ticket 13)\n";
$GLOBALS['tw_settings'] = ['cron_enabled' => false];
$html = render_for($editor_caps, false);
[$h2, $open, $close] = cron_fieldset($html, $locked_fieldset) ?: [false, false, false];
$box = strpos($html, $cron_checkbox);
check('fully locked: the checkbox sits inside the locked cron fieldset', $box !== false && $box > $open && $box < $close);
check('no hidden 0, no off-switch line', strpos($html, $cron_hidden) === false && strpos($html, $off_note) === false);
check('today\'s locked note', strpos($html, $upgrade_cron) !== false && strpos($html, 'keep running') === false);
echo "Editor, licensed, stored cron on (ticket 13)\n";
$GLOBALS['tw_settings'] = ['cron_enabled' => true];
$html = render_for($editor_caps, true);
check('pro: one checked checkbox, no hidden 0, no off-switch line',
    substr_count($html, $cron_checkbox) === 1 && strpos($html, $cron_hidden) === false && strpos($html, $off_note) === false
    && (bool) preg_match('/type="checkbox" name="postquality_settings\[cron_enabled\]" value="1"\s+checked/', $html));
$GLOBALS['tw_settings'] = [];

/* Ticket 3: the cron Command select offers Review, SEO, Audit */
function cron_command_select(string $html): string {
    preg_match('/<select id="pqm_cron_command".*?<\/select>/s', $html, $m);
    return preg_replace('/\s+/', ' ', $m[0] ?? '');
}
$old_line = 'Only "review" is available in this version.';
echo "Editor, licensed, stored cron_command audit (ticket 3)\n";
$GLOBALS['tw_settings'] = ['cron_command' => 'audit'];
$html   = render_for($editor_caps, true);
$select = cron_command_select($html);
check('enabled select named postquality_settings[cron_command]', $select !== ''
    && strpos($select, 'name="postquality_settings[cron_command]"') !== false && strpos($select, 'disabled') === false);
check('options review, seo, audit in order', preg_match_all('/<option value="([a-z]+)"/', $select, $values) === 3
    && $values[1] === ['review', 'seo', 'audit']);
check('labels from the registry', strpos($select, '>Review</option>') !== false
    && strpos($select, '>SEO</option>') !== false && strpos($select, '>Audit</option>') !== false);
check('stored audit selected, only it', substr_count($select, ' selected') === 1
    && strpos($select, '<option value="audit" selected>') !== false);
check('old "Only review" line gone', strpos($html, $old_line) === false);
check('no rewrite option', strpos($select, 'rewrite') === false);
echo "Editor, free site, stored cron_command seo (ticket 3)\n";
$GLOBALS['tw_settings'] = ['cron_command' => 'seo'];
$html = render_for($editor_caps, false);
[$h2, $open, $close] = cron_fieldset($html, $locked_fieldset) ?: [false, false, false];
$sel_at = strpos($html, '<select id="pqm_cron_command"');
check('select inside the locked cron fieldset', $sel_at !== false && $open !== false && $sel_at > $open && $sel_at < $close);
check('stored seo selected', strpos(cron_command_select($html), '<option value="seo" selected>') !== false);
check('old "Only review" line gone (free)', strpos($html, $old_line) === false);
echo "Editor, free site, stored cron on + cron_command audit (ticket 3)\n";
$GLOBALS['tw_settings'] = ['cron_enabled' => true, 'cron_command' => 'audit'];
$html = render_for($editor_caps, false);
[$h2, $open, $close] = cron_fieldset($html, $locked_fieldset) ?: [false, false, false];
$box = strpos($html, $cron_checkbox);
check('paid command skipped by cron: fully locked, checkbox inside the fieldset',
    substr_count($html, $cron_checkbox) === 1 && $box !== false && $box > $open && $box < $close);
check('no off-switch: no hidden 0, no off-switch line', strpos($html, $cron_hidden) === false && strpos($html, $off_note) === false);
check('today\'s locked note, not "keep running"', strpos($html, $upgrade_cron) !== false && strpos($html, 'keep running') === false);
$GLOBALS['tw_settings'] = [];

/* Story 23: Pattern field — Takeaways and Sources only */
echo "Pattern field (story 23)\n";
// 3 user patterns: 1 published with a List, 1 published without one, 1 draft.
$GLOBALS['tw_patterns'] = [
    31 => ['Key Takeaways', 'publish', 'group-with-list'],
    32 => ['Banner', 'publish', 'paragraph-only'],
    33 => ['Draft list', 'draft', 'list'],
];
$GLOBALS['tw_settings'] = ['agent_prompts' => ['takeaways' => ['pattern' => 31]]];
$html = render_for($editor_caps, true);
check('Pattern select for Takeaways and Sources', strpos($html, '<select id="pqm_agent_pattern_takeaways"') !== false
    && strpos($html, 'name="postquality_settings[agent_prompts][takeaways][pattern]"') !== false
    && strpos($html, 'name="postquality_settings[agent_prompts][sources][pattern]"') !== false);
check('no Pattern field for the other agents', substr_count($html, '[pattern]"') === 2);
check('no typed block-name field or datalist left', strpos($html, '[block]"') === false && strpos($html, '<datalist') === false);
preg_match('/<select id="pqm_agent_pattern_takeaways".*?<\/select>/s', $html, $m);
$select = preg_replace('/\s+/', ' ', $m[0] ?? '');
check('options: Plain list (0) + the 1 published pattern with a List, by title',
    preg_match_all('/<option value="(\d+)"/', $select, $values) === 2 && $values[1] === ['0', '31']
    && strpos($select, '<option value="0">Plain list</option>') !== false && strpos($select, '> Key Takeaways </option>') !== false);
check('the stored pattern is selected (Takeaways)', strpos($select, '<option value="31" selected>') !== false);
preg_match('/<select id="pqm_agent_pattern_sources".*?<\/select>/s', $html, $m);
check('nothing stored → Plain list (Sources)', strpos($m[0] ?? '', ' selected') === false);

/* Story 24: the Pattern to use row — label, optgroup, links, listing rule */
echo "Pattern to use row (story 24)\n";
/** The Takeaways box's pattern <td>, whitespace collapsed. */
function takeaways_cell(string $html): string {
    preg_match('/<label for="pqm_agent_pattern_takeaways">.*?<\/td>/s', $html, $m);
    return preg_replace('/\s+/', ' ', $m[0] ?? '');
}
$cell = takeaways_cell($html);
check('label "Pattern to use"', str_contains($cell, '<label for="pqm_agent_pattern_takeaways">Pattern to use</label>'));
check('select: Plain list, then the patterns under an optgroup "Your patterns"',
    preg_match('/<option value="0">Plain list<\/option> <optgroup label="Your patterns"> <option value="31" selected>/', $cell) === 1);
check('"Edit pattern" href is core\'s edit link for the chosen pattern (ends post=31&action=edit), shown',
    preg_match('/<a class="pqm-pattern-edit" href="([^"]+)">Edit pattern<\/a>/', $cell, $m) === 1 && str_ends_with($m[1], 'post.php?post=31&action=edit'));
check('"Manage patterns" → edit.php?post_type=wp_block',
    str_contains($cell, '<a href="/wp-admin/edit.php?post_type=wp_block">Manage patterns</a>'));
check('no "Create a pattern" button while a pattern qualifies', !str_contains($cell, 'Create a pattern'));
check('Takeaways line says where the items land',
    str_contains($cell, "Goes at the top of the post. The items fill the pattern's first List block, so only your published patterns that contain a List block appear here."));
check('Sources line says the end', str_contains($html, "Goes at the end of the post. The items fill the pattern's first List block, so only your published patterns that contain a List block appear here."));
check('no preview iframe (removed 2026-10-06: it pulled the theme\'s third-party scripts into Settings)', !str_contains($html, '<iframe'));

$GLOBALS['tw_settings'] = []; // Plain list chosen
$cell = takeaways_cell(render_for($editor_caps, true));
check('plain list chosen → "Edit pattern" hidden, href at post=0',
    preg_match('/<a class="pqm-pattern-edit pqm-hidden" href="[^"]*post\.php\?post=0&action=edit">Edit pattern<\/a>/', $cell) === 1);

$GLOBALS['tw_settings'] = ['agent_prompts' => ['takeaways' => ['pattern' => 31]]];
$GLOBALS['tw_patterns'] = [32 => ['Other list', 'publish', 'list']]; // the stored 31 no longer qualifies
$cell = takeaways_cell(render_for($editor_caps, true));
check('stored pattern gone → Plain list selected, "Edit pattern" hidden at post=0 (select and link agree)',
    !str_contains($cell, ' selected') && preg_match('/<a class="pqm-pattern-edit pqm-hidden" href="[^"]*post\.php\?post=0&action=edit">/', $cell) === 1);
$GLOBALS['tw_settings'] = [];

$GLOBALS['tw_patterns'] = [32 => ['Banner', 'publish', 'paragraph-only'], 33 => ['Draft list', 'draft', 'list']]; // none eligible
$cell = takeaways_cell(render_for($editor_caps, true));
check('none eligible: select has Plain list only, no optgroup',
    preg_match_all('/<option /', $cell) === 1 && !str_contains($cell, '<optgroup'));
check('"Create a pattern" button → post-new.php?post_type=wp_block',
    str_contains($cell, '<a class="button" href="/wp-admin/post-new.php?post_type=wp_block">Create a pattern</a>'));
check('no "Edit pattern" / "Manage patterns" links', !str_contains($cell, 'Edit pattern') && !str_contains($cell, 'Manage patterns'));

$GLOBALS['tw_patterns'] = [31 => ['Key Takeaways', 'publish', 'group-with-list']];
$html  = render_for($editor_caps, false);
$open  = strpos($html, $locked_fieldset);
$field = strpos($html, '[takeaways][pattern]');
check('free site: the row sits inside the locked Overrides fieldset',
    $open !== false && $field > $open && $field < strpos($html, '</fieldset>', $open));
$free_cells = takeaways_cell($html);
$GLOBALS['tw_patterns'] = [];
$free_cells .= takeaways_cell(render_for($editor_caps, false)); // the empty state too
check('free site: no Edit pattern / Manage patterns links and no Create a pattern button (links escape the disabled fieldset)',
    !str_contains($free_cells, 'Edit pattern') && !str_contains($free_cells, 'Manage patterns') && !str_contains($free_cells, 'Create a pattern')
    && !str_contains($free_cells, '<a '));
$GLOBALS['tw_settings'] = [];

/* Row: remap — capability set is the only driver (an "Author" granted
 * postquality_manage_agents gets the Editor view; roles never checked directly) */
echo "Remap: author granted postquality_manage_agents\n";
$html = render_for(['postquality_manage_agents', 'postquality_run_free_agents', 'postquality_view_reviews'], true);
check('overrides visible after remap', strpos($html, 'Agent-Specific Overrides') !== false);
check('admin sections still hidden', strpos($html, 'n8n Connection') === false);
$src = file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/class-pqm-admin.php');
check('render gates on capabilities, never on role names', strpos($src, "get_role('author'") === false && preg_match("/wp_get_current_user\\(\\)->roles/", $src) === 0);

/* Row: Author / options.php — WP core enforces option_page_capability;
 * register_settings() is executed and its recorded filter asserted (ticket 12);
 * the settings_page_capability() body and the menu cap stay static checks */
echo "Author refusal (option_page_capability executed; menu cap + settings_page_capability body static)\n";
/* Review fix 3: both gates resolve the capability dynamically so a role
 * granted either postquality_manage_settings or postquality_manage_agents gets access. */
check('settings_page_capability() prefers manage_settings, falls back to manage_agents',
    (bool) preg_match("/function settings_page_capability\\(\\).*?postquality_manage_settings.*?postquality_manage_agents/s", $src));
$GLOBALS['tw_filters'] = [];
PostQuality_Admin::register_settings();
check('option save uses settings_page_capability (register_settings() hooks option_page_capability_postquality_settings_group)',
    $GLOBALS['tw_filters'] === [['option_page_capability_postquality_settings_group', ['PostQuality_Admin', 'settings_page_capability'], 10, 1]]);
check('Settings menu uses settings_page_capability', (bool) preg_match("/self::settings_page_capability\\(\\),\\s*'postquality-settings'/", $src));
$GLOBALS['tw'] = ['caps' => ['postquality_manage_settings'], 'pro' => true];
check('settings-only role resolves to postquality_manage_settings', PostQuality_Admin::settings_page_capability() === 'postquality_manage_settings');
$GLOBALS['tw'] = ['caps' => ['postquality_manage_agents'], 'pro' => true];
check('agents-only role resolves to postquality_manage_agents', PostQuality_Admin::settings_page_capability() === 'postquality_manage_agents');
$GLOBALS['tw'] = ['caps' => ['manage_options'], 'pro' => true];
check('neither pqm cap (story 42): resolves to manage_options, so the Roles tab stays reachable', PostQuality_Admin::settings_page_capability() === 'manage_options');

/* n8n Workflow page: Set up by hand, the manual steps (n8n provisioning, entry 2; story 40; inside a disclosure since story 67) */
echo "n8n Workflow page — Set up by hand: four steps, Copy rows, links (entry 2)\n";
if (!function_exists('wp_nonce_url')) { function wp_nonce_url($url, $action = -1, $name = '_wpnonce') { return $url . '&_wpnonce=stub'; } }
if (!function_exists('add_query_arg')) {
    function add_query_arg($args, $url = '', $unused = null) {
        if (!is_array($args)) { // add_query_arg( $key, $value, $url )
            [$args, $url] = [[$args => $url], $unused];
        }
        return $url . '?' . http_build_query($args);
    }
}
if (!function_exists('wp_get_current_user')) { function wp_get_current_user() { return (object) ['ID' => 1, 'user_login' => 'editor-jo']; } }
/* Core prints the profile's Application Passwords section only when this is true (HTTPS or a local environment). */
$GLOBALS['tw_app_passwords'] = true;
if (!function_exists('wp_is_application_passwords_available_for_user')) { function wp_is_application_passwords_available_for_user($user) { return $GLOBALS['tw_app_passwords']; } }
/* The resolver asks PostQuality_DB::has_result() once a webhook URL is saved: one get_var, stubbed per row */
$wpdb = new class { public $prefix = 'wp_'; public $has_result = null; public function prepare($sql, ...$args) { return $sql; } public function get_var($sql) { return $this->has_result; } };
/* $options are stored for this render only, over what the row already stored. */
$render_workflow = static function (array $settings, array $options = []): string {
    $GLOBALS['tw_settings'] = $settings;
    $kept = $GLOBALS['tw_options'] ?? [];
    $GLOBALS['tw_options'] = $options + $kept + ['date_format' => 'Y-m-d'];
    ob_start();
    PostQuality_Admin::render_workflow();
    $GLOBALS['tw_options'] = $kept;
    return ob_get_clean();
};
/** The Set up by hand disclosure's content (story 67), '' when the state does not allow it. */
$section_of = static fn(string $html): string => preg_match('/<details class="pqm-disclosure" id="pqm-by-hand"[^>]*>(.*?)<\/details>/s', $html, $m) ? $m[1] : '';
/** The status block (story 67): sentence, details, version line, actions. */
$block_of   = static fn(string $html): string => preg_match('/<div class="pqm-workflow-status"[^>]*>.*?<\/div>/s', $html, $m) ? $m[0] : '';
$state_of   = static fn(string $html): string => preg_match('/<div class="pqm-workflow-status" data-state="([a-z-]+)">/', $html, $m) ? $m[1] : '';
$sentence_of = static fn(string $html): string => preg_match('/<p class="pqm-workflow-sentence">([^<]*)<\/p>/', $html, $m) ? $m[1] : '';
$outcome_of = static fn(string $html): string => preg_match('/<p class="pqm-workflow-outcome (is-[a-z]+)">([^<]*)<\/p>/', $html, $m) ? "$m[1]: $m[2]" : '';
$primaries  = static fn(string $html): int => substr_count($html, 'button-primary');
$disclosures_of = static fn(string $html): array => preg_match_all('/<details class="pqm-disclosure" id="([a-z0-9-]+)"( open)?>/', $html, $m) ? array_combine($m[1], array_map(static fn($o) => $o !== '', $m[2])) : [];
$manual_site = [POSTQUALITY_SETUP_OPTION => ['steps' => [], 'manual' => true]];
// The manual path (no URL, the owner's choice): Set up by hand open; a saved URL, not checked: the disclosure collapsed.
$fresh = $render_workflow(['n8n_webhook_url' => '', 'webhook_token' => 'tok-35'], $manual_site);
$connected = $render_workflow(['webhook_token' => 'tok-35']);
$section = $section_of($connected);

/* AC1: four steps in journey order, no credential above the import */
preg_match_all('/<li>\s*<h3>([^<]+)<\/h3>/', $section, $steps);
check('four numbered steps, in journey order', str_contains($section, '<ol class="pqm-workflow-steps">')
    && $steps[1] === ['Import the workflow', 'Create the credentials', 'Check the credential in each node', 'Publish and connect']);
/* Story 111: step 1 is the file import n8n 2 and n8n 3 both offer; the menu's words per version are in memory/n8n-provisioning.md.
   Bug 120: the menu sits right after the workflow's name, at the top left (n8n 2.36+ and 3.x); "at the top right" is Publish. */
$step1 = 'Download the workflow, then in <a href="https://n8n.example">your n8n</a> open a new, empty workflow, open the workflow menu (the three dots right after the workflow\'s name, at the top left) and choose "Import", then "From file" — in n8n 3, "Import JSON". Pick the file you downloaded.';
check('bug 120: no step sends the user to the top right, with or without a known n8n address',
    !preg_match('/top[ -]right/i', $connected) && !preg_match('/top[ -]right/i', $fresh));
$import_at = strpos($section, $step1);
$download_at = strpos($section, '<a href="/wp-admin/admin-post.php?action=postquality_download_workflow&_wpnonce=stub" class="button">Download n8n workflow</a>');
$step2_at = strpos($section, 'Create the credentials');
check('step 1 (story 111): download, then the workflow menu\'s file import, then the Download button; no credential is listed above them',
    $import_at !== false && $download_at !== false && $import_at < $download_at && $download_at < $step2_at
    && !str_contains(substr($section, 0, $step2_at), 'PostQuality webhook - ') && !str_contains(substr($section, 0, $step2_at), 'Anthropic - example.com'));
/* AC4: the rendered steps name both menu entries and carry no import link; the script strings are checked where the page enqueues them */
$no_link = static fn(string $s): bool => !preg_match('/from url|(?<!re-)import (url|link)/i', $s) && !str_contains($s, 'pqm-import-url')
    && !str_contains($s, '/workflow?token=') && !str_contains($s, 'keep it private');
check('AC4 (story 111): step 1 names "Import" → "From file" (n8n 2.36+) and "Import JSON" (n8n 3); no import link, no .pqm-import-url, no "From URL" in the section',
    str_contains($section, 'choose "Import", then "From file" — in n8n 3, "Import JSON".') && $no_link($section)
    && str_contains($section_of($fresh), 'choose "Import", then "From file" — in n8n 3, "Import JSON".') && $no_link($section_of($fresh)));
check('n8n labels (memory/n8n-provisioning.md): "Create credential" from the arrow beside "Create workflow"; none of the older names ("Import from URL/File", "From URL", "Create" in the side menu, "first credential of")',
    str_contains($section, 'open the arrow beside "Create workflow" on the n8n Overview page, choose "Create credential"')
    && !preg_match('/Import from (URL|File)|"From URL"|"Create" in the side menu|first credential of/i', $section));
check('step 4: save, Publish (older n8n: Active), copy the production URL, paste it here (story 67: the field is in the step)',
    str_contains($section, 'Save the workflow, then click "Publish" in the header above the canvas (older n8n versions: switch the "Active" toggle on).')
    && str_contains($section, 'Double-click the Webhook Trigger, choose "Production URL" and copy the address')
    && str_contains($section, '<p>Paste it here: the plugin saves it and tests the connection.</p>')
    && strpos($section, 'Publish and connect') < strpos($section, 'Production URL') && !str_contains($section, 'Send test ping') && !str_contains($section, 'tab-connection'));
check('step 4 warns that a Test URL (/webhook-test/) is refused, as the dialog does',
    str_contains($section, '<p class="description">Not the Test URL: an address with /webhook-test/ only listens while the n8n editor is open, so this site refuses it.</p>'));
$save_form = static fn(string $html, string $suffix, string $button): string => '<form class="pqm-webhook-form" data-pqm-post="setup/connect">'
    . "\n            <label class=\"pqm-copy-label\" for=\"pqm_webhook_url_$suffix\">n8n Webhook URL</label>\n            <span class=\"pqm-copy-controls\">\n"
    . "                <input type=\"url\" id=\"pqm_webhook_url_$suffix\" name=\"webhook_url\" class=\"regular-text code pqm-webhook-url-field\"\n"
    . '                       value="' . $html . "\"\n                       placeholder=\"https://your-n8n.example.com/webhook/pqm-execute-example-com\" />\n"
    . "                <button type=\"submit\" class=\"$button pqm-save-webhook\" data-pqm-busy=\"Saving and testing…\">Save and test</button>\n            </span>\n        </form>";
check('step 4 holds the webhook URL field and Save and test, posting to setup/connect (save_webhook_url(), then the ping): secondary on a set-up site…',
    str_contains($section, $save_form('https://n8n.example/webhook', 'step', 'button')) && substr_count($section, 'pqm-save-webhook') === 1);
check('... and the manual path\'s one primary, the field empty, Set up by hand open', str_contains($section_of($fresh), $save_form('', 'step', 'button button-primary'))
    && $primaries($fresh) === 1 && ($disclosures_of($fresh)['pqm-by-hand'] ?? null) === true && $state_of($fresh) === 'manual');

/* AC2: the first-credential warning, before the import */
/* n8n 2.42.3 (editor-ui source at the tag): import and opening a node pick the most recently saved credential of the type; a hand pick spreads to every empty node of that type */
$warning = 'Before you import: n8n fills in credentials by itself. A node gets the credential of its type you saved most recently, even one made for another workflow, when it is imported or opened; and a credential you pick in one node is added to every other node of that type that has none. Both Header Auth credentials share a type, so follow the order in step 3 and check the name in each node.';
check('step 1 warns, before the import, how n8n fills in credentials by itself (most recent of the type; a pick spreads to empty nodes)',
    ($w = strpos($section, $warning)) !== false && $w > strpos($section, 'Import the workflow') && $w < $import_at);

/* AC3 (entry): re-import and the path, in step 4 */
$step4 = substr($section, strpos($section, 'Publish and connect'));
check('step 4: a re-import over a version 6+ workflow is published only once the old one is unpublished',
    str_contains($step4, 'Re-importing over a workflow of version 6 or later? It uses this site\'s webhook path too, so n8n publishes the new one only once the old one is unpublished: open the old one, choose "Unpublish" from the arrow beside "Publish"'));
check('step 4: the production URL ends in /webhook/ + postquality_webhook_path()',
    str_contains($step4, 'it ends in <code>/webhook/' . postquality_webhook_path() . '</code>.') && postquality_webhook_path() === 'pqm-execute-example-com');

/* Story 40 AC2: a Copy row for every value typed into n8n */
preg_match_all('/<div class="pqm-copy-row">\s*<span class="pqm-copy-label">([^<]+)<\/span>\s*<span class="pqm-copy-controls">\s*<input type="text" class="regular-text code pqm-copy-field" value="([^"]*)" readonly\s+aria-label="([^"]+)" \/>\s*<button type="button" class="button pqm-copy-button" aria-label="Copy ([^"]+)">Copy<\/button>\s*<\/span>\s*<p class="pqm-copy-feedback" aria-live="polite"><\/p>\s*<\/div>/', $section, $rows, PREG_SET_ORDER);
$copied = array_map(static fn($r) => [$r[1], $r[2]], $rows);
check('Copy rows (Pro): each credential\'s name and fields, the WordPress one with the current user (story 111: no import URL row)',
    $copied === [
        ['Credential name', 'PostQuality webhook - example.com'], ['Name', 'X-PQM-Token'], ['Value', 'tok-35'],
        ['Credential name', 'Anthropic - example.com'], ['Name', 'x-api-key'],
        ['Credential name', 'WordPress - example.com'], ['User', 'editor-jo'],
    ]);
check('... each row: the field\'s aria-label = the Copy button\'s object, naming the credential inside a credential block; aria-live feedback, no id on a row',
    count($rows) === substr_count($section, 'pqm-copy-row') && !array_filter($rows, static fn($r) => $r[3] !== $r[4])
    && array_column($rows, 3) === [
        'PostQuality webhook - example.com: Credential name', 'PostQuality webhook - example.com: Name', 'PostQuality webhook - example.com: Value',
        'Anthropic - example.com: Credential name', 'Anthropic - example.com: Name',
        'WordPress - example.com: Credential name', 'WordPress - example.com: User',
    ]
    && !preg_match('/pqm-copy-(field|button)[^>]* id="/', $section));
preg_match_all('/<button[^>]* aria-label="([^"]+)"/', $section, $buttons);
check('... no two buttons in the section share an aria-label', $buttons[1] !== [] && count($buttons[1]) === count(array_unique($buttons[1])));
check('the token is a labeled value row, never part of a sentence', !str_contains($section, '<code>tok-35</code>')
    && substr_count($section, 'tok-35') === 1); // the Value row only (story 111: the import URL row left)

/* Story 40 AC3: links only where they are accurate, naming their destination */
$app_off = 'Password: Application Passwords are turned off on this site, so none can be created for this user. Usually the site does not run on HTTPS; sometimes a security plugin turns them off. Only Rewrite needs this credential.';
check('Application Passwords available: links to the user\'s own profile (Application Passwords section), says the user must edit posts',
    str_contains($section, 'created in <a href="/wp-admin/profile.php#application-passwords-section">Application Passwords on your profile page</a>. n8n edits posts with it when you run Rewrite, so the user must be allowed to edit posts.')
    && !str_contains($section, $app_off));
$GLOBALS['tw_app_passwords'] = false;
$app_off_page = $render_workflow(['webhook_token' => 'tok-35']);
$app_off_section = $section_of($app_off_page);
$GLOBALS['tw_app_passwords'] = true;
check('Application Passwords turned off: says so in words, no profile link, only Rewrite needs it',
    str_contains($app_off_section, '<p>' . $app_off . '</p>') && !str_contains($app_off_section, 'profile.php')
    && str_contains($app_off_section, 'WordPress - example.com: User'));
$rewrite_off = '<div class="notice notice-warning inline pqm-inline-notice"><p>Application Passwords are turned off on this site, so no WordPress credential can be created for this user. Rewrite stays off until they are available and a WordPress credential is set in n8n on the Update WP Post (Rewrite) node.</p></div>';
check('... 4b (Pro, state Set up): one warning line right under the status block says Rewrite stays off until a WordPress credential is added; none with Application Passwords on',
    substr_count($app_off_page, $rewrite_off) === 1 && preg_match('/<\/div>\s*' . preg_quote($rewrite_off, '/') . '/', $app_off_page) === 1
    && strpos($app_off_page, $rewrite_off) < strpos($app_off_page, '<details') && !str_contains($connected, 'Rewrite stays off'));
$GLOBALS['tw_app_passwords'] = false;
check('... not in another state (not set up): the line is state 4\'s', !str_contains($render_workflow(['n8n_webhook_url' => '', 'webhook_token' => 'tok-35']), 'Rewrite stays off'));
$GLOBALS['tw_app_passwords'] = true;
check('Anthropic key: links to the API keys page of the Claude Console in a new tab, as the dialog names it',
    str_contains($section, 'Value: your Anthropic API key. Create one on the <a href="https://platform.claude.com/keys/api-keys" target="_blank" rel="noreferrer">API keys page of the Claude Console</a>. In the Create key dialog:'));
$key_items = preg_match('/<ul class="pqm-key-choices">(.*?)<\/ul>/s', $section, $km) ? array_map(static fn($x) => html_entity_decode($x, ENT_QUOTES), (preg_match_all('/<li>(.*?)<\/li>/s', $km[1], $lm) ? $lm[1] : [])) : [];
$steps_js = (string) file_get_contents(__DIR__ . '/../../src/setup/steps.js');
check('Anthropic key: the four Create key choices follow, in order, and each is worded exactly as in the dialog (src/setup/steps.js)',
    count($key_items) === 4 && str_starts_with($key_items[0], 'If it first offers') && str_starts_with($key_items[1], 'Scope:')
    && str_starts_with($key_items[2], 'Expires:') && str_starts_with($key_items[3], 'Linked account:')
    && !array_filter($key_items, static fn($t) => !str_contains($steps_js, $t)));
$n8n_link = static fn(string $s): ?string => preg_match('/then in <a href="([^"]+)">your n8n<\/a> open a new, empty workflow/', $s, $m) ? $m[1] : null;
check('n8n link: only the webhook URL saved → its origin', $n8n_link($section) === 'https://n8n.example');
$with_base = $section_of($render_workflow([], [PostQuality_N8n::OPTION => ['base_url' => 'https://n8n.owner.example:8443', 'api_key' => 'n8n-key-SECRET-42', 'probe' => null]]));
check('n8n link: a stored n8n connection address wins', $n8n_link($with_base) === 'https://n8n.owner.example:8443');
check('... and the stored n8n API key is not in the page', !str_contains($with_base, 'n8n-key-SECRET-42'));
check('n8n link: neither stored → no link, plain words', $n8n_link($section_of($fresh)) === null
    && str_contains($section_of($fresh), 'Download the workflow, then in n8n open a new, empty workflow, open the workflow menu (the three dots right after the workflow\'s name, at the top left) and choose "Import", then "From file" — in n8n 3, "Import JSON". Pick the file you downloaded.'));
check('n8n link: a saved webhook URL with a port and a sub-path → scheme, host and port only',
    $n8n_link($section_of($render_workflow(['n8n_webhook_url' => 'http://192.168.1.20:5678/n8n/webhook/pqm-execute-example-com']))) === 'http://192.168.1.20:5678');
foreach (['not a url', 'ftp://n8n.example/webhook/pqm-execute-example-com', 'https:///webhook/pqm-execute'] as $odd) {
    check("n8n link: saved webhook URL \"$odd\" (no http(s) host) → no link", $n8n_link($section_of($render_workflow(['n8n_webhook_url' => $odd]))) === null);
}
check('every link text names its destination (no "click here", no bare "here")', !preg_match('/>\s*(click )?here\s*</i', $section));

/* Step 3: today's hint, plus "check the name" */
check('step 3: Claude nodes first (a pick spreads to the empty ones), then the Webhook Trigger and Update WP Post (Rewrite) even if set, then check every node',
    str_contains($section, 'Do the Claude nodes first: double-click one, pick the Anthropic credential in its credential field and close it; n8n adds it to the other Claude nodes that have none. Then double-click the Webhook Trigger and pick the webhook credential, and Update WP Post (Rewrite) and pick the WordPress one, even if one is already set. Last, open each node — the Webhook Trigger, the six Claude nodes and Update WP Post (Rewrite) — and check the credential name.'));
check('step 3 says which credential goes in which node',
    str_contains($section, 'Pick <strong>PostQuality webhook - example.com</strong> in the Webhook Trigger, <strong>Anthropic - example.com</strong> in the six Claude nodes and <strong>WordPress - example.com</strong> in Update WP Post (Rewrite).'));
check('step 2 (Pro): three credential blocks, each with its type and node', substr_count($section, '<div class="pqm-workflow-credential">') === 3
    && str_contains($section, 'Type: Header Auth. Goes in the Webhook Trigger only, so only this site can start the workflow.')
    && str_contains($section, 'Type: Header Auth. Goes in the six Claude nodes.') && str_contains($section, 'Type: Basic Auth. Goes in Update WP Post (Rewrite).'));
/* The section names the credentialed nodes literally — keep it tied to the template. */
$tpl = json_decode(file_get_contents(dirname(__DIR__, 2) . '/postquality/templates/n8n-workflow.json'), true);
$cred = [];
foreach ($tpl['nodes'] as $n) { if (!empty($n['credentials'])) { $cred[$n['name']] = array_key_first($n['credentials']); } }
$claude = array_filter($cred, static fn($type, $name) => $type === 'httpHeaderAuth' && str_starts_with($name, 'Claude - '), ARRAY_FILTER_USE_BOTH);
check('template credentialed nodes = Webhook Trigger + the six Claude nodes + Update WP Post (Rewrite), as step 3 says',
    count($cred) === 8 && count($claude) === 6 && ($cred['Update WP Post (Rewrite)'] ?? null) === 'httpBasicAuth'
    && ($cred['Webhook Trigger'] ?? null) === 'httpHeaderAuth');
$cred_names = [];
foreach ($tpl['nodes'] as $n) { foreach ($n['credentials'] ?? [] as $c) { $cred_names[] = str_replace('__PQM_SITE_HOST__', 'example.com', $c['name']); } }
$cred_names = array_values(array_unique($cred_names));
sort($cred_names);
check('the section names the template\'s three credentials, so a rename in one place fails here',
    $cred_names === ['Anthropic - example.com', 'PostQuality webhook - example.com', 'WordPress - example.com']
    && !array_filter($cred_names, static fn($cn) => !str_contains($section, 'value="' . $cn . '"')));

/* Story 40 AC4 / story 67: the intro names the manual steps and points to the key path (the n8n connection disclosure) */
$lead = '<p class="description">The steps to set up n8n by hand, and to re-import the workflow after a plugin update. To have the plugin set n8n up for you instead, connect your n8n with an API key under "n8n connection".</p>';
check('the disclosure opens with the intro, on the manual path and on a set-up site alike', str_starts_with(trim(substr(trim($section_of($fresh)), strlen('<summary><h2>Set up by hand</h2></summary>'))), $lead)
    && str_contains($section, $lead));
check('... a hand-made site with results: Set up by hand still reachable, collapsed', ($wpdb->has_result = '1') && ($disclosures_of($done = $render_workflow([]))['pqm-by-hand'] ?? null) === false
    && str_contains($section_of($done), '<ol class="pqm-workflow-steps">'));
$wpdb->has_result = null;
check('... a managed site (a setup map): no Set up by hand', $disclosures_of($render_workflow([], [PostQuality_N8n::SETUP_OPTION => ['workflow_id' => 'wf1', 'credentials' => ['webhook' => 'c1'], 'path' => 'x', 'wizard_created' => true, 'at' => 1]])) === ['pqm-n8n-connection' => false, 'pqm-webhook' => false]);

/* Story 67: the five states, one per matrix row — the sentence, the one primary, the body, the disclosures */
echo "n8n Workflow page — the site's state, one body (story 67)\n";
$at = 1760400000; // 2025-10-14 00:00 UTC
$failed = ['cause' => 'api_disabled', 'message' => 'n8n answered 404: the public API is turned off on this instance (N8N_PUBLIC_API_DISABLED), or this is not your n8n address. Check the address.', 'at' => $at];
$passing = ['ok' => true, 'cause' => '', 'message' => 'Connected to n8n.', 'at' => $at];
$key_passing = [PostQuality_N8n::OPTION => ['base_url' => 'https://n8n.example', 'api_key' => 'k', 'probe' => $passing]];
$no_url = ['n8n_webhook_url' => '', 'webhook_token' => 'tok-35'];
$set_up_button = '<button type="button" class="button button-primary pqm-open-setup">Set up n8n</button>';
// Unbuilt (no admin/build/, as on CI's PHP job), app_built() leaves the setup dialog's button out: where it is the primary, there is none.
$built = file_exists(dirname(__DIR__, 2) . '/postquality/admin/build/index.asset.php');
// The JSON body rides a data attribute through esc_attr() (identity here; `&quot;` on WordPress).
$by_hand_link = '<p><a href="#pqm-by-hand" class="pqm-by-hand-link" data-pqm-post="setup" data-pqm-body="{"manual":true}" data-pqm-focus="pqm-by-hand">Set up by hand instead</a></p>';
// Row 1: not set up
$page = $render_workflow($no_url);
check('1 not set up: "Not connected to n8n yet.", the line accent, ' . ($built ? 'primary Set up n8n (opens the wizard)' : 'unbuilt: no Set up n8n, no primary, no actions line') . ', no Test again, no version line',
    $state_of($page) === 'not-set-up' && $sentence_of($page) === 'Not connected to n8n yet.'
    && ($built ? str_contains($block_of($page), '<p class="pqm-workflow-actions">' . $set_up_button . '</p>') && $primaries($page) === 1
        : !str_contains($page, 'pqm-open-setup') && $primaries($page) === 0 && !str_contains($block_of($page), 'pqm-workflow-actions'))
    && !str_contains($page, 'pqm-test-connection') && !str_contains($page, 'pqm-workflow-version'));
check('... the paragraph names the three values and what the plugin creates; the "Set up by hand instead" link (POST setup {manual: true}, then Set up by hand focused); no disclosure',
    str_contains($page, '<p>The setup asks for three values: your n8n address, an n8n API key with an expiry date, and an Anthropic API key. The plugin then creates everything in n8n for you: the credentials, the workflow and its publication.</p>')
    && str_contains($page, $by_hand_link) && $disclosures_of($page) === [] && !str_contains($page, 'pqm-n8n-connection-root'));
check('... the page: H1, the setup island root (or, unbuilt, the build notice), then one body region (aria-live polite) holding the renderer\'s output',
    ($built ? preg_match('/<h1>n8n Workflow<\/h1>\s*<div id="pqm-setup-root"><\/div>\s*<div id="pqm-workflow-body" aria-live="polite">/', $page) === 1 : str_contains($page, 'This page has not been built yet.'))
    && substr_count($page, 'pqm-workflow-body') === 1 && str_contains($page, PostQuality_Admin::render_workflow_body()));
// Row 2: connected, not set up
$page = $render_workflow($no_url, $key_passing);
check('2 connected, not set up: "Connected to n8n at {host}. The workflow is not set up yet.", info accent, ' . ($built ? 'primary Set up n8n' : 'unbuilt: no Set up n8n, no primary') . ', the n8n connection disclosure only, the by-hand link, no leftovers notice',
    $state_of($page) === 'connected' && $sentence_of($page) === 'Connected to n8n at n8n.example. The workflow is not set up yet.'
    && ($built ? str_contains($page, $set_up_button) && $primaries($page) === 1 : !str_contains($page, 'pqm-open-setup') && $primaries($page) === 0)
    && $disclosures_of($page) === ['pqm-n8n-connection' => false] && (!$built || str_contains($page, 'id="pqm-n8n-connection-root"')) && str_contains($page, $by_hand_link) && !str_contains($page, 'An earlier setup left'));
check('... leftovers waiting: the info notice', str_contains($render_workflow($no_url, $key_passing + [PostQuality_N8n::LEFTOVERS_OPTION => ['base_url' => 'https://n8n.example', 'credentials' => ['c1'], 'at' => 1]]),
    '<div class="notice notice-info inline pqm-inline-notice"><p>An earlier setup left a workflow or credentials in n8n. Setting up removes them first.</p></div>'));
check('... a record of another instance (story 71): state 2 without the leftovers notice (the wizard names that instance instead)',
    $state_of($page = $render_workflow($no_url, $key_passing + [PostQuality_N8n::LEFTOVERS_OPTION => ['base_url' => 'https://other.example', 'credentials' => ['c1'], 'at' => 1]])) === 'connected'
    && !str_contains($page, 'An earlier setup left'));
check('... a passing key with a setup map but no URL saved (the URL save refused): connected too, the wizard offers the paste-URL body', $state_of($render_workflow($no_url, $key_passing + [PostQuality_N8n::SETUP_OPTION => ['workflow_id' => 'wf1', 'credentials' => ['webhook' => 'c1'], 'path' => 'x', 'wizard_created' => true, 'at' => 1]])) === 'connected');
// Story 74: a refusal of the stored key replaces its probe; the page asks PostQuality_N8n::connected().
$key_refused = [PostQuality_N8n::OPTION => ['probe' => ['ok' => false, 'cause' => 'key', 'message' => 'n8n refused this API key.', 'at' => $at]] + $key_passing[PostQuality_N8n::OPTION]];
check('... a stored refusal of the key (story 74): not state 2 — state 1, ' . ($built ? 'Set up n8n the one primary' : 'unbuilt: no Set up n8n, no primary') . '; the n8n connection disclosure stays (the island shows the refusal, Forget key)',
    $state_of($page = $render_workflow($no_url, $key_refused)) === 'not-set-up'
    && ($built ? $primaries($page) === 1 && str_contains($page, $set_up_button) : !str_contains($page, 'pqm-open-setup') && $primaries($page) === 0)
    && $disclosures_of($page) === ['pqm-n8n-connection' => false]);
check('... the same with a setup map: not connected either, no Update workflow, no Rotate token', $state_of($page = $render_workflow($no_url, $key_refused + [PostQuality_N8n::SETUP_OPTION => ['workflow_id' => 'wf1', 'credentials' => ['webhook' => 'c1'], 'path' => 'x', 'wizard_created' => true, 'at' => 1]])) !== 'connected'
    && !str_contains($page, 'pqm-update-workflow') && !str_contains($page, 'pqm-rotate-token'));
// Row 3: manual path
$probe_line = 'On ' . gmdate('Y-m-d', $at) . ', the n8n connection check did not pass: ' . $failed['message'];
// Story 106: the way back, its own line right after the choice's reason line (never inside it); built only.
$guided_link = '<p><button type="button" class="button-link pqm-open-setup" data-step="guided">Use the guided setup instead</button></p>';
$guided_after_reason = static fn(string $html): bool => preg_match('#<p>You chose to set up n8n by hand\.</p>\s*' . preg_quote($guided_link, '#') . '#', $html) === 1;
foreach ([
    'by choice' => [$manual_site, 'You chose to set up n8n by hand.', true],
    'a failed check that offered the manual path' => [[PostQuality_N8n::OPTION => ['failed' => $failed]], $probe_line, false],
    'a failed check on a completed setup: the reason still shows' => [[PostQuality_N8n::OPTION => ['failed' => $failed], POSTQUALITY_SETUP_OPTION => ['steps' => [], 'complete' => true]], $probe_line, false],
    'a failure and the choice: the failure wins' => [[PostQuality_N8n::OPTION => ['failed' => $failed]] + $manual_site, $probe_line, false],
] as $label => [$options, $reason, $choice]) {
    $page = $render_workflow($no_url, $options);
    check("3 manual path ($label): \"Setting up by hand.\" + the reason, info accent, Set up by hand open with Save and test the one primary, the n8n connection disclosure (Connect, secondary)",
        $state_of($page) === 'manual' && $sentence_of($page) === 'Setting up by hand.' && str_contains($block_of($page), '<p>' . $reason . '</p>')
        && $disclosures_of($page) === ['pqm-by-hand' => true, 'pqm-n8n-connection' => false] && $primaries($page) === 1 && str_contains($page, 'button button-primary pqm-save-webhook')
        && !str_contains($page, 'pqm-test-connection'));
    check('... ' . ($choice && $built ? '"Use the guided setup instead" (opens the dialog, data-step="guided"), its own line right after the reason, the one dialog control'
            : ($choice ? 'unbuilt: no "Use the guided setup instead" (no dialog to open)' : 'no "Use the guided setup instead" (a failed check has no way back here)')),
        $choice && $built ? $guided_after_reason($page) && substr_count($page, 'pqm-open-setup') === 1 && substr_count($page, 'Use the guided setup instead') === 1
            : !str_contains($page, 'pqm-open-setup') && !str_contains($page, 'Use the guided setup instead'));
}
$page = $render_workflow($no_url, $key_passing + $manual_site);
check('... the stored choice on a connected site (key + passing probe): state 3, "You chose to set up n8n by hand.", Set up by hand open (the matrix: a stored choice → manual), '
        . ($built ? '"Use the guided setup instead" after it (story 106: the dialog leads to Set up the workflow)' : 'unbuilt: no way-back control'),
    $state_of($page) === 'manual' && str_contains($block_of($page), '<p>You chose to set up n8n by hand.</p>') && ($disclosures_of($page)['pqm-by-hand'] ?? null) === true
    && ($built ? $guided_after_reason($page) : !str_contains($page, 'Use the guided setup instead')) && $primaries($page) === 1);
// Story 106: a hand-made workflow (URL saved, no setup map) with the choice stored is state 4 or 5: no way back offered.
$page = $render_workflow(['webhook_token' => 'tok-35'], $manual_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time()]]);
check('... a hand-made workflow with the choice stored (URL saved, no setup map): state 4, no "Use the guided setup instead"',
    $state_of($page) === 'set-up' && !str_contains($page, 'Use the guided setup instead') && !str_contains($page, 'data-step="guided"'));
$page = $render_workflow(['webhook_token' => 'tok-35'], $manual_site + [PostQuality_N8n::OPTION => ['failed' => $failed]]);
check('... the same, not checked yet and a failed check on record: no "Use the guided setup instead" either',
    $state_of($page) === 'not-checked' && !str_contains($page, 'Use the guided setup instead'));
// The link's round trip: state 2's "Set up by hand instead" posts {manual: true}, the page re-renders.
$GLOBALS['tw_settings'] = $no_url;
$GLOBALS['tw_options']  = $key_passing + ['date_format' => 'Y-m-d'];
check('... state 2 offers the link', str_contains($render_workflow($no_url), 'class="pqm-by-hand-link" data-pqm-post="setup"') && $state_of($render_workflow($no_url)) === 'connected');
// What POST /setup {manual: true} stores (setup-harness.php runs the route itself).
update_option(POSTQUALITY_SETUP_OPTION, ['steps' => [], 'manual' => true], false);
$page = $render_workflow($no_url);
check('... after its POST setup {manual: true}: the body re-renders as state 3 with #pqm-by-hand open, the link\'s focus target', ($GLOBALS['tw_options'][POSTQUALITY_SETUP_OPTION]['manual'] ?? null) === true
    && $state_of($page) === 'manual' && str_contains($page, '<details class="pqm-disclosure" id="pqm-by-hand" open>'));
// Story 106, the way back: what the dialog's POST setup {manual: false} leaves (setup-harness.php runs the route); the page re-reads its body behind the dialog.
update_option(POSTQUALITY_SETUP_OPTION, ['steps' => []], false);
check('... after the dialog\'s POST setup {manual: false}, a passing key: state 2, "Connected to n8n at …", no way-back control',
    $state_of($page = $render_workflow($no_url)) === 'connected' && $sentence_of($page) === 'Connected to n8n at n8n.example. The workflow is not set up yet.' && !str_contains($page, 'data-step="guided"'));
$GLOBALS['tw_options'] = [POSTQUALITY_SETUP_OPTION => ['steps' => []], 'date_format' => 'Y-m-d'];
check('... no key: state 1, "Not connected to n8n yet.", the "Set up by hand instead" link back',
    $state_of($page = $render_workflow($no_url)) === 'not-set-up' && $sentence_of($page) === 'Not connected to n8n yet.' && str_contains($page, $by_hand_link) && !str_contains($page, 'data-step="guided"'));
$GLOBALS['tw_options'] = [];
check('... a re-check failed after a passing probe: the passing probe hides it — state 2', $state_of($render_workflow($no_url, $key_passing + [PostQuality_N8n::OPTION => $key_passing[PostQuality_N8n::OPTION] + ['failed' => $failed]])) === 'connected');
$GLOBALS['tw_options'] = ['date_format' => 'Y-m-d', PostQuality_N8n::OPTION => ['failed' => $failed]];
check('postquality_manual_reason(): {kind: probe, message, at in the site date format}', postquality_manual_reason() === ['kind' => 'probe', 'message' => $failed['message'], 'at' => gmdate('Y-m-d', $at)]);
$GLOBALS['tw_options'] = $manual_site;
check('postquality_manual_reason(): {kind: choice}', postquality_manual_reason() === ['kind' => 'choice']);
$GLOBALS['tw_options'] = [];
check('postquality_manual_reason(): null on a fresh site', postquality_manual_reason() === null);
// Row 4: set up (and 4a)
$current = ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'revision' => POSTQUALITY_WORKFLOW_REVISION, 'via' => 'test', 'at' => time()]];
$page = $render_workflow(['webhook_token' => 'tok-35'], $current);
$webhook_disclosure = static fn(string $html): string => preg_match('/<details class="pqm-disclosure" id="pqm-webhook">(.*?)<\/details>/s', $html, $m) ? $m[1] : '';
check('4 set up, no result: "Your workflow answers.", success accent, "Version N · checked just now by a test.", ' . ($built ? 'primary Run your first review (the wizard\'s review step), Test again secondary' : 'unbuilt: Test again alone (secondary), no primary'),
    $state_of($page) === 'set-up' && $sentence_of($page) === 'Your workflow answers.' && str_contains($page, '<p class="description pqm-workflow-version">Version ' . POSTQUALITY_WORKFLOW_VERSION . ' · checked just now by a test.</p>')
    && ($built ? str_contains($block_of($page), '<p class="pqm-workflow-actions"><button type="button" class="button button-primary pqm-open-setup" data-step="review">Run your first review</button> <button type="button" class="button pqm-test-connection">Test again</button></p>')
        && $primaries($page) === 1
        : str_contains($block_of($page), '<p class="pqm-workflow-actions"><button type="button" class="button pqm-test-connection">Test again</button></p>')
        && !str_contains($page, 'pqm-open-setup') && $primaries($page) === 0));
check('... the three disclosures, collapsed: n8n connection, Webhook, Set up by hand (hand-made: no map)', $disclosures_of($page) === ['pqm-by-hand' => false, 'pqm-n8n-connection' => false, 'pqm-webhook' => false]);
check('... Webhook: the URL field with Save and test (secondary), the token as a Copy row, its description; no Rotate token on a hand-made setup',
    str_contains($webhook_disclosure($page), $save_form('https://n8n.example/webhook', 'disclosure', 'button')) && str_contains($webhook_disclosure($page), '<span class="pqm-copy-label">Webhook token</span>')
    && str_contains($webhook_disclosure($page), 'value="tok-35"') && !str_contains($page, 'pqm-rotate-token') && str_contains($webhook_disclosure($page), 'Shared secret for both directions, always in the X-PQM-Token header: this site sends it'));
$wpdb->has_result = '1';
$page = $render_workflow([], $current);
$wpdb->has_result = null;
check('4 set up, results stored: primary Open Post Reviews', str_contains($block_of($page), '<a class="button button-primary" href="/wp-admin/admin.php?page=postquality-posts">Open Post Reviews</a>') && $primaries($page) === 1);
// The configuration steps still open (story 55) as one secondary link; the wizard resumes at the first.
$built_here = file_exists(dirname(__DIR__, 2) . '/postquality/admin/build/index.asset.php');
$finish = static fn(string $steps): string => '<button type="button" class="button-link pqm-open-setup">Finish setting up: ' . $steps . '</button>';
check('... ' . ($built_here ? 'built: "Finish setting up: Blog Profile, Editorial Standards, scheduled reviews" (Pro, none ticked) as a secondary, one primary' : 'unbuilt: no Finish setting up (no dialog to open)'),
    $built_here ? (str_contains($block_of($page), $finish('Blog Profile, Editorial Standards, scheduled reviews')) && $primaries($page) === 1) : !str_contains($page, 'Finish setting up'));
$wpdb->has_result = '1';
$page = $render_workflow([], $current + [POSTQUALITY_SETUP_OPTION => ['steps' => ['profile' => true, 'schedule' => true], 'complete' => true]]);
check('... profile and schedule ticked: only Editorial Standards named', !$built_here || str_contains($block_of($page), $finish('Editorial Standards')));
$page = $render_workflow([], $current + [POSTQUALITY_SETUP_OPTION => ['steps' => ['profile' => true, 'standards' => true, 'schedule' => true], 'complete' => true]]);
check('... every step saved or skipped: the link is gone, Open Post Reviews and Test again only', !str_contains($page, 'Finish setting up') && !str_contains($page, 'pqm-open-setup') && $primaries($page) === 1);
// Bug 144: settings saved in Settings (or migrated from 3.9.0) count without a tick.
$page = $render_workflow(['blog_profile' => 'food', 'cron_enabled' => true], $current + [POSTQUALITY_SETUP_OPTION => ['steps' => [], 'complete' => true]]);
check('... bug 144, a migrated site (Blog Profile preset, schedule on in Settings, no tick): only Editorial Standards named', !$built_here || str_contains($block_of($page), $finish('Editorial Standards')));
$page = $render_workflow(['website_context' => 'Home automation.', 'brand_voice' => 'Short sentences.', 'cron_enabled' => true], $current);
check('... bug 144, both Custom texts set and the schedule on, no progress record: the link is gone', !str_contains($page, 'Finish setting up') && $primaries($page) === 1);
$page = $render_workflow(['blog_profile' => 'custom', 'website_context' => '', 'brand_voice_preset' => 'casual'], $current);
check('... bug 144, Custom with an empty text is not set: Blog Profile and scheduled reviews named', !$built_here || str_contains($block_of($page), $finish('Blog Profile, scheduled reviews')));
// The Free build (no scheduled-reviews step) is free-build-harness.php's row.
$page = $render_workflow([], $current + [POSTQUALITY_SETUP_OPTION => ['steps' => [], 'complete' => true]]);
check('... 4a (saved, not checked) and 4 without results carry no Finish link: the wizard is already the primary there', !str_contains($render_workflow([]), 'Finish setting up') && (($wpdb->has_result = null) === null) && !str_contains($render_workflow([], $current), 'Finish setting up'));
$wpdb->has_result = null;
$page = $render_workflow([]);
check('4a saved, not checked: "Saved, not checked yet.", info accent, primary Test the connection, no version line, the same disclosures',
    $state_of($page) === 'not-checked' && $sentence_of($page) === 'Saved, not checked yet.' && !str_contains($page, 'pqm-workflow-version')
    && str_contains($block_of($page), '<p class="pqm-workflow-actions"><button type="button" class="button button-primary pqm-test-connection">Test the connection</button></p>') && $primaries($page) === 1
    && $disclosures_of($page) === ['pqm-by-hand' => false, 'pqm-n8n-connection' => false, 'pqm-webhook' => false]);
// Row 5: needs attention
$failed_report = $current;
$failed_report['postquality_workflow_version_seen']['failed'] = ['message' => 'n8n responded with 404. Check the URL and make sure the workflow is activated in n8n.', 'at' => time() - 7200];
$page = $render_workflow([], $failed_report);
check('5 ping fails: "The last test {when} did not pass: {message}", error accent, primary Test again, the last passing version kept under it, the three disclosures',
    $state_of($page) === 'failing' && $sentence_of($page) === 'The last test 2 hours ago did not pass: n8n responded with 404. Check the URL and make sure the workflow is activated in n8n.'
    && str_contains($block_of($page), '<p class="pqm-workflow-actions"><button type="button" class="button button-primary pqm-test-connection">Test again</button></p>') && $primaries($page) === 1
    && str_contains($page, 'Version ' . POSTQUALITY_WORKFLOW_VERSION . ' · checked just now by a test.') && $disclosures_of($page) === ['pqm-by-hand' => false, 'pqm-n8n-connection' => false, 'pqm-webhook' => false]);
$page = $render_workflow([], ['postquality_workflow_version_seen' => ['failed' => $failed_report['postquality_workflow_version_seen']['failed']]]);
check('... a failure before any passing check: the same, without a version line', $state_of($page) === 'failing' && !str_contains($page, 'pqm-workflow-version') && $primaries($page) === 1);
$sentence = 'In n8n, the webhook credential “Header Auth account” is set on Claude - Review Agent instead of your Anthropic credential: pick the Anthropic one there, publish the workflow, then test again.';
$page = $render_workflow([], ['postquality_workflow_version_seen' => $current['postquality_workflow_version_seen'] + ['miswired' => $sentence]]);
check('5 mis-wired: the diagnosis sentence is the status sentence, error accent, primary Test again, no other fix', $state_of($page) === 'failing' && $sentence_of($page) === $sentence
    && str_contains($block_of($page), 'button button-primary pqm-test-connection">Test again</button>') && $primaries($page) === 1 && !str_contains($page, 'pqm-reimport') && !str_contains($page, 'pqm-update-workflow'));
check('... the sentence is escaped once, where it renders (stored raw)', substr_count($src, "esc_html(\$sentence)") === 1 && str_contains($src, "\$sentence = \$report['miswired']; // raw"));
$page = $render_workflow([], ['postquality_workflow_version_seen' => 5]); // 5: the last version before the per-site webhook path
check('5 outdated (a legacy int, hand-made): "Your workflow is version 5; this plugin needs N.", warning accent, the new-production-URL note (pre-v6), primary Re-import the workflow (to #pqm-by-hand), Test again secondary',
    $state_of($page) === 'outdated' && $sentence_of($page) === 'Your workflow is version 5; this plugin needs ' . POSTQUALITY_WORKFLOW_VERSION . '.'
    && str_contains($block_of($page), '<p>A re-import gives it a new production URL.</p>') && str_contains($block_of($page), '<p class="description pqm-workflow-version">Version 5 · reported with a result.</p>')
    && str_contains($block_of($page), '<p class="pqm-workflow-actions"><a class="button button-primary pqm-reimport" href="#pqm-by-hand">Re-import the workflow</a> <button type="button" class="button pqm-test-connection">Test again</button></p>')
    && $primaries($page) === 1 && ($disclosures_of($page)['pqm-by-hand'] ?? null) === false);
$page = $render_workflow([], ['postquality_workflow_version_seen' => 6]);
check('... a version 6 workflow (the per-site path already): outdated, no new-production-URL note (a re-import keeps its URL)',
    $state_of($page) === 'outdated' && $sentence_of($page) === 'Your workflow is version 6; this plugin needs ' . POSTQUALITY_WORKFLOW_VERSION . '.' && !str_contains($block_of($page), 'A re-import gives it a new production URL.'));
// 6 = the first version with a per-site webhook path: a report of version 6 or later keeps its path, asserted on the source too.
check('... the new-production-URL note only for a workflow older than version 6 (source)',
    (bool) preg_match("/\\\$state\\['problem'\\] === 'outdated' && \\\$report\\['version'\\] < 6\\) \\{\\s*\\\$details\\[\\] = __\\('A re-import gives it a new production URL\\.'/", $src));
$page = $render_workflow([], ['postquality_workflow_version_seen' => ['version' => 0, 'via' => 'test', 'at' => time()]]);
check('5 outdated (a v1–v4 import): "an older version that does not report its number; this plugin needs N."',
    $sentence_of($page) === 'Your workflow is an older version that does not report its number; this plugin needs ' . POSTQUALITY_WORKFLOW_VERSION . '.' && $state_of($page) === 'outdated');
$page = $render_workflow([], ['postquality_workflow_version_seen' => $current['postquality_workflow_version_seen'] + ['variant' => 'free']]);
check('5 Free variant on Pro: the Free-variant sentence, warning accent, Re-import primary', $state_of($page) === 'outdated'
    && $sentence_of($page) === 'Your workflow is the Free variant: it lacks the Sources, SEO, Audit and Rewrite branches.' && str_contains($page, 'button-primary pqm-reimport') && $primaries($page) === 1);
$page = $render_workflow([], ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION - 1, 'via' => 'test', 'at' => time(), 'variant' => 'free']]);
check('... older and Free at once: the version sentence wins, one primary', str_starts_with($sentence_of($page), 'Your workflow is version ') && $primaries($page) === 1);
$page = $render_workflow([], ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION - 1, 'via' => 'test', 'at' => time(), 'miswired' => $sentence]]);
check('... mis-wired and older at once (hand-made): the mis-wiring first, Test again the one primary, Re-import the workflow secondary after it, Set up by hand present',
    $sentence_of($page) === $sentence && $primaries($page) === 1
    && str_contains($block_of($page), '<p class="pqm-workflow-actions"><button type="button" class="button button-primary pqm-test-connection">Test again</button> <a class="button pqm-reimport" href="#pqm-by-hand">Re-import the workflow</a></p>')
    && ($disclosures_of($page)['pqm-by-hand'] ?? null) === false);
$page = $render_workflow([], ['postquality_workflow_version_seen' => $current['postquality_workflow_version_seen'] + ['variant' => 'free', 'miswired' => $sentence]]);
check('... mis-wired and the Free variant at once: the same, Re-import secondary', $sentence_of($page) === $sentence && $primaries($page) === 1 && str_contains($page, '<a class="button pqm-reimport" href="#pqm-by-hand">'));
$page = $render_workflow([], ['postquality_workflow_version_seen' => $current['postquality_workflow_version_seen'] + ['miswired' => '']]);
check('an empty sentence: set up', $state_of($page) === 'set-up');
$GLOBALS['tw_options'] = [];
$GLOBALS['tw_settings'] = [];

/* n8n provisioning entry 9: on a site the plugin set up or manages, the fix is Update workflow */
echo "Status block — Update workflow on a managed site (provisioning entry 9)\n";
$managed_site = [
    PostQuality_N8n::OPTION       => ['base_url' => 'https://n8n.example', 'api_key' => 'k', 'probe' => $passing],
    PostQuality_N8n::SETUP_OPTION => ['workflow_id' => 'wf1', 'credentials' => ['webhook' => 'c-webhook', 'anthropic' => 'c-anthropic'], 'path' => 'pqm-execute-example-com', 'wizard_created' => true, 'at' => 1],
];
$managed_url = ['n8n_webhook_url' => 'https://n8n.example/webhook/pqm-execute-example-com'];
$update      = '<button type="button" class="button button-primary pqm-update-workflow" data-pqm-post="n8n/workflow" data-pqm-busy="Updating the workflow…">Update workflow</button>';
$rotate      = '<p><button type="button" class="button pqm-rotate-token" data-pqm-post="n8n/token" data-pqm-busy="Rotating the token…">Rotate token</button></p>';
$in_place    = 'The plugin can update it in place: the workflow\'s nodes are replaced; its credentials, webhook path and name stay.'; // story 76 (D3)
$older       = ['version' => POSTQUALITY_WORKFLOW_VERSION - 1, 'via' => 'test', 'at' => time()];
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => $older]);
check('older, managed: the primary Update workflow (POST n8n/workflow), the in-place sentence; no re-import, no "new production URL", no Set up by hand',
    str_contains($block_of($page), '<p class="pqm-workflow-actions">' . $update . ' <button type="button" class="button pqm-test-connection">Test again</button></p>') && !str_contains($page, 'pqm-reimport')
    && $primaries($page) === 1 && str_contains($block_of($page), '<p>' . $in_place . '</p>') && !str_contains($page, 'new production URL')
    && $disclosures_of($page) === ['pqm-n8n-connection' => false, 'pqm-webhook' => false]);
check('... Webhook: Rotate token (POST n8n/token) under the token row', str_contains($webhook_disclosure($page), $rotate)
    && strpos($webhook_disclosure($page), $rotate) > strpos($webhook_disclosure($page), '<span class="pqm-copy-label">Webhook token</span>'));
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => POSTQUALITY_WORKFLOW_VERSION - 1]);
check('... a pre-v6 report (a legacy int): no "new production URL" sentence either, the update keeps the URL', str_contains($page, $update)
    && str_contains($page, $in_place) && !str_contains($page, 'new production URL'));
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time(), 'variant' => 'free']]);
check('Free variant on Pro, managed: the same button', str_contains($sentence_of($page), 'Free variant') && str_contains($page, $update) && !str_contains($page, 'pqm-reimport') && $primaries($page) === 1);
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => $older + ['miswired' => $sentence]]);
check('sentence stored and older, managed: Test again the one primary, Update workflow secondary after it', $sentence_of($page) === $sentence
    && str_contains($block_of($page), '<button type="button" class="button button-primary pqm-test-connection">Test again</button> <button type="button" class="button pqm-update-workflow" data-pqm-post="n8n/workflow"')
    && $primaries($page) === 1 && ($disclosures_of($page)['pqm-by-hand'] ?? null) === null);
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time(), 'miswired' => $sentence]]);
check('sentence stored, current, managed: Test again the one primary, no Update workflow (nothing to update)', $primaries($page) === 1 && !str_contains($page, 'pqm-update-workflow') && !str_contains($page, 'pqm-reimport'));
// Story 76: an adopted map's Update asks first (the island's Modal); a provisioned one keeps its one click.
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => $older]);
check('story 76, provisioned: the Update button carries no data-pqm-confirm, the same in-place sentence', str_contains($page, $update) && !str_contains($page, 'data-pqm-confirm') && str_contains($page, $in_place));
$adopted_site = [PostQuality_N8n::SETUP_OPTION => ['wizard_created' => false] + $managed_site[PostQuality_N8n::SETUP_OPTION]] + $managed_site;
$update_asks  = str_replace('data-pqm-post="n8n/workflow"', 'data-pqm-post="n8n/workflow" data-pqm-confirm="update"', $update);
$page = $render_workflow($managed_url, $adopted_site + ['postquality_workflow_version_seen' => $older]);
check('story 76, adopted and older: the primary Update workflow carries data-pqm-confirm="update", still one primary, the same in-place sentence',
    str_contains($block_of($page), '<p class="pqm-workflow-actions">' . $update_asks . ' <button type="button" class="button pqm-test-connection">Test again</button></p>')
    && $primaries($page) === 1 && str_contains($block_of($page), '<p>' . $in_place . '</p>'));
$page = $render_workflow($managed_url, $adopted_site + ['postquality_workflow_version_seen' => $older + ['miswired' => $sentence]]);
check('... adopted, mis-wired and older: the secondary Update workflow asks too, Test again the one primary', $primaries($page) === 1
    && str_contains($block_of($page), '<button type="button" class="button pqm-update-workflow" data-pqm-post="n8n/workflow" data-pqm-confirm="update" data-pqm-busy="'));
// Bug 143: a provisioned or adopted site with no working key is asked for the key, never sent to the re-import steps.
$enter_key = '<a class="button button-primary pqm-open-connection" href="#pqm-n8n-connection">Enter your n8n API key</a>';
$key_line  = 'Updating it needs a working n8n API key: enter one in the n8n connection section.';
foreach ([
    'no key (Forget key)'          => static function () { unset($GLOBALS['tw_options'][PostQuality_N8n::OPTION]); },
    'a key without a passing probe' => static function () { $GLOBALS['tw_options'][PostQuality_N8n::OPTION]['probe'] = null; },
    'a stored refusal of the key (story 74)' => static function () { $GLOBALS['tw_options'][PostQuality_N8n::OPTION]['probe'] = ['ok' => false, 'cause' => 'key', 'message' => 'n8n refused this API key.', 'at' => 1]; },
    'adopted, a stored refusal'    => static function () { $GLOBALS['tw_options'][PostQuality_N8n::SETUP_OPTION]['wizard_created'] = false; $GLOBALS['tw_options'][PostQuality_N8n::OPTION]['probe'] = ['ok' => false, 'cause' => 'key', 'message' => 'n8n refused this API key.', 'at' => 1]; },
] as $label => $change) {
    $GLOBALS['tw_settings'] = $managed_url;
    $GLOBALS['tw_options']  = $managed_site + ['postquality_workflow_version_seen' => $older];
    $change();
    $page = $render_workflow($GLOBALS['tw_settings']);
    check("bug 143, outdated, a map and no working key ($label): the primary Enter your n8n API key (to #pqm-n8n-connection), the key sentence; no Update workflow, no Rotate token, no Re-import, no Set up by hand",
        str_contains($block_of($page), '<p class="pqm-workflow-actions">' . $enter_key . ' <button type="button" class="button pqm-test-connection">Test again</button></p>')
        && str_contains($block_of($page), '<p>' . $key_line . '</p>') && $primaries($page) === 1
        && !str_contains($page, 'pqm-update-workflow') && !str_contains($page, 'pqm-rotate-token') && !str_contains($page, 'pqm-reimport') && !str_contains($page, $in_place)
        && !str_contains($page, 'new production URL') && $disclosures_of($page) === ['pqm-n8n-connection' => false, 'pqm-webhook' => false]);
}
$GLOBALS['tw_options'] = $managed_site + ['postquality_workflow_version_seen' => $older + ['miswired' => $sentence]];
unset($GLOBALS['tw_options'][PostQuality_N8n::OPTION]);
$page = $render_workflow($managed_url);
check('bug 143, mis-wired and older, a map and no key: Test again the one primary, Enter your n8n API key secondary after it, no Re-import',
    str_contains($block_of($page), '<button type="button" class="button button-primary pqm-test-connection">Test again</button> <a class="button pqm-open-connection" href="#pqm-n8n-connection">Enter your n8n API key</a>')
    && $primaries($page) === 1 && !str_contains($page, 'pqm-reimport') && !str_contains($page, 'id="pqm-by-hand"'));
$GLOBALS['tw_options'] = $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'revision' => POSTQUALITY_WORKFLOW_REVISION, 'via' => 'test', 'at' => time()]];
unset($GLOBALS['tw_options'][PostQuality_N8n::OPTION]);
$page = $render_workflow($managed_url);
check('bug 143, current, a map and no key (Forget key): set up as before, no Update workflow, no Rotate token, no key link (the island says they wait for a key)',
    $state_of($page) === 'set-up' && !str_contains($page, 'pqm-update-workflow') && !str_contains($page, 'pqm-rotate-token') && !str_contains($page, 'pqm-open-connection')
    && !str_contains($page, 'id="pqm-by-hand"') && $primaries($page) === ($built ? 1 : 0));
foreach ([
    'no map'                       => static function () { unset($GLOBALS['tw_options'][PostQuality_N8n::SETUP_OPTION]); },
    'no map, no key'               => static function () { unset($GLOBALS['tw_options'][PostQuality_N8n::SETUP_OPTION], $GLOBALS['tw_options'][PostQuality_N8n::OPTION]); },
    'the URL on another path'      => static function () { $GLOBALS['tw_settings'] = ['n8n_webhook_url' => 'https://n8n.example/webhook/elsewhere']; },
    'the map made on another instance (story 71)' => static function () { $GLOBALS['tw_options'][PostQuality_N8n::SETUP_OPTION]['base_url'] = 'https://other.example'; },
] as $label => $change) {
    $GLOBALS['tw_settings'] = $managed_url;
    $GLOBALS['tw_options']  = $managed_site + ['postquality_workflow_version_seen' => $older];
    $change();
    $page = $render_workflow($GLOBALS['tw_settings']);
    check("gate fails ($label): Re-import the workflow as before, no Update workflow, no Rotate token; its target, the Set up by hand disclosure, is on the page", str_contains($page, 'button-primary pqm-reimport" href="#pqm-by-hand"')
        && !str_contains($page, 'pqm-update-workflow') && !str_contains($page, 'pqm-rotate-token') && !str_contains($page, $in_place) && $primaries($page) === 1
        && str_contains($page, '<details class="pqm-disclosure" id="pqm-by-hand">'));
}
$GLOBALS['tw_settings'] = $managed_url;
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'revision' => POSTQUALITY_WORKFLOW_REVISION, 'via' => 'test', 'at' => time()]]);
check('up to date, managed: set up, no update button, no Set up by hand, Rotate token still there', $state_of($page) === 'set-up' && !str_contains($page, 'pqm-update-workflow')
    && !str_contains($page, 'id="pqm-by-hand"') && str_contains($page, $rotate));
// PQM-58: the current version from an older template revision (absent = 0): optional, in the set-up block, the fix secondary.
$revision_line = 'A newer revision of the workflow is available. It is optional: every command keeps working without it.';
$behind        = ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time()];
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => $behind]);
check('PQM-58, revision behind, managed: set up, "Your workflow answers.", the line, Update workflow secondary; exactly ' . ($built ? 'one primary (Run your first review)' : 'no primary (unbuilt)'),
    $state_of($page) === 'set-up' && $sentence_of($page) === 'Your workflow answers.' && str_contains($block_of($page), '<p>' . $revision_line . ' Update workflow replaces the workflow\'s nodes, changes made in n8n included; its credentials, webhook path and name stay.</p>')
    && str_contains($block_of($page), str_replace('button button-primary pqm-update-workflow', 'button pqm-update-workflow', $update)) && !str_contains($page, $update)
    && $primaries($page) === ($built ? 1 : 0) && !str_contains($page, 'id="pqm-by-hand"') && str_contains($page, $rotate));
check('... the Application Password sentence after it (the map lacks the WordPress credential, Pro)', str_contains($block_of($page), '<p>' . $app_sentence_58 = 'Update workflow also creates an Application Password on your profile, so n8n can save rewrites; the plugin revokes it when the setup is removed.'));
$page = $render_workflow($managed_url, $adopted_site + ['postquality_workflow_version_seen' => $behind]);
check('... adopted: the secondary Update carries data-pqm-confirm="update"', str_contains($page, str_replace('button button-primary pqm-update-workflow', 'button pqm-update-workflow', $update_asks)) && $primaries($page) === ($built ? 1 : 0));
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => $behind];
$page = $render_workflow($managed_url);
check('PQM-58, revision behind, by hand (no map): the line names the download, Re-import the workflow secondary, Set up by hand on the page, one primary at most',
    $state_of($page) === 'set-up' && str_contains($page, $revision_line . ' To take it, download the workflow in Set up by hand and import it in n8n again.')
    && str_contains($block_of($page), '<a class="button pqm-reimport" href="#pqm-by-hand">Re-import the workflow</a>') && !str_contains($page, 'button-primary pqm-reimport')
    && str_contains($page, '<details class="pqm-disclosure" id="pqm-by-hand">') && !str_contains($page, 'pqm-update-workflow') && $primaries($page) === ($built ? 1 : 0));
$page = $render_workflow($managed_url, ['postquality_workflow_version_seen' => $behind + ['revision' => POSTQUALITY_WORKFLOW_REVISION]]);
check('PQM-58, current revision, by hand: "Your workflow answers." as today, no line, no Re-import', $state_of($page) === 'set-up' && !str_contains($page, $revision_line) && !str_contains($page, 'pqm-reimport'));
$page = $render_workflow($managed_url, ['postquality_workflow_version_seen' => $behind + ['revision' => POSTQUALITY_WORKFLOW_REVISION + 1]]);
check('PQM-58, a newer revision than this build (a later template): nothing offered', !str_contains($page, $revision_line) && !str_contains($page, 'pqm-reimport'));
$page = $render_workflow($managed_url, ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION - 1, 'via' => 'test', 'at' => time()]]);
check('PQM-58, an older version by hand: required as today (needs attention, Re-import the primary), no revision line', $state_of($page) === 'outdated'
    && str_contains($page, 'button button-primary pqm-reimport') && !str_contains($page, $revision_line));
// Bug 143: a test found the workflow gone (n8n's own JSON 404 by id): no version, no workflow actions; any other failure keeps both.
$gone_failure = ['message' => PostQuality_N8n::gone_sentence(), 'at' => time(), 'gone' => true];
foreach (['current' => POSTQUALITY_WORKFLOW_VERSION, 'older' => POSTQUALITY_WORKFLOW_VERSION - 1] as $label => $version) {
    $page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => ['version' => $version, 'via' => 'test', 'at' => time() - 7200, 'failed' => $gone_failure]]);
    check("bug 143, gone ($label, managed): failing, the gone sentence once, Test again the one primary; no version line, no Update workflow, no Rotate token",
        $state_of($page) === 'failing' && $sentence_of($page) === 'The last test just now did not pass: ' . PostQuality_N8n::gone_sentence() && substr_count($page, PostQuality_N8n::gone_sentence()) === 1
        && str_contains($block_of($page), 'button button-primary pqm-test-connection">Test again</button>') && $primaries($page) === 1
        && !str_contains($page, 'pqm-workflow-version') && !str_contains($page, 'pqm-update-workflow') && !str_contains($page, 'pqm-rotate-token'));
}
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time() - 7200, 'failed' => ['message' => 'n8n responded with 404.', 'at' => time()]]]);
check('... any other failed test (managed): the last passing version under it, Rotate token stays', $state_of($page) === 'failing'
    && str_contains($page, '<p class="description pqm-workflow-version">Version ' . POSTQUALITY_WORKFLOW_VERSION . ' · checked 2 hours ago by a test.</p>') && str_contains($page, $rotate));
// Bug 143: an action's reply shows once — dropped when the sentence already says it, kept otherwise.
$GLOBALS['tw_options'] = $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time(), 'miswired' => $sentence]];
$body = PostQuality_Admin::render_workflow_body($sentence, 'warning');
check('bug 143, a mis-wired test\'s reply equals the sentence: no outcome line (no amber line in a red block), the sentence once', $outcome_of($body) === '' && substr_count($body, $sentence) === 1 && $state_of($body) === 'failing');
$GLOBALS['tw_options'] = $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time()]];
$body = PostQuality_Admin::render_workflow_body('Ping OK — the route works.', 'success');
check('... a passing test keeps its outcome line', $outcome_of($body) === 'is-success: Ping OK — the route works.' && $state_of($body) === 'set-up');
$cause = 'n8n refused the webhook credential (HTTP 401).';
$GLOBALS['tw_options'] = $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time(), 'failed' => ['message' => $cause, 'at' => time()]]];
$body = PostQuality_Admin::render_workflow_body('Your workflow is set up and active in n8n, but the test did not pass. ' . $cause . ' If your n8n serves webhooks on another address than its editor, copy the production URL.', 'error');
check('... a failed test\'s reply wrapping the cause (provisioning, Save and test): the prefix and the hint stay, the cause shows once, in the sentence',
    $outcome_of($body) === 'is-error: Your workflow is set up and active in n8n, but the test did not pass. If your n8n serves webhooks on another address than its editor, copy the production URL.'
    && substr_count($body, $cause) === 1 && $sentence_of($body) === 'The last test just now did not pass: ' . $cause);

/* Bug 113 (decision 3): Update workflow creates the WordPress credential a map lacks, with the viewer's Application Password — said beside it. */
echo "Status block — the Application Password sentence beside Update workflow (bug 113, Pro)\n";
$app_sentence = 'Update workflow also creates an Application Password on your profile, so n8n can save rewrites; the plugin revokes it when the setup is removed.';
$after_in_place = static fn(string $html): bool => preg_match('#<p>' . preg_quote($in_place, '#') . '</p>\s*<p>' . preg_quote($app_sentence, '#') . '</p>#', $html) === 1;
$free_variant = ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time(), 'variant' => 'free'];
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => $free_variant]);
check('Free → Pro (the map {webhook, anthropic}, the Free variant answering, Application Passwords on): the sentence right after the in-place one, once; still one primary',
    $after_in_place($block_of($page)) && substr_count($page, $app_sentence) === 1 && $primaries($page) === 1 && str_contains($page, $update));
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => $older]);
check('... an older workflow on that map: the same', $after_in_place($block_of($page)));
$page = $render_workflow($managed_url, $adopted_site + ['postquality_workflow_version_seen' => $older]);
check('... an adopted map with Rewrite unwired: the same, beside the Update button that asks first', $after_in_place($block_of($page)) && str_contains($page, $update_asks));
$wired_site = [PostQuality_N8n::SETUP_OPTION => array_replace_recursive($managed_site[PostQuality_N8n::SETUP_OPTION], ['credentials' => ['wordpress' => 'c-wp']])] + $managed_site;
$page = $render_workflow($managed_url, $wired_site + ['postquality_workflow_version_seen' => $older]);
check('not said: a map that has the WordPress credential (nothing to create)', str_contains($page, $in_place) && !str_contains($page, $app_sentence));
$GLOBALS['tw_app_passwords'] = false;
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => $free_variant]);
$GLOBALS['tw_app_passwords'] = true;
check('... Application Passwords unavailable for the viewer (none can be made: Rewrite goes without a credential)', str_contains($page, $in_place) && !str_contains($page, $app_sentence));
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => $older + ['miswired' => $sentence]]);
check('... a mis-wiring first (Test again the primary, Update secondary, no update notice)', !str_contains($page, $app_sentence));
$page = $render_workflow($managed_url, $managed_site + ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'revision' => POSTQUALITY_WORKFLOW_REVISION, 'via' => 'test', 'at' => time()]]);
check('... up to date (no update offered)', !str_contains($page, $app_sentence));
$GLOBALS['tw_settings'] = ['n8n_webhook_url' => 'https://n8n.example/webhook/elsewhere'];
$page = $render_workflow($GLOBALS['tw_settings'], $managed_site + ['postquality_workflow_version_seen' => $free_variant]);
check('... not managed (the URL off the map\'s path: Re-import, not Update)', str_contains($page, 'pqm-reimport') && !str_contains($page, $app_sentence));
$GLOBALS['tw_settings'] = $managed_url;
check('the sentence sits in a Pro-marker block, reading the map and the viewer\'s Application Passwords (source)', (bool) preg_match(
    "/if \\( postquality_fs\\(\\)->is__premium_only\\(\\) \\) \\{[^}]*\\\$map = get_option\\(PostQuality_N8n::SETUP_OPTION, \\[\\]\\);\\s*if \\(empty\\(\\\$map\\['credentials'\\]\\['wordpress'\\]\\) && wp_is_application_passwords_available_for_user\\(wp_get_current_user\\(\\)\\)\\) \\{\\s*\\\$details\\[\\] = __\\('Update workflow also creates an Application Password/", $src));
/* Without the built assets, nothing can open the dialog: the setup button is left out, the build warning says why. */
check('the setup button renders only with the built assets (source: app_built() gates $setup_button; render_app_root() uses the same check)',
    (bool) preg_match('/\$setup_button = static fn\(string \$label, string \$step = \'\'\): string => !self::app_built\(\) \? \'\' :/', $src)
    && substr_count($src, 'self::app_built()') === 4 && // the setup button, render_app_root(), the Finish setting up link, Use the guided setup instead (story 106)
     str_contains($src, "private static function app_built(): bool\n    {\n        return file_exists(POSTQUALITY_PLUGIN_DIR . 'admin/build/index.asset.php');"));
$page = $render_workflow(['n8n_webhook_url' => '', 'webhook_token' => 'tok-35']);
check('... state 1 ' . ($built ? 'built: Set up n8n is the one primary' : 'unbuilt: no Set up n8n, no primary, the build warning'), $built
    ? str_contains($page, 'button-primary pqm-open-setup">Set up n8n</button>') && $primaries($page) === 1
    : !str_contains($page, 'pqm-open-setup') && $primaries($page) === 0 && str_contains($page, 'This page has not been built yet.'));
check('the body renders no secret: not the n8n key', !str_contains($page, '"k"') && !str_contains($page, 'api_key'));
$GLOBALS['tw_options'] = [];
$GLOBALS['tw_settings'] = [];

/* Story 35: the token's reach, both directions */
echo "n8n Workflow page — secured connection copy (story 35)\n";
$settings_html = render_for(['postquality_manage_settings'], true);
check('Settings token description says both directions',
    str_contains($settings_html, 'Shared secret for both directions, always in the X-PQM-Token header: WordPress sends it to start the workflow'));
$GLOBALS['tw_settings'] = [];

/* Story 35: the ping — executed through ajax_test_connection() */
echo "Test ping — test URL refused, token header sent (story 35)\n";
class PQM_Json_Exit extends Exception { public function __construct(public bool $ok, public $data, public $status = null) { parent::__construct(); } }
/* Records the nonce action; a bad nonce dies like core's (-1, HTTP 403) before any payload. */
function check_ajax_referer($action = -1, ...$a) {
    $GLOBALS['tw_referer'][] = $action;
    if (!empty($GLOBALS['tw_bad_nonce'])) { throw new PQM_Json_Exit(false, -1, 403); }
    return true;
}
function wp_unslash($v) { return $v; }
function wp_send_json_error($data = null, $status = null) { throw new PQM_Json_Exit(false, $data, $status); }
function wp_send_json_success($data = null, $status = null) { throw new PQM_Json_Exit(true, $data, $status); }
function wp_remote_post($url, $args) {
    $GLOBALS['tw_pings'][] = [$url, $args];
    pqm_harness_ping_callback($args, $GLOBALS['tw_ping_callback'] ?? 'received'); // story 2: n8n calls the site back before the plugin reads the reply
    return $GLOBALS['tw_ping_error'] ?? ['response' => ['code' => $GLOBALS['tw_ping_code'] ?? 200], 'body' => $GLOBALS['tw_ping_body'] ?? ''];
}
function register_rest_route($ns, $route, $args) { $GLOBALS['pqm_routes'][$ns . $route] = $args; }
PostQuality_REST_API::register_routes(); // story 2: the stub's callback lands on the registered /ping/{id} route
function ping(string $url): PQM_Json_Exit {
    $GLOBALS['tw_pings'] = [];
    $_POST = ['webhook_url' => $url];
    try { PostQuality_Admin::ajax_test_connection(); } catch (PQM_Json_Exit $e) { return $e; }
    return new PQM_Json_Exit(false, 'no response sent');
}
$GLOBALS['tw']['caps'] = ['postquality_manage_settings'];
$GLOBALS['tw_settings'] = ['webhook_token' => 'tok-35'];
foreach (['https://n8n.example.com/webhook-test/pqm-execute', 'https://acme.app.n8n.cloud/webhook-test/pqm-execute'] as $url) {
    $r = ping($url);
    check("test URL $url: error with the warning copy, nothing sent", $r->ok === false && $r->data === postquality_webhook_url_warning($url)
        && str_starts_with($r->data, 'This is an n8n test URL') && $GLOBALS['tw_pings'] === []);
}
foreach (['https://acme.app.n8n.cloud/webhook/pqm-execute', 'https://n8n.example.com/webhook/pqm-execute'] as $url) {
    $r = ping($url);
    check("production URL $url: ping sent with X-PQM-Token, success", $r->ok === true && count($GLOBALS['tw_pings']) === 1
        && $GLOBALS['tw_pings'][0][1]['headers'] === ['Content-Type' => 'application/json', 'X-PQM-Token' => 'tok-35']);
}

/* Story 36: the ping names a refused credential, and an old import's 2xx proves reachability only */
echo "Test ping — refused credential, pre-v4 import (story 36)
";
$prod = 'https://acme.app.n8n.cloud/webhook/pqm-execute';
foreach ([401, 403] as $code) {
    $GLOBALS['tw_ping_code'] = $code;
    $r = ping($prod);
    check("n8n $code: error naming the Webhook Trigger's credential, its Name and Value", $r->ok === false
        && $r->data === "n8n refused the webhook credential (HTTP $code). In n8n, open the Webhook Trigger's Header Auth credential: its Name must be X-PQM-Token and its Value this site's webhook token. Then try again.");
}
$GLOBALS['tw_ping_code'] = 200;
$GLOBALS['tw_options'] = [];
$_POST = [];
$GLOBALS['tw_settings'] = [];

/* Workflow version handshake (v5): the status block and the ping that refreshes it (story 67: the whole body) */
echo "Workflow version status and the ping handshake\n";
$saved  = 'https://n8n.example/webhook'; // the stub's stored n8n_webhook_url
$seen   = static fn() => $GLOBALS['tw_options']['postquality_workflow_version_seen'] ?? null;

/* Row: fresh / just served — option absent (the stub saves a URL: not checked yet) */
$GLOBALS['tw_options'] = [];
$page = $render_workflow([]);
$block = $block_of($page);
$island = max((int) strpos($page, 'id="pqm-setup-root"'), (int) strpos($page, 'This page has not been built yet.')); // built or not
check('fresh: one status block, right under the setup island, first in the body',
    $block !== '' && substr_count($page, 'class="pqm-workflow-status"') === 1 && $island > 0
    && $island < strpos($page, 'pqm-workflow-status') && strpos($page, 'pqm-workflow-body') < strpos($page, 'pqm-workflow-status'));
check('fresh: "Saved, not checked yet.", no version line', $state_of($page) === 'not-checked' && $sentence_of($page) === 'Saved, not checked yet.' && !str_contains($block, 'pqm-workflow-version'));
check('the page renders the body through the one renderer', str_contains($page, PostQuality_Admin::render_workflow_body()));

/* Row: legacy int option from a pre-v5 plugin — needs attention for N < current, no time */
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => POSTQUALITY_WORKFLOW_VERSION - 1];
$block = $block_of(PostQuality_Admin::render_workflow_body());
check('legacy int ' . (POSTQUALITY_WORKFLOW_VERSION - 1) . ': outdated, "Version N · reported with a result." (bug 143), no time',
    str_contains($block, 'this plugin needs ' . POSTQUALITY_WORKFLOW_VERSION . '.') && str_contains($block, 'Version ' . (POSTQUALITY_WORKFLOW_VERSION - 1) . ' · reported with a result.')
    && !str_contains($block, 'ago') && !str_contains($block, 'just now'));
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => (string) POSTQUALITY_WORKFLOW_VERSION];
check('legacy int = current (stored as a string by WP): set up', $state_of(PostQuality_Admin::render_workflow_body()) === 'set-up');

/* Row: a command's report, hours old */
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'command', 'at' => time() - 7200]];
$block = $block_of(PostQuality_Admin::render_workflow_body());
check('command report, 2 h old: set up, "Version N · reported 2 hours ago with a result." (bug 143)', str_contains($block, 'data-state="set-up"')
    && str_contains($block, 'Version ' . POSTQUALITY_WORKFLOW_VERSION . ' · reported 2 hours ago with a result.') && !str_contains($block, 'by a command'));

/* Row: ping, v5 reply, saved URL — starting from the "needs attention" state */
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => POSTQUALITY_WORKFLOW_VERSION - 1];
check('before the ping: outdated', $state_of($render_workflow([])) === 'outdated');
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . POSTQUALITY_WORKFLOW_REVISION . '}';
$r = ping(''); // the n8n Workflow page sends no URL: the saved one is pinged
$report = $seen();
check('v5 reply, saved URL: pinged the saved URL, stored {5, via test, at now}', $GLOBALS['tw_pings'][0][0] === $saved
    && is_array($report) && $report['version'] === POSTQUALITY_WORKFLOW_VERSION && $report['via'] === 'test' && abs($report['at'] - time()) <= 5);
check('v5 reply, the callback received: message says reachable, credential right, workflow up to date, the round trip works (story 2)', $r->ok === true
    && $r->data['message'] === 'Ping OK — this site reaches n8n, the webhook credential is right, your workflow is up to date and n8n called this site back with the right token: the round trip works.');
check('... the ping body carried callback_url = /ping/{id} and auth_token = the webhook token; the pending ping is gone',
    (bool) preg_match('#^/wp-json/post-quality/v1/ping/[A-Za-z0-9]{20}$#', json_decode($GLOBALS['tw_pings'][0][1]['body'], true)['callback_url'] ?? '')
    && json_decode($GLOBALS['tw_pings'][0][1]['body'], true)['auth_token'] === postquality_get_settings()['webhook_token'] && !isset($GLOBALS['tw_options']['postquality_ping']));
check('v5 reply: outdated false (the page shows a success)', ($r->data['outdated'] ?? null) === false);
check('v5 reply: the shape unchanged by entry 7 (no miswired key; no n8n key stored, so no diagnosis)', array_keys($r->data) === ['message', 'outdated', 'status_html']
    && !isset($seen()['miswired']));
check('v5 reply: status_html = the renderer\'s body with the message first (a success): set up, "Version 5 · checked just now by a test."',
    ($r->data['status_html'] ?? '') === PostQuality_Admin::render_workflow_body($r->data['message'], 'success') && $state_of($r->data['status_html']) === 'set-up'
    && $outcome_of($r->data['status_html']) === 'is-success: ' . $r->data['message']
    && str_contains($r->data['status_html'], 'Version ' . POSTQUALITY_WORKFLOW_VERSION . ' · checked just now by a test.'));
check('PQM-58: the Test button records the replied revision beside the version, nothing announced', ($report['revision'] ?? null) === POSTQUALITY_WORKFLOW_REVISION
    && !str_contains($r->data['status_html'], 'A newer revision'));
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . '}';
$r = ping('');
check('PQM-58: a reply without workflow_revision (before the stamp): no revision stored (reads 0), set up, the optional line, the same ping message',
    !array_key_exists('revision', $seen()) && $seen()['version'] === POSTQUALITY_WORKFLOW_VERSION && $state_of($r->data['status_html']) === 'set-up'
    && str_contains($r->data['status_html'], 'A newer revision of the workflow is available.') && str_contains($r->data['message'], 'your workflow is up to date'));
// PQM-58 review: a forged revision in the ping reply never fails the test, never stores a negative or unbounded number, never offers a downgrade.
foreach ([
    'PHP_INT_MIN (absint() would make it a float)' => ['-9223372036854775808', null, true],
    'negative'                                     => ['-5', null, true],
    'a string'                                     => ['"abc"', null, true],
    'an array'                                     => ['[1,2]', null, true],
    'true'                                         => ['true', null, true],
    'a float beyond int'                           => ['1e30', 1000000, false],
    'PHP_INT_MAX'                                  => ['9223372036854775807', 1000000, false],
] as $label => [$forged, $stored, $line]) {
    $GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . $forged . '}';
    $r = ping('');
    check("PQM-58: a forged revision in the ping reply ($label): the test passes, revision " . ($stored ?? 'none') . ' stored, ' . ($line ? 'the optional line' : 'nothing offered')
        . ', the version as replied', $r->ok === true && ($seen()['revision'] ?? null) === $stored && $seen()['version'] === POSTQUALITY_WORKFLOW_VERSION
        && $state_of($r->data['status_html']) === 'set-up' && str_contains($r->data['status_html'], 'A newer revision of the workflow is available.') === $line);
}
check('postquality_workflow_revision_of(): 3 → 3, "2" → 2, 1.9 → 1, 0 → 0, null → 0, NAN → 0, INF → 0',
    postquality_workflow_revision_of(3) === 3 && postquality_workflow_revision_of('2') === 2 && postquality_workflow_revision_of(1.9) === 1
    && postquality_workflow_revision_of(0) === 0 && postquality_workflow_revision_of(null) === 0 && postquality_workflow_revision_of(NAN) === 0 && postquality_workflow_revision_of(INF) === 0);
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . POSTQUALITY_WORKFLOW_REVISION . '}';
$r = ping($saved);
check('a posted URL equal to the saved one: recorded too, status_html sent', $r->ok === true && isset($r->data['status_html']) && $seen()['via'] === 'test');

/* Row: ping, older reply (v1–v4: n8n's default body, or not JSON) */
foreach (['n8n default body' => '{"message":"Workflow was started"}', 'non-JSON body' => 'Workflow was started', 'empty body' => ''] as $label => $body) {
    $GLOBALS['tw_options'] = [];
    $GLOBALS['tw_ping_body'] = $body;
    $r = ping('');
    check("older reply ($label): stored {0, via test}", ($seen()['version'] ?? null) === 0 && $seen()['via'] === 'test');
    check("older reply ($label): reachability only, points to re-importing, never claims the credential",
        $r->ok === true && !str_contains($r->data['message'], 'credential')
        && $r->data['message'] === 'Ping OK — this site reaches n8n, but your n8n workflow is an older version: download or re-import it on the n8n Workflow page, paste the re-imported workflow\'s production URL, from its Webhook Trigger, as the n8n Webhook URL in Settings, then send another ping. A workflow older than version 6 gets a new production URL: from version 6, each site\'s workflow has its own.');
    check("older reply ($label): outdated true (the page shows a warning, not a success)", ($r->data['outdated'] ?? null) === true);
    check("older reply ($label): status_html needs attention, the message a warning, \"an older version that does not report its number\"",
        $state_of($r->data['status_html']) === 'outdated' && $outcome_of($r->data['status_html']) === 'is-warning: ' . $r->data['message']
        && str_contains($r->data['status_html'], 'Your workflow is an older version that does not report its number; this plugin needs ' . POSTQUALITY_WORKFLOW_VERSION . '.'));
}
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . (POSTQUALITY_WORKFLOW_VERSION - 1) . '}';
$r = ping('');
check('reply with an older number: older-version message, needs attention, outdated true, no callback waited for', ($seen()['version'] ?? null) === POSTQUALITY_WORKFLOW_VERSION - 1
    && str_contains($r->data['message'], 'an older version') && !str_contains($r->data['message'], 'call this site back') && $state_of($r->data['status_html']) === 'outdated' && $r->data['outdated'] === true);
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":5}'; // 5: the last version before the per-site webhook path
$r = ping('');
check('reply with a pre-v6 number: message and block say the re-import gives a new production URL',
    str_ends_with($r->data['message'], 'A workflow older than version 6 gets a new production URL: from version 6, each site\'s workflow has its own.') && str_contains($r->data['status_html'], 'A re-import gives it a new production URL.'));

/* Row (story 2): the callback refused or missing — a failed test, recorded, the page needs attention */
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => 1700000000]];
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . POSTQUALITY_WORKFLOW_REVISION . '}';
$GLOBALS['tw_ping_callback'] = 'refused';
$r = ping('');
check('current reply, the callback refused (wrong token): error, the message names the token and the POST Result to WordPress node', $r->ok === false
    && $r->data['message'] === 'n8n reached this site, but the callback was refused: it carried a token that is not this site\'s webhook token. In n8n, open the POST Result to WordPress node and set its X-PQM-Token header to {{ $json.auth_token }}, then test again.');
check('... recorded as the failure, the version kept; the body needs attention with "did not pass" (the cause once: no outcome line repeating it, bug 143), Test again the one primary; no pending ping left',
    (postquality_workflow_report()['failed']['message'] ?? '') === $r->data['message'] && postquality_workflow_report()['version'] === POSTQUALITY_WORKFLOW_VERSION
    && $state_of($r->data['status_html']) === 'failing' && $outcome_of($r->data['status_html']) === '' && substr_count($r->data['status_html'], $r->data['message']) === 1
    && $sentence_of($r->data['status_html']) === 'The last test just now did not pass: ' . $r->data['message'] && $primaries($r->data['status_html']) === 1 && !isset($GLOBALS['tw_options']['postquality_ping']));
$GLOBALS['tw_ping_callback'] = 'none';
$r = ping('');
check('current reply, no callback within the wait: error, one ping (the Test button never retries, bug 138), the message names the wait, this site\'s REST address and the execution log', $r->ok === false && count($GLOBALS['tw_pings']) === 1
    && $r->data['message'] === 'n8n accepted the ping but did not call this site back within 0 seconds. n8n must reach /wp-json/ (this site\'s REST API): a local, private or password-protected site cannot be called back. Check the ping\'s execution in n8n, then test again.'
    && $state_of($r->data['status_html']) === 'failing' && (postquality_workflow_report()['failed']['message'] ?? '') === $r->data['message'] && !isset($GLOBALS['tw_options']['postquality_ping']));
$GLOBALS['tw_ping_callback'] = 'received';
$r = ping('');
check('... the next ping with the callback received clears the failure: set up, the round trip proven', $r->ok === true && !isset(postquality_workflow_report()['failed']) && $state_of($r->data['status_html']) === 'set-up');
check('the wait is the filter postquality_ping_callback_wait, PING_WAIT = 8 s by default, one read per 500 ms with the options cache bypassed (source)',
    (bool) preg_match("/apply_filters\('postquality_ping_callback_wait', self::PING_WAIT\)/", $src) && PostQuality_Admin::PING_WAIT === 8
    && (bool) preg_match("/wp_cache_delete\(self::PING_OPTION, 'options'\);.*?usleep\(500000\);/s", $src));

/* Row: ping, unsaved URL (a posted URL ≠ saved) — message only */
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => POSTQUALITY_WORKFLOW_VERSION - 1];
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . POSTQUALITY_WORKFLOW_REVISION . '}';
$r = ping('https://other.example/webhook/pqm-execute');
check('unsaved URL: up-to-date message, outdated false, nothing stored, no status_html', $r->ok === true
    && str_contains($r->data['message'], 'your workflow is up to date') && !isset($r->data['status_html']) && $r->data['outdated'] === false
    && $seen() === POSTQUALITY_WORKFLOW_VERSION - 1);

/* Rows (story 54): the template variant on the Pro build (the harness runs the Pro build) */
$free_notice = 'Your workflow is the Free variant: it lacks the Sources, SEO, Audit and Rewrite branches.';
$GLOBALS['tw_options'] = [];
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . POSTQUALITY_WORKFLOW_REVISION . ',"workflow_variant":"free"}';
$r = ping('');
check('Free template answers on the Pro build: stored {5, via test, variant free}',
    ($seen()['variant'] ?? null) === 'free' && $seen()['version'] === POSTQUALITY_WORKFLOW_VERSION && $seen()['via'] === 'test');
check('... outdated true, the message names the Free variant and points to re-importing', $r->ok === true && $r->data['outdated'] === true
    && $r->data['message'] === 'Ping OK — this site reaches n8n, but your n8n workflow is the Free variant, without the Sources, SEO, Audit and Rewrite branches: download or re-import it on the n8n Workflow page, paste the re-imported workflow\'s production URL, from its Webhook Trigger, as the n8n Webhook URL in Settings, then send another ping.');
check('... status_html: the Free-variant sentence once, not the version one',
    $sentence_of($r->data['status_html']) === $free_notice && !str_contains($r->data['status_html'], 'this plugin needs'));
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . POSTQUALITY_WORKFLOW_REVISION . '}';
$r = ping('');
check('legacy v5 reply (no variant): read as Pro, up to date, set up', !isset($seen()['variant'])
    && $r->data['outdated'] === false && $state_of($r->data['status_html']) === 'set-up');
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . POSTQUALITY_WORKFLOW_REVISION . ',"workflow_variant":"pro"}';
$r = ping('');
check('a reply stating pro: stored without a variant, up to date', !isset($seen()['variant']) && $r->data['outdated'] === false);

/* Row: ping fails — the failure recorded on the report (story 67), the version kept; the body needs attention */
$before = ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'command', 'at' => 1700000000];
foreach ([401, 403, 404, 500] as $code) {
    $GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => $before];
    $GLOBALS['tw_ping_code'] = $code;
    $r = ping('');
    check("ping fails (HTTP $code): error {message, status_html}, the failure recorded with its message, the version kept", $r->ok === false && is_array($r->data)
        && array_keys($r->data) === ['message', 'status_html'] && postquality_workflow_report() === $before + ['failed' => ['message' => $r->data['message'], 'at' => postquality_workflow_report()['failed']['at'] ?? 0]]
        && abs((postquality_workflow_report()['failed']['at'] ?? 0) - time()) <= 5);
    check("ping fails (HTTP $code): the body needs attention (failing), the message in its sentence once, no outcome line repeating it (bug 143), Test again the one primary",
        $state_of($r->data['status_html']) === 'failing' && $outcome_of($r->data['status_html']) === '' && substr_count($r->data['status_html'], $r->data['message']) === 1
        && $sentence_of($r->data['status_html']) === 'The last test just now did not pass: ' . $r->data['message'] && $primaries($r->data['status_html']) === 1
        && str_contains($r->data['status_html'], 'button button-primary pqm-test-connection">Test again</button>'));
}
$GLOBALS['tw_ping_code'] = 200;
$GLOBALS['tw_ping_error'] = new WP_Error('http_request_failed', 'cURL error 28: Operation timed out');
$r = ping('');
check('ping fails (WP_Error): "Could not connect" message, recorded',
    $r->ok === false && $r->data['message'] === 'Could not connect to n8n: cURL error 28: Operation timed out' && (postquality_workflow_report()['failed']['message'] ?? null) === $r->data['message']);
unset($GLOBALS['tw_ping_error']);
$GLOBALS['tw_ping_body'] = '{"ok":true,"workflow_version":' . POSTQUALITY_WORKFLOW_VERSION . ',"workflow_revision":' . POSTQUALITY_WORKFLOW_REVISION . '}';
$r = ping('');
check('a passing ping after: the failure cleared, set up', !isset(postquality_workflow_report()['failed']) && $state_of($r->data['status_html']) === 'set-up');
$GLOBALS['tw_ping_code'] = 404;
$GLOBALS['tw_options'] = [];
ping('https://other.example/webhook/pqm-execute');
check('a failed ping of an unsaved URL records nothing', $seen() === null);
$GLOBALS['tw_ping_code'] = 200;
unset($GLOBALS['tw_ping_body']);

/* Row: tab regains focus, the dialog closes — ajax_workflow_status() answers the body, never pings (D1) */
$status_read = static function (): PQM_Json_Exit {
    $GLOBALS['tw_pings'] = [];
    $GLOBALS['tw_referer'] = [];
    try { PostQuality_Admin::ajax_workflow_status(); } catch (PQM_Json_Exit $e) { return $e; }
    return new PQM_Json_Exit(false, 'no response sent');
};
$stored = ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'command', 'at' => time() - 7200];
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => $stored];
$r = $status_read();
check('status read: checks the page nonce (postquality_admin_action)', $GLOBALS['tw_referer'] === ['postquality_admin_action']);
check('status read: answers {status_html} = the renderer\'s body, no outcome line, nothing else', $r->ok === true
    && $r->data === ['status_html' => PostQuality_Admin::render_workflow_body()] && str_contains($r->data['status_html'], 'reported 2 hours ago with a result')
    && !str_contains($r->data['status_html'], 'pqm-workflow-outcome'));
check('status read: never pings n8n, writes nothing', $GLOBALS['tw_pings'] === [] && $GLOBALS['tw_options'] === ['postquality_workflow_version_seen' => $stored]);
unset($GLOBALS['tw_options']['postquality_workflow_version_seen']);
check('status read after a serve (option gone): "Saved, not checked yet."', str_contains($status_read()->data['status_html'], 'Saved, not checked yet.'));
$GLOBALS['tw']['caps'] = ['postquality_manage_agents', 'postquality_view_reviews'];
$r = $status_read();
check('status read without postquality_manage_settings: 403 error, no body', $r->ok === false && $r->status === 403 && is_string($r->data));
$GLOBALS['tw']['caps'] = ['postquality_manage_settings'];
$GLOBALS['tw_bad_nonce'] = true;
$r = $status_read();
check('status read with a bad or expired nonce: dies (-1, 403) before any body', $r->ok === false && $r->data === -1 && $r->status === 403);
unset($GLOBALS['tw_bad_nonce']);
check('the status read is hooked as wp_ajax_postquality_workflow_status, beside the ping',
    str_contains(file_get_contents(dirname(__DIR__, 2) . '/postquality/postquality.php'),
        "add_action('wp_ajax_postquality_workflow_status', ['PostQuality_Admin', 'ajax_workflow_status']);"));

/* Row: the webhook URL changes — the report described the old URL's workflow */
$report = ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time()];
$old = ['n8n_webhook_url' => 'https://old.example/webhook/pqm-execute', 'cron_enabled' => false];
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => $report];
PostQuality_Admin::on_settings_updated('postquality_settings', $old, ['n8n_webhook_url' => 'https://new.example/webhook/pqm-execute'] + $old);
check('settings saved with another webhook URL: report forgotten ("not checked yet")', $seen() === null);
$GLOBALS['tw_options'] = ['postquality_workflow_version_seen' => $report];
PostQuality_Admin::on_settings_updated('postquality_settings', $old, ['cron_enabled' => true] + $old);
check('settings saved with the same webhook URL: report kept', $seen() === $report);
PostQuality_Admin::on_settings_updated('blogname', 'a', 'b');
check('another option updated: report untouched', $seen() === $report);
check('updated_option is hooked with its three args (old and new value)',
    str_contains(file_get_contents(dirname(__DIR__, 2) . '/postquality/postquality.php'),
        "add_action('updated_option', ['PostQuality_Admin', 'on_settings_updated'], 10, 3);"));

/* The setup dialog swaps the body after its connect and its provisioning; every close asks for a refresh (src/, tests/js/) */
$steps_js = file_get_contents(dirname(__DIR__, 2) . '/src/setup/steps.js');
$setup_js = file_get_contents(dirname(__DIR__, 2) . '/src/setup/index.js');
$swap_js  = file_get_contents(dirname(__DIR__, 2) . '/src/kit/swap-status-block.js'); // the one swap for React callers
$entry_js = file_get_contents(dirname(__DIR__, 2) . '/src/index.js');
check('the setup dialog swaps #pqm-workflow-body\'s content with status_html (connect and provisioning), warns when outdated, and asks for a refresh on close',
    str_contains($swap_js, "document.getElementById( 'pqm-workflow-body' )") && str_contains($swap_js, 'body.innerHTML = html')
    && str_contains($steps_js, "import swapStatusBlock from '../kit/swap-status-block';")
    && str_contains($steps_js, 'swapStatusBlock( data.status_html )') && str_contains($steps_js, 'swapStatusBlock( reply.status_html )')
    && (bool) preg_match("/data\\.outdated \\) \\{\\s*status = 'warning';/", $steps_js)
    && str_contains($setup_js, 'requestWorkflowRefresh( SETUP_CLOSED_EVENT, focus )') && !str_contains($setup_js, 'window.location.reload'));
check('the n8n connection island remounts on every swap, secondary on the page; no island reads the block for a primary button any more',
    str_contains($entry_js, 'document.addEventListener( WORKFLOW_STATUS_EVENT, mountConnection )') && str_contains($entry_js, '<N8nConnection variant="secondary" />')
    && !file_exists(dirname(__DIR__, 2) . '/src/kit/use-reimport-shown.js'));

$GLOBALS['tw_options'] = [];
$_POST = [];
$GLOBALS['tw_settings'] = [];

/* Story 36: the setup dialog island — mount point, assets, welcome notice */
echo "n8n Workflow page — setup dialog island (story 36)\n";
$built = file_exists(dirname(__DIR__, 2) . '/postquality/admin/build/index.asset.php');
foreach (['fresh site' => ['n8n_webhook_url' => ''], 'connected site' => []] as $label => $settings) {
    $html = $render_workflow($settings);
    check("$label: the island's root div (or, unbuilt, the build notice) sits under the title",
        $built ? substr_count($html, '<div id="pqm-setup-root"></div>') === 1 : str_contains($html, 'This page has not been built yet.'));
    check("$label: no inline wizard", !str_contains($html, 'pqm-wizard'));
}
$fresh_page = $render_workflow(['n8n_webhook_url' => '']);
check('fresh site: ' . ($built ? 'the status block\'s Set up n8n opens the dialog (.pqm-open-setup)' : 'unbuilt: no Set up n8n, no primary (no dialog to open)') . '; nothing else on the page',
    ($built ? str_contains($fresh_page, 'pqm-open-setup') : !str_contains($fresh_page, 'pqm-open-setup') && $primaries($fresh_page) === 0
        && $state_of($fresh_page) === 'not-set-up' && $sentence_of($fresh_page) === 'Not connected to n8n yet.')
    && !str_contains($fresh_page, 'pqm-copy-button'));
check('connected site: Set up by hand (its copy rows) and the test button render', str_contains($html, 'pqm-copy-button') && str_contains($html, 'pqm-test-connection'));
$GLOBALS['tw_settings'] = [];

/* The Workflow hook loads both the app bundle (island) and pqm-admin.js (ping, copy) */
$GLOBALS['tw_enqueued'] = [];
function add_menu_page($pt, $mt, $cap, $slug, $cb = null, $icon = '', $pos = null) { return 'toplevel_page_' . $slug; }
function add_submenu_page($parent, $pt, $mt, $cap, $slug, $cb = null) { return 'postquality_page_' . $slug; }
function wp_enqueue_script($handle, ...$a) { $GLOBALS['tw_enqueued'][] = $handle; }
function wp_enqueue_style($handle, ...$a) {}
function wp_localize_script($handle, $name, $data) { $GLOBALS['tw_localized'][$handle] = $data; }
function wp_set_script_translations(...$a) {}
function wp_add_inline_script(...$a) {}
function wp_style_add_data(...$a) {}
PostQuality_Admin::register_pages();
PostQuality_Admin::enqueue_assets('postquality_page_postquality-workflow');
check('Workflow page enqueues pqm-admin.js' . ($built ? ' and the app bundle' : ' (app bundle skipped: unbuilt)'),
    in_array('postquality-admin', $GLOBALS['tw_enqueued'], true) && ($built ? in_array('postquality-app', $GLOBALS['tw_enqueued'], true) : true));
check('Copy feedback (story 111): "Copied." for every row, a "value is selected" fallback; no import line of its own',
    !array_key_exists('copied', $GLOBALS['tw_localized']['postquality-admin']['i18n'] ?? [])
    && ($GLOBALS['tw_localized']['postquality-admin']['i18n']['copiedValue'] ?? null) === 'Copied.'
    && ($GLOBALS['tw_localized']['postquality-admin']['i18n']['copyFailed'] ?? null) === 'Could not copy automatically. The value is selected — press Ctrl+C.');
$url_import = '/from url|(?<!re-)import (url|link)|pqm-import-url/i'; // "Re-import link" is the status block's other link
check('AC4 (story 111): the page script\'s strings name no URL import (the localized data, pqm-admin.js)',
    isset($GLOBALS['tw_localized']['postquality-admin']['i18n'])
    && !preg_match($url_import, (string) json_encode($GLOBALS['tw_localized']['postquality-admin'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))
    && !preg_match($url_import, (string) file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/js/pqm-admin.js')));
check('the inline wizard\'s i18n keys are gone', !isset($GLOBALS['tw_localized']['postquality-admin']['i18n']['saving'])
    && !isset($GLOBALS['tw_localized']['postquality-admin']['i18n']['savedPingFailed']));
check('the REST actions (story 67): the REST root and a wp_rest nonce are localized; the busy labels ride the buttons (data-pqm-busy), the test\'s and the network line in i18n; no Settings-field line',
    ($GLOBALS['tw_localized']['postquality-admin']['restUrl'] ?? null) === '/wp-json/post-quality/v1/'
    && ($GLOBALS['tw_localized']['postquality-admin']['restNonce'] ?? null) === 'nonce'
    && ($GLOBALS['tw_localized']['postquality-admin']['i18n']['testing'] ?? null) === 'Testing the connection…'
    && ($GLOBALS['tw_localized']['postquality-admin']['i18n']['networkError'] ?? null) === 'The request did not go through. Check your connection and try again.'
    && !isset($GLOBALS['tw_localized']['postquality-admin']['i18n']['updating']) && !isset($GLOBALS['tw_localized']['postquality-admin']['i18n']['enterWebhookUrl']));
$GLOBALS['tw_enqueued'] = [];
PostQuality_Admin::enqueue_assets('postquality_page_postquality-settings');
check('Settings page: pqm-admin.js only, no app bundle', $GLOBALS['tw_enqueued'] === ['postquality-admin']);

/* Welcome notice: until setup is complete, managers only; no URL: links to the auto-opening dialog; a URL saved: the first review or the fix (bug 129) */
$GLOBALS['tw_screen'] = 'toplevel_page_postquality-dashboard';
function get_current_screen() { return (object) ['id' => $GLOBALS['tw_screen']]; }
$notice_for = static function (array $caps, array $settings, array $options): string {
    $GLOBALS['tw']['caps'] = $caps;
    $GLOBALS['tw_settings'] = $settings;
    $GLOBALS['tw_options'] = $options;
    ob_start();
    PostQuality_Admin::admin_notices();
    $out = ob_get_clean();
    $GLOBALS['tw_options'] = [];
    $GLOBALS['tw_settings'] = [];
    return $out;
};
/* postquality_setup_complete() asks PostQuality_DB::has_result(): one get_var, stubbed per row */
$wpdb = new class { public $prefix = 'wp_'; public $has_result = null; public function prepare($sql, ...$args) { return $sql; } public function get_var($sql) { return $this->has_result; } };
$manager = ['postquality_manage_settings'];
$link = 'href="/wp-admin/admin.php?page=postquality-workflow&postquality_setup=1"';
$set_up_first = '<div class="notice notice-warning"><p>Welcome to PostQuality Content Review Manager! To start reviewing posts, set up the n8n workflow first — a guide walks you through it. <a ' . $link . '>Set up the workflow</a></p></div>';
$first_review = '<div class="notice notice-info"><p>Welcome to PostQuality Content Review Manager! Your webhook URL is saved: run your first review next. <a href="/wp-admin/admin.php?page=postquality-dashboard">Open the Dashboard</a></p></div>';
$needs_fix    = '<div class="notice notice-warning"><p>Welcome to PostQuality Content Review Manager! Your n8n workflow needs attention before your first review. <a href="/wp-admin/admin.php?page=postquality-workflow">See what to fix</a></p></div>';
$GLOBALS['tw_screen'] = 'postquality_page_postquality-posts';
$html = $notice_for($manager, ['n8n_webhook_url' => ''], []);
check('fresh site (Post Reviews): notice offers "Set up the workflow", linked to the auto-opening dialog (4.0.0\'s warning, unchanged)',
    $html === $set_up_first);
$GLOBALS['tw_screen'] = 'toplevel_page_postquality-dashboard';
check('bug 144: fresh site, no URL (Dashboard): no notice, the Connect card speaks there; setup_attention false',
    $notice_for($manager, ['n8n_webhook_url' => ''], []) === '' && PostQuality_Admin::setup_attention() === false);
$passing = ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time()]];
foreach (['postquality_page_postquality-posts' => 'Post Reviews', 'postquality_page_postquality-settings' => 'Settings'] as $screen_id => $screen_name) {
    $GLOBALS['tw_screen'] = $screen_id;
    $html = $notice_for($manager, [], []);
    check("bug 129: URL saved, not checked yet, no result ($screen_name): the info notice names the first review and links to the Dashboard; nothing asks to set up the workflow first",
        $html === $first_review && !str_contains($html, 'set up the n8n workflow first') && !str_contains($html, 'postquality_setup'));
    check("bug 129: URL saved, a passing check, no result ($screen_name): the same first-review notice",
        $notice_for($manager, [], $passing) === $first_review);
}
$GLOBALS['tw_screen'] = 'toplevel_page_postquality-dashboard';
check('bug 129: the Dashboard in the first-review state (not checked yet, or passing): no notice, its own prompt says it',
    $notice_for($manager, [], []) === '' && $notice_for($manager, [], $passing) === '');
$problems = [
    'a failed check' => ['failed' => ['message' => 'n8n responded with 404.', 'at' => time()]],
    'a mis-wired workflow' => $passing['postquality_workflow_version_seen'] + ['miswired' => 'The Review node is not wired.'],
    'an outdated workflow' => ['version' => POSTQUALITY_WORKFLOW_VERSION - 1, 'via' => 'test', 'at' => time()],
];
/* The yellow notice's state as GET /dashboard reads it (bug 144): the options of the row, the viewer's caps. */
$attention_for = static function (array $caps, array $settings, array $options): bool {
    $GLOBALS['tw']['caps'] = $caps;
    $GLOBALS['tw_settings'] = $settings;
    $GLOBALS['tw_options'] = $options;
    $out = PostQuality_Admin::setup_attention();
    $GLOBALS['tw_options'] = [];
    $GLOBALS['tw_settings'] = [];
    return $out;
};
foreach ($problems as $problem => $report) {
    foreach (['postquality_page_postquality-posts' => 'Post Reviews', 'toplevel_page_postquality-dashboard' => 'Dashboard'] as $screen_id => $screen_name) {
        $GLOBALS['tw_screen'] = $screen_id;
        check("bug 129: URL saved, $problem, no result ($screen_name): the warning says the workflow needs attention and links to the n8n Workflow page, not the guide",
            $notice_for($manager, [], ['postquality_workflow_version_seen' => $report]) === $needs_fix);
    }
    check("bug 144: $problem blocks the first review: setup_attention true for a manager (the Dashboard app keeps its own first-run notice away), false for a non-manager",
        $attention_for($manager, [], ['postquality_workflow_version_seen' => $report]) === true
        && $attention_for(['postquality_manage_agents', 'postquality_view_reviews'], [], ['postquality_workflow_version_seen' => $report]) === false);
}
// Bug 144: the Free variant on Pro runs Review and Takeaways — it reads as set up for the welcome notice (the n8n Workflow page still flags it).
$free_variant = ['postquality_workflow_version_seen' => $passing['postquality_workflow_version_seen'] + ['variant' => 'free']];
$GLOBALS['tw_screen'] = 'postquality_page_postquality-posts';
/* Bug 177: on a licensed site the stored Free report also prints the held-workflow warning (a manager, Dashboard and Post Reviews), before the welcome line. */
$held_notice = static fn(string $link_text): string => '<div class="notice notice-warning"><p>Your n8n workflow is still the Free one: update it before Sources, SEO, Audit and Rewrite can run. Review and Takeaways keep working. <a href="/wp-admin/admin.php?page=postquality-workflow">' . $link_text . '</a></p></div>';
check('bug 144 + bug 177: URL saved, the Free variant on Pro, no result (Post Reviews): the held-workflow warning, then the info notice, "run your first review next" — the first review is not blocked',
    $notice_for($manager, [], $free_variant) === $held_notice('Re-import the workflow') . $first_review);
$GLOBALS['tw_screen'] = 'toplevel_page_postquality-dashboard';
check('bug 144 + bug 177: the same (Dashboard): only the held-workflow warning, no first-run notice, setup_attention false — the Dashboard\'s own first-review prompt is the one first-run message',
    $notice_for($manager, [], $free_variant) === $held_notice('Re-import the workflow') && $attention_for($manager, [], $free_variant) === false);
/* Bug 177: the link follows the n8n Workflow page's own fix (update, key, reimport, test); nothing elsewhere or for a non-manager. */
$free_report = $passing['postquality_workflow_version_seen'] + ['variant' => 'free'];
foreach (['postquality_page_postquality-posts', 'toplevel_page_postquality-dashboard'] as $screen_id) {
    $GLOBALS['tw_screen'] = $screen_id;
    check("bug 177: Free report, a failed check keeps the hold and reads 'See what to fix' ($screen_id)",
        str_contains($notice_for($manager, [], ['postquality_workflow_version_seen' => $free_report + ['failed' => ['message' => 'n8n responded with 404.', 'at' => time()]]]), $held_notice('See what to fix')));
    check("bug 177: Free report, a site set up by hand: 'Re-import the workflow' ($screen_id)",
        str_contains($notice_for($manager, [], ['postquality_workflow_version_seen' => $free_report]), $held_notice('Re-import the workflow')));
    check("bug 177: Free report on a site the plugin manages: 'Update workflow' ($screen_id)",
        str_contains($notice_for($manager, $managed_url, $managed_site + ['postquality_workflow_version_seen' => $free_report]), $held_notice('Update workflow')));
    check("bug 177: Free report, a setup map and no working key: 'Enter your n8n API key' ($screen_id)",
        str_contains($notice_for($manager, $managed_url, array_replace_recursive($managed_site, [PostQuality_N8n::OPTION => ['probe' => null]]) + ['postquality_workflow_version_seen' => $free_report]), $held_notice('Enter your n8n API key')));
    check("bug 177: Free report, a non-manager sees no held-workflow notice ($screen_id)",
        !str_contains($notice_for(['postquality_manage_agents', 'postquality_view_reviews'], [], ['postquality_workflow_version_seen' => $free_report]), 'still the Free one'));
    check("bug 177: a passing Pro report or none: no held-workflow notice ($screen_id)",
        !str_contains($notice_for($manager, [], $passing), 'still the Free one') && !str_contains($notice_for($manager, [], []), 'still the Free one'));
}
foreach (['postquality_page_postquality-workflow', 'postquality_page_postquality-settings'] as $screen_id) {
    $GLOBALS['tw_screen'] = $screen_id;
    check("bug 177: Free report on $screen_id: no held-workflow notice", !str_contains($notice_for($manager, [], ['postquality_workflow_version_seen' => $free_report]), 'still the Free one'));
}
$GLOBALS['tw_screen'] = 'toplevel_page_postquality-dashboard';
check('bug 144: the first-review state (passing, not checked yet): setup_attention false',
    $attention_for($manager, [], $passing) === false && $attention_for($manager, [], []) === false);
$GLOBALS['tw_screen'] = 'toplevel_page_postquality-dashboard';
$wpdb->has_result = '1';
check('legacy connected + a result stored, no progress option: no notice', $notice_for($manager, [], []) === '');
check('legacy connected + a result stored + a failed check: no notice (set up wins), setup_attention false',
    $notice_for($manager, [], ['postquality_workflow_version_seen' => $problems['a failed check']]) === ''
    && $attention_for($manager, [], ['postquality_workflow_version_seen' => $problems['a failed check']]) === false);
check('bug 144: result stored but URL emptied since (Dashboard): no notice, the Connect card speaks there', $notice_for($manager, ['n8n_webhook_url' => ''], []) === '');
$GLOBALS['tw_screen'] = 'postquality_page_postquality-posts';
check('result stored but URL emptied since (Post Reviews): notice shows again (the guide)', $notice_for($manager, ['n8n_webhook_url' => ''], []) === $set_up_first);
$GLOBALS['tw_screen'] = 'toplevel_page_postquality-dashboard';
$wpdb->has_result = null;
check('progress complete (the dialog\'s first review): no notice', $notice_for($manager, ['n8n_webhook_url' => ''], [POSTQUALITY_SETUP_OPTION => ['steps' => [], 'complete' => true]]) === '');
$GLOBALS['tw_screen'] = 'postquality_page_postquality-posts';
check('story 172: progress {complete, review_skipped}, URL saved, no result (Post Reviews): no notice',
    $notice_for($manager, [], [POSTQUALITY_SETUP_OPTION => ['steps' => [], 'complete' => true, 'review_skipped' => true]]) === '');
$GLOBALS['tw_screen'] = 'toplevel_page_postquality-dashboard';
check('non-manager: no notice', $notice_for(['postquality_manage_agents', 'postquality_view_reviews'], ['n8n_webhook_url' => ''], []) === '');
$GLOBALS['tw_screen'] = 'postquality_page_postquality-posts';
check('bug 129: non-manager, URL saved, set up and no result (Post Reviews, where a manager gets the first-review notice): no notice',
    $notice_for($manager, [], []) === $first_review && $notice_for(['postquality_manage_agents', 'postquality_view_reviews'], [], []) === '');
$GLOBALS['tw_screen'] = 'postquality_page_postquality-workflow';
check('n8n Workflow page itself: no notice (the button is there)', $notice_for($manager, ['n8n_webhook_url' => ''], []) === '');
check('bug 129: n8n Workflow page itself, URL saved, set up and no result: no notice', $notice_for($manager, [], []) === '');
$GLOBALS['tw']['caps'] = [];

/* Story 35: sanitizer warnings are printed on this custom page after a save */
echo "Settings save notice (story 35)
";
$_GET['settings-updated'] = 'true';
$GLOBALS['tw_settings_errors_for'] = [];
render_for(['postquality_manage_settings'], true);
unset($_GET['settings-updated']);
check('after a save, render_settings() prints settings_errors(postquality_settings)', $GLOBALS['tw_settings_errors_for'] === ['postquality_settings']);

/* PQM-79: the page's own words pass the North Star test */
echo "Settings words (PQM-79)\n";
$_GET['settings-updated'] = 'true';
$words_page = render_for($admin_caps, true);
unset($_GET['settings-updated']);
$words_visible = strip_tags($words_page);
check('the save notice is one plain line, the same on every tab: "Settings saved. They apply from the next run."',
    str_contains($words_page, '<p>Settings saved. They apply from the next run.</p>') && !str_contains($words_page, 'Settings saved — they apply on the next command'));
check('the pillars notice says what the four pillars help the author see: no "Agnostic", no "evaluated", no unexplained E-E-A-T',
    str_contains($words_page, 'What the four pillars help an author see')
    && str_contains($words_page, 'to show what would make the post stronger: Structure (how it flows and is organized), Readability (how easy it is to follow), Engagement (what hooks the reader and what they can act on) and Credibility (')
    && !str_contains($words_visible, 'Agnostic') && !str_contains($words_visible, 'evaluated') && !str_contains($words_visible, 'E-E-A-T'));
check('the Max effort option says what it does and claims no limits (in the agent table and the override select)',
    str_contains($words_page, 'Max — the most thinking the model allows') && !str_contains($words_visible, 'no limits'));

/* PQM-80: a page with nothing to change says so; Save shows only when a control can change */
echo "Nothing to change (PQM-80)\n";
$GLOBALS['tw_roles'] = ['administrator' => ['Administrator', ['manage_options' => true, 'postquality_manage_settings' => true]], 'editor' => ['Editor', ['postquality_manage_agents' => true]]];
$GLOBALS['tw_settings'] = [];
$has_save = static fn(string $html): bool => str_contains($html, '<input type="submit" />');
$locked_sentence = 'Nothing here can be changed until the site has a Pro license. The other settings are changed by: [Administrator].';
$role_sentence   = 'You cannot change these settings from your account. They are changed by: [Administrator].';
$page = render_for($editor_caps, false);
check('Editor on a Pro build without a license (every control locked): no Save, one sentence naming the license and who changes the rest',
    !$has_save($page) && substr_count($page, $locked_sentence) === 1 && str_contains($page, $locked_fieldset));
$GLOBALS['tw_settings'] = ['cron_enabled' => true, 'cron_command' => 'review'];
check('... unless scheduled reviews are on: the free off-switch is a live control, so Save and no sentence',
    $has_save(render_for($editor_caps, false)) && !str_contains(render_for($editor_caps, false), 'Nothing here can be changed'));
$GLOBALS['tw_settings'] = [];
$page = render_for($editor_caps, true);
check('Editor with a license: Save, no sentence', $has_save($page) && !str_contains($page, 'Nothing here can be changed') && !str_contains($page, 'You cannot change'));
$page = render_for($admin_caps, false);
check('Administrator with the plugin\'s rights on a free site: Save (the other settings change), no sentence', $has_save($page) && !str_contains($page, 'Nothing here can be changed'));
$page = render_for(['manage_options'], false);
check('Administrator whose role lost the plugin\'s rights, no license: only locked tabs and Danger Zone, so no Save and the license sentence',
    !$has_save($page) && substr_count($page, $locked_sentence) === 1);
$page = render_for(['manage_options'], true);
check('... with a license: the Roles tab can change, so Save and no sentence', $has_save($page) && !str_contains($page, 'Nothing here can be changed') && str_contains($page, 'id="pqm-tab-roles"'));
$page = render_for(['postquality_view_reviews'], true);
check('no tab at all: no Save, one sentence naming the role that changes the settings, no empty form of panels',
    !$has_save($page) && substr_count($page, $role_sentence) === 1 && !str_contains($page, 'class="pqm-tab-panel'));
$GLOBALS['tw_roles'] = [];
check('no role holds the right: the sentence says no role can change them, never "an Administrator"',
    str_contains($page = render_for(['postquality_view_reviews'], true), 'You cannot change these settings, and no role can change them now.')
    && !str_contains($page, 'an Administrator'));
check('... and on a locked page: the license, then that no role can change the other settings',
    str_contains($page = render_for(['manage_options'], false), 'Nothing here can be changed until the site has a Pro license, and no role can change the other settings now.')
    && !$has_save($page));
$GLOBALS['tw_roles'] = [];

/* PQM-81: screen-reader pass: the Custom model hint is tied to its field, the locked sections have a legend */
echo "Screen-reader pass (PQM-81)\n";
$page = render_for($admin_caps, true);
check('the Custom model ID input points at its hint (aria-describedby), and the hint carries that id',
    (bool) preg_match('/<input type="text" id="pqm_custom_model"[^>]*aria-describedby="pqm_custom_model_hint"/s', $page)
    && str_contains($page, '<p class="description" id="pqm_custom_model_hint">The Claude model every agent uses'));
$page = render_for(array_merge($admin_caps, ['manage_options']), false);
check('free site: each of the three locked fieldsets opens with a screen-reader legend that says it is locked and why',
    substr_count($page, $locked_fieldset) === 3
    && substr_count($page, $locked_fieldset . "\n                <legend class=\"screen-reader-text\">") === 3
    && str_contains($page, 'Per-agent overrides are locked until the site has a Pro license</legend>')
    && str_contains($page, 'Scheduled reviews are locked until the site has a Pro license</legend>')
    && str_contains($page, 'Role permissions are locked until the site has a Pro license</legend>'));
$page = render_for(array_merge($admin_caps, ['manage_options']), true);
check('licensed: no locked fieldset, so no "locked" legend', !str_contains($page, 'are locked until the site has a Pro license') && !str_contains($page, $locked_fieldset));

/* PQM-80: with the page's script blocked every panel shows, in every browser, and the script marks the page ready */
$css = file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/css/pqm-admin.css');
$js  = file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/js/pqm-admin.js');
check('inline script under the tab bar: 3 s after it, a page pqm-admin.js has not marked ready gets pqm-tabs-failed',
    str_contains(render_for($admin_caps, true), 'setTimeout(function () { var h = document.documentElement; if (!h.classList.contains("pqm-tabs-ready")) h.classList.add("pqm-tabs-failed"); }, 3000);'));
check('CSS: pqm-tabs-failed shows every tab panel over the tab rules, and hides the dead tab bar (no `display` animation, which Firefox does not run)',
    str_contains($css, '.pqm-tabs-failed .pqm-tab-panel { display: block !important; }')
    && str_contains($css, '.pqm-tabs-failed .pqm-tabs { display: none; }') && !str_contains($css, '@keyframes pqm-reveal-panels'));
check('JS: pqm-admin.js adds the ready class where it removes the pending and the failed ones', (bool) preg_match("/classList\.remove\('pqm-tabs-pending', 'pqm-tabs-failed'\);.*\n\s*document\.documentElement\.classList\.add\('pqm-tabs-ready'\)/", $js));

/* Story 26: the radio is the setting — muted preview vs. Custom-only field */
echo "AI Prompts & Context rows (story 26)\n";
/** The opening tag of the element with this id. */
$tag_of = static function (string $html, string $id): string {
    return preg_match('/<[a-z]+[^>]*\bid="' . preg_quote($id, '/') . '"[^>]*>/', $html, $m) ? $m[0] : '';
};
$is_hidden = static fn(string $tag): bool => (bool) preg_match('/\shidden(\s|>|=)/', $tag);
$technical = PostQuality_Admin::blog_profiles()['technical']['website_context'];
$direct    = postquality_voice_presets()['direct']['instruction'];

$GLOBALS['tw_settings'] = ['blog_profile' => 'technical', 'website_context' => 'My context',
    'brand_voice_preset' => 'direct', 'brand_voice' => 'My rules'];
$html = render_for($admin_caps, true);
check('preset: profile preview holds the Technical text',
    preg_match('/<p class="description pqm-preset-text" id="pqm_profile_text"[^>]*>' . preg_quote($technical, '/') . '<\/p>/', $html) === 1);
check('preset: voice preview holds the Direct text',
    preg_match('/<p class="description pqm-preset-text" id="pqm_voice_text"[^>]*>' . preg_quote($direct, '/') . '<\/p>/', $html) === 1);
check('preset: previews shown', !$is_hidden($tag_of($html, 'pqm_profile_text')) && !$is_hidden($tag_of($html, 'pqm_voice_text')));
check('preset: Custom wrappers hidden', $is_hidden($tag_of($html, 'pqm_context_field')) && $is_hidden($tag_of($html, 'pqm_voice_field')));
foreach (['pqm_website_context' => 'website_context', 'pqm_brand_voice' => 'brand_voice'] as $id => $key) {
    $tag = $tag_of($html, $id);
    check("preset: hidden $id keeps name postquality_settings[$key]", strpos($tag, 'name="postquality_settings[' . $key . ']"') !== false);
    check("preset: hidden $id is not disabled", strpos($tag, 'disabled') === false);
}
check('preset: hidden textareas keep the stored custom text',
    strpos($html, '>My context</textarea>') !== false && strpos($html, '>My rules</textarea>') !== false);
check('previews announce changes (aria-live)',
    strpos($tag_of($html, 'pqm_profile_text'), 'aria-live="polite"') !== false && strpos($tag_of($html, 'pqm_voice_text'), 'aria-live="polite"') !== false);
check('both radio groups are named by a legend',
    strpos($html, '<legend class="screen-reader-text">Blog Profile</legend>') !== false
    && strpos($html, '<legend class="screen-reader-text">Editorial Standards</legend>') !== false);

$GLOBALS['tw_settings'] = ['blog_profile' => 'custom', 'website_context' => 'My context',
    'brand_voice_preset' => 'custom', 'brand_voice' => 'My rules'];
$html = render_for($admin_caps, true);
check('Custom: previews hidden', $is_hidden($tag_of($html, 'pqm_profile_text')) && $is_hidden($tag_of($html, 'pqm_voice_text')));
check('Custom: wrappers shown', !$is_hidden($tag_of($html, 'pqm_context_field')) && !$is_hidden($tag_of($html, 'pqm_voice_field')));
check('Custom: context description names the empty default', strpos($html, 'Empty: the AI assumes "a general audience blog".') !== false);
check('Custom: standards description says an empty field sends no advice and names no fallback tone (PQM-71)', strpos($html, 'Empty: no advice on voice or style is sent, and each post is read in its own voice.') !== false
    && stripos($html, 'professional yet accessible') === false);
check('PQM-71: the Editorial Standards hint calls them advice, never rules', strpos($html, 'Sent as advice with every Review') !== false && strpos($html, 'The voice and rules') === false);
$GLOBALS['tw_settings'] = [];

/* Story 27: the Settings tabs — which tabs per role and plan, each heading in its panel */
echo "Settings tabs (story 27)\n";
$headings = [
    'License' => '>License</h2>', 'n8n Connection' => '>n8n Connection</h2>', 'AI Model' => '>AI Model</h2>',
    'AI Prompts & Context' => '>AI Prompts & Context</h2>', 'What Each Agent Sends to Claude' => '>What Each Agent Sends to Claude</h2>',
    'Agent-Specific Overrides' => '>Agent-Specific Overrides',
    'Automated Reviews' => '>Automated Reviews (Cron)', 'Monthly Quota' => '>Monthly Quota</h2>',
    'What each role can do' => '>What each role can do',
    'Danger Zone' => '>Danger Zone</h2>',
];
/** slug => the panel's HTML, from its opening tag to the next panel or the submit button. */
function tab_panels(string $html): array {
    preg_match_all('/<div class="pqm-tab-panel(?: is-active)?" id="pqm-panel-([a-z]+)">/', $html, $m, PREG_OFFSET_CAPTURE);
    $panels = [];
    foreach ($m[1] as $i => [$slug]) {
        $from = $m[0][$i][1];
        // A panel ends at the next panel, or at the form's submit button when that comes first; one after the form
        // (PQM-16, the Danger Zone) ends at its own closing comment.
        $submit = strpos($html, '<input type="submit" />');
        $to     = min($m[0][$i + 1][1] ?? PHP_INT_MAX, $submit > $from ? $submit : PHP_INT_MAX);
        if (PHP_INT_MAX === $to) {
            $to = strpos($html, '-->', strpos($html, "<!-- #pqm-panel-$slug", $from)) + 3;
        }
        $panels[$slug] = substr($html, $from, $to - $from);
    }
    return $panels;
}
$tab_cases = [
    // Story 67: the per-agent table (What Each Agent Sends to Claude) sits in AI, after the prompts it reads.
    'Admin'         => [$admin_caps, ['connection' => ['License', 'n8n Connection'],
        'ai' => ['AI Model', 'AI Prompts & Context', 'What Each Agent Sends to Claude', 'Agent-Specific Overrides'], 'automation' => ['Automated Reviews'], 'usage' => ['Monthly Quota']]],
    'Editor'        => [$editor_caps, ['ai' => ['Agent-Specific Overrides'], 'automation' => ['Automated Reviews']]],
    'Settings-only' => [['postquality_manage_settings'], ['connection' => ['License', 'n8n Connection'],
        'ai' => ['AI Model', 'AI Prompts & Context', 'What Each Agent Sends to Claude'], 'usage' => ['Monthly Quota']]],
    // Story 42: core manage_options adds Roles, last.
    'Site admin'    => [array_merge($admin_caps, ['manage_options']), ['connection' => ['License', 'n8n Connection'],
        'ai' => ['AI Model', 'AI Prompts & Context', 'What Each Agent Sends to Claude', 'Agent-Specific Overrides'], 'automation' => ['Automated Reviews'],
        'usage' => ['Monthly Quota'], 'roles' => ['What each role can do'], 'danger' => ['Danger Zone']]], // PQM-16: the last tab, manage_options only
];
foreach ($tab_cases as $who => [$caps, $expect]) {
    foreach ([[true, 'licensed'], [false, 'free site']] as [$pro, $plan]) {
        $html   = render_for($caps, $pro);
        $panels = tab_panels($html);
        $slugs  = array_keys($expect);
        preg_match_all('/<a href="#tab-([a-z]+)" id="pqm-tab-\1" class="nav-tab( nav-tab-active)?">/', $html, $m);
        check("$who, $plan: tabs " . implode(', ', $slugs) . ', panels the same, in order', $m[1] === $slugs && array_keys($panels) === $slugs);
        check("$who, $plan: the first tab and only its panel start active",
            $m[2] === array_merge([' nav-tab-active'], array_fill(0, count($slugs) - 1, ''))
            && substr_count($html, 'pqm-tab-panel is-active') === 1 && str_contains($html, '<div class="pqm-tab-panel is-active" id="pqm-panel-' . $slugs[0] . '">'));
        check("$who, $plan: the hash guard names the first tab and sits before the panels",
            ($guard = strpos($html, 'location.hash !== "#tab-' . $slugs[0] . '"')) !== false
            && $guard < strpos($html, 'class="pqm-tab-panel'));
        $want = $placed = [];
        foreach ($expect as $slug => $names) { foreach ($names as $name) { $want[$name] = $slug; } }
        foreach ($headings as $name => $needle) {
            $in = array_keys(array_filter($panels, static fn($p) => str_contains($p, $needle)));
            if ($in || str_contains($html, $needle)) { $placed[$name] = count($in) === 1 && substr_count($html, $needle) === 1 ? $in[0] : 'misplaced'; }
        }
        ksort($want);
        ksort($placed);
        check("$who, $plan: each heading sits once, in its panel; the others are absent", $placed === $want);
        check("$who, $plan: no empty panel, each one closed before the next",
            array_filter($panels, static fn($p, $slug) => str_contains($p, '<h2') && substr_count($p, '<div') === substr_count($p, '</div>')
                && str_ends_with(rtrim($p), "</div><!-- #pqm-panel-$slug -->"), ARRAY_FILTER_USE_BOTH) === $panels);
        $anchors = array_intersect_key(['AI Prompts & Context' => 'pqm-context-settings',
            'Automated Reviews' => 'pqm-cron-settings', 'Monthly Quota' => 'pqm-quota-settings'], $want);
        check("$who, $plan: the deep-link anchors sit in their sections' panels", array_filter($anchors,
            static fn($id, $name) => str_contains($panels[$want[$name]] ?? '', "id=\"$id\""), ARRAY_FILTER_USE_BOTH) === $anchors);
        if (isset($expect['automation'])) {
            /** Whether the panel holds one locked fieldset that also closes inside it. */
            $locked_in = static function (string $p) use ($locked_fieldset): bool {
                $open = strpos($p, $locked_fieldset);
                return substr_count($p, $locked_fieldset) === 1 && strpos($p, '</fieldset>', $open) !== false;
            };
            $roles_tab = isset($expect['roles']); // story 42: its own lock, in its own panel
            check("$who, $plan: " . ($pro ? 'no locked fieldset' : 'the Overrides lock sits in AI, the Cron lock in Automation'
                . ($roles_tab ? ', the Roles lock in Roles' : '')), $pro
                ? !str_contains($html, $locked_fieldset)
                : substr_count($html, $locked_fieldset) === 2 + (int) $roles_tab && $locked_in($panels['ai']) && $locked_in($panels['automation'])
                    && (!$roles_tab || $locked_in($panels['roles'])));
        }
    }
}
check('tab labels: Connection, AI, Automation, Usage & Limits',
    preg_match_all('/class="nav-tab(?: nav-tab-active)?">([^<]+)<\/a>/', render_for($admin_caps, true), $m) === 4
    && $m[1] === ['Connection', 'AI', 'Automation', 'Usage & Limits']);
$css = file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/css/pqm-admin.css');
preg_match_all('/^([^{}\n]*\.pqm-tab-panel[^{]*)\{[^}]*display:\s*none/m', $css, $m);
// .pqm-tabs-pending is set only by the inline script, so it is JS-only too.
check('JS off: the tab bar hides (.no-js) and panels hide only under .js or .pqm-tabs-pending', str_contains($css, '.no-js .pqm-tabs { display: none; }')
    && $m[1] !== [] && array_filter($m[1], static fn($sel) => str_starts_with(trim($sel), '.js ')
        || str_starts_with(trim($sel), '.pqm-tabs-pending ')) === $m[1]);
/* Story 67: the per-agent table moved to Settings → AI; Settings → Connection shows the URL read-only and links the token to the page */
$settings_html = render_for($admin_caps, true);
$connection_panel = tab_panels($settings_html)['connection'] ?? '';
check('Settings → AI: the per-agent table, after the AI Prompts & Context table; the n8n Workflow page has none',
    ($t = strpos(tab_panels($settings_html)['ai'] ?? '', '<table class="widefat striped pqm-llm-preview">')) !== false && $t > strpos(tab_panels($settings_html)['ai'], 'Editorial Standards')
    && !str_contains($render_workflow([]), 'pqm-llm-preview') && !str_contains($render_workflow([]), 'What Each Agent Sends'));
/* Bug 130: three layout defects, measured in headless Edge (plan); these rows read the rules a test can read. */
$llm_frame = '<div class="pqm-llm-scroll" role="region" aria-label="What Each Agent Sends to Claude" tabindex="0">';
check('Settings → AI: the per-agent table sits directly in its scroll frame, a focusable labelled region (one) (bug 130)',
    substr_count($settings_html, 'pqm-llm-scroll') === 1
    && preg_match('/' . preg_quote($llm_frame, '/') . '\s*<table class="widefat striped pqm-llm-preview">.*?<\/table>\s*<\/div>/s', tab_panels($settings_html)['ai'] ?? '') === 1);
check('CSS: radio labels are spaced with padding (core overrides their margin with !important) and no margin rule of theirs is left; each option on its own line at 782 px or less, above core\'s 0,1,3 inline-block (bug 130)',
    (bool) preg_match('/^\.pqm-radio-label \{ padding-right: 16px; \}/m', $css)
    && !preg_match('/\.pqm-radio-label[^{]*\{[^}]*margin/', $css)
    && (bool) preg_match('/@media screen and \(max-width: 782px\) \{\s*\.form-table td fieldset \.pqm-radio-label \{ display: block; \}\s*\}/', $css));
check('CSS: the status box measures its 760 px cap outside its padding and border, as wide as the dividers (bug 130)',
    (bool) preg_match('/^\.pqm-workflow-status \{[^}]*max-width: 760px;[^}]*box-sizing: border-box;/m', $css)
    && (bool) preg_match('/^\.pqm-disclosure \{[^}]*max-width: 760px;/m', $css));
check('CSS: a model id never wraps; its frame scrolls sideways with a focus outline and carries the table\'s 8 px top margin, the table none (bug 130)',
    (bool) preg_match('/^\.pqm-llm-preview code \{[^}]*white-space: nowrap;/m', $css)
    && str_contains($css, '.pqm-llm-scroll { margin-top: 8px; overflow-x: auto; }')
    && str_contains($css, '.pqm-llm-preview { max-width: 900px; }')
    && str_contains($css, '.pqm-llm-scroll:focus-visible { outline: 2px solid #2271b1; outline-offset: 2px; }'));
$reviews_css = (string) file_get_contents(dirname(__DIR__, 2) . '/src/post-reviews/style.css');
check('CSS: the Details tabs keep their compact size, and their focus ring is a centred 24 px box 8 px in from the sides, not core\'s 12 px insets for a 48 px tab (bug 132)',
    (bool) preg_match('/^\.pqm-detail-tabs \.components-tab-panel__tabs-item \{\s*height: auto;\s*padding: 6px 12px;/m', $reviews_css)
    && (bool) preg_match('/^\.pqm-detail-tabs \.components-tab-panel__tabs-item::before \{\s*top: calc\(50% - 12px\);\s*bottom: calc\(50% - 12px\);\s*left: 8px;\s*right: 8px;\s*\}/m', $reviews_css));
check('Settings → Connection: the URL read-only with "Change it on the n8n Workflow page", no field, no Send test ping; the token row a link to the page; Notification URL kept',
    str_contains($connection_panel, '<code class="pqm-settings-readonly">https://n8n.example/webhook</code>')
    && str_contains($connection_panel, 'Change it on the <a href="/wp-admin/admin.php?page=postquality-workflow">n8n Workflow page</a>.')
    && !str_contains($connection_panel, 'postquality_settings[n8n_webhook_url]') && !str_contains($connection_panel, 'postquality_settings[webhook_token]') && !str_contains($connection_panel, 'pqm-test-connection')
    && str_contains($connection_panel, '<a href="/wp-admin/admin.php?page=postquality-workflow">Shown on the n8n Workflow page</a>')
    && str_contains($connection_panel, 'name="postquality_settings[notification_url]"'));
$GLOBALS['tw_settings'] = ['n8n_webhook_url' => ''];
$n = render_for($admin_caps, true);
check('... no URL saved: "Not set."', str_contains(tab_panels($n)['connection'] ?? '', '<span class="pqm-settings-readonly">Not set.</span>'));
check('... the "New here?" notice links to the n8n Workflow page only (no "paste its webhook URL")',
    str_contains($n, 'New here? Set up the n8n workflow first; everything about it lives on one page.')
    && str_contains($n, '>Open the n8n Workflow page</a>') && !str_contains($n, 'paste'));
$GLOBALS['tw_settings'] = [];

/* Story 42: the Roles tab — manage_options only, the site's roles × the five caps */
echo "Roles tab (story 42)\n";
$site_admin_caps = array_merge($admin_caps, ['manage_options']);
$GLOBALS['tw_roles'] = [
    // A role editor left the Administrator without two caps: the pinned row still shows all five.
    'administrator' => ['Administrator', ['manage_options' => true, 'postquality_view_reviews' => true, 'postquality_run_free_agents' => true, 'postquality_manage_settings' => true]],
    'editor'        => ['Editor', ['postquality_view_reviews' => true, 'postquality_run_free_agents' => true, 'postquality_run_paid_agents' => true, 'postquality_manage_agents' => true]],
    'author'        => ['Author', ['postquality_run_free_agents' => true]], // View reviews removed on the tab
    'writer'        => ['Writer', ['postquality_view_reviews' => false]],   // custom role, an explicit deny
];
$role_columns = ['View reviews', 'Run Review and Key Takeaways', 'Run paid agents', 'Manage agents', 'Manage settings'];
$role_hint_text = 'Without this, the role does not see Dashboard or Post Reviews.</span>';
$quota_note = 'A role with Run paid agents is not subject to the monthly quota';
$marker = '<input type="hidden" name="postquality_settings[roles_posted]" value="1" />';
check('tab labels with manage_options: Connection, AI, Automation, Usage & Limits, Roles, Danger Zone',
    preg_match_all('/class="nav-tab(?: nav-tab-active)?">([^<]+)<\/a>/', render_for($site_admin_caps, true), $m) === 6
    && $m[1] === ['Connection', 'AI', 'Automation', 'Usage & Limits', 'Roles', 'Danger Zone']);
foreach ([[true, 'licensed'], [false, 'free site']] as [$pro, $plan]) {
    $html  = render_for($site_admin_caps, $pro);
    $panel = tab_panels($html)['roles'] ?? '';
    check("$plan: the panel opens with the headline", str_contains($panel, '>What each role can do'));
    preg_match_all('/<th scope="col">([^<]+)<\/th>/', $panel, $m);
    check("$plan: columns Role + the five plain-action labels, in capabilities() order", $m[1] === array_merge(['Role'], $role_columns));
    preg_match_all('/<th scope="row">([^<]+)/', $panel, $m);
    check("$plan: one row per site role, translated display names, custom role included", array_map('trim', $m[1]) === ['[Administrator]', '[Editor]', '[Author]', '[Writer]']);
    $visible = strip_tags($panel);
    check("$plan: no pqm_ or postquality_ slug in the visible text", !str_contains($visible, 'pqm_') && !str_contains($visible, 'postquality_'));
    check("$plan: no \"rights\" or manage_options wording in the visible text (brand.md jargon rule)",
        !preg_match('/\bright(s)?\b/i', $visible) && !str_contains($visible, 'manage_options') && !str_contains($visible, "site's options"));
    check("$plan: the intro explains locked rows in plain words",
        str_contains($panel, 'Saving applies these choices to every user with that role. Locked rows belong to roles that run the whole site, such as Administrator: you cannot take anything away from them.'));
    preg_match_all('/<input type="checkbox" name="postquality_settings\[roles\]\[([a-z_]+)\]\[\]" value="(postquality_[a-z_]+)"\s+aria-label="([^"]*)"(?: aria-describedby="([^"]*)")?( checked)?( disabled)? \/>/', $panel, $boxes, PREG_SET_ORDER);
    $grid = [];
    foreach ($boxes as $box) { $grid[$box[1]][$box[2]] = [!empty($box[5]), !empty($box[6]), $box[3], $box[4] ?? '']; }
    check("$plan: 4 rows × 5 checkboxes, columns in capabilities() order",
        count($boxes) === 20 && array_map('array_keys', $grid) === array_fill_keys(['administrator', 'editor', 'author', 'writer'], array_keys(PostQuality_Features::capabilities())));
    if ($pro) {
        check('licensed: the manage_options row is all checked and disabled, even for the caps its role lacks',
            array_map(static fn($c) => [$c[0], $c[1]], $grid['administrator'] ?? []) === array_fill_keys(array_keys(PostQuality_Features::capabilities()), [true, true]));
    } else {
        check('free site: the manage_options row is disabled and shows its current grants, like every row',
            array_map(static fn($c) => [$c[0], $c[1]], $grid['administrator'] ?? []) === [
                'postquality_view_reviews' => [true, true], 'postquality_run_free_agents' => [true, true], 'postquality_run_paid_agents' => [false, true],
                'postquality_manage_agents' => [false, true], 'postquality_manage_settings' => [true, true]]);
    }
    preg_match_all('/<input type="hidden" name="postquality_settings\[roles_shown\]\[([a-z_]+)\]" value="([^"]*)" \/>/', $panel, $m);
    $shown = array_combine($m[1], $m[2]);
    $checked_in = static fn($slug) => implode(',', array_keys(array_filter($grid[$slug] ?? [], static fn($c) => $c[0])));
    check("$plan: each unpinned row posts roles_shown = exactly the caps it rendered checked; the pinned row posts none",
        array_keys($shown) === ['editor', 'author', 'writer']
        && $shown === array_combine(array_keys($shown), array_map($checked_in, array_keys($shown)))
        && $shown['writer'] === '' && $shown['author'] === 'postquality_run_free_agents');
    $held = static fn($slug) => array_map(static fn($c) => $c[0], $grid[$slug] ?? []);
    check("$plan: other rows checked exactly where the role holds the cap now, none disabled",
        $held('editor') === ['postquality_view_reviews' => true, 'postquality_run_free_agents' => true, 'postquality_run_paid_agents' => true, 'postquality_manage_agents' => true, 'postquality_manage_settings' => false]
        && $held('author') === ['postquality_view_reviews' => false, 'postquality_run_free_agents' => true, 'postquality_run_paid_agents' => false, 'postquality_manage_agents' => false, 'postquality_manage_settings' => false]
        && !in_array(true, $held('writer'), true)
        && array_filter(array_merge(...array_map('array_values', array_values(array_diff_key($grid, ['administrator' => 1])))), static fn($c) => $c[1]) === []);
    check("$plan: each box is named by role and column (aria-label)", ($grid['author']['postquality_run_paid_agents'][2] ?? '') === '[Author]: Run paid agents');
    check("$plan: the hint sits right after each row's View reviews box, nowhere else, linked by aria-describedby",
        substr_count($panel, $role_hint_text) === 4
        && preg_match_all('/value="postquality_view_reviews"[^>]*aria-describedby="(pqm-role-hint-[a-z_]+)"[^>]*\/><span class="pqm-role-hint" id="\1">' . preg_quote($role_hint_text, '/') . '/', $panel) === 4
        && count(array_filter(array_merge(...array_map('array_values', array_values($grid))), static fn($c) => $c[3] !== '')) === 4);
    check("$plan: the paid-agents quota note sits under the table",
        ($note = strpos($panel, $quota_note)) !== false && $note > strpos($panel, '</table>'));
    check("$plan: one roles_posted marker, before the table", substr_count($panel, $marker) === 1 && strpos($panel, $marker) < strpos($panel, '<table'));
    // Bug 108: on a phone the page scrolled sideways; the table now scrolls in its own frame.
    $frame = '<div class="pqm-roles-scroll" role="region" aria-label="What each role can do" tabindex="0">';
    check("$plan: the table sits directly in its scroll frame, a focusable labelled region (one), the quota note outside it",
        substr_count($panel, 'pqm-roles-scroll') === 1 && substr_count($panel, $frame) === 1
        && preg_match('/' . preg_quote($frame, '/') . '\s*<table class="widefat striped pqm-roles-table">.*?<\/table>\s*<\/div>\s*<p class="description">'
            . preg_quote($quota_note, '/') . '/s', $panel) === 1);
    if ($pro) {
        check('licensed: no lock, no locked note, no fieldset in the panel',
            !str_contains($panel, 'dashicons-lock') && !str_contains($panel, 'pqm-locked-note') && !str_contains($panel, '<fieldset'));
    } else {
        $open = strpos($panel, $locked_fieldset);
        check('free site: lock icon in the headline and the upgrade note, before the lock',
            (bool) preg_match('/>What each role can do <span class="dashicons dashicons-lock pqm-section-lock" aria-hidden="true"><\/span><\/h2>/', $panel)
            && ($up = strpos($panel, '<p class="description pqm-locked-note">Available with Pro. Upgrade to choose what each role can do — until then, every role keeps what is shown here.</p>')) !== false && $up < $open);
        check('free site: one disabled fieldset wraps the marker, roles_shown, the table and the note (nothing posts)',
            $open !== false && $open < strpos($panel, $marker) && $open < strpos($panel, 'postquality_settings[roles_shown]')
            && strpos($panel, '</fieldset>', $open) > strpos($panel, $quota_note));
    }
}
foreach (['Admin without manage_options' => $admin_caps, 'Editor' => $editor_caps, 'Settings-only' => ['postquality_manage_settings']] as $who => $caps) {
    foreach ([true, false] as $pro) {
        $html = render_for($caps, $pro);
        check("$who, " . ($pro ? 'licensed' : 'free site') . ': no Roles tab, panel or field in the markup',
            !str_contains($html, 'tab-roles') && !str_contains($html, 'pqm-panel-roles') && !str_contains($html, 'postquality_settings[roles')
            && !str_contains($html, 'What each role can do'));
    }
}
check('CSS: the hint is hidden unless its View reviews box is unchecked (no JS)',
    (bool) preg_match('/^\.pqm-role-hint \{ display: none;/m', $css)
    && (bool) preg_match('/^\.pqm-roles-table input:not\(:checked\) \+ \.pqm-role-hint \{ display: inline; \}/m', $css));
check('CSS: the Roles frame scrolls sideways with a scroll padding for Tab and a focus outline (bug 108) and has the 8 px margin the table had; no rule of the table\'s own is left',
    (bool) preg_match('/^\.pqm-roles-scroll \{ margin: 8px 0; overflow-x: auto; scroll-padding-inline: 2\.5rem; \}/m', $css)
    && str_contains($css, '.pqm-roles-scroll:focus-visible { outline: 2px solid #2271b1; outline-offset: 2px; }')
    && !preg_match('/^\.pqm-roles-table \{/m', $css));
$GLOBALS['tw_roles'] = [];

/* ─── Story 101: the model selects list the current models first ────── */
echo "\nModel selects (stories 101, 164, PQM-42): Current models, then Earlier models\n";
/** The select with this id, whitespace collapsed. */
function select_html(string $html, string $id): string {
    preg_match('/<select id="' . preg_quote($id, '/') . '".*?<\/select>/s', $html, $m);
    return preg_replace('/\s+/', ' ', $m[0] ?? '');
}
$current = ['claude-fable-5-2', 'claude-opus-5-6', 'claude-sonnet-5-6', 'claude-haiku-5-5'];
$earlier = ['claude-opus-5-5', 'claude-sonnet-5-5', 'claude-opus-4-8', 'claude-sonnet-5', 'claude-sonnet-4-6', 'claude-haiku-4-5'];
$GLOBALS['tw_settings'] = []; // a fresh site: nothing stored
$html = render_for($admin_caps, true);
$default_select = select_html($html, 'pqm_default_model');
preg_match_all('/<option value="([^"]*)"/', $default_select, $values);
check('Default Model: the ten models, Fable 5.2 first, current first, then Custom', $values[1] === array_merge($current, $earlier, ['custom']));
check('Default Model: "Current models" holds the four current ones, "Earlier models" the six earlier ones, Custom outside both',
    preg_match('/^<select [^>]*> <optgroup label="Current models"> (<option value="claude-[a-z0-9-]+"[^>]*>[^<]*<\/option> ){4}<\/optgroup> '
        . '<optgroup label="Earlier models"> (<option value="claude-[a-z0-9-]+"[^>]*>[^<]*<\/option> ){6}<\/optgroup> <option value="custom"/', $default_select) === 1);
check('Default Model: labels with their prices',
    str_contains($default_select, '> Claude Fable 5.2 — most capable ($8 / $40 per MTok) </option>')
    && str_contains($default_select, '> Claude Opus 5.6 — very high quality ($4 / $20 per MTok) </option>')
    && !str_contains($default_select, 'highest')
    && str_contains($default_select, '> Claude Sonnet 5.6 — best quality/cost balance ($2 / $10 per MTok) </option>')
    && str_contains($default_select, '> Claude Opus 5.5 ($4 / $20 per MTok) </option>')
    && str_contains($default_select, '> Claude Sonnet 5.5 ($2 / $10 per MTok) </option>')
    && substr_count($default_select, 'very high quality') === 1 && substr_count($default_select, 'best quality/cost balance') === 1
    && str_contains($default_select, '> Claude Haiku 5.5 — fastest, lowest cost ($0.10 / $0.50 per MTok) </option>')
    && str_contains($default_select, '> Claude Opus 4.8 ($5 / $25 per MTok) </option>')
    && str_contains($default_select, '> Claude Sonnet 5 ($2 / $10 per MTok) </option>')
    && str_contains($default_select, '> Claude Sonnet 4.6 ($3 / $15 per MTok) </option>')
    && str_contains($default_select, '> Claude Haiku 4.5 ($1 / $5 per MTok) </option>'));
foreach ([true, false] as $pro) {
    $page = preg_replace('/\s+/', ' ', render_for($admin_caps, $pro));
    check('Default Model, ' . ($pro ? 'licensed' : 'free site') . ' (story 164): the Fable 5.2 hint right after the Default Model description',
        str_contains($page, 'the model runs with its own defaults — and each answer gets extra room for the model to think.</p> <p class="description">Claude Fable 5.2 costs more than the other models and can take longer to answer.</p> <p class="description">')
        && substr_count($page, 'Claude Fable 5.2 costs more') === 1);
    check('Default Model, ' . ($pro ? 'licensed' : 'free site') . ' (PQM-42): one data-retention hint right after the Fable 5.2 hint',
        str_contains($page, 'can take longer to answer.</p> <p class="description">Claude Fable 5.2 and Claude Opus 5.6 need 30-day data retention on your Anthropic account. A standard account has it; an account with zero data retention may be refused.</p> </td>')
        && substr_count($page, '30-day data retention') === 1);
}
check('fresh site: Sonnet 5.5 selected, only it, under Earlier models (PQM-42: the default is unchanged)', substr_count($default_select, ' selected') === 1
    && strpos($default_select, '<option value="claude-sonnet-5-5" selected>') > strpos($default_select, '<optgroup label="Earlier models">'));
$agent_select = select_html($html, 'pqm_agent_model_review');
preg_match_all('/<option value="([^"]*)"/', $agent_select, $values);
check('per-agent Model: Default first, then the same ten models, Fable 5.2 first, current first', $values[1] === array_merge([''], $current, $earlier));
check('per-agent Model: the same two optgroups, labels with their prices (AC1)',
    substr_count($agent_select, '<optgroup label="Current models">') === 1 && substr_count($agent_select, '<optgroup label="Earlier models">') === 1
    && strpos($agent_select, 'Current models') < strpos($agent_select, 'Earlier models')
    && substr_count($agent_select, ' per MTok) </option>') === 10 && str_contains($agent_select, '> Claude Sonnet 4.6 ($3 / $15 per MTok) </option>')
    && str_contains($agent_select, '> Claude Fable 5.2 — most capable ($8 / $40 per MTok) </option>')
    && str_contains($agent_select, '> Claude Opus 5.6 — very high quality ($4 / $20 per MTok) </option>')
    && str_contains($agent_select, '> Claude Sonnet 5.6 — best quality/cost balance ($2 / $10 per MTok) </option>')
    && strpos($agent_select, '<option value="claude-sonnet-5-5"') > strpos($agent_select, '<optgroup label="Earlier models">'));
check('per-agent Model: nothing stored → Default selected (no model option selected)', !str_contains($agent_select, ' selected'));

$GLOBALS['tw_settings'] = ['default_model' => 'claude-sonnet-4-6', 'agent_prompts' => ['review' => ['model' => 'claude-haiku-4-5']]];
$html = render_for($admin_caps, true);
$default_select = select_html($html, 'pqm_default_model');
check('saved earlier model (Sonnet 4.6): still selected, only it, under Earlier models', substr_count($default_select, ' selected') === 1
    && strpos($default_select, '<option value="claude-sonnet-4-6" selected>') > strpos($default_select, '<optgroup label="Earlier models">'));
check('saved per-agent override (Haiku 4.5): still selected', str_contains(select_html($html, 'pqm_agent_model_review'), '<option value="claude-haiku-4-5" selected>'));
$GLOBALS['tw_settings'] = ['default_model' => 'custom', 'custom_model' => 'claude-fable-5-1'];
$default_select = select_html(render_for($admin_caps, true), 'pqm_default_model');
check('Custom model ID: Custom selected, only it', substr_count($default_select, ' selected') === 1
    && str_contains($default_select, '<option value="custom" selected>'));
$GLOBALS['tw_settings'] = [];

/* Bug 107: below 783 px core's `.form-table td input[type="text"] { display: block; }` (0,2,2) beat the
   plain hide class (0,1,0), so the Custom model ID field showed on phones with a listed model selected. */
echo "Hide class on phones (bug 107)\n";
check('.pqm-hidden declares display: none !important, so it wins over core\'s phone rules for form-table fields',
    (bool) preg_match('/^\.pqm-hidden\s*\{\s*display:\s*none\s*!important;\s*\}/m',
        (string) file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/css/pqm-admin.css')));
/** The Custom model ID input's class attribute. */
function custom_model_class(string $html): string {
    preg_match('/<input type="text" id="pqm_custom_model".*?class="([^"]*)"/s', $html, $m);
    return $m[1] ?? '(no input)';
}
check('a listed model saved: the Custom model ID field carries the hide class',
    custom_model_class(render_for($admin_caps, true)) === 'regular-text code pqm-hidden');
$GLOBALS['tw_settings'] = ['default_model' => 'custom', 'custom_model' => 'claude-fable-5-1'];
check('Custom saved: the field shows (no hide class)',
    custom_model_class(render_for($admin_caps, true)) === 'regular-text code');
$GLOBALS['tw_settings'] = [];

/* PQM-23: the Settings review's small fixes. */
echo "Settings review fixes (PQM-23)\n";
/** The agent table's body, AI tab. */
function llm_table(string $html): string {
    preg_match('/<table class="widefat striped pqm-llm-preview">.*?<\/table>/s', $html, $m);
    return $m[0] ?? '';
}
$GLOBALS['tw_settings'] = ['default_model' => 'claude-opus-4-8', 'agent_prompts' => [
    'review'    => ['instructions' => '', 'temperature' => 0.3, 'model' => '', 'effort' => 'xhigh'],
    'takeaways' => ['instructions' => '', 'temperature' => 0.3, 'model' => '', 'effort' => 'medium', 'pattern' => 0],
]];
$table = llm_table(render_for($admin_caps, true));
check('agent table: effort in the select\'s words, never the stored key',
    str_contains($table, '<td>Extra high — most thorough</td>') && str_contains($table, '<td>Medium — balanced</td>')
    && !preg_match('/<td>(low|medium|high|xhigh|max)<\/td>/', $table));
$GLOBALS['tw_settings'] = ['default_model' => 'claude-haiku-4-5'];
check('agent table: a model without effort shows a dash', str_contains(llm_table(render_for($admin_caps, true)), '<td>—</td>'));
$GLOBALS['tw_settings'] = [];
$pro_html = render_for($admin_caps, true);
check('agent box icon is hidden from screen readers (its label is the agent name)',
    substr_count($pro_html, 'pqm-agent-icon"') === 6 && substr_count($pro_html, 'pqm-agent-icon" aria-hidden="true"') === 6);
check('AI Prompts & Context intro names no command the build may lack (the Free build has no Rewrite)',
    str_contains($pro_html, 'are sent with the commands named under each one, so their results fit your site.')
    && !str_contains($pro_html, 'reviews and rewrites fit your site'));
check('Automated Reviews: the Command hint says which posts a run picks, as get_posts_needing_review() does',
    str_contains($pro_html, 'on published posts from the Posts list (not pages): first those it has never run on, then those whose latest result from it scores below the threshold and that were updated since that result, or whose latest result is older than the age below (updated or not), oldest result first.')
    && str_contains($pro_html, 'Re-run posts whose result from this agent scores below this value and that were updated since.'));
check('CSS: an agent box summary keeps a visible keyboard focus (no outline: none)',
    !preg_match('/\.pqm-agent-box summary \{[^}]*outline:\s*none/', $css)
    && str_contains($css, '.pqm-agent-box summary:focus-visible { outline: 2px solid #2271b1; outline-offset: 2px; }'));

harness_exit();
