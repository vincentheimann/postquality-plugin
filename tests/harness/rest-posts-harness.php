<?php
/**
 * REST list-route harness for story 5.1 — covers the I/O & Edge-Case Matrix
 * of GET post-quality/v1/posts: registration + permission, response shape,
 * bad-param clamping to the DB whitelist, and the empty site. WP + wpdb
 * stubs, no WP install. Story 5.3 appends the filter/sort/counts rows.
 *
 * wpdb call order per list request: get_var (count) → get_results (items)
 * → get_results (commands) → get_results (in_flight, story 5.4) — both
 * only when items exist — → get_results (counts).
 *
 * Story 5.6 appends `orderby=priority` (Fix-next queue) and GET /dashboard:
 * registration, flag matrix and the score-trend walk on known rows (one
 * get_results per request).
 *
 * Story 5.10 appends `wp_post_status`, `yoast` and `yoast_active`: Yoast
 * off, then WPSEO_VERSION defined (it cannot be undefined again, so those
 * rows run last) with scored, unanalyzed and half-scored posts.
 *
 * Story 14 appends: the /trigger-review and /save-review `command` enums
 * equal the registry keys (the one command whitelist), and the viewer's
 * hidden list covers all 7 registry commands.
 *
 * Ticket 32 appends the viewer's `connected` / `can_manage_settings` flags
 * (webhook URL set or empty × admin or author).
 *
 * Story 109 appends the optional `post_id` filter (the meta box and the
 * Post Reviews link): declared by type only, absent / 0 = the list as
 * before, N = a prepared `p.ID = %d` in the count and items queries; the
 * counts, the key order and the viewer block stay as they are.
 *
 * Bug 137 appends the same-second rows: the latest row per post and command
 * is MAX(id), joined on that id alone, in the in_flight query, the
 * latest-review subquery (items, count, counts) and the cron selection.
 */

date_default_timezone_set('UTC'); // deterministic latest_reviewed_display assertions

define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');
define('WEEK_IN_SECONDS', 7 * 86400);

$GLOBALS['tw'] = [
    'caps'      => [],
    'user_id'   => 42,
    'user_meta' => [], // user_id => [key => value]
    'options'   => site_options(), // the site's options + overrides (story 5.6: postquality_settings; bug 144: the old site-wide nudge dismissal, ignored)
    'post_meta'   => [], // post_id => [key => value] (story 5.10: Yoast scores)
    'meta_reads'  => 0,  // get_post_meta() calls
    'meta_primes' => [], // update_postmeta_cache() calls, each its id list
];
$GLOBALS['pqm_routes'] = [];

/* ─── Harness-specific WP stubs (the shared world is lib/wp-stubs.php) ── */
function plugin_dir_url($f) { return ''; }
/* The site's options every row starts from (the bootstrap's store); a row replaces tw.options through this. */
function site_options(array $extra = []): array { return $extra + ['date_format' => 'Y-m-d', 'time_format' => 'H:i', 'postquality_settings' => []]; }
/* Bug 153: the list's can_read asks core's meta caps. Every post here is published, unprotected and someone
   else's (get_post() below), so map_meta_cap() asks `read` for read_post and edit_others_posts + edit_published_posts
   for edit_post (WordPress 7.1.4; the full mapping and its line numbers: post-rights-harness.php). */
function current_user_can($cap, ...$args) {
    if ($cap === 'edit_post' && in_array((int) ($args[0] ?? 0), $GLOBALS['tw']['uneditable'] ?? [], true)) { return false; } // story 171: posts this viewer may not edit
    $map = ['read_post' => ['read'], 'edit_post' => ['edit_others_posts', 'edit_published_posts']];
    foreach ($map[$cap] ?? [$cap] as $need) {
        if (!in_array($need, $GLOBALS['tw']['caps'], true)) { return false; }
    }
    return true;
}
/* Story 171: the picker's helpers. WP's remove_accents() is approximated by a transliteration table; users come from tw.users. */
function remove_accents($s) { return strtr($s, ['é' => 'e', 'è' => 'e', 'É' => 'E', 'à' => 'a', 'ü' => 'u']); }
function _prime_post_caches($ids, $terms = true, $meta = true) { $GLOBALS['tw']['primed'][] = $ids; }
function cache_users($ids) { $GLOBALS['tw']['cached_users'][] = $ids; }
function get_userdata($id) { $u = $GLOBALS['tw']['users'][(int) $id] ?? null; return $u === null ? false : (object) ['display_name' => $u]; }
function rest_sanitize_boolean($v) { return is_string($v) ? !in_array(strtolower($v), ['false', '0', ''], true) : (bool) $v; }
function get_post($id) { return (object) ['ID' => (int) $id, 'post_author' => '1', 'post_type' => 'post', 'post_status' => 'publish', 'post_password' => '']; }
function apply_filters($tag, $value) { return $value; }
function sanitize_title($title, $fallback_title = '', $context = 'save') { return strtolower((string) $title); } // WP's real arity
function is_admin() { return false; }
function home_url($p = '') { return 'https://example.com' . $p; }
function rest_url($p = '') { return '/wp-json/' . $p; }
function get_edit_post_link($id, $context = 'display') { return '/wp-admin/post.php?post=' . $id . '&action=edit'; }
/* Stored dates are GMT; the site timezone is pinned to UTC here, so display == stored (story 5.4 fix). */
function get_date_from_gmt($gmt, $format = 'Y-m-d H:i:s') { return gmdate($format, strtotime($gmt . ' UTC')); }
function admin_url($p = '') { return '/wp-admin/' . $p; }
function wp_create_nonce($a = '') { return 'nonce-' . $a; }
function add_query_arg(array $args, string $url) { return $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($args); }
function register_rest_route($ns, $route, $args) { $GLOBALS['pqm_routes'][$ns . $route] = $args; }
/* Viewer-block stubs (story 5.2): quota_state() reads user meta + site clock. */
function get_current_user_id() { return $GLOBALS['tw']['user_id']; }
function get_user_meta($uid, $key, $single) { return $GLOBALS['tw']['user_meta'][$uid][$key] ?? ''; }
/* Feedback card stubs (story 79): the per-user flag and the environment lines. */
function update_user_meta($uid, $key, $value) { $GLOBALS['tw']['user_meta'][$uid][$key] = $value; return true; }
function delete_user_meta($uid, $key) { unset($GLOBALS['tw']['user_meta'][$uid][$key]); return true; }
function get_bloginfo($show = '') { return $show === 'version' ? '6.8' : ''; }
function wp_get_theme() { return new class { public function get($header) { return $header === 'Name' ? 'Twenty Twenty-Five' : ''; } }; }
function wp_date($format, $ts = null) {
    if ($format === 'Y-m' && $ts === null) { return '2026-10'; } // pinned current month
    return gmdate($format, $ts ?? time());
}
function wp_timezone() { return new DateTimeZone('UTC'); }
/* Post-meta stubs (story 5.10), at WP's real arity. A missing single meta is ''. */
function get_post_meta($post_id, $key = '', $single = false) {
    $GLOBALS['tw']['meta_reads']++;
    return $GLOBALS['tw']['post_meta'][$post_id][$key] ?? '';
}
function update_postmeta_cache($post_ids) { $GLOBALS['tw']['meta_primes'][] = $post_ids; return []; }

/* ─── wpdb stub ──────────────────────────────────────────────────────── */
class PQM_Stub_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $prepared = [];      // every prepare(): ['sql' => ..., 'args' => [...]]
    public $results_queue = []; // rows returned by successive get_results()
    public $var_queue = [];     // values returned by successive get_var()
    public $last_var_sql = '';
    public function esc_like($t) { return addcslashes($t, '_%\\'); }

    public function prepare($sql, ...$args) {
        $this->prepared[] = ['sql' => $sql, 'args' => $args];
        return $sql;
    }
    public $results_sql = [];   // SQL of every get_results(), in call order
    public function get_results($sql, $output = ARRAY_A) {
        $this->results_sql[] = $sql;
        return array_shift($this->results_queue) ?: [];
    }
    public function get_var($sql) {
        $this->last_var_sql = $sql;
        return array_shift($this->var_queue) ?: 0;
    }
}

/* ─── Load the plugin bootstrap ──────────────────────────────────────── */
require __DIR__ . '/lib/wp-stubs.php'; // runner, WP classes, the common stubs, fs-stub.php
require dirname(__DIR__, 2) . '/postquality/postquality.php';

/* ─── Helpers ────────────────────────────────────────────────────────── */

function fresh_wpdb(array $results_queue, array $var_queue): PQM_Stub_WPDB {
    global $wpdb;
    $wpdb = new PQM_Stub_WPDB();
    $wpdb->results_queue = $results_queue;
    $wpdb->var_queue = $var_queue;
    return $wpdb;
}

/** The prepare() call carrying LIMIT %d OFFSET %d (the items query). */
function limit_args(PQM_Stub_WPDB $wpdb): ?array {
    foreach ($wpdb->prepared as $p) {
        if (strpos($p['sql'], 'LIMIT %d OFFSET %d') !== false) {
            return $p;
        }
    }
    return null;
}

/** The ORDER BY clause of a prepared items query: between `ORDER BY ` and `LIMIT`, trimmed (bug 179). */
function order_by(array $prepared): string {
    $sql = $prepared['sql'];
    $from = strrpos($sql, 'ORDER BY ');
    $to = strpos($sql, 'LIMIT %d OFFSET %d');
    if ($from === false || $to === false) {
        return '';
    }
    $from += strlen('ORDER BY ');
    return trim(substr($sql, $from, $to - $from));
}

/* Row: registration — /posts exists, GET, view-reviews gate; old routes untouched */
echo "Route registration\n";
PostQuality_REST_API::register_routes();
$routes = $GLOBALS['pqm_routes'];
$ns = POSTQUALITY_REST_NAMESPACE;
check('/posts registered', isset($routes[$ns . '/posts']));
check('/posts is read-only GET', ($routes[$ns . '/posts']['methods'] ?? '') === WP_REST_Server::READABLE);
check('/posts gated by check_view_reviews', ($routes[$ns . '/posts']['permission_callback'] ?? null) === ['PostQuality_REST_API', 'check_view_reviews']);
foreach (['/post-score', '/save-review', '/reviews/(?P<post_id>\d+)', '/trigger-review', '/workflow'] as $existing) {
    check("existing route still registered: $existing", isset($routes[$ns . $existing]));
}

/* Story 14: the registry is the one command whitelist — both command enums are its keys,
   so WP's arg validation answers 400 rest_invalid_param for anything else. */
echo "Command enums = registry keys\n";
$registry_keys = array_keys(PostQuality_Features::registry());
check('registry keys are the 7 commands',
    $registry_keys === ['review', 'takeaways', 'rewrite', 'sources', 'seo', 'audit', 'score']);
foreach (['/trigger-review', '/save-review'] as $route) {
    $enum = $routes[$ns . $route]['args']['command']['enum'] ?? null;
    check("$route command enum === array_keys(registry())", $enum === $registry_keys);
    check("$route command enum leaves out unknown commands (foo, apply_takeaways, apply since PQM-85)",
        is_array($enum) && !in_array('foo', $enum, true) && !in_array('apply_takeaways', $enum, true) && !in_array('apply', $enum, true));
}
/* The n8n template keeps its own list (Parse Input's validCommands): a registry-only
   addition would pass WP and be rejected by n8n, so the two sets must match too. */
$template = json_decode(file_get_contents(dirname(__DIR__, 2) . '/postquality/templates/n8n-workflow.json'), true);
$template_commands = null;
foreach ($template['nodes'] ?? [] as $node) {
    if (($node['name'] ?? '') === 'Parse Input'
        && preg_match('/const validCommands = \[([^\]]*)\]/', $node['parameters']['jsCode'] ?? '', $m)) {
        preg_match_all("/'([a-z_]+)'/", $m[1], $names);
        $template_commands = $names[1];
    }
}
$sorted_registry = $registry_keys;
sort($sorted_registry);
if (is_array($template_commands)) { sort($template_commands); }
check("n8n template Parse Input validCommands = registry keys (as a set)", $template_commands === $sorted_registry);

/* Every arg's sanitize_callback survives WP's real call shape — (value, request, param).
   PHP internals with fixed arity (intval, trim…) throw ArgumentCountError there. */
echo "Sanitize callbacks take WP's three arguments
";
foreach ($routes as $route => $def) {
    foreach ((isset($def['methods']) ? [$def] : $def) as $endpoint) {
        foreach (($endpoint['args'] ?? []) as $param => $arg) {
            if (!isset($arg['sanitize_callback'])) { continue; }
            try {
                call_user_func($arg['sanitize_callback'], '41', new WP_REST_Request(), $param);
                $ok = true;
            } catch (Throwable $e) {
                $ok = false;
            }
            check("$route $param: sanitize_callback accepts (value, request, param)", $ok);
        }
    }
}

/* Row: no capability — 403 via the shared permission callback */
echo "No capability\n";
$GLOBALS['tw']['caps'] = [];
check('check_view_reviews refuses without postquality_view_reviews', PostQuality_REST_API::check_view_reviews() === false);
$GLOBALS['tw']['caps'] = ['postquality_view_reviews'];
check('check_view_reviews passes with postquality_view_reviews', PostQuality_REST_API::check_view_reviews() === true);
/* Ticket 12: an edit_posts-only user (WP Author/Contributor without pqm caps) cannot read reviews */
$GLOBALS['tw']['caps'] = ['edit_posts'];
check('check_view_reviews refuses an edit_posts-only user', PostQuality_REST_API::check_view_reviews() === false);

/* Ticket 12: check_can_trigger() (viewer.can_trigger) lets through any registry capability, nothing else.
   Bug 153: the route itself also needs edit_post on the post, check_can_trigger_post(); its rows are post-rights-harness.php's. */
echo "Trigger route permission\n";
check('/trigger-review gated by check_can_trigger_post (bug 153)', ($routes[$ns . '/trigger-review']['permission_callback'] ?? null) === ['PostQuality_REST_API', 'check_can_trigger_post']);
foreach ([
    'free cap [postquality_run_free_agents]' => [['postquality_run_free_agents'], true],
    'paid cap [postquality_run_paid_agents]' => [['postquality_run_paid_agents'], true],
    'capless []'                     => [[], false],
    'edit_posts only [edit_posts]'   => [['edit_posts'], false],
] as $label => [$caps, $expected]) {
    $GLOBALS['tw']['caps'] = $caps;
    check("check_can_trigger, $label → " . var_export($expected, true), PostQuality_REST_API::check_can_trigger() === $expected);
}
$GLOBALS['tw']['caps'] = ['postquality_view_reviews', 'read']; // read: the items' can_read (bug 153)

/* Row: list happy path — 200 {items,total,pages}, full item shape + commands */
echo "List happy path\n";
$wpdb = fresh_wpdb([
    [
        ['post_id' => '7', 'title' => 'Hello World', 'slug' => 'hello', 'post_type' => 'post', 'wp_post_status' => 'publish', 'latest_score' => '83', 'latest_status' => 'ship', 'latest_reviewed' => '2026-09-30 10:00:00', 'latest_command' => 'review'],
        ['post_id' => '9', 'title' => 'Untouched', 'slug' => 'untouched', 'post_type' => 'post', 'wp_post_status' => 'publish', 'latest_score' => null, 'latest_status' => null, 'latest_reviewed' => null, 'latest_command' => null],
    ],
    [
        ['post_id' => '7', 'command' => 'review'],
        ['post_id' => '7', 'command' => 'seo'],
    ],
    [ // in_flight query (story 5.4): post 7's latest seo row is still processing
        ['post_id' => '7', 'command' => 'seo'],
    ],
    [ // counts query (story 5.3)
        ['status' => 'ship', 'cnt' => '1'],
        ['status' => null, 'cnt' => '1'],
    ],
], [2]);
$res = PostQuality_REST_API::list_posts_callback(new WP_REST_Request());
check('200 response', $res instanceof WP_REST_Response && $res->get_status() === 200);
$data = $res->get_data();
check('shape is {items,total,pages,counts,viewer,yoast_active} — counts (5.3), viewer (5.2), yoast_active (5.10) additive, first three untouched',
    array_keys($data) === ['items', 'total', 'pages', 'counts', 'viewer', 'yoast_active']);
check('total 2, pages 1', $data['total'] === 2 && $data['pages'] === 1);
check('counts reach the response after the in_flight query (ship 1, none 1)',
    $data['counts']['ship'] === 1 && $data['counts']['none'] === 1 && $data['counts']['all'] === 2);
$item = $data['items'][0];
check('item keys: 5.1–5.3 keys byte-identical, in_flight appended (5.4), wp_post_status + yoast appended (5.10), can_read appended (bug 153), published_display + author appended (story 171), author_id appended (PQM-47), modified_display appended (story 176)',
    array_keys($item) === ['post_id', 'title', 'edit_link', 'latest_score', 'latest_status', 'latest_reviewed', 'latest_reviewed_display', 'commands', 'in_flight', 'wp_post_status', 'yoast', 'can_read', 'published_display', 'author', 'author_id', 'modified_display']);
check('can_read: a published, unprotected post reads for a viewer holding read (bug 153)', $item['can_read'] === true && $data['items'][1]['can_read'] === true);
check('item carries post_id/title/edit_link/latest_* /commands',
    $item['post_id'] === 7
    && $item['title'] === 'Hello World'
    && $item['edit_link'] === '/wp-admin/post.php?post=7&action=edit'
    && $item['latest_score'] === 83
    && $item['latest_status'] === 'ship'
    && $item['latest_reviewed'] === '2026-09-30 10:00:00'
    && $item['commands'] === ['review', 'seo']);
check('in_flight lists the processing command; commands unchanged', $item['in_flight'] === ['seo'] && $item['commands'] === ['review', 'seo']);
check('reviewed date formatted for display via get_date_from_gmt (stored value is GMT)', $item['latest_reviewed_display'] === '2026-09-30 10:00');
$never = $data['items'][1];
check('unreviewed post: null score, empty status/date, no commands, nothing in flight',
    $never['latest_score'] === null
    && $never['latest_status'] === ''
    && $never['latest_reviewed'] === ''
    && $never['latest_reviewed_display'] === ''
    && $never['commands'] === []
    && $never['in_flight'] === []);
$in_flight_sql = $wpdb->results_sql[2];
check('in_flight query: latest row per post+command (MAX(id) join, bug 137) with status processing, one query',
    strpos($in_flight_sql, 'MAX(id) AS max_id') !== false
    && strpos($in_flight_sql, 'r1.id = r2.max_id') !== false
    && strpos($in_flight_sql, 'GROUP BY post_id, command') !== false
    && strpos($in_flight_sql, "r1.status = 'processing'") !== false
    && strpos($in_flight_sql, 'r1.created_at > %s') !== false // bug 142: a placeholder past 15 minutes is not in flight
    && count($wpdb->results_sql) === 4);
$limit = limit_args($wpdb);
check('defaults reach the DB: per_page 20, offset 0', $limit !== null && $limit['args'] === [20, 0]);
check('default order: latest_reviewed DESC', strpos($limit['sql'], 'ORDER BY latest_reviewed DESC') !== false);
check('latest-review subquery excludes the processing placeholder (5.4: a running review never moves the post)',
    strpos($limit['sql'], "WHERE command = 'review' AND status <> 'processing'") !== false
    && strpos($wpdb->last_var_sql, "WHERE command = 'review' AND status <> 'processing'") !== false);
/* Bug 137: the stub runs no SQL, so the same-second rows are asserted on the latest-review
   subquery's shape, in the three queries that join it: the items, their count, and the
   status counts behind the tiles and chips. */
$latest_sqls = [$limit['sql'], $wpdb->last_var_sql];
$wpdb = fresh_wpdb([[]], []);
PostQuality_DB::count_posts_by_status();
$latest_sqls[] = $wpdb->results_sql[0];
check('fast success, same second: the latest result is MAX(id) per post, joined on that id, in the items, count and counts queries, so the post counts once',
    count(array_filter($latest_sqls, fn($s) => strpos($s, 'SELECT MAX(id) AS max_id') !== false && strpos($s, ') r2 ON r1.id = r2.max_id') !== false)) === 3);
check('other command, same second: no reviewed_at in the join of those three queries, so a takeaways placeholder of the result\'s second never joins as lr',
    count(array_filter($latest_sqls, fn($s) => strpos($s, 'max_date') === false && strpos($s, 'r1.reviewed_at =') === false)) === 3);

/* Row: bad params — clamped/whitelisted, silently sanitized, still 200 */
echo "Bad params\n";
$wpdb = fresh_wpdb([[], []], [0]);
$res = PostQuality_REST_API::list_posts_callback(new WP_REST_Request([
    'per_page'  => 999,
    'page'      => 0,
    'orderby'   => 'evil',
    'order'     => 'sideways',
    'filter'    => 'bogus',
    'status'    => 'weird',
    'min_score' => -5,
    'max_score' => 500,
]));
check('still 200', $res instanceof WP_REST_Response && $res->get_status() === 200);
$limit = limit_args($wpdb);
check('per_page 999 clamped to 100', $limit !== null && $limit['args'][0] === 100);
$kept_wpdb = $wpdb;
$page_sizes = [];
foreach ([100 => 100, 101 => 100, 5000 => 100, 50 => 50, 0 => 20, 'abc' => 20, -300 => 100] as $sent => $expected) {
    $wpdb = fresh_wpdb([[], []], [0]);
    PostQuality_REST_API::list_posts_callback(new WP_REST_Request(['per_page' => $sent]));
    $limit = limit_args($wpdb);
    $page_sizes[$sent] = $limit !== null && $limit['args'][0] === $expected;
}
$wpdb = $kept_wpdb;
check('PQM-56: the page size is capped at 100 on the server: 100 stays, 101, 5000 and -300 (absint) read as 100, 0 and a word as 20, 50 stays', !in_array(false, $page_sizes, true));
check('page 0 clamped to 1 (offset 0)', $limit !== null && $limit['args'][1] === 0);
check('orderby evil falls back to latest_reviewed', strpos($limit['sql'], 'ORDER BY latest_reviewed') !== false);
check('order sideways falls back to DESC', strpos($limit['sql'], 'DESC') !== false);
check('filter bogus treated as all (no needs_review HAVING)', strpos($wpdb->last_var_sql, 'latest_score IS NULL') === false);
check('status weird ignored (no lr.status clause)', strpos($limit['sql'], 'lr.status =') === false && strpos($limit['sql'], 'lr.status IS NULL') === false);
$band = prepared_with($wpdb, 'latest_score BETWEEN');
check('scores clamped to 0–100 (min -5 → 0, max 500 → 100)', $band !== null && $band['args'] === [0, 100]);

/* Row: whitelisted values pass through untouched */
echo "Whitelisted params\n";
$wpdb = fresh_wpdb([[], []], [0]);
PostQuality_REST_API::list_posts_callback(new WP_REST_Request([
    'per_page' => 5,
    'page'     => 3,
    'orderby'  => 'score',
    'order'    => 'asc',
    'filter'   => 'needs_review',
]));
$limit = limit_args($wpdb);
check('per_page 5 / page 3 → offset 10', $limit !== null && $limit['args'] === [5, 10]);
check('orderby score ASC honored', strpos($limit['sql'], 'ORDER BY latest_score ASC') !== false);
check('needs_review filter reaches the query', strpos($wpdb->last_var_sql, 'HAVING') !== false);
check('needs_review clause parenthesised (safe to AND with a band)',
    strpos($wpdb->last_var_sql, 'HAVING (latest_score IS NULL OR latest_score < 71)') !== false);
check('no status / band clauses by default',
    strpos($limit['sql'], 'lr.status =') === false && strpos($limit['sql'], 'lr.status IS NULL') === false
    && strpos($limit['sql'], 'latest_score BETWEEN') === false
    && strpos($limit['sql'], 'latest_score >=') === false && strpos($limit['sql'], 'latest_score <=') === false);

/* Row: a failed run shows no score (bug 141) — `error` or the old empty status with a stored 0 → null, the badge's "—" */
echo "Failed run: no score\n";
fresh_wpdb([
    [
        ['post_id' => '11', 'title' => 'Failed', 'slug' => 'failed', 'post_type' => 'post', 'wp_post_status' => 'publish', 'latest_score' => '0', 'latest_status' => 'error', 'latest_reviewed' => '2026-12-10 10:00:00', 'latest_command' => 'review'],
        ['post_id' => '12', 'title' => 'Old shape', 'slug' => 'old', 'post_type' => 'post', 'wp_post_status' => 'publish', 'latest_score' => '0', 'latest_status' => '', 'latest_reviewed' => '2026-12-10 09:00:00', 'latest_command' => 'review'],
        ['post_id' => '13', 'title' => 'Scored', 'slug' => 'scored', 'post_type' => 'post', 'wp_post_status' => 'publish', 'latest_score' => '0', 'latest_status' => 'major_revision', 'latest_reviewed' => '2026-12-10 08:00:00', 'latest_command' => 'review'],
    ],
    [], [], [],
], [3]);
$items = PostQuality_REST_API::list_posts_callback(new WP_REST_Request())->get_data()['items'];
check('latest status error, stored score 0 → latest_score null (bug 141)', $items[0]['latest_score'] === null && $items[0]['latest_status'] === 'error');
check("old shape: empty status, stored score 0 → latest_score null (bug 141)", $items[1]['latest_score'] === null && $items[1]['latest_status'] === '');
check('a real result keeps its score, 0 included', $items[2]['latest_score'] === 0);

/* Row: a failed run counts (bug 141) — 1 error, 1 ship, 1 never reviewed: the chips add up to all */
echo "Counts with a failed run\n";
fresh_wpdb([
    [],
    [
        ['status' => 'error', 'cnt' => '1'],
        ['status' => 'ship',  'cnt' => '1'],
        ['status' => null,    'cnt' => '1'],
    ],
], [0]);
$c = PostQuality_REST_API::list_posts_callback(new WP_REST_Request())->get_data()['counts'];
check('counts.error 1 (bug 141)', $c['error'] === 1);
check('the chips add up to all (3)', $c['all'] === 3
    && $c['ship'] + $c['needs_revision'] + $c['major_revision'] + $c['error'] + $c['none'] === $c['all']);

/* Row: empty site — 200 with items: [] */
echo "Empty site\n";
$wpdb = fresh_wpdb([], []);
$res = PostQuality_REST_API::list_posts_callback(new WP_REST_Request());
$data = $res->get_data();
check('200 with empty items', $res->get_status() === 200 && $data['items'] === [] && $data['total'] === 0 && $data['pages'] === 0);
check('counts all zero on an empty site',
    $data['counts'] === ['all' => 0, 'ship' => 0, 'needs_revision' => 0, 'major_revision' => 0, 'error' => 0, 'none' => 0]);

/* ─── Filters, sort and counts (story 5.3) ───────────────────────────── */

/** The prepare() call whose SQL contains $needle, or null. */
function prepared_with(PQM_Stub_WPDB $wpdb, string $needle): ?array {
    foreach ($wpdb->prepared as $p) {
        if (strpos($p['sql'], $needle) !== false) {
            return $p;
        }
    }
    return null;
}

/** Run one list request against an empty result set and return the stub. */
function list_with(array $params): PQM_Stub_WPDB {
    $wpdb = fresh_wpdb([[], []], [0]);
    PostQuality_REST_API::list_posts_callback(new WP_REST_Request($params));
    return $wpdb;
}

/* Row: status filter — lr.status = %s, prepared */
echo "Status filter\n";
$wpdb = list_with(['status' => 'needs_revision']);
$p = prepared_with($wpdb, 'lr.status = %s');
check('status=needs_revision → prepared lr.status = %s', $p !== null && $p['args'] === ['needs_revision']);
$limit = limit_args($wpdb);
check('clause sits in the WHERE of the items query', $limit !== null && strpos($limit['sql'], 'lr.status = %s') !== false);
check('clause sits in the count query too (total counts the filtered set)', strpos($wpdb->last_var_sql, 'lr.status = %s') !== false);

/* Row: not analyzed — status=none → lr.status IS NULL */
echo "Not analyzed\n";
$wpdb = list_with(['status' => 'none']);
$limit = limit_args($wpdb);
check('status=none → lr.status IS NULL in items query', $limit !== null && strpos($limit['sql'], 'lr.status IS NULL') !== false);
check('status=none → lr.status IS NULL in count query', strpos($wpdb->last_var_sql, 'lr.status IS NULL') !== false);
check("status=none also matches an empty status ('' = failed-run fallback, counted as none) in items + count queries",
    $limit !== null
    && strpos($limit['sql'], "(lr.status IS NULL OR lr.status = '')") !== false
    && strpos($wpdb->last_var_sql, "(lr.status IS NULL OR lr.status = '')") !== false);
check('no lr.status = %s prepared', prepared_with($wpdb, 'lr.status = %s') === null);

/* Row: failed runs — status=error filters to them (bug 141) */
echo "Failed runs (status=error)\n";
$wpdb = list_with(['status' => 'error']);
$p = prepared_with($wpdb, 'lr.status = %s');
check('status=error passes the whitelist → prepared lr.status = %s with [error] (bug 141)', $p !== null && $p['args'] === ['error']);
$limit = limit_args($wpdb);
check('status=error clause sits in the items query', $limit !== null && strpos($limit['sql'], 'lr.status = %s') !== false);

/* Row: unknown status — ignored, treated as no filter */
echo "Unknown status\n";
$wpdb = list_with(['status' => 'weird']);
$limit = limit_args($wpdb);
check('status=weird → no lr.status clause at all', $limit !== null
    && strpos($limit['sql'], 'lr.status =') === false && strpos($limit['sql'], 'lr.status IS NULL') === false);

/* Row: score band — HAVING latest_score BETWEEN prepared ints */
echo "Score band\n";
$wpdb = list_with(['min_score' => 41, 'max_score' => 70]);
$p = prepared_with($wpdb, 'latest_score BETWEEN %d AND %d');
check('min 41 / max 70 → prepared BETWEEN %d AND %d with [41, 70]', $p !== null && $p['args'] === [41, 70]);
$limit = limit_args($wpdb);
check('band lives in HAVING of the items query', $limit !== null && strpos($limit['sql'], 'HAVING latest_score BETWEEN %d AND %d') !== false);
check('band lives in HAVING of the count query', strpos($wpdb->last_var_sql, 'HAVING latest_score BETWEEN %d AND %d') !== false);

/* Row: score band, open-ended — min only */
echo "Score band, open-ended\n";
$wpdb = list_with(['min_score' => 71]);
$p = prepared_with($wpdb, 'latest_score >= %d');
check('min 71 alone → prepared latest_score >= %d with [71]', $p !== null && $p['args'] === [71]);
check('no BETWEEN / <= clause', prepared_with($wpdb, 'BETWEEN') === null && prepared_with($wpdb, 'latest_score <=') === null);
$wpdb = list_with(['max_score' => 40]);
$p = prepared_with($wpdb, 'latest_score <= %d');
check('max 40 alone → prepared latest_score <= %d with [40]', $p !== null && $p['args'] === [40]);

/* Row: band + legacy needs_review combine with AND, parenthesised */
echo "Band + needs_review\n";
$wpdb = list_with(['filter' => 'needs_review', 'min_score' => 41, 'max_score' => 70]);
$limit = limit_args($wpdb);
check('HAVING (needs_review) AND band', $limit !== null
    && strpos($limit['sql'], 'HAVING (latest_score IS NULL OR latest_score < 71) AND latest_score BETWEEN %d AND %d') !== false);

/* Row: status sort — severity FIELD() order, NULLs last asc, desc reverses */
echo "Status sort\n";
$expr = PostQuality_DB::status_order_expression();
check('expression ranks by FIELD(error, major_revision, needs_revision, ship, processing): a failed run most severe (bug 141)',
    $expr === "IFNULL(NULLIF(FIELD(lr.status, 'error','major_revision','needs_revision','ship','processing'), 0), 99)");
$wpdb = list_with(['orderby' => 'status', 'order' => 'asc']);
$limit = limit_args($wpdb);
check('orderby=status asc → ORDER BY <severity expr> ASC', $limit !== null && strpos($limit['sql'], "ORDER BY {$expr} ASC") !== false);
$wpdb = list_with(['orderby' => 'status', 'order' => 'desc']);
$limit = limit_args($wpdb);
check('orderby=status desc → ORDER BY <severity expr> DESC', $limit !== null && strpos($limit['sql'], "ORDER BY {$expr} DESC") !== false);

/* Row: counts — fixed shape, filter-independent, ints; processing folds into all only */
echo "Counts\n";
$wpdb = fresh_wpdb([
    [],
    [
        ['status' => 'ship',           'cnt' => '28'],
        ['status' => 'needs_revision', 'cnt' => '9'],
        ['status' => 'major_revision', 'cnt' => '6'],
        ['status' => 'processing',     'cnt' => '2'],
        ['status' => 'error',          'cnt' => '3'],
        ['status' => null,             'cnt' => '15'],
    ],
], [0]);
$data = PostQuality_REST_API::list_posts_callback(new WP_REST_Request(['status' => 'ship', 'min_score' => 71]))->get_data();
check('counts keys are {all,ship,needs_revision,major_revision,error,none}',
    array_keys($data['counts']) === ['all', 'ship', 'needs_revision', 'major_revision', 'error', 'none']);
check('counts are ints: ship 28, needs_revision 9, major_revision 6, error 3, none 15',
    $data['counts']['ship'] === 28 && $data['counts']['needs_revision'] === 9
    && $data['counts']['major_revision'] === 6 && $data['counts']['error'] === 3 && $data['counts']['none'] === 15);
check('all = every listable post incl. processing (63)', $data['counts']['all'] === 63);
$counts_sql = end($wpdb->results_sql);
check('counts query is one GROUP BY lr.status over listable posts',
    strpos($counts_sql, 'GROUP BY lr.status') !== false && strpos($counts_sql, "p.post_status IN ('publish', 'pending')") !== false);
check('counts query ignores the active status / band filters',
    strpos($counts_sql, 'lr.status =') === false && strpos($counts_sql, 'HAVING') === false);
check('counts query shares the placeholder exclusion (chips never count a running review)',
    strpos($counts_sql, "WHERE command = 'review' AND status <> 'processing'") !== false);

/* ─── One post: post_id (story 109) ──────────────────────────────────── */

/* Row: the arg — optional integer, no sanitize_callback (absint() runs in the callback; lessons 2026-10-05) */
echo "One post (post_id)\n";
check('post_id: optional integer, declared by type only',
    ($routes[$ns . '/posts']['args']['post_id'] ?? null) === ['required' => false, 'type' => 'integer']);

/* Row: absent or 0 — the list as before, no p.ID clause */
foreach (['absent' => [], '0' => ['post_id' => 0]] as $label => $params) {
    $wpdb = list_with($params);
    $limit = limit_args($wpdb);
    check("post_id $label → no p.ID = %d in the items or count query, nothing prepared for it",
        prepared_with($wpdb, 'p.ID = %d') === null
        && $limit !== null && strpos($limit['sql'], 'p.ID = %d') === false
        && strpos($wpdb->last_var_sql, 'p.ID = %d') === false);
}

/* Row: N — prepared p.ID = %d in the WHERE of both queries, ANDed with the other filters */
$wpdb = list_with(['post_id' => '12', 'status' => 'ship']);
$p = prepared_with($wpdb, 'p.ID = %d');
check("post_id '12' → prepared p.ID = %d with [12] (absint)", $p !== null && $p['args'] === [12]);
$limit = limit_args($wpdb);
check('p.ID = %d sits in the WHERE of the items query, ANDed with the status filter',
    $limit !== null && strpos($limit['sql'], 'lr.status = %s AND p.ID = %d') !== false);
check('p.ID = %d sits in the count query too (total counts the one post)',
    strpos($wpdb->last_var_sql, 'lr.status = %s AND p.ID = %d') !== false);

/* Row: the response — key order, counts and viewer as without post_id; an unlisted post (a draft) → items [] */
$wpdb = fresh_wpdb([[], [['status' => 'ship', 'cnt' => '3']]], [0]);
$data = PostQuality_REST_API::list_posts_callback(new WP_REST_Request(['post_id' => 99]))->get_data();
check('unlisted post 99 → 200, items [], total 0',
    $data['items'] === [] && $data['total'] === 0 && $data['pages'] === 0);
check('key order unchanged: {items,total,pages,counts,viewer,yoast_active}',
    array_keys($data) === ['items', 'total', 'pages', 'counts', 'viewer', 'yoast_active']);
check('counts stay filter-independent (no p.ID clause, ship 3)',
    strpos(end($wpdb->results_sql), 'p.ID = %d') === false && $data['counts']['ship'] === 3);
check('viewer block present while items are empty (the meta box reads it), equal to the unfiltered one',
    $data['viewer'] === viewer_block());

/* ─── Viewer block (story 5.2) — read-only mirror of PostQuality_Features ────── */

/** Fetch just the viewer block for the current test-world user. */
function viewer_block(): array {
    fresh_wpdb([[]], [0]);
    return PostQuality_REST_API::list_posts_callback(new WP_REST_Request())->get_data()['viewer'];
}

/* Row: free-tier author — quota applies, paid commands hidden by role */
echo "Viewer: free-tier author\n";
$GLOBALS['tw']['caps'] = ['postquality_view_reviews', 'postquality_run_free_agents'];
$GLOBALS['tw']['user_meta'] = [42 => ['postquality_monthly_usage' => ['month' => '2026-10', 'count' => 6]]];
$v = viewer_block();
check('viewer keys are {can_trigger,quota,gated_commands,hidden_commands,held_commands (bug 177)} + connected, can_manage_settings appended (ticket 32)',
    array_keys($v) === ['can_trigger', 'quota', 'gated_commands', 'hidden_commands', 'held_commands', 'connected', 'can_manage_settings', 'can_see_others']);
check('can_trigger true', $v['can_trigger'] === true);
check('quota: limit 20, used 6, remaining 14',
    is_array($v['quota'])
    && $v['quota']['limit'] === 20
    && $v['quota']['used'] === 6
    && $v['quota']['remaining'] === 14);
check('quota carries a non-empty resets date', is_string($v['quota']['resets'] ?? null) && $v['quota']['resets'] !== '');
check('quota equals PostQuality_Features::quota_state()', $v['quota'] === PostQuality_Features::quota_state());
check('gated_commands empty', $v['gated_commands'] === []);
check('hidden_commands = paid commands', $v['hidden_commands'] === ['rewrite', 'sources', 'seo', 'audit']);
check('partition equals PostQuality_Features outputs',
    $v['gated_commands'] === PostQuality_Features::gated_commands()
    && $v['hidden_commands'] === PostQuality_Features::hidden_commands());

/* Row: admin on free plan — exempt from quota, paid commands gated by plan */
echo "Viewer: admin on free plan\n";
$GLOBALS['tw']['caps'] = ['postquality_view_reviews', 'postquality_run_free_agents', 'postquality_run_paid_agents', 'postquality_manage_agents', 'postquality_manage_settings'];
$GLOBALS['tw']['user_meta'] = [];
$v = viewer_block();
check('can_trigger true', $v['can_trigger'] === true);
check('quota null (exempt via postquality_run_paid_agents)', $v['quota'] === null);
check('gated_commands = paid commands', $v['gated_commands'] === ['rewrite', 'sources', 'seo', 'audit']);
check('hidden_commands empty', $v['hidden_commands'] === []);
check('partition equals PostQuality_Features outputs',
    $v['gated_commands'] === PostQuality_Features::gated_commands()
    && $v['hidden_commands'] === PostQuality_Features::hidden_commands());

/* Row: cannot trigger — view-only user: quota null even though a limit exists */
echo "Viewer: cannot trigger\n";
$GLOBALS['tw']['caps'] = ['postquality_view_reviews'];
$GLOBALS['tw']['user_meta'] = [];
$v = viewer_block();
check('can_trigger false', $v['can_trigger'] === false);
check('quota null despite an applicable limit', $v['quota'] === null && PostQuality_Features::quota_state() !== null);
check('gated_commands empty', $v['gated_commands'] === []);
check('all 7 registry commands hidden', $v['hidden_commands'] === ['review', 'takeaways', 'rewrite', 'sources', 'seo', 'audit', 'score']);
check('hidden equals PostQuality_Features::hidden_commands()', $v['hidden_commands'] === PostQuality_Features::hidden_commands());

/* Bug 177: held_commands — the paid commands a licensed site's Free workflow cannot run; disjoint from gated and hidden */
echo "Viewer: held for the workflow (bug 177)\n";
$free_report = ['version' => 12, 'via' => 'test', 'at' => 1, 'variant' => 'free'];
$viewer_paid = ['postquality_view_reviews', 'postquality_run_free_agents', 'postquality_run_paid_agents', 'postquality_manage_agents', 'postquality_manage_settings'];
foreach ([
    'Pro, report Free, admin'  => [true,  $free_report, $viewer_paid, ['rewrite', 'sources', 'seo', 'audit'], []],
    'Pro, report Free, author' => [true,  $free_report, ['postquality_view_reviews', 'postquality_run_free_agents'], [], ['rewrite', 'sources', 'seo', 'audit']],
    'Pro, report Pro, admin'   => [true,  ['version' => 12, 'via' => 'test', 'at' => 1], $viewer_paid, [], []],
    'Pro, no report, admin'    => [true,  null, $viewer_paid, [], []],
    'Free plan, report Free'   => [false, $free_report, $viewer_paid, [], []],
] as $label => [$pro, $report, $caps, $exp_held, $exp_hidden]) {
    postquality_fs()->pro = $pro;
    $GLOBALS['tw']['caps'] = $caps;
    $GLOBALS['tw']['user_meta'] = [];
    $GLOBALS['tw']['options'] = site_options($report === null ? [] : ['postquality_workflow_version_seen' => $report]);
    $v = viewer_block();
    check("$label → held_commands [" . implode(',', $exp_held) . '], disjoint from gated and hidden',
        $v['held_commands'] === $exp_held && $v['held_commands'] === PostQuality_Features::held_commands()
        && array_intersect($v['held_commands'], $v['gated_commands'], $v['hidden_commands']) === [] && array_intersect($v['held_commands'], $v['gated_commands']) === []
        && array_intersect($v['held_commands'], $v['hidden_commands']) === [] && $v['hidden_commands'] === $exp_hidden);
}
postquality_fs()->pro = false;
$GLOBALS['tw']['options'] = site_options();

/* Ticket 32: connected / can_manage_settings — the GET /dashboard flags, on the list's viewer */
echo "Viewer: connected and can_manage_settings\n";
$viewer_admin  = ['postquality_view_reviews', 'postquality_run_free_agents', 'postquality_run_paid_agents', 'postquality_manage_agents', 'postquality_manage_settings'];
$viewer_author = ['postquality_view_reviews', 'postquality_run_free_agents'];
foreach ([
    'URL set, admin'    => ['https://n8n.example/webhook', $viewer_admin,  true,  true],
    'URL empty, admin'  => ['',                            $viewer_admin,  false, true],
    'URL empty, author' => ['',                            $viewer_author, false, false],
    'URL set, author'   => ['https://n8n.example/webhook', $viewer_author, true,  false],
] as $label => [$url, $caps, $connected, $can_manage]) {
    $GLOBALS['tw']['caps'] = $caps;
    $GLOBALS['tw']['user_meta'] = [];
    $GLOBALS['tw']['options'] = site_options(['postquality_settings' => ['n8n_webhook_url' => $url]]);
    $v = viewer_block();
    check("$label → connected " . var_export($connected, true) . ', can_manage_settings ' . var_export($can_manage, true),
        $v['connected'] === $connected && $v['can_manage_settings'] === $can_manage);
    check("$label → existing viewer keys keep their order", array_slice(array_keys($v), 0, 4) === ['can_trigger', 'quota', 'gated_commands', 'hidden_commands']);
}
$GLOBALS['tw']['options'] = site_options();

/* ─── Fix-next queue: orderby=priority (story 5.6) ───────────────────── */

/* Row: queue order — rank, score ASC, reviewed ASC, post date ASC, ID ASC; `order` ignored */
echo "Queue order (orderby=priority)\n";
$priority = PostQuality_DB::priority_order_sql();
check('priority SQL: rank (error first (bug 141), major, needs, none — NULL/empty status read as none), then score, staleness, post date, ID',
    $priority === "IFNULL(NULLIF(FIELD(IFNULL(NULLIF(lr.status, ''), 'none'), 'error','major_revision','needs_revision','none'), 0), 99) ASC, latest_score ASC, latest_reviewed ASC, p.post_date ASC, p.ID ASC");
check('a failed run ranks first in Fix next (bug 141)', PostQuality_DB::PRIORITY[0] === 'error');
$wpdb = list_with(['orderby' => 'priority', 'order' => 'desc', 'per_page' => 5]);
$limit = limit_args($wpdb);
check('orderby=priority passes the whitelist → ORDER BY <priority list>', $limit !== null && strpos($limit['sql'], "ORDER BY {$priority}") !== false);
check('order=desc ignored (no fallback to latest_reviewed, no DESC)', $limit !== null
    && strpos($limit['sql'], 'ORDER BY latest_reviewed') === false && strpos($limit['sql'], 'DESC') === false);
check('per_page 5 reaches the DB (queue of 5)', $limit !== null && $limit['args'] === [5, 0]);
check('ship is not a priority rank (ranks after; the client drops ship rows)', !in_array('ship', PostQuality_DB::PRIORITY, true));

/* ─── GET /dashboard (story 5.6) ─────────────────────────────────────── */

/* Row: registration + permission — read-only, view-reviews gate */
echo "Dashboard route\n";
PostQuality_REST_API::register_routes();
$routes = $GLOBALS['pqm_routes'];
check('/dashboard registered', isset($routes[$ns . '/dashboard']));
check('/dashboard is read-only GET', ($routes[$ns . '/dashboard']['methods'] ?? '') === WP_REST_Server::READABLE);
check('/dashboard gated by check_view_reviews (no postquality_view_reviews → 401/403)',
    ($routes[$ns . '/dashboard']['permission_callback'] ?? null) === ['PostQuality_REST_API', 'check_view_reviews']);

/**
 * One /dashboard request: $rows feed the trend query; $settings become
 * postquality_settings; $dismissed sets the viewer's own nudge dismissal
 * (bug 144: user meta), every other user's left as it is; $pro is the
 * license; $options are stored beside the settings.
 */
function dashboard_with(array $caps, array $settings, array $rows, bool $dismissed = false, bool $pro = true, array $options = []): array {
    $GLOBALS['tw']['caps'] = $caps;
    postquality_fs()->pro = $pro; // the SDK stand-in's license (story 44)
    $GLOBALS['tw']['options'] = site_options(['postquality_settings' => $settings] + $options);
    if ($dismissed) {
        $GLOBALS['tw']['user_meta'][$GLOBALS['tw']['user_id']][PostQuality_REST_API::CRON_NUDGE_META] = 1;
    } else {
        unset($GLOBALS['tw']['user_meta'][$GLOBALS['tw']['user_id']][PostQuality_REST_API::CRON_NUDGE_META]);
    }
    fresh_wpdb([$rows], []);
    $res = PostQuality_REST_API::dashboard_callback();
    return ['status' => $res->get_status(), 'data' => $res->get_data()];
}

/** GMT 'Y-m-d H:i:s', $weeks weeks + $days days before now. */
function ago(int $weeks, int $days = 0): string {
    return gmdate('Y-m-d H:i:s', time() - $weeks * WEEK_IN_SECONDS - $days * 86400);
}

$admin = ['postquality_view_reviews', 'postquality_run_free_agents', 'postquality_run_paid_agents', 'postquality_manage_agents', 'postquality_manage_settings'];
$connected_pro = ['n8n_webhook_url' => 'https://n8n.example/webhook', 'cron_enabled' => false];
$one_scored = [['post_id' => '1', 'overall_score' => '70', 'status' => 'ship', 'reviewed_at' => ago(0, 1)]];

/* Row: trend on known rows — each point = average of latest results as of that week's end */
echo "Trend walk on known rows\n";
// Week ends E0 = now − 7 weeks … E7 = now. Rows ascending, as the SQL orders them.
$rows = [
    ['post_id' => '1', 'overall_score' => '40', 'status' => 'major_revision', 'reviewed_at' => ago(7, 1)], // before E0
    ['post_id' => '2', 'overall_score' => '80', 'status' => 'ship',           'reviewed_at' => ago(5, 1)], // before E2
    ['post_id' => '1', 'overall_score' => '60', 'status' => 'needs_revision', 'reviewed_at' => ago(3, 1)], // before E4: supersedes 40
    ['post_id' => '2', 'overall_score' => '0',  'status' => '',               'reviewed_at' => ago(1, 1)], // before E6: failed latest, post 2 drops out
    ['post_id' => '3', 'overall_score' => '0',  'status' => 'error',          'reviewed_at' => ago(0, 1)], // before E7: failed, never counts
];
$r = dashboard_with($admin, $connected_pro, $rows);
$d = $r['data'];
check('200 response', $r['status'] === 200);
check('shape: average_score, trend, connected, can_manage_settings, setup_attention (bug 144), cron_nudge (+ dismiss url when the nudge shows), feedback (story 79)',
    array_keys($d) === ['average_score', 'trend', 'connected', 'can_manage_settings', 'multi_author', 'setup_attention', 'cron_nudge', 'cron_nudge_dismiss_url', 'feedback']);
check('8 points, each {label, average}', count($d['trend']) === 8 && array_keys($d['trend'][0]) === ['label', 'average']);
check('as-of walk: 40, 40, 60, 60, 70, 70, 60, 60 (supersede, failed-latest exclusion)',
    array_column($d['trend'], 'average') === [40, 40, 60, 60, 70, 70, 60, 60]);
check('last point equals average_score', $d['average_score'] === 60 && end($d['trend'])['average'] === $d['average_score']);
check('point label = week-end date in the site date format (no time)', end($d['trend'])['label'] === gmdate('Y-m-d'));
check('first label is seven weeks back', $d['trend'][0]['label'] === gmdate('Y-m-d', time() - 7 * WEEK_IN_SECONDS));
$trend_sql = $wpdb->results_sql[0] ?? '';
check('trend: one query of non-processing review rows for listable posts, ascending',
    count($wpdb->results_sql) === 1
    && strpos($trend_sql, "r.command = 'review' AND r.status <> 'processing'") !== false
    && strpos($trend_sql, "p.post_status IN ('publish', 'pending') AND p.post_type = 'post'") !== false
    && strpos($trend_sql, 'ORDER BY r.reviewed_at ASC') !== false);
$r = dashboard_with($admin, $connected_pro, [
    ['post_id' => '1', 'overall_score' => '40', 'status' => 'needs_revision', 'reviewed_at' => ago(0, 2)],
    ['post_id' => '2', 'overall_score' => '81', 'status' => 'ship',           'reviewed_at' => ago(0, 1)],
]);
check('average rounds to an int (60.5 → 61); earlier points without history are null',
    $r['data']['average_score'] === 61 && array_column($r['data']['trend'], 'average') === [null, null, null, null, null, null, null, 61]);

/* Row: no history — average null, all points null */
echo "No history\n";
$r = dashboard_with($admin, $connected_pro, []);
check('average_score null', $r['data']['average_score'] === null);
check('8 points, all null', count($r['data']['trend']) === 8 && array_unique(array_column($r['data']['trend'], 'average')) === [null]);

/* Row: not connected — connected false; can_manage_settings mirrors the cap */
echo "Not connected\n";
$r = dashboard_with($admin, ['n8n_webhook_url' => ''] + $connected_pro, $one_scored);
check('empty webhook URL → connected false', $r['data']['connected'] === false);
check('admin → can_manage_settings true', $r['data']['can_manage_settings'] === true);
$r = dashboard_with(['postquality_view_reviews', 'postquality_run_free_agents'], ['n8n_webhook_url' => ''], $one_scored);
check('author → can_manage_settings false', $r['data']['can_manage_settings'] === false);
$r = dashboard_with($admin, $connected_pro, $one_scored);
check('webhook URL set → connected true', $r['data']['connected'] === true);

/* Row (bug 144): setup_attention — the yellow welcome notice prints above the app for this viewer */
echo "setup_attention (bug 144)\n";
$failed_check = ['postquality_workflow_version_seen' => ['failed' => ['message' => 'n8n responded with 404.', 'at' => time()]]];
$free_variant = ['postquality_workflow_version_seen' => ['version' => POSTQUALITY_WORKFLOW_VERSION, 'via' => 'test', 'at' => time(), 'variant' => 'free']];
check('a failed check, no Review: true for an admin (the app\'s first-run notice stays away)', dashboard_with($admin, $connected_pro, [], false, true, $failed_check)['data']['setup_attention'] === true);
check('... false for an author (the notice is not printed for them)', dashboard_with(['postquality_view_reviews', 'postquality_run_free_agents'], $connected_pro, [], false, true, $failed_check)['data']['setup_attention'] === false);
check('the Free variant on Pro, no Review: false (it does not block the first review)', dashboard_with($admin, $connected_pro, [], false, true, $free_variant)['data']['setup_attention'] === false);
check('set up, no Review: false', dashboard_with($admin, $connected_pro, [])['data']['setup_attention'] === false);
check('not connected: false (the Connect card speaks)', dashboard_with($admin, ['n8n_webhook_url' => ''] + $connected_pro, [])['data']['setup_attention'] === false);

/* Row: cron nudge — pro, admin, cron off, ≥1 analyzed, not dismissed */
echo "Cron nudge\n";
$r = dashboard_with($admin, $connected_pro, $one_scored);
$url = $r['data']['cron_nudge_dismiss_url'] ?? '';
check('all conditions met → cron_nudge true', $r['data']['cron_nudge'] === true);
check('dismiss URL targets the Dashboard and carries a nonce for postquality_dismiss_cron_nudge',
    strpos($url, '/wp-admin/admin.php?page=postquality-dashboard') === 0
    && strpos($url, 'postquality_dismiss_cron_nudge=1') !== false
    && strpos($url, '_wpnonce=nonce-postquality_dismiss_cron_nudge') !== false);
check('dismiss URL is raw (no &amp;) — it travels as JSON into an href', strpos($url, '&amp;') === false);
/* Ticket 16: the nudge follows postquality_manage_agents, the cap of the section it links to */
$r = dashboard_with(['postquality_view_reviews', 'postquality_run_free_agents', 'postquality_run_paid_agents', 'postquality_manage_agents'], $connected_pro, $one_scored);
check('editor (postquality_manage_agents, no postquality_manage_settings) on pro → cron_nudge true + dismiss url',
    $r['data']['cron_nudge'] === true && isset($r['data']['cron_nudge_dismiss_url']));
check('…while can_manage_settings stays the settings cap (false)', $r['data']['can_manage_settings'] === false);
$src = file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/class-pqm-admin.php');
check('dismiss handler persists only for postquality_manage_agents (static)',
    (bool) preg_match("/'postquality_dismiss_cron_nudge'\\)\\s*&& current_user_can\\('postquality_manage_agents'\\)/", $src));
$cases = [
    'free plan'            => dashboard_with($admin, $connected_pro, $one_scored, false, false),
    'settings-only role (cannot see the cron section)' => dashboard_with(['postquality_view_reviews', 'postquality_manage_settings'], $connected_pro, $one_scored),
    'author (no postquality_manage_agents)' => dashboard_with(['postquality_view_reviews', 'postquality_run_free_agents'], $connected_pro, $one_scored),
    'cron already on'      => dashboard_with($admin, ['cron_enabled' => true] + $connected_pro, $one_scored),
    'nothing analyzed'     => dashboard_with($admin, $connected_pro, []),
    'only a failed latest' => dashboard_with($admin, $connected_pro, [['post_id' => '1', 'overall_score' => '0', 'status' => 'error', 'reviewed_at' => ago(0, 1)]]),
    'dismissed by this user' => dashboard_with($admin, $connected_pro, $one_scored, true),
];
foreach ($cases as $label => $r) {
    check("$label → cron_nudge false, no dismiss url",
        $r['data']['cron_nudge'] === false && !array_key_exists('cron_nudge_dismiss_url', $r['data']));
}
/* Bug 144: the dismissal is per person — one user's Dismiss hides it for that user only */
$editor_caps = ['postquality_view_reviews', 'postquality_run_free_agents', 'postquality_run_paid_agents', 'postquality_manage_agents'];
$GLOBALS['tw']['user_meta'] = [];
$GLOBALS['tw']['user_id']   = 42; // the Administrator dismisses
$hidden = dashboard_with($admin, $connected_pro, $one_scored, true)['data']['cron_nudge'];
$GLOBALS['tw']['user_id']   = 43; // an Editor, who did not
$shown  = dashboard_with($editor_caps, $connected_pro, $one_scored)['data'];
check('bug 144: the Administrator dismissed → hidden for them; the Editor still gets it, with a dismiss url of their own',
    $hidden === false && $shown['cron_nudge'] === true && isset($shown['cron_nudge_dismiss_url'])
    && ($GLOBALS['tw']['user_meta'][42][PostQuality_REST_API::CRON_NUDGE_META] ?? null) === 1);
$GLOBALS['tw']['user_id'] = 42;
$r = dashboard_with($admin, $connected_pro, $one_scored, false, true, ['postquality_cron_nudge_dismissed' => 1]);
check('bug 144: an old site-wide dismissal (the option) is ignored: the nudge shows once more', $r['data']['cron_nudge'] === true);

/* Bug 144: the Dismiss link's handler stores the viewer's own flag — nonce and postquality_manage_agents checked, nothing site-wide */
echo "Cron nudge Dismiss handler (bug 144)\n";
if (!function_exists('wp_verify_nonce')) { function wp_verify_nonce($nonce, $action = -1) { return $nonce === 'nonce-' . $action ? 1 : false; } }
if (!function_exists('wp_unslash')) { function wp_unslash($v) { return $v; } }
$dismiss_as = static function (int $user, array $caps, string $nonce): void {
    $GLOBALS['tw']['user_id'] = $user;
    $GLOBALS['tw']['caps'] = $caps;
    $GLOBALS['tw']['options'] = site_options();
    $_GET = ['postquality_dismiss_cron_nudge' => '1', '_wpnonce' => $nonce];
    ob_start();
    PostQuality_Admin::render_dashboard_app();
    ob_end_clean();
    $_GET = [];
};
$GLOBALS['tw']['user_meta'] = [];
$dismiss_as(42, $admin, 'nonce-postquality_dismiss_cron_nudge');
check('an Administrator with a good nonce: their own user meta set, no option written, no one else\'s flag',
    $GLOBALS['tw']['user_meta'] === [42 => [PostQuality_REST_API::CRON_NUDGE_META => 1]] && !isset($GLOBALS['tw']['options']['postquality_cron_nudge_dismissed']));
$GLOBALS['tw']['user_meta'] = [];
$dismiss_as(43, $editor_caps, 'nonce-postquality_dismiss_cron_nudge');
check('an Editor (postquality_manage_agents) with a good nonce: their own flag', $GLOBALS['tw']['user_meta'] === [43 => [PostQuality_REST_API::CRON_NUDGE_META => 1]]);
$GLOBALS['tw']['user_meta'] = [];
$dismiss_as(42, $admin, 'nonce-something-else');
check('a bad nonce: nothing stored', $GLOBALS['tw']['user_meta'] === []);
$dismiss_as(44, ['postquality_view_reviews', 'postquality_run_free_agents'], 'nonce-postquality_dismiss_cron_nudge');
check('an Author (no postquality_manage_agents) with a good nonce: nothing stored', $GLOBALS['tw']['user_meta'] === []);
$GLOBALS['tw']['user_id'] = 42;
$GLOBALS['tw']['options'] = site_options();
postquality_fs()->pro = false;

/* ─── Feedback card (story 79) ───────────────────────────────────────── */

/* Row: GET /dashboard carries `feedback` — the viewer's flag and the five environment lines */
echo "Feedback card: the feedback key\n";
$r  = dashboard_with($admin, $connected_pro, $one_scored);
$fb = $r['data']['feedback'] ?? null;
check('feedback is the last key: {dismissed, environment}',
    array_key_last($r['data']) === 'feedback' && is_array($fb) && array_keys($fb) === ['dismissed', 'environment']);
check('not dismissed by default', $fb['dismissed'] === false);
check('environment: plugin + build (Pro here), WordPress, PHP, workflow not seen yet, theme — five lines, nothing else',
    $fb['environment'] === [
        'PostQuality Content Review Manager ' . POSTQUALITY_VERSION . ' (Pro)',
        'WordPress 6.8',
        'PHP ' . PHP_VERSION,
        'Workflow version: not seen yet',
        'Theme: Twenty Twenty-Five',
    ]);
$GLOBALS['tw']['options']['postquality_workflow_version_seen'] = ['version' => 7, 'via' => 'test', 'at' => 1760000000];
fresh_wpdb([$one_scored], []);
$env = PostQuality_REST_API::dashboard_callback()->get_data()['feedback']['environment'];
check('a workflow seen → "Workflow version 7"', $env[3] === 'Workflow version 7');
check('no URL, host, email, token or setting in any line', !preg_grep('~https?:|example\.com|@|webhook|token|key~i', $env));
// A failure alone, as postquality_record_workflow_failure() stores it on an empty report: no version, no time.
$GLOBALS['tw']['options']['postquality_workflow_version_seen'] = ['failed' => ['message' => 'n8n responded with 404.', 'at' => 1760000000]];
fresh_wpdb([$one_scored], []);
check('a failed test, no version → "not seen yet"',
    PostQuality_REST_API::dashboard_callback()->get_data()['feedback']['environment'][3] === 'Workflow version: not seen yet');
// Version 0 with a time: a v1–v4 workflow answered without its number (the n8n Workflow page's "older version").
$GLOBALS['tw']['options']['postquality_workflow_version_seen'] = ['version' => 0, 'via' => 'test', 'at' => 1760000000];
fresh_wpdb([$one_scored], []);
check('an older workflow that answered without its number → said so, never "not seen yet"',
    PostQuality_REST_API::dashboard_callback()->get_data()['feedback']['environment'][3] === 'Workflow version: an older one that does not report its number');
$GLOBALS['tw']['options'] = site_options(['postquality_settings' => $connected_pro]);

/* Row: Other user — the flag is per user */
echo "Feedback card: per-user dismissal\n";
$GLOBALS['tw']['user_meta'] = [42 => ['postquality_feedback_dismissed' => 1]];
fresh_wpdb([$one_scored], []);
check('user 42 dismissed → dismissed true', PostQuality_REST_API::dashboard_callback()->get_data()['feedback']['dismissed'] === true);
$GLOBALS['tw']['user_id'] = 43;
fresh_wpdb([$one_scored], []);
check('user 43 still sees the card → dismissed false', PostQuality_REST_API::dashboard_callback()->get_data()['feedback']['dismissed'] === false);
$GLOBALS['tw']['user_id'] = 42;

/* Row: POST /dashboard/feedback — registration, the one boolean arg, true stores, false deletes, the gate */
echo "Feedback card: POST /dashboard/feedback\n";
$route = $routes[$ns . '/dashboard/feedback'] ?? [];
check('registered as POST, gated by check_view_reviews (the Dashboard\'s own gate)',
    ($route['methods'] ?? '') === WP_REST_Server::CREATABLE
    && ($route['permission_callback'] ?? null) === ['PostQuality_REST_API', 'check_view_reviews']);
check('dismissed: a required boolean coerced by the schema type, no sanitize_callback (never intval, lessons 2026-10-05)',
    ($route['args']['dismissed'] ?? null) === ['required' => true, 'type' => 'boolean']);
$GLOBALS['tw']['user_meta'] = [];
$res = PostQuality_REST_API::dashboard_feedback_callback(new WP_REST_Request(['dismissed' => true]));
check('true → 200 {dismissed: true}, the meta set for user 42 only',
    $res instanceof WP_REST_Response && $res->get_status() === 200 && $res->get_data() === ['dismissed' => true]
    && $GLOBALS['tw']['user_meta'] === [42 => ['postquality_feedback_dismissed' => 1]]);
$res = PostQuality_REST_API::dashboard_feedback_callback(new WP_REST_Request(['dismissed' => false]));
check('false → 200 {dismissed: false}, the meta deleted',
    $res->get_status() === 200 && $res->get_data() === ['dismissed' => false]
    && !isset($GLOBALS['tw']['user_meta'][42]['postquality_feedback_dismissed']));
$GLOBALS['tw']['caps'] = ['edit_posts'];
check('without postquality_view_reviews the gate refuses (WP answers 403)', PostQuality_REST_API::check_view_reviews() === false);
$GLOBALS['tw']['caps'] = [];
$GLOBALS['tw']['user_meta'] = [];
$GLOBALS['tw']['options'] = site_options();

/* Row: Uninstall — the meta goes for every user */
$activator = file_get_contents(dirname(__DIR__, 2) . '/postquality/includes/class-pqm-activator.php');
check('uninstall deletes postquality_feedback_dismissed for all users (static)',
    str_contains($activator, "'postquality_feedback_dismissed'") && str_contains($activator, 'delete_metadata( \'user\', 0, $new, \'\', true );')); // story 91: every mapped meta key, new and old


/* ─── The first-review picker (story 171) ─────────────────────────────── */

/** A listed row with an author and a GMT publication date; the title is stored as WordPress stores it (entities). */
function pick_row(string $id, string $title, string $author = '5', string $date = '2026-12-01 08:30:00'): array {
    return ['post_id' => $id, 'title' => $title, 'slug' => "p$id", 'post_author' => $author, 'post_date_gmt' => $date, 'post_type' => 'post', 'wp_post_status' => 'publish',
            'latest_score' => null, 'latest_status' => null, 'latest_reviewed' => null, 'latest_command' => null];
}
/** One list request answering the given batches of rows, one per items query (each followed by nothing else: no commands for an empty list). */
function pick_request(array $params, array $batches, array $users = [5 => 'Ada'], array $uneditable = []): array {
    $queue = [];
    foreach ($batches as $rows) { $queue[] = $rows; }
    $GLOBALS['tw']['users'] = $users;
    $GLOBALS['tw']['uneditable'] = $uneditable;
    $GLOBALS['tw']['primed'] = [];
    $GLOBALS['tw']['cached_users'] = [];
    $wpdb = fresh_wpdb($queue, array_map('count', $batches));
    $data = PostQuality_REST_API::list_posts_callback(new WP_REST_Request($params))->get_data();
    return [$data, $wpdb];
}
$GLOBALS['tw']['caps'] = ['postquality_view_reviews', 'read', 'edit_others_posts', 'edit_published_posts']; // edit_post's map in current_user_can() above

echo "Picker args: declared by type only\n";
foreach (['search' => 'string', 'post_status' => 'string', 'in_flight' => 'string', 'editable' => 'boolean'] as $arg => $type) {
    check("$arg: optional $type, no sanitize_callback (lessons 2026-10-05)",
        ($routes[$ns . '/posts']['args'][$arg] ?? null) === ['required' => false, 'type' => $type]);
}

echo "Picker A: a request naming no new arg\n";
$wpdb = list_with([]);
$limit = limit_args($wpdb);
check('A: no search / status / in-flight fragment in the items or count SQL; order, paging as before',
    $limit !== null && $limit['args'] === [20, 0] && strpos($limit['sql'], 'ORDER BY latest_reviewed DESC') !== false
    && strpos($limit['sql'], 'post_title LIKE') === false && strpos($limit['sql'], "p.post_status = 'publish'") === false
    && strpos($limit['sql'], "r1.command = %s") === false && strpos($wpdb->last_var_sql, 'LIKE') === false);
check('A: the items query selects the author and the GMT date', strpos($limit['sql'], 'p.post_author') !== false && strpos($limit['sql'], 'p.post_date_gmt') !== false);
[$data] = pick_request([], [[pick_row('7', 'A &amp; B &#039;quoted&#039;')]]);
check('A: the title is decoded (&amp; → &, &#039; → \')', $data['items'][0]['title'] === "A & B 'quoted'");
check('A: published_display in the site date format, no time; author the display name',
    $data['items'][0]['published_display'] === '2026-12-01' && $data['items'][0]['author'] === 'Ada');
check('A: total, pages and key order unchanged', $data['total'] === 1 && $data['pages'] === 1 && array_keys($data) === ['items', 'total', 'pages', 'counts', 'viewer', 'yoast_active']);
check('A: counts stay the filter-independent facets (all zero on this stub) and viewer is the unfiltered block',
    $data['counts'] === ['all' => 0, 'ship' => 0, 'needs_revision' => 0, 'major_revision' => 0, 'error' => 0, 'none' => 0]
    && $data['viewer'] === viewer_block());

echo "Picker B: the picker's list\n";
[$data, $wpdb] = pick_request(['post_status' => 'publish', 'orderby' => 'date', 'order' => 'desc', 'editable' => '1', 'per_page' => 20],
    [[pick_row('7', 'One'), pick_row('8', 'Two')]], [5 => 'Ada'], [8]);
$limit = limit_args($wpdb);
check('B: published only, p.post_date DESC, p.ID DESC',
    strpos($limit['sql'], "p.post_status = 'publish'") !== false && strpos($limit['sql'], 'ORDER BY p.post_date DESC, p.ID DESC') !== false);
check('B: batches of 100 from page 1 (offset 0), the rights filter keeps post 7 only', $limit['args'] === [100, 0] && array_column($data['items'], 'post_id') === [7]);
check('B: total = items returned, pages 1', $data['total'] === 1 && $data['pages'] === 1);
check('B: a batched request runs no COUNT(*) query', $wpdb->last_var_sql === '');
check('B: the batch primed the post caches once, the authors were cached', $GLOBALS['tw']['primed'] === [[7, 8]] && $GLOBALS['tw']['cached_users'] === [[5]]);
/* PQM-56: a page of 100 rows costs one post-cache query, not one per row (the edit link and the read check read each post). */
$rows100 = array_map(static fn($i) => pick_row((string) $i, "Post $i"), range(1, 100));
[$data, $wpdb] = pick_request(['per_page' => 100], [$rows100]);
check('PQM-56: 100 rows listed (no search, no editable): the post caches primed once with the 100 ids', count($data['items']) === 100 && count($GLOBALS['tw']['primed']) === 1 && count($GLOBALS['tw']['primed'][0]) === 100);
[$data, $wpdb] = pick_request(['editable' => true, 'page' => 2, 'per_page' => 20], [[pick_row('7', 'One')]]);
check('B: page 2 with editable answers as page 1 (offset 0, page 1 only, pages 1)', limit_args($wpdb)['args'] === [100, 0] && array_column($data['items'], 'post_id') === [7] && $data['pages'] === 1);
[, $wpdb] = pick_request(['search' => 'one', 'page' => 3], [[]]);
check('B: page 3 with search answers as page 1 (offset 0)', limit_args($wpdb)['args'] === [100, 0]);
[, $wpdb] = pick_request(['orderby' => 'date', 'order' => 'asc'], [[]]);
check('B: orderby=date asc → p.post_date ASC, p.ID ASC', strpos(limit_args($wpdb)['sql'], 'ORDER BY p.post_date ASC, p.ID ASC') !== false);

echo "Picker C: the search\n";
[$data, $wpdb] = pick_request(['search' => '&'], [[pick_row('1', 'A &amp; B'), pick_row('2', 'Plain')]]);
check('C: "&" finds the stored "A &amp; B" (title as shown), not "Plain"; no SQL prefilter (nothing without an entity char)',
    array_column($data['items'], 'post_id') === [1] && prepared_with($wpdb, 'post_title LIKE %s') === null);
[$data, $wpdb] = pick_request(['search' => 'amp'], [[pick_row('1', 'A &amp; B'), pick_row('2', 'Sample')]]);
check('C: "amp" does not find "A &amp; B" (stored markup) but finds "Sample"; the LIKE prefilter is prepared',
    array_column($data['items'], 'post_id') === [2] && prepared_with($wpdb, 'post_title LIKE %s')['args'] === ['%amp%']);
[$data] = pick_request(['search' => 'ECOLE'], [[pick_row('1', 'Une école d’été'), pick_row('2', 'Other')]]);
check('C: case and accents ignored ("ECOLE" finds "école")', array_column($data['items'], 'post_id') === [1]);
[, $wpdb] = pick_request(['search' => '100%_x'], [[]]);
check('C: % and _ escaped in the LIKE term', prepared_with($wpdb, 'post_title LIKE %s')['args'] === ['%100\%\_x%']);
[, $wpdb] = pick_request(['search' => "Tom's & a longest run"], [[]]);
check('C: the prefilter is the longest run without & < > " \'', prepared_with($wpdb, 'post_title LIKE %s')['args'] === ['% a longest run%']);
[, $wpdb] = pick_request(['search' => str_repeat('a', 300)], [[]]);
check('C: the term is capped at 200 characters', strlen(prepared_with($wpdb, 'post_title LIKE %s')['args'][0]) === 202);

/* ─── PQM-47: author and update-date filters ──────────────────────────── */
echo "PQM-47: author and updated\n";
defined('DAY_IN_SECONDS') || define('DAY_IN_SECONDS', 86400);
foreach (['author' => 'integer', 'updated' => 'string'] as $arg => $type) {
    check("$arg: optional $type, no sanitize_callback (lessons 2026-10-05)",
        ($routes[$ns . '/posts']['args'][$arg] ?? null) === ['required' => false, 'type' => $type]);
}
$count_sql = fn($w) => preg_replace('/\s+/', ' ', (string) $w->last_var_sql);
$clause_in = function ($params, string $needle) {
    [, $wpdb] = pick_request($params, [[]]);
    $items = limit_args($wpdb);
    return [$items, $wpdb];
};
foreach ([[ [], 'absent' ], [ ['author' => 0], '0' ], [ ['author' => -3], 'negative' ], [ ['author' => 'abc'], 'text' ]] as [$params, $what]) {
    [$items, $wpdb] = $clause_in($params, 'author');
    check("author $what: no author clause in the items or count query", strpos($items['sql'], 'post_author = %d') === false && strpos($wpdb->last_var_sql, 'post_author') === false);
}
[$items, $wpdb] = $clause_in(['author' => 7], 'author');
$p = prepared_with($wpdb, 'post_author = %d');
check('author 7: p.post_author = %d prepared with 7 in the items query', $p !== null && $p['args'] === [7] && strpos($items['sql'], 'p.post_author = %d') !== false);
check('author 7: the count query carries the same prepared clause (total follows the filter)', strpos($count_sql($wpdb), 'p.post_author = %d') !== false);
check('author 7: paging and the p.ID tie-breaker unchanged', $items['args'] === [20, 0] && strpos($items['sql'], 'ORDER BY latest_reviewed DESC, p.ID DESC') !== false);

foreach ([ '30d' => ['>=', 30], '12m' => ['>=', 365], 'older-12m' => ['<', 365] ] as $value => [$op, $days]) {
    [$items, $wpdb] = $clause_in(['updated' => $value], 'updated');
    $p = prepared_with($wpdb, "GREATEST(p.post_modified_gmt, p.post_date_gmt) $op %s");
    $cut = $p['args'][0] ?? '';
    check("updated=$value: the Updated column's date $op a prepared GMT cut-off $days days back",
        $p !== null && $cut === gmdate('Y-m-d H:i:s', strtotime($cut)) && abs(strtotime($cut . ' UTC') - (time() - $days * 86400)) < 5);
    check("updated=$value: the count query has the same clause", strpos($count_sql($wpdb), "GREATEST(p.post_modified_gmt, p.post_date_gmt) $op %s") !== false);
}
foreach (['bogus', '', '1y'] as $bad) {
    $base = limit_args(pick_request([], [[]])[1])['sql'];
    [$items] = $clause_in(['updated' => $bad], 'updated');
    check('updated=' . var_export($bad, true) . ': ignored, the query is as without it', $items['sql'] === $base);
}
[$items, $wpdb] = $clause_in(['author' => 7, 'updated' => '30d', 'status' => 'ship', 'min_score' => 71, 'orderby' => 'score', 'page' => 2], 'combined');
check('combined: author, updated, status and score band all in the query, sort and paging kept',
    prepared_with($wpdb, 'post_author = %d') !== null && strpos($items['sql'], 'GREATEST(p.post_modified_gmt, p.post_date_gmt) >=') !== false
    && prepared_with($wpdb, 'lr.status = %s')['args'] === ['ship'] && prepared_with($wpdb, 'latest_score >= %d')['args'] === [71]
    && strpos($items['sql'], 'ORDER BY latest_score DESC, p.ID DESC') !== false && $items['args'] === [20, 20]);
[$data] = pick_request(['author' => 7, 'updated' => '30d', 'status' => 'ship'], [[pick_row('7', 'One', '7')]], [7 => 'Ada']);
check('combined: counts stay the site-wide facets, the viewer block and the other keys are unchanged',
    $data['counts'] === ['all' => 0, 'ship' => 0, 'needs_revision' => 0, 'major_revision' => 0, 'error' => 0, 'none' => 0]
    && $data['viewer'] === viewer_block() && array_keys($data) === ['items', 'total', 'pages', 'counts', 'viewer', 'yoast_active']);
check('item: author_id is the id of the author named (7), nothing else added', $data['items'][0]['author_id'] === 7 && $data['items'][0]['author'] === 'Ada');
$GLOBALS['tw']['caps'] = ['read'];
check('rights: the permission callback still needs postquality_view_reviews, with or without the filters', PostQuality_REST_API::check_view_reviews() === false);
$GLOBALS['tw']['caps'] = ['postquality_view_reviews', 'read', 'edit_others_posts', 'edit_published_posts'];
check('rights: the route is registered with check_view_reviews', ($routes[$ns . '/posts']['permission_callback'] ?? null) === ['PostQuality_REST_API', 'check_view_reviews']);
// Review of PQM-47: the filters only narrow. The listable-post clauses stay in both queries,
// injected text never reaches the SQL, and the editable path still drops posts the viewer may not edit.
[$items, $wpdb] = $clause_in(['author' => 7, 'updated' => 'older-12m'], 'scope');
check('scope: with both filters, both queries keep publish/pending posts of type post only',
    strpos($items['sql'], "p.post_status IN ('publish', 'pending')") !== false && strpos($items['sql'], "p.post_type = 'post'") !== false
    && strpos($count_sql($wpdb), "p.post_status IN ('publish', 'pending')") !== false && strpos($count_sql($wpdb), "p.post_type = 'post'") !== false);
[$items, $wpdb] = $clause_in(['author' => '7 OR 1=1'], 'inject');
check('author "7 OR 1=1": cast to the integer 7 and prepared, nothing else reaches the SQL',
    prepared_with($wpdb, 'post_author = %d')['args'] === [7] && strpos($items['sql'], 'OR 1=1') === false && strpos($count_sql($wpdb), 'OR 1=1') === false);
$base = limit_args(pick_request([], [[]])[1])['sql'];
foreach (["30d' OR '1'='1", '30d) OR (1', '<= NOW()'] as $bad) {
    [$items, $wpdb] = $clause_in(['updated' => $bad], 'inject');
    check('updated ' . var_export($bad, true) . ': not a preset, both queries as without it',
        $items['sql'] === $base && strpos($count_sql($wpdb), 'GREATEST(p.post_modified_gmt, p.post_date_gmt) ') === false
        && strpos($count_sql($wpdb), "'1'='1") === false && strpos($count_sql($wpdb), 'NOW()') === false);
}
[$data, $wpdb] = pick_request(['editable' => true, 'author' => 5, 'per_page' => 20], [[pick_row('7', 'Mine'), pick_row('8', 'Not mine')]], [5 => 'Ada'], [8]);
check('editable + author: the author clause is in the batch query and a post the viewer may not edit is still dropped',
    prepared_with($wpdb, 'post_author = %d')['args'] === [5] && array_column($data['items'], 'post_id') === [7]);

/** How many item batches were read (prepare()s carrying LIMIT). */
function batch_reads(PQM_Stub_WPDB $wpdb): int { return count(array_filter($wpdb->prepared, fn($p) => strpos($p['sql'], 'LIMIT %d OFFSET %d') !== false)); }
[$data] = pick_request(['search' => 'a < b'], [[pick_row('1', 'a &lt; b'), pick_row('2', 'other')]]);
check('C: "a < b" finds the stored "a &lt; b" (the lone < is not encoded)', array_column($data['items'], 'post_id') === [1]);
[, $wpdb] = pick_request(['search' => '100%ab'], [[]]);
check('C: "100%ab" is searched as typed (the % is escaped, nothing stripped)', prepared_with($wpdb, 'post_title LIKE %s')['args'] === ['%100\%ab%']);
[, $wpdb] = pick_request(['search' => "  a \n\t b  "], [[]]);
check('C: line breaks, tabs and runs of spaces collapse to one space, the ends are trimmed', prepared_with($wpdb, 'post_title LIKE %s')['args'] === ['%a b%']);

echo "Picker D: rights applied before paging\n";
$rows150a = []; $rows150b = [];
for ($i = 1; $i <= 100; $i++) { $rows150a[] = pick_row((string) $i, "Post $i"); }
for ($i = 101; $i <= 150; $i++) { $rows150b[] = pick_row((string) $i, "Post $i"); }
[$data, $wpdb] = pick_request(['editable' => true, 'per_page' => 20], [$rows150a, $rows150b], [5 => 'Ada'], range(1, 149));
check('D: 150 matches, the viewer edits only the last: it is offered, after two batches of 100',
    array_column($data['items'], 'post_id') === [150] && batch_reads($wpdb) === 2 && $data['total'] === 1);
[$data, $wpdb] = pick_request(['editable' => true, 'per_page' => 20], [$rows150a, $rows150b], [5 => 'Ada'], range(1, 150));
check('D: none editable → empty items, total 0, every row read', $data['items'] === [] && $data['total'] === 0 && batch_reads($wpdb) === 2);
[$data, $wpdb] = pick_request(['editable' => true, 'per_page' => 20], [$rows150a]);
check('D: per_page 20 stops the reading after the first batch', count($data['items']) === 20 && batch_reads($wpdb) === 1);

echo "Picker E: a running review\n";
[, $wpdb] = pick_request(['in_flight' => 'review'], [[]]);
$p = prepared_with($wpdb, "r1.command = %s");
$cutoffs = [PostQuality_DB::run_cutoff(), PostQuality_DB::run_cutoff(time() - 1)];
check("E: in_flight=review → p.ID IN (latest row per post+command is 'processing' for review and younger than 15 minutes, bug 142), cutoff and command prepared",
    $p !== null && in_array($p['args'][0] ?? null, $cutoffs, true) && ($p['args'][1] ?? null) === 'review' && count($p['args']) === 2
    && strpos($p['sql'], 'MAX(id) AS max_id') !== false && strpos($p['sql'], "r1.status = 'processing'") !== false
    && strpos($p['sql'], 'r1.created_at > %s') !== false);
[, $wpdb] = pick_request(['in_flight' => 'bogus'], [[]]);
check('E: an unknown command is ignored (only registry keys)', prepared_with($wpdb, 'r1.command = %s') === null);

echo "Picker F: items\n";
[$data] = pick_request([], [[pick_row('1', ''), pick_row('2', '<b>x</b>', '99'), pick_row('3', 'Zed', '0')]]);
check('F: an empty title stays empty (the picker words the fallback); markup stays as text', $data['items'][0]['title'] === '' && $data['items'][1]['title'] === '<b>x</b>');
check('F: a deleted or absent author reads "" ', $data['items'][1]['author'] === '' && $data['items'][2]['author'] === '');

/* ─── The Updated date and its sort (story 176) ──────────────────────── */

echo "Updated: modified_display and orderby=modified\n";
$modrow = fn(string $id, string $gmt) => pick_row($id, "Post $id") + ['modified_gmt' => $gmt];
[$data, $wpdb] = pick_request([], [[
    $modrow('1', '2026-09-30 10:00:00'),   // edited after publication: its modified date
    $modrow('2', '2026-12-01 08:30:00'),   // never edited: modified = published
    $modrow('3', '0000-00-00 00:00:00'),   // no usable date
    pick_row('4', 'Post 4'),               // no modified_gmt key at all
]]);
check('Updated: an edited post shows its modified date, date only, site format', $data['items'][0]['modified_display'] === '2026-09-30');
check('Updated: a never-edited post shows the publication date', $data['items'][1]['modified_display'] === '2026-12-01');
check('Updated: no usable date → ""', $data['items'][2]['modified_display'] === '');
check('Updated: a row with no modified_gmt key → ""', $data['items'][3]['modified_display'] === '');
check('Updated: the items query selects GREATEST(modified, published) as modified_gmt (scheduled posts show the later publication date)',
    strpos(limit_args($wpdb)['sql'], 'GREATEST(p.post_modified_gmt, p.post_date_gmt) AS modified_gmt') !== false);
[, $wpdb] = pick_request(['orderby' => 'modified', 'order' => 'asc'], [[]]);
check('Updated: orderby=modified asc → ORDER BY modified_gmt ASC, p.ID ASC', strpos(limit_args($wpdb)['sql'], 'ORDER BY modified_gmt ASC, p.ID ASC') !== false);
[, $wpdb] = pick_request(['orderby' => 'modified', 'order' => 'desc'], [[]]);
check('Updated: orderby=modified desc → ORDER BY modified_gmt DESC, p.ID DESC', strpos(limit_args($wpdb)['sql'], 'ORDER BY modified_gmt DESC, p.ID DESC') !== false);
$default = list_with([]);
$by_mod  = list_with(['orderby' => 'modified']);
check('Updated: the default request ends on the ID tie-break (bug 179)',
    order_by(limit_args($default)) === 'latest_reviewed DESC, p.ID DESC');
check('Updated: the count query of orderby=modified is byte-identical to the default request\'s',
    $default->last_var_sql !== '' && $default->last_var_sql === $by_mod->last_var_sql);

/* ─── Tie-break (bug 179) ─────────────────────────────────────────────── */

echo "Tie-break (bug 179)\n";
$status_expr = PostQuality_DB::status_order_expression();
$sorts = ['score' => 'latest_score', 'reviewed_at' => 'latest_reviewed', 'title' => 'p.post_title', 'status' => $status_expr];
foreach ($sorts as $orderby => $col) {
    foreach (['ASC', 'DESC'] as $dir) {
        $wpdb = list_with(['orderby' => $orderby, 'order' => strtolower($dir)]);
        check("T: orderby=$orderby $dir → $col $dir, p.ID $dir", order_by(limit_args($wpdb)) === "$col $dir, p.ID $dir");
    }
}
check('T: default → latest_reviewed DESC, p.ID DESC', order_by(limit_args(list_with([]))) === 'latest_reviewed DESC, p.ID DESC');
check('T: unknown sort evil/sideways → same as the default',
    order_by(limit_args(list_with(['orderby' => 'evil', 'order' => 'sideways']))) === 'latest_reviewed DESC, p.ID DESC');
foreach (['date' => 'p.post_date', 'modified' => 'modified_gmt'] as $orderby => $col) {
    foreach (['ASC', 'DESC'] as $dir) {
        $wpdb = list_with(['orderby' => $orderby, 'order' => strtolower($dir)]);
        check("T: orderby=$orderby $dir unchanged → $col $dir, p.ID $dir", order_by(limit_args($wpdb)) === "$col $dir, p.ID $dir");
    }
}
check('T: priority unchanged → its fixed list ending on p.ID ASC',
    order_by(limit_args(list_with(['orderby' => 'priority']))) === PostQuality_DB::priority_order_sql());
[, $wpdb] = pick_request(['search' => 'x', 'orderby' => 'score', 'order' => 'asc'], [[]]);
check('T: batch scan (search) → latest_score ASC, p.ID ASC', order_by(limit_args($wpdb)) === 'latest_score ASC, p.ID ASC');

/* ─── Yoast column and Pending marker (story 5.10) ───────────────────── */

/** One list request over $rows (no commands, nothing in flight); returns the response data. */
function list_rows(array $rows): array {
    fresh_wpdb([$rows, [], [], []], [count($rows)]);
    $GLOBALS['tw']['meta_reads']  = 0;
    $GLOBALS['tw']['meta_primes'] = [];
    return PostQuality_REST_API::list_posts_callback(new WP_REST_Request())->get_data();
}

/** A never-reviewed DB row with the given WordPress post status. */
function post_row(string $id, ?string $wp_status): array {
    return ['post_id' => $id, 'title' => "Post $id", 'slug' => "p$id", 'post_type' => 'post', 'wp_post_status' => $wp_status,
            'latest_score' => null, 'latest_status' => null, 'latest_reviewed' => null, 'latest_command' => null];
}

$GLOBALS['tw']['caps'] = ['postquality_view_reviews'];
$GLOBALS['tw']['post_meta'] = [
    11 => ['_yoast_wpseo_linkdex' => '72', '_yoast_wpseo_content_score' => '45'], // scored
    12 => ['_yoast_wpseo_linkdex' => '',   '_yoast_wpseo_content_score' => ''],   // unanalyzed
    13 => ['_yoast_wpseo_linkdex' => '80', '_yoast_wpseo_content_score' => ''],   // one score missing
];
$rows = [post_row('11', 'publish'), post_row('12', 'pending'), post_row('13', 'publish')];

/* Row: Yoast inactive — field null, flag false, no meta read, no cache prime */
echo "Yoast inactive\n";
$data = list_rows($rows);
check('yoast_active false', $data['yoast_active'] === false);
check('every item: yoast null', array_column($data['items'], 'yoast') === [null, null, null]);
check('no post meta read, no cache prime', $GLOBALS['tw']['meta_reads'] === 0 && $GLOBALS['tw']['meta_primes'] === []);

/* Row: pending / published post — wp_post_status passes through */
echo "Pending marker field\n";
check('wp_post_status passes through (publish, pending, publish)',
    array_column($data['items'], 'wp_post_status') === ['publish', 'pending', 'publish']);
$data = list_rows([post_row('14', null)]);
check('missing wp_post_status reads as an empty string', $data['items'][0]['wp_post_status'] === '');

/* Row: Yoast active — scored, unanalyzed, one missing; one cache prime */
define('WPSEO_VERSION', '99.0');
echo "Yoast active\n";
$data = list_rows($rows);
check('yoast_active true, still the last top-level key',
    $data['yoast_active'] === true && array_key_last($data) === 'yoast_active');
check('scored post → {seo: 72, readability: 45}', $data['items'][0]['yoast'] === ['seo' => 72, 'readability' => 45]);
check("unanalyzed post ('' metas) → {seo: null, readability: null}", $data['items'][1]['yoast'] === ['seo' => null, 'readability' => null]);
check('one score missing → {seo: 80, readability: null}', $data['items'][2]['yoast'] === ['seo' => 80, 'readability' => null]);
check("cache primed once with the page's ids", $GLOBALS['tw']['meta_primes'] === [[11, 12, 13]]);
check('pending passes through with Yoast on too', $data['items'][1]['wp_post_status'] === 'pending');

/* Row: Yoast stores a 0 (story 173) — the route still answers 0; the table reads it as missing */
echo "Yoast stored zero\n";
$GLOBALS['tw']['post_meta'][15] = ['_yoast_wpseo_linkdex' => '0', '_yoast_wpseo_content_score' => '0'];
$data = list_rows([post_row('15', 'publish')]);
check("stored '0' metas → {seo: 0, readability: 0}", $data['items'][0]['yoast'] === ['seo' => 0, 'readability' => 0]);

/* Row: Yoast active, empty list — layout input only, no cache prime */
echo "Yoast active, empty list\n";
$data = list_rows([]);
check('items [] with yoast_active true, no cache prime',
    $data['items'] === [] && $data['yoast_active'] === true && $GLOBALS['tw']['meta_primes'] === []);
$GLOBALS['tw']['post_meta'] = [];

/* ─── PQM-77: a low score picks a post again only when it was changed after that result ── */
echo "Cron selection: low score only when changed since the result (PQM-77)\n";
defined('DAY_IN_SECONDS') || define('DAY_IN_SECONDS', 86400);
$wpdb = fresh_wpdb([], []);
PostQuality_DB::get_posts_needing_review(60, 30, 5, 'review');
$p   = prepared_with($wpdb, 'MAX(id)');
$sql = preg_replace('/\s+/', ' ', $p['sql'] ?? '');
check('low score is conditioned on the later of modified and publication date (GMT) after reviewed_at',
    str_contains($sql, 'GREATEST( p.post_modified_gmt, p.post_date_gmt ) > lr.reviewed_at ) )'));
check('a failed run (error or empty status) or a placeholder is picked as before, changed or not',
    str_contains($sql, "lr.overall_score < %d AND ( lr.status IN ('error', '', 'processing') OR GREATEST(") && str_contains($sql, 'r1.reviewed_at, r1.status FROM'));
check('never-run reason kept (no latest row)', str_contains($sql, 'lr.post_id IS NULL OR ( lr.overall_score'));
check('age reason kept and not conditioned on a change', str_contains($sql, ') OR lr.reviewed_at < %s )'));
check('both sides in GMT: no local-time column, no time-zone conversion in the SQL',
    !preg_match('/p\.post_(modified|date)(?!_gmt)\b/', explode(' ORDER BY ', $sql)[0]) && !str_contains($sql, 'CONVERT_TZ') && !str_contains($sql, 'UTC_TIMESTAMP'));
check('no per-post query: one prepared statement; no new placeholder (command, min_score, cutoff, limit)',
    count($p['args']) === 4 && substr_count($p['sql'], '%') === 4);
check('order unchanged: oldest result first, then newest post', str_contains($sql, 'ORDER BY lr.reviewed_at ASC, p.post_date DESC LIMIT %d'));

/* ─── Ticket 3: cron selection per command — PostQuality_DB::get_posts_needing_review()
       prepares the command as %s in the latest-row subquery; bug 137 joins that row on its id ── */
echo "Cron selection per command (ticket 3, bug 137)\n";
defined('DAY_IN_SECONDS') || define('DAY_IN_SECONDS', 86400);
foreach (['audit' => [70, 14, 4, 'audit'], 'review (default)' => [70, 14, 4]] as $what => $call) {
    $wpdb = fresh_wpdb([], []);
    PostQuality_DB::get_posts_needing_review(...$call);
    $cmd = $call[3] ?? 'review';
    $p   = prepared_with($wpdb, 'MAX(id)');
    $sql = preg_replace('/\s+/', ' ', $p['sql'] ?? '');
    check("$what: no hard-coded command literal", $p !== null && strpos($sql, "command = '") === false);
    check("$what: command is %s in the subquery, whose MAX(id) keeps processing rows as before",
        strpos($sql, 'SELECT MAX(id) AS max_id FROM wp_postquality_reviews WHERE command = %s GROUP BY post_id') !== false);
    check("$what: cron, same second: the latest row joins on its id alone, so the post is listed once",
        strpos($sql, ') r2 ON r1.id = r2.max_id ) lr ON p.ID = lr.post_id') !== false && strpos($sql, 'max_date') === false);
    check("$what: args in placeholder order (command, min_score, cutoff, limit)",
        count($p['args']) === 4 && $p['args'][0] === $cmd
        && $p['args'][1] === 70 && $p['args'][3] === 4
        && $p['args'][2] === gmdate('Y-m-d H:i:s', strtotime($p['args'][2])) && strtotime($p['args'][2]) < time() - 13 * 86400);
    check("$what: placeholder count matches args", substr_count($p['sql'], '%') === count($p['args']));
}

harness_exit();
