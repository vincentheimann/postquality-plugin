<?php
/**
 * PQM-30 harness: "Your posts" on the Dashboard — the server-side scope of
 * GET post-quality/v1/posts?mine=1 and the two-author flag of GET /dashboard.
 *
 * The wpdb here is a small in-memory world: its prepare() fills the
 * placeholders for real, and its get_results() applies the `p.post_author = N`
 * and the successful-review conditions it finds in the SQL to a fixture of
 * posts. So "an author never receives another's post" is proven through the
 * real callback and the real SQL text, not by asserting on a string alone.
 *
 * Rows: mine=1 returns only the signed-in user's posts; no request value
 * (author, author_id, user_id, user, mine=<id>) can name another person;
 * the editor sees their own posts only, never the whole blog; `reviewed`
 * drops failed and never-reviewed posts; next_step is the first top edit of
 * the latest successful review and exists only on `mine` requests; a request
 * without `mine` keeps its answer byte for byte; the paging of the priority
 * sort (bug 179) holds with `mine`; the two-author flag is a yes or no.
 */

date_default_timezone_set('UTC'); // deterministic latest_reviewed_display assertions

define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');
define('WEEK_IN_SECONDS', 7 * 86400);
define('DAY_IN_SECONDS', 86400); // PQM-47's `updated` window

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
/* tw.protected: posts with a password, whose content (and reviews) a viewer without edit_post may not read (bug 153). */
function get_post($id) { return (object) ['ID' => (int) $id, 'post_author' => '1', 'post_type' => 'post', 'post_status' => 'publish', 'post_password' => in_array((int) $id, $GLOBALS['tw']['protected'] ?? [], true) ? 'secret' : '']; }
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


/* ─── An in-memory wpdb: real prepare(), a filter over fixture posts ──── */
class PQM_World_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $sql_log = [];
    public $authors_in_blog = 2; // what the two-author query answers
    /** @var array[] fixture posts: ID, post_author, title, status (latest review), score, top_edits, wp_status */
    public $fixture = [];
    public function esc_like($t) { return addcslashes($t, '_%\\'); }
    public function prepare($sql, ...$args) {
        $i = 0;
        return preg_replace_callback('/%[ds]/', function ($m) use (&$i, $args) {
            $v = $args[$i++];
            return $m[0] === '%d' ? (string) (int) $v : "'" . addslashes((string) $v) . "'";
        }, $sql);
    }
    public function get_results($sql, $output = ARRAY_A) {
        $this->sql_log[] = $sql;
        $flat = preg_replace('/\s+/', ' ', $sql);
        if (strpos($flat, 'SELECT p.ID AS post_id') !== false) {
            return $this->items($flat);
        }
        if (strpos($flat, 'SELECT lr.post_id, lr.result_data') !== false) {
            preg_match('/lr\.post_id IN \(([\d,]+)\)/', $flat, $m);
            $ids = array_map('intval', explode(',', $m[1]));
            $rows = [];
            foreach ($this->fixture as $p) {
                if (in_array($p['ID'], $ids, true) && in_array($p['status'], ['ship', 'needs_revision', 'major_revision'], true)) {
                    $rows[] = ['post_id' => (string) $p['ID'], 'result_data' => json_encode(['top_edits' => $p['top_edits']])];
                }
            }
            return $rows;
        }
        return []; // commands, in_flight, counts: nothing for these rows
    }
    public function get_var($sql) {
        $this->sql_log[] = $sql;
        if (strpos($sql, 'SELECT DISTINCT post_author') !== false) { return $this->authors_in_blog; }
        return 0;
    }
    private function items(string $flat): array {
        $rows = $this->fixture;
        if (preg_match('/p\.post_author = (\d+)/', $flat, $m)) {
            $rows = array_filter($rows, fn($p) => $p['post_author'] === (int) $m[1]);
        }
        if (strpos($flat, "lr.status IN ('ship','needs_revision','major_revision')") !== false) {
            $rows = array_filter($rows, fn($p) => in_array($p['status'], ['ship', 'needs_revision', 'major_revision'], true));
        }
        $rows = array_values($rows);
        $rank = ['error' => 1, 'major_revision' => 2, 'needs_revision' => 3, '' => 4, 'ship' => 5];
        usort($rows, fn($a, $b) => [$rank[$a['status']] ?? 99, $a['ID']] <=> [$rank[$b['status']] ?? 99, $b['ID']]);
        preg_match('/LIMIT (\d+) OFFSET (\d+)/', $flat, $l);
        $rows = array_slice($rows, (int) $l[2], (int) $l[1]);
        return array_map(fn($p) => [
            'post_id' => (string) $p['ID'], 'title' => $p['title'], 'slug' => 's' . $p['ID'], 'post_author' => (string) $p['post_author'],
            'post_date_gmt' => '2026-12-01 09:00:00', 'modified_gmt' => '2026-12-02 09:00:00', 'post_type' => 'post', 'wp_post_status' => 'publish',
            'latest_score' => $p['score'], 'latest_status' => $p['status'], 'latest_reviewed' => $p['score'] === null ? null : '2026-12-03 09:00:00', 'latest_command' => 'review',
        ], $rows);
    }
}

require __DIR__ . '/lib/wp-stubs.php';
require dirname(__DIR__, 2) . '/postquality/postquality.php';

/* Posts: user 42 (the viewer, an Author) wrote 1-4; user 7 wrote 5-6 (a second author). */
function post(int $id, int $author, string $status, ?string $score, array $edits = []): array {
    return ['ID' => $id, 'post_author' => $author, 'title' => "Post $id", 'status' => $status, 'score' => $score, 'top_edits' => $edits, 'wp_status' => 'publish'];
}
function world(): PQM_World_WPDB {
    global $wpdb;
    $wpdb = new PQM_World_WPDB();
    $wpdb->fixture = [
        post(1, 42, 'needs_revision', '58', ['Open with the reader\'s question', 'Cut the second paragraph', 'Add a source']),
        post(2, 42, 'ship', '90', ['Try a closing question']),
        post(3, 42, 'error', '0', ['never shown: the run failed']),
        post(4, 42, '', null),
        post(5, 7, 'major_revision', '30', ['Seven\'s private next step']),
        post(6, 7, 'ship', '85', ['Another of seven']),
    ];
    return $wpdb;
}
function ids(array $data): array { return array_column($data['items'], 'post_id'); }
function sorted_ids(array $data): array { $i = ids($data); sort($i); return $i; }
function posts_with(array $params): array {
    $res = PostQuality_REST_API::list_posts_callback(new WP_REST_Request($params));
    return $res->get_data();
}

$GLOBALS['tw']['caps'] = ['postquality_view_reviews', 'postquality_run_free_agents', 'read'];
PostQuality_REST_API::register_routes();
$ns = POSTQUALITY_REST_NAMESPACE;
$args = $GLOBALS['pqm_routes'][$ns . '/posts']['args'] ?? [];

echo "The arguments\n";
check('`mine` is a boolean argument', ($args['mine']['type'] ?? '') === 'boolean');
check('`reviewed` is a boolean argument', ($args['reviewed']['type'] ?? '') === 'boolean');
check('PQM-30 adds no argument naming a user: author_id, user_id, user, authors do not exist on /posts (PQM-47\'s `author` is the only one, and `mine` replaces it)',
    !array_intersect(['author_id', 'user_id', 'user', 'authors'], array_keys($args)) && ($args['author']['type'] ?? '') === 'integer');

echo "mine=1: the viewer's own posts only\n";
world();
$d = posts_with(['mine' => '1', 'per_page' => 100]);
check('an Author (user 42) gets posts 1-4 and none of user 7\'s', sorted_ids($d) === [1, 2, 3, 4] && !array_intersect(ids($d), [5, 6]));
check('the SQL carries the prepared current user id (42)', strpos(implode(' ', $wpdb->sql_log), 'p.post_author = 42') !== false);

foreach ([['author' => 7], ['author' => '7'], ['author_id' => 7], ['user_id' => 7], ['user' => 7], ['mine' => 7], ['mine' => '7'], ['post_author' => 7]] as $extra) {
    world();
    $d = posts_with($extra + ['mine' => '1', 'per_page' => 100]);
    $label = json_encode($extra + ['mine' => '1']);
    $sql = implode(' ', $wpdb->sql_log);
    check("a request value $label cannot reach user 7's posts", !array_intersect(ids($d), [5, 6]) && sorted_ids($d) === [1, 2, 3, 4]
        && strpos($sql, 'p.post_author = 7') === false && strpos(json_encode($d), 'private next step') === false);
}

echo "mine=1 and author=7 together (PQM-47's filter): `mine` wins on the server\n";
world();
$d = posts_with(['author' => 7, 'mine' => 'true', 'reviewed' => '1', 'per_page' => 100]);
check('the answer is the viewer\'s reviewed posts (1, 2), no row and no next step of user 7', sorted_ids($d) === [1, 2]
    && !in_array(7, array_column($d['items'], 'author_id'), true) && strpos(json_encode($d), 'Another of seven') === false);
check('without mine, an Editor\'s author=7 still narrows to user 7 (PQM-47 unchanged) and carries no next_step', (function () {
    $GLOBALS['tw']['caps'][] = 'edit_others_posts'; // PQM-69: only a viewer of every author's posts may name an author
    world();
    $d = posts_with(['author' => 7, 'per_page' => 100]);
    array_pop($GLOBALS['tw']['caps']);
    return sorted_ids($d) === [5, 6] && !array_key_exists('next_step', $d['items'][0]);
})());

echo "mine=1 with no signed-in user\n";
$GLOBALS['tw']['user_id'] = 0;
world();
$d = posts_with(['mine' => '1', 'per_page' => 100]);
check('user 0 gets an empty list (author 0 would mean every author) and no query of the posts', $d['items'] === [] && $d['total'] === 0
    && !array_filter($wpdb->sql_log, fn($s) => strpos($s, 'SELECT p.ID AS post_id') !== false));
$GLOBALS['tw']['user_id'] = 42;

echo "mine=1 as another person, an Editor (user 9)\n";
$GLOBALS['tw']['user_id'] = 9;
$GLOBALS['tw']['caps'] = ['postquality_view_reviews', 'postquality_run_free_agents', 'postquality_run_paid_agents', 'edit_others_posts', 'edit_published_posts', 'read'];
world();
$d = posts_with(['mine' => '1', 'per_page' => 100]);
check('an Editor who wrote nothing gets an empty list, not the blog\'s posts', ids($d) === [] && $d['items'] === []);
$wpdb->fixture[] = post(8, 9, 'needs_revision', '61', ['The Editor\'s own step']);
$d = posts_with(['mine' => '1', 'per_page' => 100]);
check('an Editor gets their own post (8) only, though they may edit everyone\'s', ids($d) === [8]);
$d = posts_with(['per_page' => 100]);
check('without mine, the Editor\'s list stays the whole blog (the existing behaviour)', count($d['items']) === 7);
$GLOBALS['tw']['user_id'] = 42;
$GLOBALS['tw']['caps'] = ['postquality_view_reviews', 'postquality_run_free_agents', 'read'];

echo "mine=0 and absent: the list is as before\n";
$GLOBALS['tw']['caps'][] = 'edit_others_posts'; // PQM-69: the whole blog is an Editor's list; an Author's is their own (own-posts-harness.php)
foreach ([[], ['mine' => '0'], ['mine' => 'false']] as $p) {
    world();
    $d = posts_with($p + ['per_page' => 100]);
    check('mine ' . json_encode($p) . ': every post, no next_step key, no author filter in the SQL',
        count($d['items']) === 6 && !array_key_exists('next_step', $d['items'][0]) && strpos(implode(' ', $wpdb->sql_log), 'post_author =') === false);
}

array_pop($GLOBALS['tw']['caps']);

echo "reviewed=1: only posts whose latest review succeeded\n";
world();
$d = posts_with(['mine' => '1', 'reviewed' => '1', 'per_page' => 100]);
check('failed run (3) and never reviewed (4) are left out; 1 and 2 stay', ids($d) === [1, 2]);

echo "next_step\n";
world();
$d = posts_with(['mine' => '1', 'reviewed' => '1', 'orderby' => 'priority', 'per_page' => 5]);
check('the first top edit of the latest review', $d['items'][0]['next_step'] === 'Open with the reader\'s question');
check('a shipped post shows its own first edit', $d['items'][1]['next_step'] === 'Try a closing question');
check('the next step of another author\'s post is nowhere in the answer', strpos(json_encode($d), 'private next step') === false && strpos(json_encode($d), 'Another of seven') === false);
check('the list is in priority order, most to gain first (needs_revision before ship)', ids($d) === [1, 2]);

echo "next_step only where the viewer may read the post today\n";
world();
$GLOBALS['tw']['protected'] = [1];
$d = posts_with(['mine' => '1', 'reviewed' => '1', 'orderby' => 'priority', 'per_page' => 5]);
$step_sql = implode(' ', array_filter($wpdb->sql_log, fn($s) => strpos($s, 'lr.result_data') !== false));
check('a protected own post the viewer may not edit: listed, can_read false, next_step empty, its review text nowhere',
    ids($d) === [1, 2] && $d['items'][0]['can_read'] === false && $d['items'][0]['next_step'] === ''
    && strpos(json_encode($d), 'reader') === false && $d['items'][1]['next_step'] === 'Try a closing question');
check('the step query reads only the readable ids, in one prepared IN list', strpos($step_sql, 'lr.post_id IN (2)') !== false
    && count(array_filter($wpdb->sql_log, fn($s) => strpos($s, 'lr.result_data') !== false)) === 1);
$GLOBALS['tw']['protected'] = [];

echo "other arguments cannot widen mine=1\n";
foreach ([['post_id' => 5], ['search' => 'Post'], ['editable' => '1'], ['status' => 'major_revision'], ['updated' => '30d']] as $extra) {
    world();
    $d = posts_with($extra + ['mine' => '1', 'per_page' => 100]);
    check('mine=1 with ' . json_encode($extra) . ': every posts query carries author 42, no post of user 7 and no step of theirs', !array_intersect(ids($d), [5, 6])
        && !array_filter($wpdb->sql_log, fn($s) => strpos($s, 'SELECT p.ID AS post_id') !== false && strpos($s, 'p.post_author = 42') === false)
        && strpos(json_encode($d), 'private next step') === false && strpos(json_encode($d), 'Another of seven') === false);
}

echo "one step query per request, never one per row\n";
world();
posts_with(['mine' => '1', 'per_page' => 100]);
check('four own rows, one result_data query', count(array_filter($wpdb->sql_log, fn($s) => strpos($s, 'lr.result_data') !== false)) === 1);

echo "paging with mine (bug 179)\n";
world();
$wpdb->fixture = [];
for ($i = 1; $i <= 7; $i++) { $wpdb->fixture[] = post($i, 42, 'needs_revision', '50', ["Step $i"]); }
$wpdb->fixture[] = post(20, 7, 'needs_revision', '50', ['x']);
$seen = [];
foreach ([1, 2, 3] as $page) {
    $d = posts_with(['mine' => '1', 'reviewed' => '1', 'orderby' => 'priority', 'per_page' => 3, 'page' => $page]);
    $seen = array_merge($seen, ids($d));
}
check('three pages of 3 list each own post once, in order, and never post 20', $seen === [1, 2, 3, 4, 5, 6, 7]);

echo "The two-author flag on GET /dashboard\n";
world();
$GLOBALS['tw']['options'] = site_options(['postquality_settings' => ['n8n_webhook_url' => 'https://n8n.example/webhook']]);
$r = PostQuality_REST_API::dashboard_callback()->get_data();
check('two authors: multi_author is true', $r['multi_author'] === true);
$wpdb->authors_in_blog = 1;
$r = PostQuality_REST_API::dashboard_callback()->get_data();
check('one author: multi_author is false', $r['multi_author'] === false);
check('the flag is a bare boolean: no name, id or count beside it',
    is_bool($r['multi_author']) && strpos(json_encode($r), '"authors"') === false);
$q = implode(' ', array_filter($wpdb->sql_log, fn($s) => strpos($s, 'DISTINCT post_author') !== false));
check('the flag looks at published and pending posts of type post', strpos($q, "post_status IN ('publish', 'pending')") !== false && strpos($q, "post_type = 'post'") !== false);

harness_exit();
