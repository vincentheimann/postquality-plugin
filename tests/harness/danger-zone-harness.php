<?php
/**
 * Danger Zone harness (PQM-16) — WP stubs, no WP install; the routes are
 * dispatched the way core does: permission_callback first, the callback only
 * when it passes. Proves, per action: who may call it (Administrator with the
 * REST nonce; an Editor, an Author, a logged-out visitor, an Administrator
 * without the nonce or with a wrong one get a 403 and nothing changes), the
 * exact SQL sent, the exact options, user meta, capabilities and cron hooks
 * removed or written, that `fs_*` options, posts and post meta are untouched,
 * and that n8n is called only with the checkbox, with a same-instance map,
 * and only by the map's ids.
 * Run: php danger-zone-harness.php
 */

define('ABSPATH', __DIR__ . '/lib/'); // create_table() requires ABSPATH . 'wp-admin/includes/upgrade.php' (the dbDelta stub)
define('POSTQUALITY_VERSION', '4.2.0');
define('POSTQUALITY_REST_NAMESPACE', 'post-quality/v1');
define('MINUTE_IN_SECONDS', 60);

/* ─── The world ──────────────────────────────────────────────────────── */
class WP_Role {
    public function __construct(public $name, public $capabilities = []) {}
    public function add_cap($cap, $grant = true) { $this->capabilities[$cap] = $grant; }
    public function remove_cap($cap) { unset($this->capabilities[$cap]); }
    public function has_cap($cap) { return !empty($this->capabilities[$cap]); }
}
class WP_User {
    public function __construct(public $caps = []) {}
    public function remove_cap($cap) { unset($this->caps[$cap]); }
    public function for_site() { $GLOBALS['tw']['reloads'][] = $GLOBALS['tw']['roles']['administrator']->capabilities; }
}
$GLOBALS['tw'] = [];
$GLOBALS['pqm_routes'] = [];

function get_role($name) { return $GLOBALS['tw']['roles'][$name] ?? null; }
function wp_roles() { return (object) ['role_objects' => $GLOBALS['tw']['roles']]; }
function current_user_can($cap) { $r = get_role($GLOBALS['tw']['current_role']); return $r instanceof WP_Role && !empty($r->capabilities[$cap]); }
function wp_get_current_user() { return new WP_User(); }
function get_current_user_id() { return 1; }
function register_rest_route($ns, $route, $args) { $GLOBALS['pqm_routes'][$route] = $args; }
function wp_verify_nonce($nonce, $action = -1) { return $nonce === 'good-nonce' && $action === 'wp_rest' ? 1 : false; }
function home_url($p = '') { return 'https://Example.com' . $p; }
function admin_url($p = '') { return 'https://example.com/wp-admin/' . $p; }
function wp_nonce_url($url, $action = -1) { return $url . '&_wpnonce=stub'; }
function _n($single, $plural, $n, $d = null) { return $n === 1 ? $single : $plural; }
function current_time($t, $gmt = 0) { return '2026-12-23 12:00:00'; }
function get_users($args) {
    if (isset($args['capability__in'])) {
        return array_values(array_filter($GLOBALS['tw']['users'], static fn($u) => array_intersect_key($u->caps, array_flip($args['capability__in'])) !== []));
    }
    return ($args['meta_key'] ?? '') === 'postquality_monthly_usage' ? array_keys(array_filter($GLOBALS['tw']['usage'] ?? [])) : []; // only the new name is held
}
function delete_metadata($type, $id, $key, $value = '', $all = false) { $GLOBALS['tw']['meta_deletes'][] = [$type, $id, $key, $all]; return true; }
function is_multisite() { return !empty($GLOBALS['tw']['multisite']); } // PQM-96: a network when a row says so
function wp_clear_scheduled_hook($hook) { $GLOBALS['tw']['cleared'][] = $hook; unset($GLOBALS['tw']['events'][$hook]); return 0; }
function wp_unschedule_hook($hook) { $GLOBALS['tw']['unscheduled'][] = $hook; unset($GLOBALS['tw']['events'][$hook]); return 0; }
function wp_get_scheduled_event($hook) { return false; } // no legacy event on this site
function metadata_exists($t, $id, $k) { return false; }
function wp_next_scheduled($hook) { return $GLOBALS['tw']['events'][$hook] ?? false; }
function wp_unschedule_event($ts, $hook) { unset($GLOBALS['tw']['events'][$hook]); return true; }
function wp_schedule_event($ts, $recurrence, $hook) { $GLOBALS['tw']['events'][$hook] = $ts; return true; }
function wp_remote_request($url, $args) {
    $GLOBALS['tw']['n8n_calls'][] = $args['method'] . ' ' . $url;
    $answer = $GLOBALS['tw']['n8n_answer'] ?? null;
    return $answer ? $answer($args['method'], $url) : ['response' => ['code' => 200], 'body' => '{}'];
}
function wp_is_application_passwords_available_for_user($u) { return true; }
class WP_Application_Passwords {
    public static function delete_application_password($user_id, $uuid) { $GLOBALS['tw']['app_revoked'][] = [$user_id, $uuid]; return true; }
}
$wpdb = $GLOBALS['wpdb'] = new class {
    public $prefix = 'wp_';
    public $queries = [];
    public $ddl = [];
    public $tables = [];
    public $inserts = [];
    public $reviews = 7; // rows in the reviews table
    public $insert_id = 0;
    public function esc_like($s) { return $s; }
    public function get_charset_collate() { return ''; }
    public function prepare($q, ...$a) { return vsprintf(str_replace('%i', '`%s`', $q), $a); }
    public function get_var($q) { return str_starts_with($q, 'SELECT COUNT(*) FROM') ? (string) $this->reviews : null; }
    public function query($q) {
        $this->queries[] = $q;
        if (str_starts_with($q, 'DELETE FROM')) { $n = $this->reviews; $this->reviews = 0; return $n; }
        if (str_starts_with($q, 'DROP TABLE')) { $this->reviews = 0; }
        return true;
    }
    public function insert($table, $data, $formats) { $this->inserts[] = [$table, $data]; $this->reviews++; return 1; }
};

require __DIR__ . '/lib/wp-stubs.php';

$base = dirname(__DIR__, 2) . '/postquality';
require $base . '/includes/pqm-functions.php';
foreach (['license', 'features', 'activator', 'n8n', 'db', 'cron', 'rest-api', 'danger-zone'] as $f) {
    require $base . "/includes/class-pqm-$f.php";
}

/* ─── Fixtures ───────────────────────────────────────────────────────── */
const OLD_TOKEN = 'old-token-0000';
const N8N = 'https://n8n.example.com';
const NEW_NAMES = ['postquality_settings', 'postquality_db_version', 'postquality_workflow_version_seen', 'postquality_cron_nudge_dismissed',
    'postquality_caps_version', 'postquality_setup_progress', 'postquality_n8n_api', 'postquality_n8n_setup', 'postquality_n8n_leftovers',
    'postquality_n8n_provisioning', 'postquality_ping', 'postquality_names_version', 'postquality_license_lapsed', 'postquality_pro_check'];
const LEGACY_OPTIONS = ['postquality_settings', 'postquality_db_version', 'postquality_workflow_version_seen', 'postquality_cron_nudge_dismissed', 'postquality_caps_version', 'postquality_setup_progress', 'postquality_n8n_api', 'postquality_n8n_setup', 'postquality_n8n_leftovers', 'postquality_n8n_provisioning', 'postquality_ping'];
const FS_OPTIONS = ['fs_accounts' => ['secret-freemius-record'], 'fs_active_plugins' => ['x'], 'fs_api_cache' => 1];
const KEPT_AFTER_WIPE = ['postquality_names_version', 'postquality_db_version', 'postquality_caps_version', 'postquality_settings'];
const DEFAULT_MAP = [
    'postquality_view_reviews'    => ['administrator', 'editor', 'author'],
    'postquality_run_free_agents' => ['administrator', 'editor', 'author'],
    'postquality_run_paid_agents' => ['administrator', 'editor'],
    'postquality_manage_agents'   => ['administrator', 'editor'],
    'postquality_manage_settings' => ['administrator'],
];

/** A site with everything the plugin stores, a setup map of the connected n8n, and what is not the plugin's. */
function fresh_site(): void {
    global $wpdb;
    $options = array_fill_keys(NEW_NAMES, 'stored');
    foreach (LEGACY_OPTIONS as $name) { $options['pqm_' . substr($name, strlen('postquality_'))] = 'legacy'; } // the eleven old names; the lapse, Pro-check and names-version records never had one
    $options['postquality_names_version'] = 1;
    $options['postquality_settings'] = ['webhook_token' => OLD_TOKEN, 'n8n_webhook_url' => N8N . '/webhook/pqm-x', 'blog_profile' => 'tech', 'cron_enabled' => true, 'author_quota' => 99, 'brand_voice' => 'Mine'];
    $options['postquality_setup_progress'] = ['done' => true];
    $options['postquality_n8n_api'] = ['base_url' => N8N, 'api_key' => 'KEY-1234567890', 'probe' => ['ok' => true, 'message' => 'ok', 'at' => 1]];
    $options['postquality_n8n_setup'] = ['workflow_id' => 'wf1', 'credentials' => ['webhook' => 'c1', 'anthropic' => 'c2', 'wordpress' => 'c3'],
        'path' => 'pqm-x', 'wizard_created' => true, 'at' => 1, 'base_url' => N8N, 'application_password' => ['uuid' => 'app-uuid', 'user_id' => 7]];
    $options['postquality_n8n_leftovers'] = ['base_url' => N8N, 'workflow_id' => 'old-wf', 'credentials' => ['old-c']];
    $options += FS_OPTIONS;
    $roles = [];
    foreach (['administrator', 'editor', 'author'] as $name) { $roles[$name] = new WP_Role($name); }
    $roles['administrator']->capabilities['manage_options'] = true;
    $roles['editor']->capabilities['edit_others_posts'] = true;
    foreach (DEFAULT_MAP as $cap => $holders) { foreach ($holders as $r) { $roles[$r]->capabilities[$cap] = true; } }
    $roles['author']->capabilities['postquality_manage_agents'] = true; // a Roles-tab choice: back to the defaults after a full delete
    $roles['editor']->capabilities['pqm_run_free_agents'] = true;       // a legacy grant
    $GLOBALS['tw'] = [
        'options' => $options, 'autoload' => [], 'writes' => [], 'roles' => $roles, 'current_role' => 'administrator',
        'users' => [new WP_User(['postquality_view_reviews' => true])], 'usage' => [11 => true, 12 => true],
        'meta_deletes' => [], 'cleared' => [], 'unscheduled' => [], 'reloads' => [], 'n8n_calls' => [], 'app_revoked' => [],
        'events' => ['postquality_cron_review_posts' => 100, 'postquality_cron_send_next' => 101, 'postquality_check_workflow' => 102],
        'filters' => [], 'filter_pro' => null,
    ];
    postquality_fs()->pro = true;
    $wpdb->queries = []; $wpdb->ddl = []; $wpdb->inserts = []; $wpdb->reviews = 7;
}

/** Everything that can change, for "nothing changed". */
function snapshot(): array {
    global $wpdb;
    $roles = array_map(static fn($r) => $r->capabilities, $GLOBALS['tw']['roles']);
    return [$GLOBALS['tw']['options'], $roles, $GLOBALS['tw']['events'], $GLOBALS['tw']['meta_deletes'], $GLOBALS['tw']['n8n_calls'], $wpdb->queries, $wpdb->reviews];
}

/** Core's dispatch: the route's permission_callback, then its callback only when it returned true. */
function dispatch(string $route, array $params = [], ?string $nonce = 'good-nonce') {
    $def = $GLOBALS['pqm_routes'][$route];
    $request = new WP_REST_Request($params, null, $nonce === null ? [] : ['X-WP-Nonce' => $nonce]);
    $allowed = call_user_func($def['permission_callback'], $request);
    if ($allowed !== true) { return $allowed; }
    return call_user_func($def['callback'], $request);
}
function status($r): int { return $r instanceof WP_Error ? (int) ($r->data['status'] ?? 0) : $r->get_status(); }
function holders(string $cap): array {
    return array_keys(array_filter($GLOBALS['tw']['roles'], static fn($r) => !empty($r->capabilities[$cap])));
}

PostQuality_Danger_Zone::register_routes();
const ROUTES = ['/danger-zone', '/danger-zone/reviews', '/danger-zone/settings', '/danger-zone/data'];
const HOST = 'example.com'; // home_url()'s host, lower-cased by the typed check

/* ─── Row 1: routes and who ──────────────────────────────────────────── */
echo "Row 1 — four routes under post-quality/v1/danger-zone: three POST, one read-only GET, every one with a permission_callback\n";
check('exactly the four routes are registered', array_keys($GLOBALS['pqm_routes']) === ROUTES);
check('the three actions are POST, none is GET', array_map(static fn($r) => $GLOBALS['pqm_routes'][$r]['methods'], array_slice(ROUTES, 1)) === ['POST', 'POST', 'POST']);
check('the summary is a GET that only reads', $GLOBALS['pqm_routes']['/danger-zone']['methods'] === 'GET');
check('every route names the one permission callback', array_unique(array_map(static fn($r) => $GLOBALS['pqm_routes'][$r]['permission_callback'], ROUTES), SORT_REGULAR) === [['PostQuality_Danger_Zone', 'check_permission']]);
check('the right is core manage_options, not a plugin capability', PostQuality_Danger_Zone::CAPABILITY === 'manage_options');

echo "Row 1b — permission matrix, per route: 403 and nothing changes\n";
$cases = [
    'an Editor (every plugin capability, no manage_options)' => ['editor', 'good-nonce'],
    'an Author'                                              => ['author', 'good-nonce'],
    'a logged-out visitor'                                   => [null, 'good-nonce'],
    'an Administrator without the nonce'                     => ['administrator', null],
    'an Administrator with a wrong nonce'                    => ['administrator', 'forged'],
    'an Administrator with an empty nonce'                   => ['administrator', ''],
];
foreach (ROUTES as $route) {
    foreach ($cases as $label => [$role, $nonce]) {
        fresh_site();
        $GLOBALS['tw']['current_role'] = $role;
        $before = snapshot();
        $r = dispatch($route, ['confirm' => HOST, 'remove_from_n8n' => true], $nonce);
        check("$route: $label → 403, nothing changes", $r instanceof WP_Error && status($r) === 403 && snapshot() === $before);
    }
}
fresh_site();
check('an Administrator with the nonce passes the summary', dispatch('/danger-zone')->get_status() === 200);

/* ─── Row 2: Delete all reviews ──────────────────────────────────────── */
echo "Row 2 — Delete all reviews: one DELETE, the reviews table only\n";
fresh_site();
$before = snapshot();
$r = dispatch('/danger-zone/reviews', ['confirm' => 'wrong.example']);
check('the wrong host typed → 400 and nothing is sent', status($r) === 400 && snapshot() === $before);
$r = dispatch('/danger-zone/reviews', []);
check('no host typed → 400 and nothing is sent', status($r) === 400 && snapshot() === $before);
$r = dispatch('/danger-zone/reviews', ['confirm' => "  Example.COM \n"]);
check('the host typed (case and outer spaces ignored) → 200, 7 deleted', status($r) === 200 && $r->get_data()['deleted'] === 7 && $r->get_data()['tone'] === 'success');
check('the exact SQL sent is one DELETE on the reviews table (not DROP, not TRUNCATE)', $GLOBALS['wpdb']->queries === ['DELETE FROM `wp_postquality_reviews`']);
$after = snapshot();
check('options, capabilities, cron events and user meta are exactly as before (fs_* included); no call to n8n', $after[0] === $before[0] && $after[1] === $before[1] && $after[2] === $before[2] && $after[3] === [] && $GLOBALS['tw']['n8n_calls'] === []);
check('the quota counters stay (clearing them would let an author bypass the monthly limit)', array_keys($GLOBALS['tw']['usage']) === [11, 12] && $GLOBALS['tw']['meta_deletes'] === []);
$r = dispatch('/danger-zone/reviews', ['confirm' => HOST]);
check('a second click: 200, 0 deleted, no harm', status($r) === 200 && $r->get_data()['deleted'] === 0 && $GLOBALS['wpdb']->queries === ['DELETE FROM `wp_postquality_reviews`', 'DELETE FROM `wp_postquality_reviews`']);
$GLOBALS['wpdb']->insert_id = 41;
check('a review callback landing after it is stored as a new row, no error (save_review inserts)', PostQuality_DB::save_review(5, 'review', 80, 'ship', ['a' => 1]) === 41 && count($GLOBALS['wpdb']->inserts) === 1 && $GLOBALS['wpdb']->inserts[0][0] === 'wp_postquality_reviews');
check('the summary count follows', dispatch('/danger-zone')->get_data()['reviews'] === 1);

/* ─── Row 3: Reset settings ──────────────────────────────────────────── */
echo "Row 3 — Reset settings: defaults written, token and URL kept, setup guide progress deleted, schedule set again\n";
fresh_site();
$before = snapshot();
$r = dispatch('/danger-zone/settings');
check('200, success', status($r) === 200 && $r->get_data()['tone'] === 'success');
$expected = postquality_default_settings();
$expected['webhook_token'] = OLD_TOKEN;
$expected['n8n_webhook_url'] = N8N . '/webhook/pqm-x';
check('postquality_settings = the defaults, with the old webhook_token and n8n_webhook_url', $GLOBALS['tw']['options']['postquality_settings'] === $expected);
check('postquality_setup_progress is deleted', !array_key_exists('postquality_setup_progress', $GLOBALS['tw']['options']));
$changed = array_keys(array_filter($GLOBALS['tw']['options'], static fn($v, $k) => ($before[0][$k] ?? '__absent') !== $v, ARRAY_FILTER_USE_BOTH));
$gone = array_diff(array_keys($before[0]), array_keys($GLOBALS['tw']['options']));
check('no other option written or deleted (the n8n connection, the setup map, the legacy names, fs_*)', $changed === ['postquality_settings'] && array_values($gone) === ['postquality_setup_progress']);
check('the review schedule is set again from the defaults: cron is off by default, so the event and the pending batch go', !isset($GLOBALS['tw']['events']['postquality_cron_review_posts']) && !isset($GLOBALS['tw']['events']['postquality_cron_send_next']));
check('the one-time workflow check, capabilities, user meta, SQL and n8n untouched', isset($GLOBALS['tw']['events']['postquality_check_workflow']) && $GLOBALS['tw']['meta_deletes'] === [] && $GLOBALS['wpdb']->queries === [] && $GLOBALS['tw']['n8n_calls'] === [] && snapshot()[1] === $before[1]);
$once = $GLOBALS['tw']['options'];
dispatch('/danger-zone/settings');
check('a second click changes nothing more', $GLOBALS['tw']['options'] === $once);
fresh_site();
unset($GLOBALS['tw']['options']['postquality_settings']['webhook_token']);
dispatch('/danger-zone/settings');
check('a site with no stored token keeps the default one (never an empty token)', $GLOBALS['tw']['options']['postquality_settings']['webhook_token'] !== '');

/* ─── Row 4: Delete all plugin data ──────────────────────────────────── */
echo "Row 4 — Delete all plugin data: uninstall() unchanged, then activate(); fs_* and posts untouched\n";
fresh_site();
$before = snapshot();
$r = dispatch('/danger-zone/data', ['confirm' => 'nope']);
check('the wrong host typed → 400 and nothing changes', status($r) === 400 && snapshot() === $before);
$r = dispatch('/danger-zone/data', ['confirm' => HOST]);
check('200, success, counts in the message (7 reviews, 2 counters)', status($r) === 200 && $r->get_data()['tone'] === 'success' && str_contains($r->get_data()['message'], '7 review results, 2 monthly counters'));
check('the exact SQL: the reviews table dropped under both names (uninstall), nothing on posts', $GLOBALS['wpdb']->queries === ['DROP TABLE IF EXISTS `wp_postquality_reviews`', 'DROP TABLE IF EXISTS `wp_pqm_reviews`']);
check('activate() created the empty reviews table again', $GLOBALS['wpdb']->ddl === ['wp_postquality_reviews'] && $GLOBALS['wpdb']->reviews === 0);
$options = $GLOBALS['tw']['options'];
check('every Freemius option and the license record is exactly as before', array_intersect_key($options, FS_OPTIONS) === FS_OPTIONS);
check('the options left are only the fs_* ones and the four activate() writes', array_keys(array_diff_key($options, FS_OPTIONS)) === KEPT_AFTER_WIPE);
check('the settings are a fresh pair: a new webhook token, no url, no stored text', array_keys($options['postquality_settings']) === ['webhook_token'] && $options['postquality_settings']['webhook_token'] !== OLD_TOKEN && $options['postquality_settings']['webhook_token'] !== '');
$all_names = array_merge(NEW_NAMES, array_map(static fn($n) => 'pqm_' . substr($n, 12), LEGACY_OPTIONS));
check('every other stored name of both prefixes is gone: n8n key, setup map, leftovers, lock, ping, lapse and Pro-check records, the setup guide', array_diff(array_intersect($all_names, array_keys($options)), KEPT_AFTER_WIPE) === []);
$meta = array_map(static fn($d) => $d[2], $GLOBALS['tw']['meta_deletes']);
check('user meta deleted for all users, exactly: both quota counters, both dismissals, the retired View as, the category names of every term (PQM-40), the nudge, then activate()\'s name migration drops View as again', $meta === ['postquality_monthly_usage', 'pqm_monthly_usage', 'postquality_feedback_dismissed', 'pqm_feedback_dismissed', 'pqm_view_as', 'postquality_names', 'postquality_cron_nudge_dismissed', 'pqm_view_as' /* activate()'s own name migration */]
    && array_values(array_unique(array_map(static fn($d) => json_encode([$d[0], $d[1], $d[3]]), $GLOBALS['tw']['meta_deletes']))) === ['["user",0,true]', '["term",0,true]']
    && array_values(array_filter($GLOBALS['tw']['meta_deletes'], static fn($d) => $d[0] === 'term')) === [['term', 0, 'postquality_names', true]]);
check('capabilities: back to the default map exactly (the Roles-tab choice and the legacy grant are gone), manage_options and others untouched',
    array_map('holders', array_keys(DEFAULT_MAP)) === array_values(DEFAULT_MAP) && empty($GLOBALS['tw']['roles']['editor']->capabilities['pqm_run_free_agents'])
    && !empty($GLOBALS['tw']['roles']['administrator']->capabilities['manage_options']) && !empty($GLOBALS['tw']['roles']['editor']->capabilities['edit_others_posts']));
check('a user\'s own grant is stripped too (uninstall)', $GLOBALS['tw']['users'][0]->caps === []);
check('cron: the review hook (both names) and the one-time check cleared; the pending batch (not in uninstall) unscheduled', $GLOBALS['tw']['cleared'] === ['postquality_check_workflow', 'postquality_cron_review_posts', 'pqm_cron_review_posts'] && $GLOBALS['tw']['unscheduled'] === ['postquality_cron_send_next'] && $GLOBALS['tw']['events'] === []);
check('the current user\'s capabilities were reloaded once, after activation: the Administrator holds every default grant (not locked out)', count($GLOBALS['tw']['reloads']) === 1 && ($GLOBALS['tw']['reloads'][0]['postquality_manage_settings'] ?? false) === true);
check('the Application Password the setup created is revoked, no call to n8n without the box', $GLOBALS['tw']['app_revoked'] === [[7, 'app-uuid']] && $GLOBALS['tw']['n8n_calls'] === []);
check('an old-token callback is refused after it, as any wrong token; the new token is accepted', !PostQuality_REST_API::check_webhook_token(new WP_REST_Request([], null, [PostQuality_N8n::TOKEN_HEADER => OLD_TOKEN]))
    && PostQuality_REST_API::check_webhook_token(new WP_REST_Request([], null, [PostQuality_N8n::TOKEN_HEADER => $options['postquality_settings']['webhook_token']])));
$r = dispatch('/danger-zone/data', ['confirm' => HOST]);
check('a second click: 200, no error, still only fs_* and the four activate() options, default grants', status($r) === 200 && array_keys(array_diff_key($GLOBALS['tw']['options'], FS_OPTIONS)) === KEPT_AFTER_WIPE
    && array_map('holders', array_keys(DEFAULT_MAP)) === array_values(DEFAULT_MAP));

/* ─── Row 4b: the same on a multisite network (PQM-96) ───────────────── */
echo "Row 4b — Delete all plugin data on a multisite network: this site's part only; the network-wide per-user meta stays and the screen says so\n";
fresh_site();
$GLOBALS['tw']['multisite'] = true;
check('the summary says it is a network', PostQuality_Danger_Zone::summary()['multisite'] === true);
$r = dispatch('/danger-zone/data', ['confirm' => HOST]);
$msg = $r->get_data()['message'];
check('200, success; the message counts the reviews, claims no counter cleared and says the network-wide data stayed', status($r) === 200 && $r->get_data()['tone'] === 'success'
    && str_contains($msg, 'of this site was deleted (7 review results)') && !str_contains($msg, 'monthly counters)') && str_contains($msg, 'every site of the network shares'));
$meta = array_map(static fn($d) => $d[2], $GLOBALS['tw']['meta_deletes']);
check('no user meta shared by the network is deleted by the removal (counters, dismissed notices, both names); the site\'s own term meta is; the only user key touched is the retired View as, which activate()\'s own name migration drops, as on every site\'s first load', $meta === ['postquality_names', 'pqm_view_as']
    && $GLOBALS['tw']['meta_deletes'] === [['term', 0, 'postquality_names', true], ['user', 0, 'pqm_view_as', true]]);
$options = $GLOBALS['tw']['options'];
check('the site\'s own data is gone and activate() ran as on a single site: table, options, grants, cron, one Application Password revoked',
    $GLOBALS['wpdb']->ddl === ['wp_postquality_reviews'] && array_keys(array_diff_key($options, FS_OPTIONS)) === KEPT_AFTER_WIPE
    && array_map('holders', array_keys(DEFAULT_MAP)) === array_values(DEFAULT_MAP) && $GLOBALS['tw']['events'] === [] && $GLOBALS['tw']['app_revoked'] === [[7, 'app-uuid']]);
check('every Freemius option stays', array_intersect_key($options, FS_OPTIONS) === FS_OPTIONS);
unset($GLOBALS['tw']['multisite']);

/* ─── Row 5: n8n is never touched silently ───────────────────────────── */
echo "Row 5 — n8n: only with the box, a same-instance map, and the map's ids\n";
fresh_site();
$s = dispatch('/danger-zone')->get_data();
check('the summary offers the box: a map of the connected instance and a key that passes', $s['n8n']['offer'] === true && $s['host'] === 'Example.com' && $s['reviews'] === 7 && $s['quota_users'] === 2);
$GLOBALS['tw']['options']['postquality_n8n_setup']['base_url'] = 'https://other.example.org';
check('another instance\'s map: no box', dispatch('/danger-zone')->get_data()['n8n']['offer'] === false);
unset($GLOBALS['tw']['options']['postquality_n8n_setup']);
check('no setup map (a hand-made setup, or the Free build): no box', dispatch('/danger-zone')->get_data()['n8n']['offer'] === false);

fresh_site();
dispatch('/danger-zone/data', ['confirm' => HOST, 'remove_from_n8n' => false]);
check('box unticked: zero calls to n8n', $GLOBALS['tw']['n8n_calls'] === []);

fresh_site();
$r = dispatch('/danger-zone/data', ['confirm' => HOST, 'remove_from_n8n' => true]);
check('box ticked, same-instance map: calls only the map\'s workflow and credential ids, on the connected instance',
    $GLOBALS['tw']['n8n_calls'] === ['POST ' . N8N . '/api/v1/workflows/wf1/deactivate', 'DELETE ' . N8N . '/api/v1/workflows/wf1',
        'DELETE ' . N8N . '/api/v1/credentials/c1', 'DELETE ' . N8N . '/api/v1/credentials/c2', 'DELETE ' . N8N . '/api/v1/credentials/c3']);
check('... and the local deletion still ran, outcome success', status($r) === 200 && $r->get_data()['tone'] === 'success' && !isset($GLOBALS['tw']['options']['postquality_n8n_setup']));

fresh_site();
unset($GLOBALS['tw']['options']['postquality_n8n_setup']);
$before = snapshot();
$r = dispatch('/danger-zone/data', ['confirm' => HOST, 'remove_from_n8n' => true]);
check('box ticked, no map: refused (409), nothing sent to n8n and nothing deleted', status($r) === 409 && snapshot() === $before);

fresh_site();
$GLOBALS['tw']['options']['postquality_n8n_setup']['base_url'] = 'https://other.example.org';
$before = snapshot();
$r = dispatch('/danger-zone/data', ['confirm' => HOST, 'remove_from_n8n' => true]);
check('box ticked, a map of another instance: refused, zero calls, nothing deleted', $r instanceof WP_Error && $GLOBALS['tw']['n8n_calls'] === [] && snapshot() === $before);

fresh_site();
$GLOBALS['tw']['n8n_answer'] = static fn($method, $url) => $method === 'DELETE' && str_contains($url, '/workflows/') ? ['response' => ['code' => 500], 'body' => '{}'] : ['response' => ['code' => 200], 'body' => '{}'];
$r = dispatch('/danger-zone/data', ['confirm' => HOST, 'remove_from_n8n' => true]);
check('n8n refuses the workflow delete: the outcome names what stays in n8n (host and ids) as a warning, and the local deletion ran',
    status($r) === 200 && $r->get_data()['tone'] === 'warning' && str_contains($r->get_data()['message'], 'n8n kept some of what the plugin created on n8n.example.com (ids: wf1, c1, c2, c3)') && !isset($GLOBALS['tw']['options']['postquality_n8n_leftovers']));
check('... and the outcome names no secret: neither the n8n API key nor the old webhook token', !str_contains(json_encode($r->get_data()), 'KEY-1234567890') && !str_contains(json_encode($r->get_data()), OLD_TOKEN));

/* ─── Row 6: second-model review: odd confirmations, n8n unreachable ─── */
echo "Row 6 — the typed host cannot be skipped with an odd value; n8n out of reach names what it kept, no secret\n";
foreach (['/danger-zone/reviews', '/danger-zone/data'] as $route) {
    foreach (['no confirm' => [], 'an empty confirm' => ['confirm' => ''], 'spaces only' => ['confirm' => '   '],
        'an array holding the host' => ['confirm' => [HOST]], 'the host with a path' => ['confirm' => HOST . '/'],
        'a longer host ending in it' => ['confirm' => 'evil' . HOST], 'a number' => ['confirm' => 0]] as $label => $params) {
        fresh_site();
        $before = snapshot();
        $r = dispatch($route, $params + ['remove_from_n8n' => true]);
        check("$route: $label → 400, nothing deleted, no call to n8n", status($r) === 400 && snapshot() === $before);
    }
}

fresh_site();
$GLOBALS['tw']['n8n_answer'] = static fn($method, $url) => new WP_Error('http_request_failed', 'cURL error 28: Operation timed out after 10001 milliseconds');
$r = dispatch('/danger-zone/data', ['confirm' => HOST, 'remove_from_n8n' => true]);
$reply = json_encode($r instanceof WP_Error ? [$r->code, $r->message] : $r->get_data());
check('n8n out of reach: one call only (the deactivate), the outcome names every id it kept as a warning, the local deletion ran',
    $GLOBALS['tw']['n8n_calls'] === ['POST ' . N8N . '/api/v1/workflows/wf1/deactivate'] && status($r) === 200 && $r->get_data()['tone'] === 'warning'
    && str_contains($r->get_data()['message'], '(ids: wf1, c1, c2, c3)') && $GLOBALS['wpdb']->reviews === 0 && !isset($GLOBALS['tw']['options']['postquality_n8n_api']));
check('... and the reply carries no secret: not the n8n API key, not the old or the new webhook token',
    !str_contains($reply, 'KEY-1234567890') && !str_contains($reply, OLD_TOKEN) && !str_contains($reply, $GLOBALS['tw']['options']['postquality_settings']['webhook_token']));
unset($GLOBALS['tw']['n8n_answer']);

harness_exit();
