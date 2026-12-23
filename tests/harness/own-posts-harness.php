<?php
/**
 * PQM-69: a viewer who may not edit other people's posts sees only their own
 * posts' scores, never another author's post, name or count. The server rows
 * of the plan's inventory (_bmad-output/plans: PQM-69), one per surface that
 * lists posts, counts them or reads one post's score or review.
 *
 * People (the world of post-rights-harness.php): Authors A (11) and B (12),
 * Editor E (13), Administrator Adm (14), Contributor C (15). C holds
 * `postquality_view_reviews` by a Roles-tab grant only where a row says so.
 * V (16) is a custom role with the plugin's view capability and
 * `edit_posts`, no `edit_others_posts`: like a Contributor, in the same rule.
 * Posts: A owns A1 (published), A2 (pending); B owns P1 (published), P2
 * (pending), P3 (published, password); C owns C1 (published).
 *
 * The wpdb is a small in-memory world: its prepare() fills the placeholders
 * for real and its get_results() / get_var() apply the `p.post_author = N`,
 * `p.ID = N` and status clauses they find in the SQL text to the fixture, so
 * "no other author's post, name or count reaches the viewer" is proven
 * through the real callbacks and the real SQL, never by a string alone.
 */

date_default_timezone_set('UTC');

define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');
define('DAY_IN_SECONDS', 86400);
define('WEEK_IN_SECONDS', 7 * 86400);

$GLOBALS['tw'] = [
    'user'      => 0,  // the current user's id; 0 = nobody signed in (n8n's callbacks)
    'extra'     => [], // user id => capabilities granted beyond the role (a Roles-tab grant)
    'user_meta' => [], // user id => [key => value] (the quota)
    'webhook'   => [], // every wp_remote_post() body, decoded
    'options'   => [],
];
$GLOBALS['pqm_routes'] = [];

/* ─── The world: users, roles and posts ─────────────────────────────── */

$GLOBALS['users'] = [11 => 'author', 12 => 'author', 13 => 'editor', 14 => 'administrator', 15 => 'contributor', 16 => 'custom'];
/* Core's default primitive capabilities on posts and pages (populate_roles()); the plugin's map is added after the load. */
$GLOBALS['role_caps'] = [
    'administrator' => ['read', 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_pages', 'edit_others_pages', 'edit_published_pages'],
    'editor'        => ['read', 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_pages', 'edit_others_pages', 'edit_published_pages'],
    'author'        => ['read', 'edit_posts', 'edit_published_posts'],
    'contributor'   => ['read', 'edit_posts'],
    'custom'        => ['read', 'edit_posts'], // a custom role: no edit_others_posts
];

class WP_Post {
    public $ID = 0;
    public $post_author = '0'; // a string, as WordPress stores it
    public $post_status = 'publish';
    public $post_type = 'post';
    public $post_password = '';
    public $post_name = '';
    public $post_title = '';
    public $post_content = '';
    public $post_parent = 0;
    public function __construct(array $fields) { foreach ($fields as $k => $v) { $this->$k = $v; } }
}

$GLOBALS['posts'] = [];
$ID = []; // name => post id
foreach ([
    'A1' => [101, 11, 'publish', 'post', ''],
    'A2' => [102, 11, 'pending', 'post', ''],
    'P1' => [201, 12, 'publish', 'post', ''],
    'P2' => [202, 12, 'pending', 'post', ''],
    'P3' => [203, 12, 'publish', 'post', 'open-sesame'],
    'PG' => [301, 14, 'publish', 'page', ''],
    'C1' => [401, 15, 'publish', 'post', ''],
    // PQM-46: drafts and the statuses that stay refused. D1 is A's draft, D2 is B's, D3 is A's draft with no text,
    // D4 is A's draft with no title; AD, FU and PV are A's auto-draft, scheduled and private posts.
    'D1' => [111, 11, 'draft', 'post', ''],
    'D2' => [112, 12, 'draft', 'post', ''],
    'D3' => [113, 11, 'draft', 'post', ''],
    'D4' => [114, 11, 'draft', 'post', ''],
    'AD' => [115, 11, 'auto-draft', 'post', ''],
    'FU' => [116, 11, 'future', 'post', ''],
    'PV' => [117, 11, 'private', 'post', ''],
] as $name => [$id, $author, $status, $type, $password]) {
    $ID[$name] = $id;
    $GLOBALS['posts'][$id] = new WP_Post([
        'ID' => $id, 'post_author' => (string) $author, 'post_status' => $status, 'post_type' => $type,
        'post_password' => $password, 'post_name' => strtolower($name), 'post_title' => "Post $name",
        'post_content' => "<p>The body of $name.</p>",
    ]);
}
$GLOBALS['posts'][$ID['D3']]->post_content = "<!-- wp:paragraph -->\n<p> </p>\n<!-- /wp:paragraph -->"; // no text once the tags are gone
$GLOBALS['posts'][$ID['D4']]->post_title   = '';
const MISSING_POST = 999;

/* ─── Capabilities: core's map_meta_cap() for edit_post and read_post ── */

/**
 * The primitive capabilities WordPress 7.1.4 asks for (wp-includes/capabilities.php
 * map_meta_cap(), `edit_post` L188, `read_post` L287), for post and page, the
 * statuses of this world. Any other capability maps to itself.
 */
function harness_map_meta_cap(string $cap, int $user_id, ...$args): array {
    if ($cap !== 'edit_post' && $cap !== 'read_post') {
        return [$cap];
    }
    $post = get_post($args[0] ?? 0);
    if (!$post) {
        return ['do_not_allow']; // L211 (edit_post), L310 (read_post): no such post
    }
    if ($cap === 'edit_post' && in_array($post->ID, $GLOBALS['tw']['coedit'][$user_id] ?? [], true)) {
        return []; // a co-author plugin's map_meta_cap filter: this one post of someone else, nothing more
    }
    $own = $post->post_author && $user_id === (int) $post->post_author; // L252, L374
    if ($cap === 'read_post') {
        if ($post->post_status === 'publish' || $own) {
            return ['read']; // L369–370: a public status maps to read, password or not; L374–375: the author's own post
        }
        return harness_map_meta_cap('edit_post', $user_id, $post->ID); // L379: pending is neither public nor private
    }
    $type      = $post->post_type === 'page' ? 'pages' : 'posts';
    $published = in_array($post->post_status, ['publish', 'future'], true);
    if ($own) {
        return [$published ? "edit_published_$type" : "edit_$type"]; // L252–266
    }
    return $published ? ["edit_others_$type", "edit_published_$type"] : ["edit_others_$type"]; // L268–274
}
function current_user_can($cap, ...$args) {
    $uid  = $GLOBALS['tw']['user'];
    $role = $GLOBALS['users'][$uid] ?? null;
    $held = array_merge($role !== null ? $GLOBALS['role_caps'][$role] : [], $GLOBALS['tw']['extra'][$uid] ?? []);
    foreach (harness_map_meta_cap($cap, $uid, ...$args) as $need) {
        if (!in_array($need, $held, true)) {
            return false;
        }
    }
    return true;
}
function is_user_logged_in() { return $GLOBALS['tw']['user'] > 0; }
function get_current_user_id() { return $GLOBALS['tw']['user']; }
/* rest-api.php L1438–1439. */
function rest_authorization_required_code() { return is_user_logged_in() ? 403 : 401; }

/* ─── Posts and links ───────────────────────────────────────────────── */
function get_post($post = null, $output = 'OBJECT', $filter = 'raw') {
    $id = $post instanceof WP_Post ? $post->ID : (int) $post;
    return $GLOBALS['posts'][$id] ?? null;
}
/* link-template.php L1452: null unless the user may edit the post (L1473). */
function get_edit_post_link($id, $context = 'display') {
    return get_post($id) && current_user_can('edit_post', (int) $id) ? '/wp-admin/post.php?post=' . (int) $id . '&action=edit' : null;
}
/* WP_Query for the args post_score_callback() passes: one post by slug, type and statuses. */
class WP_Query {
    public $posts = [];
    public function __construct(array $q) {
        foreach ($GLOBALS['posts'] as $p) {
            if ($p->post_name === $q['name'] && $p->post_type === $q['post_type'] && in_array($p->post_status, (array) $q['post_status'], true)) {
                $this->posts[] = $p;
            }
        }
    }
    public function have_posts() { return $this->posts !== []; }
}
function setup_postdata($p) { return true; }
function wp_reset_postdata() {}
function get_post_field($field, $id) { return get_post($id)->$field ?? ''; }
function wp_strip_all_tags($s) { return trim(strip_tags((string) $s)); }
function has_excerpt($id) { return false; }
function wp_trim_words($s, $n = 55, $more = null) { return (string) $s; }
function get_the_title($id) { return get_post($id)->post_title ?? ''; }
function get_permalink($id) { return 'https://example.com/?p=' . (int) $id; }
function get_post_meta($id, $key = '', $single = false) { return ''; }
function rest_get_route_for_post($post) { return '/wp/v2/' . ($post->post_type === 'page' ? 'pages' : 'posts') . '/' . $post->ID; }
if (!function_exists('mb_substr')) { function mb_substr($s, $start, $length = null, $encoding = null) { return substr($s, $start, $length); } }

/* ─── Site, time, user meta, the webhook ────────────────────────────── */
function plugin_dir_url($f) { return ''; }
function is_admin() { return false; }
function apply_filters($tag, $value, ...$a) { return $value; }
function home_url($p = '') { return 'https://example.com' . $p; }
function rest_url($p = '') { return 'https://example.com/wp-json/' . ltrim($p, '/'); }
function get_locale() { return 'en_US'; }
function switch_to_locale($l) { return false; }
function restore_previous_locale() { return false; }
function current_time($type, $gmt = 0) { return '2026-12-07 10:00:00'; }
function get_date_from_gmt($gmt, $format = 'Y-m-d H:i:s') { return gmdate($format, strtotime($gmt . ' UTC')); }
function wp_date($format, $ts = null) { return gmdate($format, $ts ?? time()); }
function wp_timezone() { return new DateTimeZone('UTC'); }
function get_user_meta($uid, $key, $single = false) { return $GLOBALS['tw']['user_meta'][$uid][$key] ?? ''; }
function update_user_meta($uid, $key, $value) { $GLOBALS['tw']['user_meta'][$uid][$key] = $value; return true; }
function register_rest_route($ns, $route, $args) { $GLOBALS['pqm_routes'][$ns . $route . (($args['methods'] ?? '') === 'DELETE' ? '#DELETE' : '')] = $args; } // PQM-52: DELETE /reviews/{id} is its own entry
function wp_remote_post($url, $args) {
    $GLOBALS['tw']['webhook'][] = json_decode((string) $args['body'], true);
    return ['response' => ['code' => 200], 'body' => '{"ok":true}'];
}

/* ─── wpdb: an in-memory world with real prepare() ─────────────────── */
class PQM_Stub_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $sql_log = [];
    public $inserted = [];
    public $deleted = [];
    public $reads = 0;
    public function esc_like($t) { return addcslashes($t, '_%\\'); }
    public function prepare($sql, ...$args) {
        $i = 0;
        return preg_replace_callback('/%[dsi]/', function ($m) use (&$i, $args) {
            $v = $args[$i++];
            if ($m[0] === '%d') { return (string) (int) $v; }
            return $m[0] === '%i' ? '`' . $v . '`' : "'" . addslashes((string) $v) . "'";
        }, $sql);
    }
    /** The listable posts (publish and pending, type post) that the SQL's clauses keep. */
    private function listable(string $flat): array {
        $rows = array_filter($GLOBALS['posts'], fn($p) => $p->post_type === 'post' && in_array($p->post_status, ['publish', 'pending'], true));
        if (preg_match('/p\.post_author = (\d+)/', $flat, $m)) {
            $rows = array_filter($rows, fn($p) => (int) $p->post_author === (int) $m[1]);
        }
        if (preg_match('/p\.ID = (\d+)/', $flat, $m)) {
            $rows = array_filter($rows, fn($p) => $p->ID === (int) $m[1]);
        }
        if (strpos($flat, "p.post_status = 'publish'") !== false) {
            $rows = array_filter($rows, fn($p) => $p->post_status === 'publish');
        }
        $rows = array_values($rows);
        usort($rows, fn($a, $b) => $b->ID <=> $a->ID);
        return $rows;
    }
    public function get_results($sql, $output = ARRAY_A) {
        $this->reads++;
        $this->sql_log[] = $sql;
        $flat = preg_replace('/\s+/', ' ', $sql);
        if (strpos($flat, 'SELECT p.ID AS post_id') !== false) {
            $rows = $this->listable($flat);
            preg_match('/LIMIT (\d+) OFFSET (\d+)/', $flat, $l);
            $rows = array_slice($rows, (int) $l[2], (int) $l[1]);
            return array_map(fn($p) => [
                'post_id' => (string) $p->ID, 'title' => $p->post_title, 'slug' => $p->post_name, 'post_author' => $p->post_author,
                'post_date_gmt' => '2026-12-01 09:00:00', 'modified_gmt' => '2026-12-02 09:00:00', 'post_type' => 'post', 'wp_post_status' => $p->post_status,
                'latest_score' => '64', 'latest_status' => 'needs_revision', 'latest_reviewed' => '2026-12-03 09:00:00', 'latest_command' => 'review',
            ], $rows);
        }
        if (strpos($flat, 'SELECT lr.status AS status, COUNT(DISTINCT p.ID)') !== false) {
            $n = count($this->listable($flat));
            return $n ? [['status' => 'needs_revision', 'cnt' => (string) $n]] : [];
        }
        if (strpos($flat, 'SELECT * FROM') !== false && preg_match('/post_id = (\d+)/', $flat, $m)) {
            return [stored_row((int) $m[1])];
        }
        if (strpos($flat, 'SELECT r.post_id, r.overall_score, r.status, r.reviewed_at') !== false) {
            return array_map(fn($p) => ['post_id' => (string) $p->ID, 'overall_score' => '64', 'status' => 'needs_revision', 'reviewed_at' => gmdate('Y-m-d H:i:s', time() - 86400)], $this->listable(''));
        }
        return []; // commands, in_flight
    }
    public function get_var($sql) {
        $this->reads++;
        $this->sql_log[] = $sql;
        $flat = preg_replace('/\s+/', ' ', $sql);
        if (strpos($flat, 'SELECT COUNT(*) FROM ( SELECT p.ID') !== false) { return count($this->listable($flat)); }
        if (strpos($flat, 'SELECT DISTINCT post_author') !== false) { return 2; }
        return 0;
    }
    public function delete($table, $where, $format = null) { $this->deleted[] = $where; return 1; }
    public function insert($table, $data, $format = null) { $this->inserted[] = $data; return 1; }
}
/* The list route's helpers. */
function remove_accents($s) { return $s; }
function _prime_post_caches($ids, $terms = true, $meta = true) {}
function cache_users($ids) {}
function get_userdata($id) { $names = [11 => 'Alice Author', 12 => 'Bob Author', 13 => 'Eve Editor', 14 => 'Ada Admin', 15 => 'Cy Contributor']; return isset($names[(int) $id]) ? (object) ['display_name' => $names[(int) $id]] : false; }
function rest_sanitize_boolean($v) { return is_string($v) ? !in_array(strtolower($v), ['false', '0', ''], true) : (bool) $v; }
function update_postmeta_cache($ids) { return []; }
function add_query_arg(array $args, string $url) { return $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($args); }
function admin_url($p = '') { return '/wp-admin/' . $p; }
function wp_create_nonce($a = '') { return 'nonce-' . $a; }
function get_bloginfo($show = '') { return $show === 'version' ? '6.8' : ''; }
function wp_get_theme() { return new class { public function get($header) { return 'Twenty Twenty-Five'; } }; }

/* ─── Load the plugin bootstrap ─────────────────────────────────────── */
require __DIR__ . '/lib/wp-stubs.php'; // runner, WP classes, the common stubs, fs-stub.php
require dirname(__DIR__, 2) . '/postquality/postquality.php';

foreach (PostQuality_Features::capabilities() as $cap => $roles) {
    foreach ($roles as $role) { $GLOBALS['role_caps'][$role][] = $cap; }
}
PostQuality_REST_API::register_routes();

/* ─── Helpers ───────────────────────────────────────────────────────── */

const TOKEN = 'tok-153';

/** A fresh request world for `$user`: the site's settings, empty stores, no license, no grant. */
function as_user(int $user, array $extra = [], bool $pro = false): void {
    global $wpdb;
    $GLOBALS['tw']['user']      = $user;
    $GLOBALS['tw']['extra']     = $extra ? [$user => $extra] : [];
    $GLOBALS['tw']['coedit']    = []; // user id => post ids a co-author filter lets them edit
    $GLOBALS['tw']['user_meta'] = [];
    $GLOBALS['tw']['webhook']   = [];
    $GLOBALS['tw']['options']   = [
        'date_format' => 'F j, Y', 'time_format' => 'H:i',
        'postquality_settings' => ['n8n_webhook_url' => 'https://n8n.example/webhook/pqm-execute-example-com', 'webhook_token' => TOKEN],
    ];
    postquality_fs()->pro = $pro;
    $wpdb = new PQM_Stub_WPDB();
}

/**
 * One request through a registered route, as WP_REST_Server::respond_to_request()
 * runs it: the argument defaults, the permission_callback, then the callback.
 *
 * @return array{0:int,1:mixed} [status, the error code or the response data]
 */
function dispatch(string $route, array $params = [], array $headers = [], string $method = 'GET'): array {
    $def = $GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . $route . ($method === 'DELETE' ? '#DELETE' : '')];
    foreach ($def['args'] ?? [] as $name => $arg) {
        if (!array_key_exists($name, $params) && array_key_exists('default', $arg)) {
            $params[$name] = $arg['default'];
        }
    }
    $request = new WP_REST_Request($params, null, $headers);
    $allowed = call_user_func($def['permission_callback'], $request);
    if ($allowed instanceof WP_Error) {
        return [$allowed->get_error_data()['status'] ?? 500, $allowed->get_error_code()];
    }
    if (!$allowed) {
        return [rest_authorization_required_code(), 'rest_forbidden'];
    }
    $response = call_user_func($def['callback'], $request);
    if ($response instanceof WP_Error) {
        return [$response->get_error_data()['status'] ?? 500, $response->get_error_code()];
    }
    return [$response->get_status(), $response->get_data()];
}

/** Nothing sent to n8n, no row stored, no quota spent. */
function nothing_spent(): bool {
    return $GLOBALS['tw']['webhook'] === [] && $GLOBALS['wpdb']->inserted === [] && $GLOBALS['tw']['user_meta'] === [];
}

function run(int $post_id, string $command = 'review'): array {
    return dispatch('/trigger-review', ['post_id' => $post_id, 'command' => $command]);
}

$who = [11 => 'A', 12 => 'B', 13 => 'E', 14 => 'Adm', 15 => 'C', 16 => 'V'];

/* A stored review row of `$post_id`, as $wpdb returns it. */
function stored_row(int $post_id): array {
    return ['id' => '1', 'post_id' => (string) $post_id, 'command' => 'review', 'overall_score' => '64', 'status' => 'needs_revision',
        'result_data' => '{"top_edits":["Quote of the post body"]}', 'reviewed_at' => '2026-12-01 09:00:00', 'created_at' => '2026-12-01 09:00:00'];
}
function reviews(int $post_id): array { return dispatch('/reviews/(?P<post_id>\d+)', ['post_id' => (string) $post_id]); }
function score(string $slug): array { return dispatch('/post-score', ['slug' => $slug]); }
function posts(array $params = []): array { return dispatch('/posts', $params + ['per_page' => 100]); }
function ids(array $data): array { $i = array_map('intval', array_column($data['items'], 'post_id')); sort($i); return $i; }
function names(array $data): string { return json_encode($data); }
/** The viewer's own posts: A owns 101, 102, B owns 201, 202, 203, C owns 401. */
const ALL_LISTED = [101, 102, 201, 202, 203, 401];

echo "Routes: who may call them\n";
$view = ['/posts', '/dashboard', '/post-score', '/reviews/(?P<post_id>\d+)'];
foreach ([[11, 'A'], [12, 'B'], [13, 'E'], [14, 'Adm']] as [$u, $n]) {
    as_user($u);
    check("$n holds the view capability (the routes below open)", current_user_can('postquality_view_reviews'));
}
as_user(15);
[$status, $code] = posts();
check('C (Contributor, no grant) asks /posts → 403, nothing read', $status === 403 && $GLOBALS['wpdb']->reads === 0);
[$status, $code] = reviews($ID['C1']);
check('C (no grant) asks the reviews of their own C1 → 403, nothing read', $status === 403 && $GLOBALS['wpdb']->reads === 0);

echo "GET /posts: an Author sees their own posts only\n";
as_user(11);
[$status, $d] = posts();
check('A (11): rows, total and pages are A\'s two posts (101, 102)', $status === 200 && ids($d) === [101, 102] && $d['total'] === 2 && $d['pages'] === 1);
check('A: the chip counts are A\'s two (all = 2), not the blog\'s six', $d['counts']['all'] === 2 && $d['counts']['needs_revision'] === 2);
check('A: no other author\'s name, id or title anywhere in the answer', !preg_match('/Bob|Cy |Eve|Ada|"author_id":"?(12|13|14|15)|Post P[123]|Post C1/', names($d)));
check('A: every row\'s author_id is A (11); the viewer block says can_see_others false', array_unique(array_column($d['items'], 'author_id')) === [11] && $d['viewer']['can_see_others'] === false);
check('A: the SQL carries `p.post_author = 11` in the items, the count and the counts query',
    count(array_filter($GLOBALS['wpdb']->sql_log, fn($s) => strpos($s, 'p.post_author = 11') !== false)) >= 3
    && !array_filter($GLOBALS['wpdb']->sql_log, fn($s) => preg_match('/SELECT p\.ID AS post_id|COUNT\(DISTINCT p\.ID\)|SELECT COUNT\(\*\) FROM \( SELECT p\.ID/', $s) && strpos($s, 'p.post_author = 11') === false));

echo "GET /posts: nothing sent by the request widens it\n";
foreach ([['author' => 12], ['author' => '12'], ['author' => 13], ['mine' => '0'], ['mine' => '1', 'author' => 12], ['post_id' => 201], ['post_id' => 203],
          ['search' => 'Post'], ['editable' => '1'], ['status' => 'needs_revision'], ['updated' => '30d'], ['filter' => 'needs_review'], ['reviewed' => '1'],
          ['orderby' => 'title', 'order' => 'asc'], ['orderby' => 'priority'], ['orderby' => 'score'], ['orderby' => 'date'], ['orderby' => 'modified'], ['orderby' => 'status'],
          ['min_score' => 0, 'max_score' => 100], ['post_status' => 'publish'], ['per_page' => 1, 'page' => 2], ['per_page' => 1, 'page' => 3], ['per_page' => 100, 'page' => 2]] as $extra) {
    as_user(11);
    [$status, $d] = posts($extra);
    $label = json_encode($extra);
    check("A with $label: only A's posts (no 201, 202, 203, 401), no other name, counts A's", $status === 200 && !array_intersect(ids($d), [201, 202, 203, 401])
        && !preg_match('/Bob|Cy |Eve|Ada/', names($d)) && $d['counts']['all'] === 2);
}
as_user(11);
[$status, $d] = posts(['post_id' => 201]);
[$s2, $d2] = posts(['post_id' => 999]);
check('A asks by id for B\'s post 201: the answer equals the one for a post that does not exist (999), shape and all',
    $status === 200 && $d['items'] === [] && $d['total'] === 0 && $d['pages'] === 0 && $d['items'] === $d2['items'] && $d['total'] === $d2['total'] && $d['pages'] === $d2['pages']);
[$status, $d] = posts(['per_page' => 1, 'page' => 1]);
[$s2, $d2] = posts(['per_page' => 1, 'page' => 2]);
check('A pages through 2 posts at 1 per page: total 2, pages 2, one post each page, the two are 101 and 102', $d['total'] === 2 && $d['pages'] === 2 && count($d['items']) === 1 && count($d2['items']) === 1
    && ids($d) !== ids($d2));

echo "GET /posts: A's own post by id still works\n";
[$status, $d] = posts(['post_id' => 102]);
check('A asks for 102 (own, pending): one row, can_read true', ids($d) === [102] && $d['items'][0]['can_read'] === true);

echo "GET /posts: people who may edit others' posts see what they saw before\n";
foreach ([13 => 'E', 14 => 'Adm'] as $u => $n) {
    as_user($u);
    [$status, $d] = posts();
    check("$n: all six listable posts, total 6, counts.all 6, can_see_others true", ids($d) === ALL_LISTED && $d['total'] === 6 && $d['counts']['all'] === 6 && $d['viewer']['can_see_others'] === true);
    check("$n: author names and ids are still in the rows", in_array('Alice Author', array_column($d['items'], 'author'), true) && in_array(12, array_map('intval', array_column($d['items'], 'author_id')), true));
    [$status, $d] = posts(['author' => 12]);
    check("$n: the author filter works (B's 201, 202, 203 only)", ids($d) === [201, 202, 203] && $d['counts']['all'] === 6);
    check("$n: the SQL has no author clause without the filter", (function () { as_user(13); posts(); return strpos(implode(' ', $GLOBALS['wpdb']->sql_log), 'post_author =') === false; })());
}
as_user(13);
[$status, $d] = posts(['mine' => '1']);
check('E with mine=1 (PQM-30): E\'s own posts only (none), as before', ids($d) === [] && $d['total'] === 0);

echo "GET /posts: a custom role and a Contributor with the view capability\n";
as_user(16, ['postquality_view_reviews']);
[$status, $d] = posts();
check('V (custom role, view capability, no edit_others_posts) owns nothing: an empty list, counts 0, no one else\'s post', $status === 200 && ids($d) === [] && $d['total'] === 0 && $d['counts']['all'] === 0);
as_user(15, ['postquality_view_reviews']);
[$status, $d] = posts();
check('C (Contributor with a view grant) gets C\'s one post (401) only', ids($d) === [401] && $d['counts']['all'] === 1 && !preg_match('/Alice|Bob/', names($d)));
as_user(15, ['postquality_view_reviews', 'edit_others_posts']);
[$status, $d] = posts();
check('C given edit_others_posts (the migration note): the whole blog again', count($d['items']) === 6 && $d['counts']['all'] === 6);
as_user(0);
[$status, $d] = posts();
check('nobody signed in asks /posts → 401, nothing read', $status === 401 && $GLOBALS['wpdb']->reads === 0);

echo "GET /reviews/{post_id}\n";
foreach (['P1', 'P2', 'P3', 'C1'] as $p) {
    as_user(11);
    [$status, $code] = reviews($ID[$p]);
    check("A asks the reviews of $p (another author's) → 403 rest_forbidden, no row read", $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->reads === 0);
}
as_user(11);
[$status, $code] = reviews(999);
[$s2, $c2] = reviews($ID['P1']);
check('A asks a post that does not exist (999): the same 403 and code as for B\'s post P1', $status === 403 && $s2 === $status && $code === $c2);
foreach (['A1', 'A2'] as $p) {
    as_user(11);
    [$status, $rows] = reviews($ID[$p]);
    check("A asks the reviews of their own $p → 200 with the rows", $status === 200 && count($rows) === 1 && $rows[0]['post_id'] === (string) $ID[$p]);
}
foreach ([[13, 'A1'], [13, 'P1'], [13, 'P3'], [14, 'C1'], [14, 'P2']] as [$u, $p]) {
    as_user($u);
    [$status, $rows] = reviews($ID[$p]);
    check("{$who[$u]} asks the reviews of $p → 200 with the rows (unchanged)", $status === 200 && count($rows) === 1);
}
as_user(16, ['postquality_view_reviews']);
[$status, $code] = reviews($ID['P1']);
check('V (view capability, no edit right on P1) asks the reviews of P1 → 403, no row read', $status === 403 && $GLOBALS['wpdb']->reads === 0);
as_user(15, ['postquality_view_reviews']);
[$status, $rows] = reviews($ID['C1']);
check('C with the view grant reads the reviews of their own C1 → 200', $status === 200 && count($rows) === 1);
[$status, $code] = reviews($ID['A1']);
check('C with the view grant asks the reviews of A1 → 403', $status === 403);

echo "GET /post-score\n";
foreach (['p1', 'p2', 'p3', 'c1'] as $slug) {
    as_user(11);
    [$status, $code] = score($slug);
    check("A asks /post-score for $slug (another author's) → 404 pqm_not_found, no content", $status === 404 && $code === 'pqm_not_found');
}
as_user(11);
[$status, $code] = score('does-not-exist');
[$s2, $c2] = score('p1');
check('A asks a slug that does not exist: the same status and code as for B\'s p1', $status === $s2 && $code === $c2);
foreach (['a1', 'a2'] as $slug) {
    as_user(11);
    [$status, $data] = score($slug);
    check("A asks /post-score for their own $slug → 200 with the content", $status === 200 && ($data['content'] ?? '') === 'The body of ' . strtoupper($slug) . '.');
}
foreach ([[13, 'p1'], [13, 'p3'], [14, 'c1']] as [$u, $slug]) {
    as_user($u);
    [$status, $data] = score($slug);
    check("{$who[$u]} asks /post-score for $slug → 200 (unchanged)", $status === 200 && ($data['content'] ?? '') === 'The body of ' . strtoupper($slug) . '.');
}
as_user(16, ['postquality_view_reviews']);
[$status, $code] = score('p1');
check('V (view capability, no edit right) asks /post-score for p1 → 404', $status === 404 && $code === 'pqm_not_found');

echo "A co-author: a plugin lets A edit B's P1 (edit_post by a filter, no edit_others_posts)\n";
as_user(11);
$GLOBALS['tw']['coedit'] = [11 => [$ID['P1']]];
[$status, $rows] = reviews($ID['P1']);
check('A reads the reviews of P1, a post A may edit → 200 with the rows (the meta box of the post A edits keeps working)', $status === 200 && count($rows) === 1 && $rows[0]['post_id'] === (string) $ID['P1']);
[$status, $data] = score('p1');
check('A asks /post-score for p1, a post A may edit → 200 with the content', $status === 200 && ($data['content'] ?? '') === 'The body of P1.');
as_user(11);
$GLOBALS['tw']['coedit'] = [11 => [$ID['P1']]];
[$status, $code] = reviews($ID['P2']);
check('A still asks the reviews of P2 (B\'s, not granted) → 403, no row read', $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->reads === 0);
[$status, $d] = posts();
check('the list stays A\'s own posts (it goes by post_author, in SQL): 101 and 102, counts 2, no other name', ids($d) === [101, 102] && $d['counts']['all'] === 2 && !preg_match('/Bob/', names($d)));

echo "No signed-in user with the view capability (a site filter): nothing, never every author's counts\n";
as_user(0, ['postquality_view_reviews']);
[$status, $d] = posts();
check('user 0 with the view capability asks /posts → 200, no row, total 0, and every count 0 (not the blog\'s six)',
    $status === 200 && $d['items'] === [] && $d['total'] === 0 && $d['counts']['all'] === 0 && array_sum($d['counts']) === 0 && $d['viewer']['can_see_others'] === false);
as_user(0, ['postquality_view_reviews']);
[$status, $code] = reviews($ID['A1']);
check('user 0 with the view capability asks the reviews of A1 → refused, no row read', $status !== 200 && $GLOBALS['wpdb']->reads === 0);

echo "DELETE /reviews/{post_id}: the rule stays edit_post\n";
foreach ([[11, 'P1', 403], [11, 'A1', 200], [13, 'P1', 200]] as [$u, $p, $want]) {
    as_user($u);
    [$status, $data] = dispatch('/reviews/(?P<post_id>\d+)', ['post_id' => (string) $ID[$p]], [], 'DELETE');
    check("{$who[$u]} deletes the reviews of $p → $want (unchanged by PQM-69)", $status === $want);
}

echo "GET /dashboard: tile counts come from /posts; the blog figures stay\n";
$GLOBALS['tw']['options'] = ['date_format' => 'F j, Y', 'time_format' => 'H:i', 'postquality_settings' => []];
$answers = [];
foreach ([11 => 'A', 13 => 'E'] as $u => $n) {
    as_user($u);
    [$status, $d] = dispatch('/dashboard');
    $answers[$n] = $d;
    check("$n: /dashboard answers 200 and carries no per-author figure (no author, authors or ranking key)", $status === 200 && !preg_match('/"authors?"|rank|by_author|per_author/', json_encode($d)));
}
check('the average and the trend are the same for A and E (the item\'s decision: a figure about the blog, not a person)',
    $answers['A']['average_score'] === $answers['E']['average_score'] && $answers['A']['trend'] === $answers['E']['trend']);
check('multi_author is a bare boolean for A', is_bool($answers['A']['multi_author']));
as_user(15);
[$status, $d] = dispatch('/dashboard');
check('C without the view capability asks /dashboard → 403', $status === 403);

echo "Surfaces that name no post of another author\n";
as_user(11);
[$status, $d] = dispatch('/dashboard/feedback', ['dismissed' => true], [], 'POST');
check('POST /dashboard/feedback (a flag of the viewer) carries no post and no name', !preg_match('/Bob|Post P1/', json_encode($d)));
$meta = (string) file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/class-pqm-meta-box.php');
check('the meta box inlines only the post the viewer is editing: id, status, editor flag, Reviews link (no list, no score, no author)',
    preg_match("/'postId'\s*=>.*'status'.*'isBlockEditor'.*'reviewsUrl'/s", $meta) === 1 && substr_count($meta, 'wp_add_inline_script') === 1 && !preg_match('/author|score|get_all_posts/i', substr($meta, strpos($meta, 'wp_add_inline_script'), 500)));
$admin = (string) file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/class-pqm-admin.php');
$localized = substr($admin, strpos($admin, "wp_localize_script('postquality-admin'"), 2500);
check('the admin\'s localized data carries no post, score or author (settings, nonces, labels)', !preg_match('/post_author|get_all_posts|latest_score|PostQuality_DB::/', $localized));
$ajax = (string) file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/class-pqm-admin.php');
check('the two AJAX handlers read settings and the workflow status only (no PostQuality_DB call in them)',
    !preg_match('/function ajax_(test_connection|workflow_status)\(\).*?PostQuality_DB::/s', substr($ajax, strpos($ajax, 'function ajax_test_connection'), 4000)));

echo "Token routes do not change\n";
foreach (['/save-review', '/ping/(?P<id>[A-Za-z0-9]{20})', '/workflow'] as $route) {
    $def = $GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . $route];
    check("$route keeps its token check (not the view capability)", is_array($def['permission_callback']) && !in_array($def['permission_callback'][1], ['check_view_reviews', 'check_read_reviews'], true) && strpos($def['permission_callback'][1], 'token') !== false);
}
$rest = (string) file_get_contents(dirname(__DIR__, 2) . '/postquality/includes/class-pqm-rest-api.php');
foreach (['save_review_callback', 'ping_callback', 'workflow_callback'] as $fn) {
    $start = strpos($rest, "function $fn(");
    $end = preg_match('/\r?\n    }\r?\n/', $rest, $m, PREG_OFFSET_CAPTURE, $start) ? $m[0][1] : strlen($rest);
    check("$fn does not call the PQM-69 rule (sees_every_author, may_see_scores_of)", !preg_match('/sees_every_author|may_see_scores_of/', substr($rest, $start, $end - $start)));
}

harness_exit();
