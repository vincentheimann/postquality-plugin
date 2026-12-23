<?php
/**
 * Bug 153: every REST route that takes a post checks the current user's
 * rights on that post, through WordPress core's meta capabilities. The
 * server rows of the plan's I/O & Edge-Case Matrix
 * (_bmad-output/backlog/bug-an-author-can-run-agents-on-other-authors-posts-plan.md).
 *
 * One world of roles and posts: Authors A (11) and B (12), Editor E (13),
 * Administrator Adm (14), Contributor C (15), and no user (0: n8n). A owns
 * A1 (published) and A2 (pending); B owns P1 (published), P2 (pending) and
 * P3 (published, with a password); Adm owns PG (a published page); C owns
 * C1 (published). Each role holds core's default primitive capabilities
 * that map_meta_cap() asks for on posts and pages, plus the plugin's
 * default map (PostQuality_Features::capabilities()). current_user_can()
 * maps `edit_post` and `read_post` the way WordPress 7.1.4 does
 * (wp-includes/capabilities.php, lines cited at the stub).
 *
 * Each row goes through the route as registered, the way
 * WP_REST_Server::respond_to_request() runs it (class-wp-rest-server.php
 * L1266): the argument defaults, the permission_callback (false answers
 * rest_forbidden, 403 for a signed-in user and 401 without one:
 * rest_authorization_required_code(), rest-api.php L1438), then the
 * callback. A run row also reads what the route left behind: the webhook
 * calls, the stored rows, the quota meta.
 *
 * Row labels: [fix] rows hold only with the bug 153 fix, so they fail on
 * 4.0.8 (the plan's proof); [kept] rows hold on both.
 */

date_default_timezone_set('UTC');

define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');

$GLOBALS['tw'] = [
    'user'      => 0,  // the current user's id; 0 = nobody signed in (n8n's callbacks)
    'extra'     => [], // user id => capabilities granted beyond the role (a Roles-tab grant)
    'user_meta' => [], // user id => [key => value] (the quota)
    'webhook'   => [], // every wp_remote_post() body, decoded
    'options'   => [],
];
$GLOBALS['pqm_routes'] = [];

/* ─── The world: users, roles and posts ─────────────────────────────── */

$GLOBALS['users'] = [11 => 'author', 12 => 'author', 13 => 'editor', 14 => 'administrator', 15 => 'contributor'];
/* Core's default primitive capabilities on posts and pages (populate_roles()); the plugin's map is added after the load. */
$GLOBALS['role_caps'] = [
    'administrator' => ['read', 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_pages', 'edit_others_pages', 'edit_published_pages'],
    'editor'        => ['read', 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_pages', 'edit_others_pages', 'edit_published_pages'],
    'author'        => ['read', 'edit_posts', 'edit_published_posts'],
    'contributor'   => ['read', 'edit_posts'],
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

/* ─── wpdb: queued answers, recorded inserts ────────────────────────── */
class PQM_Stub_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $results_queue = []; // rows returned by successive get_results()
    public $var_queue = [];     // values returned by successive get_var(), null once empty
    public $inserted = [];      // every insert()'s data
    public $insert_id = 0;
    public $deleted = [];       // every delete(): ['where' => ...] (PQM-52)
    public $reads = 0;          // get_results() + get_var() calls
    public function prepare($sql, ...$args) { return $sql; }
    public function get_results($sql, $output = ARRAY_A) { $this->reads++; return array_shift($this->results_queue) ?: []; }
    public function get_var($sql) { $this->reads++; return array_shift($this->var_queue); }
    public function delete($table, $where, $format = null) { $this->deleted[] = ['table' => $table, 'where' => $where, 'format' => $format]; return 3; }
    public function insert($table, $data, $format = null) { $this->inserted[] = $data; $this->insert_id = count($this->inserted); return 1; }
}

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

/** A stored review row of `$post_id`, as $wpdb returns it. */
function stored_row(int $post_id): array {
    return ['id' => '1', 'post_id' => (string) $post_id, 'command' => 'review', 'overall_score' => '64', 'status' => 'needs_revision',
        'result_data' => '{"top_edits":["Quote of the post body"]}', 'reviewed_at' => '2026-12-01 09:00:00', 'created_at' => '2026-12-01 09:00:00'];
}

function reviews(int $post_id): array {
    $GLOBALS['wpdb']->results_queue = [[stored_row($post_id)]];
    return dispatch('/reviews/(?P<post_id>\d+)', ['post_id' => (string) $post_id]);
}

function score(string $slug): array {
    return dispatch('/post-score', ['slug' => $slug]);
}

$who = [11 => 'A', 12 => 'B', 13 => 'E', 14 => 'Adm', 15 => 'C'];

/* ─── POST /trigger-review ──────────────────────────────────────────── */

echo "Run own post\n";
foreach (['A1', 'A2'] as $p) {
    as_user(11);
    [$status, $data] = run($ID[$p]);
    check("[kept] A runs review on $p → 200, started", $status === 200 && ($data['success'] ?? null) === true);
    check("[kept] A on $p: one webhook call for $p, one processing row, one AI action spent (gate, quota, webhook, row as on 4.0.8)",
        count($GLOBALS['tw']['webhook']) === 1 && ($GLOBALS['tw']['webhook'][0]['post_id'] ?? 0) === $ID[$p]
        && count($GLOBALS['wpdb']->inserted) === 1 && $GLOBALS['wpdb']->inserted[0]['status'] === 'processing' && $GLOBALS['wpdb']->inserted[0]['post_id'] === $ID[$p]
        && ($GLOBALS['tw']['user_meta'][11]['postquality_monthly_usage']['count'] ?? 0) === 1);
}
as_user(11, ['postquality_run_paid_agents'], true);
[$status, $data] = run($ID['A1'], 'rewrite');
check('[kept] A with the Roles-tab grant of paid agents, Pro licensed, runs Rewrite on A1 → 200, one webhook call',
    $status === 200 && ($data['success'] ?? null) === true && count($GLOBALS['tw']['webhook']) === 1);

echo "Run another author's post\n";
foreach (['P1', 'P2'] as $p) {
    foreach (['review', 'takeaways', 'score', 'apply'] as $command) {
        as_user(11);
        [$status, $code] = run($ID[$p], $command);
        check("[fix] A runs $command on $p → 403 rest_forbidden, nothing sent, stored or spent", $status === 403 && $code === 'rest_forbidden' && nothing_spent());
    }
    foreach (['rewrite', 'sources', 'seo', 'audit'] as $command) {
        as_user(11, ['postquality_run_paid_agents'], true);
        [$status, $code] = run($ID[$p], $command);
        check("[fix] A (paid agents granted, Pro licensed) runs $command on $p → 403 rest_forbidden, nothing sent or stored", $status === 403 && $code === 'rest_forbidden' && nothing_spent());
    }
}

echo "Editor or Administrator\n";
foreach ([13, 14] as $u) {
    foreach (['P1', 'P2'] as $p) {
        as_user($u);
        [$status, $data] = run($ID[$p]);
        check("[kept] {$who[$u]} runs review on $p → 200, one webhook call, one processing row",
            $status === 200 && ($data['success'] ?? null) === true && count($GLOBALS['tw']['webhook']) === 1 && count($GLOBALS['wpdb']->inserted) === 1);
    }
}

echo "A page\n";
as_user(13);
[$status, $code] = run($ID['PG']);
check('[fix] E runs review on the page PG → 404 pqm_invalid_post, no webhook call, no row', $status === 404 && $code === 'pqm_invalid_post' && nothing_spent());
check('[kept] E may edit PG (core\'s answer), so the refusal is the post type, not the right', current_user_can('edit_post', $ID['PG']));

echo "Missing post\n";
foreach ([11, 13] as $u) {
    as_user($u);
    [$status, $code] = run(MISSING_POST);
    check("[fix] {$who[$u]} runs review on a post that does not exist → 403 rest_forbidden (was 404), nothing spent", $status === 403 && $code === 'rest_forbidden' && nothing_spent());
}

echo "A role granted Run that cannot edit the post\n";
as_user(15, ['postquality_run_free_agents']);
[$status, $code] = run($ID['C1']);
check('[fix] C granted Run Review and Key Takeaways, on their own published C1 → 403 rest_forbidden (core: edit_published_posts), nothing spent',
    $status === 403 && $code === 'rest_forbidden' && nothing_spent());

echo "Run a draft (PQM-46)\n";
/** The post as it is stored, to prove a run leaves it as it was. */
$snapshot = static fn(int $id): string => serialize(get_object_vars($GLOBALS['posts'][$id]));
foreach ([[11, 'D1'], [13, 'D1'], [14, 'D1'], [13, 'D2'], [14, 'D2'], [12, 'D2']] as [$u, $p]) {
    as_user($u);
    $before = $snapshot($ID[$p]);
    [$status, $data] = run($ID[$p]);
    check("[draft] {$who[$u]} runs review on the draft $p → 200, started", $status === 200 && ($data['success'] ?? null) === true);
    check("[draft] {$who[$u]} on $p: one webhook call for the draft, with its title and text, one processing row, one AI action spent",
        count($GLOBALS['tw']['webhook']) === 1 && ($GLOBALS['tw']['webhook'][0]['post_id'] ?? 0) === $ID[$p]
        && ($GLOBALS['tw']['webhook'][0]['command'] ?? '') === 'review' && ($GLOBALS['tw']['webhook'][0]['title'] ?? '') === "Post $p"
        && ($GLOBALS['tw']['webhook'][0]['content'] ?? '') === "The body of $p."
        && count($GLOBALS['wpdb']->inserted) === 1 && $GLOBALS['wpdb']->inserted[0]['status'] === 'processing'
        && ($GLOBALS['tw']['user_meta'][$u]['postquality_monthly_usage']['count'] ?? 0) === ($u === 13 || $u === 14 ? 0 : 1));
    check("[draft] {$who[$u]} on $p: the draft is untouched (status, title, content, slug, author)", $snapshot($ID[$p]) === $before && $GLOBALS['posts'][$ID[$p]]->post_status === 'draft');
}
as_user(11);
[$status, $code] = run($ID['D2']);
check('[draft] A runs review on B\'s draft D2 → 403 rest_forbidden, nothing sent, stored or spent', $status === 403 && $code === 'rest_forbidden' && nothing_spent());
as_user(12);
[$status, $code] = run($ID['D1']);
check('[draft] B (another Author) runs review on A\'s draft D1 → 403 rest_forbidden, nothing sent, stored or spent', $status === 403 && $code === 'rest_forbidden' && nothing_spent());
as_user(15, ['postquality_run_free_agents']);
$GLOBALS['posts'][$ID['D1']]->post_author = '15'; // a Contributor's own draft (core: edit_posts), run capability granted
[$status, $data] = run($ID['D1']);
check('[draft] C, granted Run, runs review on their own draft → 200 (core\'s edit_post decides, as for a pending post)', $status === 200 && ($data['success'] ?? null) === true);
$GLOBALS['posts'][$ID['D1']]->post_author = '11';
as_user(15);
[$status, $code] = run($ID['D1']);
check('[draft] C without any plugin capability → 403 rest_forbidden, nothing spent', $status === 403 && $code === 'rest_forbidden' && nothing_spent());

echo "No notification for a draft\n";
foreach (['D1' => '', 'A1' => 'https://chat.example/hook', 'A2' => 'https://chat.example/hook'] as $p => $expected) {
    as_user(11);
    $GLOBALS['tw']['options']['postquality_settings']['notification_url'] = 'https://chat.example/hook';
    [$status] = run($ID[$p]);
    check("[draft] A runs review on $p with a notification address saved → the payload's notification_url is " . var_export($expected, true),
        $status === 200 && ($GLOBALS['tw']['webhook'][0]['notification_url'] ?? null) === $expected);
}

echo "Another command on a draft\n";
foreach (['takeaways', 'sources', 'seo', 'audit', 'rewrite', 'score', 'apply'] as $command) {
    as_user(11, ['postquality_run_paid_agents'], true);
    [$status, $code] = run($ID['D1'], $command);
    check("[draft] A (paid agents granted, Pro licensed) runs $command on the draft D1 → 400 pqm_review_only_on_draft, nothing sent, stored or spent, the draft untouched",
        $status === 400 && $code === 'pqm_review_only_on_draft' && nothing_spent() && $GLOBALS['posts'][$ID['D1']]->post_status === 'draft');
}
foreach (['A1', 'A2'] as $p) {
    as_user(11);
    [$status, $data] = run($ID[$p], 'takeaways');
    check("[kept] takeaways on $p (published, pending) still runs → 200, one webhook call", $status === 200 && ($data['success'] ?? null) === true && count($GLOBALS['tw']['webhook']) === 1);
}

echo "A draft with nothing to read\n";
foreach (['D3' => 'no text (an empty paragraph block)', 'D4' => 'no title'] as $p => $why) {
    as_user(11);
    [$status, $code] = run($ID[$p]);
    check("[draft] A runs review on $p, $why → 400 pqm_draft_empty, nothing sent, stored or spent", $status === 400 && $code === 'pqm_draft_empty' && nothing_spent());
}

echo "Statuses that stay refused\n";
foreach (['AD' => 'auto-draft', 'FU' => 'future', 'PV' => 'private'] as $p => $label) {
    as_user(11);
    [$status, $code] = run($ID[$p]);
    check("[draft] A runs review on a $label post → 404 pqm_invalid_post, nothing sent, stored or spent", $status === 404 && $code === 'pqm_invalid_post' && nothing_spent());
}

/* ─── GET /reviews/{post_id} ────────────────────────────────────────── */

echo "Reviews the user cannot read\n";
as_user(11);
[$status, $code] = reviews($ID['P2']);
check('[fix] A asks the reviews of P2 (another author\'s pending post) → 403 rest_forbidden, no row read', $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->reads === 0);

/* PQM-69: an Author reads the reviews of their own posts only; the full matrix is own-posts-harness.php. */
as_user(11);
[$status, $code] = reviews($ID['P1']);
check('[PQM-69] A asks the reviews of P1 (another author\'s published post) → 403 rest_forbidden, no row read', $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->reads === 0);

echo "Reviews the user can read\n";
foreach ([[11, 'A1'], [11, 'A2'], [13, 'P2'], [14, 'P2'], [13, 'A1'], [14, 'PG']] as [$u, $p]) {
    as_user($u);
    [$status, $rows] = reviews($ID[$p]);
    check("[kept] {$who[$u]} asks the reviews of $p → 200 with the rows", $status === 200 && is_array($rows) && count($rows) === 1 && $rows[0]['post_id'] === (string) $ID[$p]);
}

echo "Reviews of a draft (PQM-46)\n";
as_user(11);
[$status, $code] = reviews($ID['D2']);
check('[draft] A asks the reviews of B\'s draft D2 → 403 rest_forbidden, no row read', $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->reads === 0);
as_user(12);
[$status, $code] = reviews($ID['D1']);
check('[draft] B asks the reviews of A\'s draft D1 → 403 rest_forbidden, no row read', $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->reads === 0);
foreach ([[11, 'D1'], [12, 'D2'], [13, 'D1'], [13, 'D2'], [14, 'D2']] as [$u, $p]) {
    as_user($u);
    [$status, $rows] = reviews($ID[$p]);
    check("[draft] {$who[$u]} asks the reviews of the draft $p → 200 with the rows", $status === 200 && is_array($rows) && count($rows) === 1 && $rows[0]['post_id'] === (string) $ID[$p]);
}
as_user(0);
[$status, $code] = reviews($ID['D1']);
check('[draft] nobody signed in asks the reviews of the draft D1 → 401 rest_forbidden, no row read', $status === 401 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->reads === 0);

echo "A draft is not found by slug\n";
as_user(11);
[$status, $code] = score('d1');
check('[draft] A asks /post-score for their own draft D1 → 404 (the lookup takes published and pending posts only)', $status === 404);

echo "Reviews of a protected post\n";
as_user(11);
[$status, $code] = reviews($ID['P3']);
check('[fix] A asks the reviews of P3 (published, with a password) → 403 rest_forbidden, no row read', $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->reads === 0);
foreach ([13, 14, 12] as $u) {
    as_user($u);
    [$status, $rows] = reviews($ID['P3']);
    check("[kept] {$who[$u]} asks the reviews of P3 → 200 with the rows", $status === 200 && is_array($rows) && count($rows) === 1);
}

/* ─── GET /post-score ───────────────────────────────────────────────── */

echo "Protected content\n";
as_user(11);
[$status, $code] = score('p3');
check('[fix] A asks /post-score for P3 → 404 pqm_not_found (PQM-69: the same answer as for a slug that does not exist), no content, no excerpt', $status === 404 && $code === 'pqm_not_found');

echo "Protected content, editors\n";
foreach ([13, 14, 12] as $u) {
    as_user($u);
    [$status, $data] = score('p3');
    check("[kept] {$who[$u]} asks /post-score for P3 → 200 with the content", $status === 200 && ($data['content'] ?? '') === 'The body of P3.'
        && ($data['content_html'] ?? '') === '<p>The body of P3.</p>' && ($data['excerpt'] ?? '') === 'The body of P3.');
}

echo "/post-score, other posts\n";
as_user(11);
[$status, $data] = score('p1');
$code = $data;
check('[PQM-69] A asks /post-score for P1 (another author\'s published post) → 404 pqm_not_found', $status === 404 && $code === 'pqm_not_found');
[$status, $code] = score('p2');
check('[PQM-69] A asks /post-score for P2 → 404 pqm_not_found', $status === 404 && $code === 'pqm_not_found');
foreach ([[11, 'A1'], [11, 'A2'], [13, 'P1'], [13, 'P2']] as [$u, $p]) {
    as_user($u);
    [$status, $data] = score(strtolower($p));
    check("[kept] {$who[$u]} asks /post-score for $p → 200 with the content", $status === 200 && ($data['content'] ?? '') === "The body of $p.");
}

/* ─── POST /save-review and POST /ping/{id}: n8n's callbacks ────────── */

$save = static fn(int $post_id, array $headers = []): array => dispatch('/save-review', ['post_id' => $post_id, 'command' => 'review', 'overall_score' => 95, 'status' => 'ship', 'result' => ['summary' => 'Invented']], $headers);
$ping_id = 'abcdefghij0123456789';
$ping = static function (array $headers) use ($ping_id): array {
    $GLOBALS['tw']['options'][PostQuality_Admin::PING_OPTION] = ['id' => $ping_id, 'at' => time()];
    return dispatch('/ping/(?P<id>[A-Za-z0-9]{20})', ['id' => $ping_id], $headers);
};

echo "n8n's token\n";
as_user(0);
[$status, $data] = $save($ID['P2'], ['X-PQM-Token' => TOKEN]);
check('[kept] no user, the site\'s X-PQM-Token: /save-review for P2 → 201, one row stored', $status === 201 && ($data['success'] ?? null) === true
    && count($GLOBALS['wpdb']->inserted) === 1 && $GLOBALS['wpdb']->inserted[0]['post_id'] === $ID['P2']);
as_user(0);
[$status, $data] = $ping(['X-PQM-Token' => TOKEN]);
check('[kept] no user, the site\'s X-PQM-Token: /ping/{id} for the pending test → 200, marked received', $status === 200 && $data === ['ok' => true]
    && ($GLOBALS['tw']['options'][PostQuality_Admin::PING_OPTION]['state'] ?? '') === 'received');

echo "Signed in, no token\n";
foreach ([[11, 'P1'], [11, 'A1'], [13, 'P1']] as [$u, $p]) {
    as_user($u);
    [$status, $code] = $save($ID[$p]);
    check("[fix] {$who[$u]} signed in, no token: /save-review for $p → 403 rest_forbidden, nothing stored", $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->inserted === []);
}
as_user(11);
[$status, $code] = $ping([]);
check('[fix] A signed in, no token: /ping/{id} → 403 rest_forbidden, the pending test marked refused', $status === 403 && $code === 'rest_forbidden'
    && ($GLOBALS['tw']['options'][PostQuality_Admin::PING_OPTION]['state'] ?? '') === 'refused');

echo "Wrong or empty token\n";
foreach (['another token' => 'not-this-sites-token', 'an empty token' => ''] as $label => $token) {
    as_user(0);
    [$status, $code] = $save($ID['P1'], ['X-PQM-Token' => $token]);
    check("[kept] no user, $label: /save-review → refused, rest_forbidden (401 without a user, rest_authorization_required_code()), nothing stored",
        $status === 401 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->inserted === []);
}

/* ─── No plugin capability: the Contributor ─────────────────────────── */

echo "No plugin capability\n";
as_user(15);
[$status, $code] = run($ID['C1']);
check('[kept] C: /trigger-review → 403 rest_forbidden, nothing spent', $status === 403 && $code === 'rest_forbidden' && nothing_spent());
[$status, $code] = reviews($ID['C1']);
check('[kept] C: /reviews → 403 rest_forbidden', $status === 403 && $code === 'rest_forbidden');
[$status, $code] = score('c1');
check('[kept] C: /post-score → 403 rest_forbidden', $status === 403 && $code === 'rest_forbidden');
[$status, $code] = $save($ID['C1']);
check('[kept] C: /save-review without the token → 403 rest_forbidden, nothing stored', $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->inserted === []);

/* ─── GET /posts: the list's flags ──────────────────────────────────── */

/** GET /posts over every post of the world but the page and C1, as the list's queries answer it. */
function list_items(int $user): array {
    as_user($user);
    $rows = [];
    foreach (['A1', 'A2', 'P1', 'P2', 'P3'] as $name) {
        $p = get_post($GLOBALS['ID'][$name]);
        $rows[] = ['post_id' => (string) $p->ID, 'title' => $p->post_title, 'wp_post_status' => $p->post_status,
            'latest_score' => '64', 'latest_status' => 'needs_revision', 'latest_reviewed' => '2026-12-01 09:00:00'];
    }
    $GLOBALS['wpdb']->var_queue     = [count($rows)];        // the count
    $GLOBALS['wpdb']->results_queue = [$rows, [], [], []];   // items, commands, in_flight, counts
    [$status, $data] = dispatch('/posts');
    return [$status, array_column($data['items'] ?? [], null, 'post_id'), $data['viewer'] ?? []];
}

echo "List flags\n";
[$status, $items, $viewer] = list_items(11);
check('[kept] A: GET /posts → 200 listing the five posts, other authors\' pending P2 included', $status === 200 && count($items) === 5 && isset($items[$ID['P2']]));
check('[kept] A: viewer.can_trigger stays true', ($viewer['can_trigger'] ?? null) === true);
foreach ([
    'P2' => [false, false],
    'P1' => [false, true],
    'P3' => [false, false],
    'A1' => [true, true],
    'A2' => [true, true],
] as $name => [$has_link, $can_read]) {
    $item = $items[$ID[$name]];
    check("[kept] A: $name's edit_link is " . ($has_link ? 'a link' : 'null'), $has_link ? is_string($item['edit_link']) : $item['edit_link'] === null);
    check("[fix] A: $name's can_read is " . var_export($can_read, true), ($item['can_read'] ?? 'absent') === $can_read);
}
[$status, $items] = list_items(13);
check('[fix] E: every listed post has a link and can_read true, P3 included',
    $status === 200 && count(array_filter($items, static fn($i) => is_string($i['edit_link']) && ($i['can_read'] ?? null) === true)) === 5);

/* ─── DELETE /reviews/{post_id} (PQM-52) ────────────────────────────── */

function delete_results(int $post_id): array {
    return dispatch('/reviews/(?P<post_id>\d+)', ['post_id' => (string) $post_id], [], 'DELETE');
}
/** The one delete the route made: the post it named, or null when nothing was deleted. */
function deleted_post(): ?int {
    $d = $GLOBALS['wpdb']->deleted;
    return count($d) === 1 && $d[0]['where'] === ['post_id' => $d[0]['where']['post_id']] && $d[0]['format'] === ['%d'] ? $d[0]['where']['post_id'] : null;
}

echo "Delete results: allowed\n";
foreach ([[11, 'A1'], [11, 'A2'], [12, 'P1'], [13, 'P1'], [13, 'P2'], [13, 'P3'], [14, 'P1'], [14, 'PG'], [11, 'D1'], [11, 'PV'], [13, 'D2']] as [$u, $p]) { // D1, PV, D2: a draft or private post's results (PQM-46 stores them)
    as_user($u);
    [$status, $data] = delete_results($ID[$p]);
    check("{$who[$u]} deletes the results of $p (may edit it) → 200, { deleted: 3 }, only that post's rows (post_id {$ID[$p]})",
        $status === 200 && ($data['deleted'] ?? null) === 3 && deleted_post() === $ID[$p]);
}

echo "Delete results: refused\n";
foreach ([[11, 'P1'], [11, 'P2'], [11, 'P3'], [11, 'PG'], [15, 'C1'], [15, 'A1'], [11, 'D2'], [15, 'D1']] as [$u, $p]) {
    as_user($u);
    [$status, $code] = delete_results($ID[$p]);
    check("{$who[$u]} deletes the results of $p (may not edit it) → 403 rest_forbidden, nothing deleted", $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->deleted === []);
}
as_user(14);
[$status, $code] = delete_results(MISSING_POST);
check('Adm, a post that does not exist → 403, nothing deleted', $status === 403 && $GLOBALS['wpdb']->deleted === []);

echo "Delete results: the view-reviews capability\n";
$kept = $GLOBALS['role_caps']['author'];
$GLOBALS['role_caps']['author'] = array_values(array_diff($kept, ['postquality_view_reviews']));
as_user(11);
[$status, $code] = delete_results($ID['A1']);
check("A without postquality_view_reviews (revoked) deletes the results of the own post A1 → 403, nothing deleted", $status === 403 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->deleted === []);
$GLOBALS['role_caps']['author'] = $kept;

echo "Delete results: no user (a missing or wrong REST nonce reaches the route as nobody)\n";
as_user(0);
[$status, $code] = delete_results($ID['A1']);
check('nobody signed in (core drops the user when the nonce is wrong) → 401 rest_forbidden, nothing deleted', $status === 401 && $code === 'rest_forbidden' && $GLOBALS['wpdb']->deleted === []);

echo "Delete results: the check runs before the callback\n";
as_user(11);
$wpdb_before = $GLOBALS['wpdb'];
delete_results($ID['P1']);
check('a refused request reads and writes nothing (no query at all)', $GLOBALS['wpdb']->reads === 0 && $GLOBALS['wpdb']->deleted === [] && $GLOBALS['wpdb']->inserted === []);

harness_exit();
