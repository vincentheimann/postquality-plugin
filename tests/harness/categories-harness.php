<?php
/**
 * CLI harness for PQM-40 — the Categories pass (proposals only, Pro build).
 * WP stubs and an in-memory world (posts, categories, term relationships,
 * the reviews table), no WP install. One row per line of the plan's matrix:
 * the matching rules, post selection, the nothing-changes rule, the storage
 * the stories PQM-63 and PQM-64 read (a new row for a re-read post, the
 * marker row), the exclusions of every other reader, batching, the time
 * budget, an interrupted pass, the unread post, the gates and the uninstall.
 * No remote call exists in this world: wp_remote_post() and friends are not
 * declared, so any call the pass made would be a fatal error here.
 */

date_default_timezone_set('UTC');
define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');
define('POSTQUALITY_REST_NAMESPACE', 'post-quality/v1');
define('POSTQUALITY_PLUGIN_DIR', dirname(__DIR__, 2) . '/postquality/');
define('POSTQUALITY_VERSION', '4.2.0');

$GLOBALS['tw'] = ['caps' => [], 'options' => []];
$GLOBALS['pqm_routes'] = [];
$GLOBALS['hooks'] = [];
$GLOBALS['writes'] = []; // every write to anything of the site's content: must stay empty

/* ─── The world ──────────────────────────────────────────────────────── */
class World {
    public static $pro = true;
    public static $user_caps = [];            // capability => true, or 'edit_post:ID' => true
    public static $posts = [];                // ID => [ID, post_title, post_content, post_status, post_type, post_password, post_modified, post_name]
    public static $rel = [];                  // post ID => [category ids]
    public static $terms = [];                // term id => ['name', 'slug', 'parent', 'count', 'meta' => [key => value]]
    public static $rows = [];                 // the reviews table: id => row
    public static $next_id = 1;
    public static $nonce_ok = true;
    public static $insert_fails_for = [];     // post ids whose insert fails
    public static $queries = [];
    public static $capture = false;           // true: record every statement and answer it empty (the readers' statements are checked as text)

    public static function reset(): void {
        self::$pro = true; self::$user_caps = []; self::$posts = []; self::$rel = []; self::$terms = [];
        self::$rows = []; self::$next_id = 1; self::$nonce_ok = true; self::$insert_fails_for = []; self::$queries = [];
        $GLOBALS['writes'] = []; $_POST = [];
        PostQuality_Categories::$clock = null;
    }
    public static function post(int $id, string $title, string $content, array $cats = [1], string $status = 'publish', string $type = 'post', string $password = ''): void {
        self::$posts[$id] = ['ID' => (string) $id, 'post_title' => $title, 'post_content' => $content, 'post_status' => $status, 'post_type' => $type, 'post_password' => $password, 'post_modified' => '2026-01-01 00:00:00', 'post_name' => 'p' . $id];
        self::$rel[$id] = $cats;
    }
    public static function term(int $id, string $name, ?string $names = null): void {
        self::$terms[$id] = ['name' => $name, 'slug' => strtolower($name), 'parent' => 0, 'count' => 0, 'meta' => $names === null ? [] : ['postquality_names' => $names]];
    }
    /** Everything a pass must leave as it is. */
    public static function snapshot(): string { return serialize([self::$posts, self::$rel, self::$terms]); }
    public static function rows_of(string $command, ?int $post = null): array {
        return array_values(array_filter(self::$rows, static fn($r) => $r['command'] === $command && ($post === null || (int) $r['post_id'] === $post)));
    }
}

/* ─── wpdb: interprets only the statements the pass and the readers send ── */
class Stub_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $insert_id = 0;
    public function prepare($sql, ...$args) {
        $i = 0;
        return preg_replace_callback('/%[dsi]/', static function ($m) use (&$i, $args) {
            $v = $args[$i++];
            return $m[0] === '%d' ? (string) (int) $v : ($m[0] === '%i' ? '`' . $v . '`' : "'" . addslashes((string) $v) . "'");
        }, $sql);
    }
    public function get_results($sql, $output = null) {
        World::$queries[] = $sql;
        if (World::$capture) { return []; }
        // Post selection: the conditions in the statement are the ones applied, so a dropped one shows up as a leaked draft.
        if (str_contains($sql, 'FROM wp_posts')) {
            $rows = array_values(World::$posts);
            if (str_contains($sql, "post_type = 'post'")) { $rows = array_filter($rows, static fn($p) => $p['post_type'] === 'post'); }
            if (str_contains($sql, "post_status = 'publish'")) { $rows = array_filter($rows, static fn($p) => $p['post_status'] === 'publish'); }
            if (str_contains($sql, "post_password = ''")) { $rows = array_filter($rows, static fn($p) => $p['post_password'] === ''); }
            if (preg_match('/ID > (\d+)/', $sql, $m)) { $rows = array_filter($rows, static fn($p) => (int) $p['ID'] > (int) $m[1]); }
            if (preg_match('/ID IN \( ([\d,]+) \)/', $sql, $m)) { $ids = explode(',', $m[1]); $rows = array_filter($rows, static fn($p) => in_array($p['ID'], $ids, true)); }
            usort($rows, static fn($a, $b) => (int) $a['ID'] <=> (int) $b['ID']);
            if (preg_match('/LIMIT (\d+)/', $sql, $m)) { $rows = array_slice($rows, 0, (int) $m[1]); }
            return array_values($rows);
        }
        // The latest `categories` row of some posts (the highest id each).
        if (str_contains($sql, 'SELECT r1.post_id, r1.result_data')) {
            preg_match('/post_id IN \( ([\d,]+) \)/', $sql, $m);
            $ids = array_map('intval', explode(',', $m[1]));
            $latest = [];
            foreach (World::$rows as $r) {
                if ($r['command'] === 'categories' && in_array((int) $r['post_id'], $ids, true)) { $latest[(int) $r['post_id']] = $r; }
            }
            return array_map(static fn($r) => ['post_id' => $r['post_id'], 'result_data' => $r['result_data']], array_values($latest));
        }
        // The list: the latest `categories` row per post (post_id > 0), status proposed, ids below the cursor, newest first.
        if (str_contains($sql, 'SELECT r1.id, r1.post_id, r1.result_data')) {
            preg_match('/\( (\d+) = 0 OR r1\.id < (\d+) \)/', $sql, $c);
            preg_match('/LIMIT (\d+)/', $sql, $l);
            $latest = [];
            foreach (World::$rows as $r) {
                if ($r['command'] === 'categories' && (int) $r['post_id'] > 0) { $latest[(int) $r['post_id']] = $r; }
            }
            $rows = array_filter($latest, static fn($r) => $r['status'] === 'proposed' && ((int) $c[1] === 0 || (int) $r['id'] < (int) $c[2]));
            usort($rows, static fn($a, $b) => (int) $b['id'] <=> (int) $a['id']);
            return array_map(static fn($r) => ['id' => $r['id'], 'post_id' => $r['post_id'], 'result_data' => $r['result_data']], array_slice($rows, 0, (int) $l[1]));
        }
        // The readers PostQuality_DB owns: they apply the exclusion only if their statement carries it.
        if (str_contains($sql, 'SELECT * FROM `wp_postquality_reviews` WHERE post_id =')) {
            preg_match('/post_id = (\d+)/', $sql, $m);
            $rows = array_filter(World::$rows, static fn($r) => (int) $r['post_id'] === (int) $m[1]);
            if (str_contains($sql, "command <> 'categories'")) { $rows = array_filter($rows, static fn($r) => $r['command'] !== 'categories'); }
            return array_reverse(array_values($rows));
        }
        if (str_starts_with(trim($sql), 'SELECT post_id, command FROM')) {
            preg_match('/IN \(([\d,]+)\)/', $sql, $m);
            $ids = array_map('intval', explode(',', $m[1]));
            $rows = array_filter(World::$rows, static fn($r) => in_array((int) $r['post_id'], $ids, true));
            if (str_contains($sql, "command <> 'categories'")) { $rows = array_filter($rows, static fn($r) => $r['command'] !== 'categories'); }
            return array_map(static fn($r) => ['post_id' => $r['post_id'], 'command' => $r['command']], array_values($rows));
        }
        if (str_contains($sql, "r1.status = 'processing'")) {
            $rows = array_filter(World::$rows, static fn($r) => $r['status'] === 'processing');
            if (str_contains($sql, "r1.command <> 'categories'")) { $rows = array_filter($rows, static fn($r) => $r['command'] !== 'categories'); }
            return array_map(static fn($r) => ['post_id' => $r['post_id'], 'command' => $r['command']], array_values($rows));
        }
        throw new RuntimeException('unexpected query: ' . $sql);
    }
    public function get_var($sql) {
        World::$queries[] = $sql;
        if (World::$capture) { return null; }
        throw new RuntimeException('unexpected get_var: ' . $sql);
    }
    public function esc_like($s) { return addcslashes((string) $s, '_%\\'); }
    public function insert($table, $data, $format = null) {
        if (!str_contains($table, 'postquality_reviews')) { $GLOBALS['writes'][] = "insert into $table"; return false; }
        if (in_array((int) $data['post_id'], World::$insert_fails_for, true) && $data['command'] === 'categories') { return false; }
        $this->insert_id = World::$next_id++;
        World::$rows[$this->insert_id] = ['id' => (string) $this->insert_id] + $data;
        return 1;
    }
    public $deleted_meta = [];
}
$wpdb = new Stub_WPDB();

/* ─── WP functions the code under test calls ─────────────────────────── */
function apply_filters($tag, $value, ...$a) { return $tag === 'postquality_is_pro' ? World::$pro : $value; }
if (!defined('DAY_IN_SECONDS')) { define('DAY_IN_SECONDS', 86400); }
if (!defined('WEEK_IN_SECONDS')) { define('WEEK_IN_SECONDS', 604800); }
function add_action($tag, $cb, $prio = 10, $args = 1) { $GLOBALS['hooks'][$tag][] = [$cb, $prio]; }
function is_admin() { return true; }
function current_user_can($cap, ...$a) { return !empty(World::$user_caps[$cap . ($a ? ':' . $a[0] : '')]); }
function current_time($type, $gmt = 0) { return gmdate('Y-m-d H:i:s'); }
function register_rest_route($ns, $route, $args) { $GLOBALS['pqm_routes'][$ns . $route] = $args; }
function _n($single, $plural, $n, $d = null) { return $n === 1 ? $single : $plural; }
function wp_strip_all_tags($s, $remove_breaks = false) { $s = preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $s); return trim(strip_tags($s)); }
function strip_shortcodes($s) { return preg_replace('/\[\/?(gallery|caption|embed)[^\]]*\]/', '', $s); }
function wp_unslash($v) { return is_string($v) ? stripslashes($v) : $v; }
function wp_slash($v) { return is_string($v) ? addslashes($v) : $v; }
function wp_verify_nonce($n, $a) { return World::$nonce_ok && $n === 'good-nonce' ? 1 : false; }
function wp_nonce_field($a, $n) { echo '<input type="hidden" name="' . $n . '">'; }
function esc_textarea($s) { return (string) $s; }
function get_terms($args) {
    $out = [];
    foreach (World::$terms as $id => $t) {
        if (array_key_exists($args['meta_key'], $t['meta'])) { $out[] = (object) ['term_id' => $id, 'name' => $t['name']]; }
    }
    return $out;
}
function get_term($id, $tax = '') { return isset(World::$terms[$id]) ? (object) ['term_id' => $id, 'name' => World::$terms[$id]['name']] : null; }
function get_term_meta($id, $key, $single = false) { return World::$terms[$id]['meta'][$key] ?? ''; }
function update_term_meta($id, $key, $value) { World::$terms[$id]['meta'][$key] = stripslashes($value); return true; }
function delete_term_meta($id, $key) { unset(World::$terms[$id]['meta'][$key]); return true; }
function delete_metadata($type, $oid, $key, $value = '', $all = false) {
    foreach (World::$terms as $id => $t) { unset(World::$terms[$id]['meta'][$key]); }
    return true;
}
function wp_get_post_categories($id, $args = []) { return World::$rel[$id] ?? []; }
function get_post($id) { return isset(World::$posts[$id]) ? (object) World::$posts[$id] : null; }
function get_edit_post_link($id, $ctx = 'display') { return "/wp-admin/post.php?post=$id&action=edit"; }
function add_submenu_page(...$a) { $GLOBALS['submenu'][] = $a; return 'postquality_page_' . $a[4]; }
/* No wp_remote_get(), wp_remote_post(), wp_safe_remote_*(), curl_*: a remote call from the pass is a fatal error here. */
/* Writers the pass must never call: each records itself in $writes. */
function wp_update_post(...$a) { $GLOBALS['writes'][] = 'wp_update_post'; }
function wp_set_post_categories(...$a) { $GLOBALS['writes'][] = 'wp_set_post_categories'; }
function wp_set_object_terms(...$a) { $GLOBALS['writes'][] = 'wp_set_object_terms'; }
function wp_insert_term(...$a) { $GLOBALS['writes'][] = 'wp_insert_term'; }
function wp_update_term(...$a) { $GLOBALS['writes'][] = 'wp_update_term'; }
function wp_delete_term(...$a) { $GLOBALS['writes'][] = 'wp_delete_term'; }
function update_post_meta(...$a) { $GLOBALS['writes'][] = 'update_post_meta'; }

require __DIR__ . '/lib/wp-stubs.php';
require POSTQUALITY_PLUGIN_DIR . 'includes/class-pqm-db.php';
require POSTQUALITY_PLUGIN_DIR . 'includes/class-pqm-license.php';
require POSTQUALITY_PLUGIN_DIR . 'includes/class-pqm-features.php';
require POSTQUALITY_PLUGIN_DIR . 'includes/class-pqm-categories.php';

/* ─── Helpers ────────────────────────────────────────────────────────── */
function pass(array $params = []): array {
    $r = PostQuality_Categories::pass_callback(new WP_REST_Request($params));
    return $r instanceof WP_Error ? ['error' => $r->code, 'status' => $r->data['status'] ?? 0] : $r->get_data() + ['status' => $r->get_status()];
}
/** A whole pass: batches until done, the way the screen runs it. */
function full_pass(): array {
    $out = ['batches' => 0, 'started_at' => '', 'read' => 0, 'with_proposals' => 0, 'not_read' => []];
    $after = 0; $totals = ['read' => 0, 'not_read' => 0, 'with_proposals' => 0];
    do {
        $params = ['after_id' => $after, 'totals' => $totals];
        if ($out['started_at'] !== '') { $params['started_at'] = $out['started_at']; }
        $a = pass($params);
        if (isset($a['error'])) { return $a; }
        $out['batches']++; $out['started_at'] = $a['started_at'];
        $out['read'] += $a['read']; $out['with_proposals'] += $a['with_proposals']; array_push($out['not_read'], ...$a['not_read']);
        $totals = ['read' => $out['read'], 'not_read' => count($out['not_read']), 'with_proposals' => $out['with_proposals']];
        $after = $a['next_after_id']; $out['marker'] = $a['marker'];
    } while (!$a['done']);
    return $out;
}
function listing(array $params = []): array {
    return PostQuality_Categories::proposals_callback(new WP_REST_Request($params))->get_data();
}
function data_of(array $row): array { return json_decode($row['result_data'], true); }
function caps(string ...$caps): void { World::$user_caps = array_fill_keys($caps, true); }

/* ═══ Row: matching rules ═══════════════════════════════════════════════ */
echo "Row — whole word, any case, Unicode, no stemming, three places\n";
$terms = [10 => ['name' => 'Press', 'names' => ['Word Press', 'WordPress']], 11 => ['name' => 'Cafés', 'names' => ['café']], 12 => ['name' => 'AB', 'names' => ['R&D', 'C++']]];
$find = static fn(string $title, string $content, array $have = [], array $rejected = []) => PostQuality_Categories::find_proposals($title, $content, $terms, $have, $rejected);
$ids = static fn(?array $p) => array_map(static fn($x) => $x['term_id'], $p ?? []);
check('case-insensitive, a space is any run of white space', $ids($find('t', '<p>about WORD   PRESS and more</p>')) === [10]);
check('a non-breaking space counts as white space', $ids($find('t', "<p>a word\u{00A0}press b</p>")) === [10]);
check('"WordPressy" and "xWordPress" do not match (whole word)', $ids($find('t', 'WordPressy xWordPress WordPress_ ')) === []);
check('no stemming: "WordPresses" does not match', $ids($find('t', 'WordPresses')) === []);
check('Unicode word edge: "le café." matches, "cafés" does not', $ids($find('t', 'le café.')) === [11] && $ids($find('t', 'des cafés')) === []);
check('Unicode case: "CAFÉ" matches "café"', $ids($find('CAFÉ', '')) === [11]);
$cafe = [20 => ['name' => 'Cafe', 'names' => ['cafe']]];
check('a combining mark is part of the word: "cafe" is not found in a decomposed "café", but is in "cafe."',
    PostQuality_Categories::find_proposals('t', "le cafe\u{0301} noir", $cafe, []) === [] && count(PostQuality_Categories::find_proposals('t', 'le cafe.', $cafe, [])) === 1);
check('a name is a literal: regex characters and the delimiter in a name match only themselves', (function () {
    $odd = [30 => ['name' => 'Odd', 'names' => ['a.b/c(d)*', '[x]+']]];
    return PostQuality_Categories::find_proposals('t', 'aXb/c(d) and x', $odd, []) === []
        && count(PostQuality_Categories::find_proposals('t', 'see a.b/c(d)* and [x]+ here', $odd, [])[0]['names']) === 2;
})());
check('a block tag is a space: "</h2><p>" does not join two words', $ids($find('t', '<h2>Why</h2><p>WordPress</p>')) === [10] && $ids($find('t', '<h2>Word</h2><p>Press</p>')) === [10]);
check('an inline tag is not: "Word<b>Press</b>" reads as WordPress', $ids($find('t', '<p>Word<b>Press</b></p>')) === [10]);
check('a name with punctuation: "R&D" and "C++" (entities decoded)', $ids($find('t', '<p>R&amp;D and C++ work</p>')) === [12]);
$p = $find('WordPress tips', '<h2>Why WordPress</h2><p>WordPress is WordPress.</p>')[0];
check('three places counted: title 1, headings 1, text 3 (the heading is also text)', $p['names'][0]['where'] === ['title' => 1, 'headings' => 1, 'text' => 3]);
check('the reason names the place and the count', str_contains($p['reason'], '"WordPress" found in the title, 1 heading and 3 times in the text'));
$p = $find('x', '<p>WordPress</p>')[0];
check('a match in the text alone', array_keys($p['names'][0]['where']) === ['text']);
$p = $find('x', '[gallery ids="1"]<p>none</p><!-- wp:paragraph -->')[0] ?? null;
check('shortcodes and comments do not count as text', $p === null);
check('two names of one category give one proposal with both names', count($find('t', 'WordPress and Word Press')[0]['names']) === 2 && count($find('t', 'WordPress and Word Press')) === 1);
check('a category the post has gets no proposal', $find('WordPress', '', [10]) === []);
check('a rejected category gets no proposal (PQM-63)', $find('WordPress', '', [], [10]) === []);
check('a post that matches none returns no proposal', $find('nothing here', '<p>at all</p>') === []);
check('invalid UTF-8 cannot be read: null', $find("bad \xFF title", 'x') === null && $find('t', "bad \xFF") === null);
check('names with a tag are cleaned and the field keeps at most 50 names of 100 characters',
    PostQuality_Categories::sanitize_names("<b>Alpha</b>\n\n alpha \r\n  Beta   Gamma\n" . str_repeat('x', 150)) === ['Alpha', 'Beta Gamma', str_repeat('x', 100)]
    && count(PostQuality_Categories::sanitize_names(implode("\n", range(1, 80)))) === 50);

/* ═══ Row: post selection ═══════════════════════════════════════════════ */
echo "Row — only published posts of type post with no password are read\n";
World::reset();
caps('postquality_run_paid_agents', 'postquality_view_reviews');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', "WordPress\nWord Press");
World::post(1, 'WordPress one', '<p>x</p>');
World::post(2, 'WordPress draft', '', [1], 'draft');
World::post(3, 'WordPress private', '', [1], 'private');
World::post(4, 'WordPress future', '', [1], 'future');
World::post(5, 'WordPress pending', '', [1], 'pending');
World::post(6, 'WordPress page', '', [1], 'publish', 'page');
World::post(7, 'WordPress locked', '', [1], 'publish', 'post', 'secret');
World::post(8, 'WordPress eight', '', [1]);
$run = full_pass();
$posts_with_rows = array_map(static fn($r) => (int) $r['post_id'], World::rows_of('categories'));
sort($posts_with_rows);
check('rows only for posts 1 and 8 (drafts, private, scheduled, pending, pages, password-protected never read)', array_values(array_filter($posts_with_rows)) === [1, 8]);
check('the statement carries the three conditions', (bool) array_filter(World::$queries, static fn($q) => str_contains($q, "post_status = 'publish'") && str_contains($q, "post_type = 'post'") && str_contains($q, "post_password = ''")));
check('two posts read', $run['read'] === 2);

/* ═══ Row: nothing changes ══════════════════════════════════════════════ */
echo "Row — a pass changes no post, term or relationship\n";
World::reset();
caps('postquality_run_paid_agents');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress'); World::term(11, 'Plugins', 'plugin');
for ($i = 1; $i <= 6; $i++) { World::post($i, "Post $i", "<h2>WordPress</h2><p>a plugin $i</p>", $i % 2 ? [1] : [1, 10]); }
$before = World::snapshot();
$run = full_pass();
check('posts, relationships and categories (names, slugs, parents, counts) are exactly as before', World::snapshot() === $before);
check('no write function of core was called', $GLOBALS['writes'] === []);
check('the only writes are rows of the reviews table', World::rows_of('categories') !== []);
check('proposals exclude what a post has: post 2 (has 10) gets 11 only', array_map(static fn($x) => $x['term_id'], data_of(World::rows_of('categories', 2)[0])['proposals']) === [11]);
check('a proposal row: status proposed, score 0, reviewed_at the pass start', (function () use ($run) {
    $r = World::rows_of('categories', 1)[0];
    return $r['status'] === 'proposed' && (int) $r['overall_score'] === 0 && $r['reviewed_at'] === $run['started_at'];
})());
check('what leaves the site: nothing (no HTTP function is declared in this world)', !function_exists('wp_remote_post') && !function_exists('wp_remote_get') && !function_exists('wp_safe_remote_post'));
$source = (string) file_get_contents(POSTQUALITY_PLUGIN_DIR . 'includes/class-pqm-categories.php');
check('and none is named in the class', !preg_match('/wp_remote|wp_safe_remote|curl_|file_get_contents\s*\(\s*[\'"]http|PostQuality_N8n|trigger_review|webhook/i', $source));

/* ═══ Row: stories 63 and 64 read this storage ══════════════════════════ */
echo "Row — a re-read post gets a new row even with no match; the marker row ends a complete pass\n";
World::reset();
caps('postquality_run_paid_agents', 'postquality_view_reviews');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress');
World::post(1, 'WordPress today', 'x'); World::post(2, 'Cooking', 'soup');
full_pass();
check('first pass: a row for the matching post, none for the other, and one marker', count(World::rows_of('categories', 1)) === 1 && World::rows_of('categories', 2) === [] && count(World::rows_of('categories', 0)) === 1);
$marker = World::rows_of('categories', 0)[0];
check('marker: post_id 0, command categories, status pass, score 0', (int) $marker['post_id'] === 0 && $marker['status'] === 'pass' && (int) $marker['overall_score'] === 0);
check('marker: kind full and the three counts', data_of($marker) === ['kind' => 'full', 'read' => 2, 'not_read' => 0, 'with_proposals' => 1]);
World::$posts[1]['post_title'] = 'Soup now'; // the match is gone
$second = full_pass();
$rows1 = World::rows_of('categories', 1);
check('second pass: a NEW row for post 1 with no proposals (its old ones leave the list)', count($rows1) === 2 && data_of($rows1[1])['proposals'] === []);
check('post 2 never matched and still has no row', World::rows_of('categories', 2) === []);
check('the second pass ends with its own marker; the marker time is the pass start', count(World::rows_of('categories', 0)) === 2 && World::rows_of('categories', 0)[1]['reviewed_at'] === $second['started_at']);
$list = listing();
check('the list shows each post\'s latest row: nothing is left to propose', $list['items'] === []);

echo "Row — rejections are carried into the next row (PQM-63, criterion 7)\n";
World::reset();
caps('postquality_run_paid_agents', 'postquality_view_reviews');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress'); World::term(11, 'Plugins', 'plugin');
World::post(1, 'WordPress and a plugin', 'x', [1]);
full_pass();
$row = World::rows_of('categories', 1)[0];
World::$rows[(int) $row['id']]['result_data'] = json_encode(['proposals' => data_of($row)['proposals'], 'rejected' => [10, 11]]); // what PQM-63 will write
World::$rel[1] = [1, 11]; // someone added Plugins by hand
full_pass();
$latest = data_of(array_values(World::rows_of('categories', 1))[1]);
check('a rejected category is not proposed again; a rejection ends when the category was added by hand', $latest['rejected'] === [10] && $latest['proposals'] === []);

/* ═══ Row: exclusions ═══════════════════════════════════════════════════ */
echo "Row — a categories row never shows in a post's history, the commands run or the in-flight markers\n";
World::reset();
caps('postquality_run_paid_agents', 'postquality_view_reviews');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress');
World::post(1, 'WordPress', 'x');
full_pass();
World::$rows[99] = ['id' => '99', 'post_id' => '1', 'command' => 'review', 'overall_score' => '80', 'status' => 'ship', 'result_data' => '{}', 'reviewed_at' => '2026-12-01 00:00:00', 'created_at' => '2026-12-01 00:00:00'];
World::$rows[100] = ['id' => '100', 'post_id' => '1', 'command' => 'categories', 'overall_score' => '0', 'status' => 'processing', 'result_data' => '{}', 'reviewed_at' => '', 'created_at' => gmdate('Y-m-d H:i:s')];
check('get_reviews_for_post() returns the review only', array_unique(array_column(PostQuality_DB::get_reviews_for_post(1), 'command')) === ['review']);
check('the marker (post 0) is no post\'s history', PostQuality_DB::get_reviews_for_post(0) === []);
check('get_commands_for_posts() lists review only', PostQuality_DB::get_commands_for_posts([1, 0]) === [1 => ['review']]);
check('get_in_flight_for_posts() ignores a categories row', PostQuality_DB::get_in_flight_for_posts([1]) === []);
check('the Dashboard, scores, counts and trends read command = review only (statements)', (function () {
    $db = (string) file_get_contents(POSTQUALITY_PLUGIN_DIR . 'includes/class-pqm-db.php');
    return substr_count($db, "command = 'review'") >= 3 && str_contains($db, 'AND command = %s');
})());
check('the pass is not in the command registry that /trigger-review sends to n8n', !isset(PostQuality_Features::registry()['categories']));
// Every reader that ranks, averages, counts or picks a "latest review" names command 'review' in its own statement, so a
// categories row (score 0, status proposed) or the marker (post_id 0) can never be a post's latest review, a score, a
// count, a trend point, "Fix next", a "Your posts" next step or a scheduled run's pick.
$readers = [
    'get_all_posts_with_scores (Post Reviews, Fix next, Your posts)' => static fn() => PostQuality_DB::get_all_posts_with_scores(['reviewed' => true, 'author' => 3, 'orderby' => 'priority']),
    'count_posts_by_status (chips, Dashboard tiles)'                 => static fn() => PostQuality_DB::count_posts_by_status(),
    'get_next_steps_for_posts (Your posts)'                          => static fn() => PostQuality_DB::get_next_steps_for_posts([1, 2]),
    'get_score_trend (average, sparkline)'                           => static fn() => PostQuality_DB::get_score_trend(),
    'has_result (setup complete)'                                    => static fn() => PostQuality_DB::has_result(),
    'get_posts_needing_review (scheduled reviews, max result age)'   => static fn() => PostQuality_DB::get_posts_needing_review(60, 30, 10, 'review'),
    'latest_id (the trigger)'                                        => static fn() => PostQuality_DB::latest_id(1, 'review'),
];
foreach ($readers as $label => $call) {
    World::$queries = []; World::$capture = true;
    $call();
    World::$capture = false;
    $reads = array_values(array_filter(World::$queries, static fn($q) => str_contains($q, 'postquality_reviews')));
    check("$label: every statement on the table selects command 'review'", $reads !== [] && !array_filter($reads, static fn($q) => !preg_match("/command = 'review'/", $q)));
}

/* ═══ Row: batching, the time budget, an interrupted pass ═══════════════ */
echo "Row — batches, the time budget, an interrupted pass, an unread post\n";
World::reset();
caps('postquality_run_paid_agents', 'postquality_view_reviews');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress');
for ($i = 1; $i <= 60; $i++) { World::post($i, "WordPress $i", 'x'); }
$run = full_pass();
check('60 posts need 3 batches of at most ' . PostQuality_Categories::BATCH_SIZE, $run['batches'] === 3 && PostQuality_Categories::BATCH_SIZE === 25);
check('every post has one row and there is one marker', count(World::rows_of('categories')) === 61 && count(World::rows_of('categories', 0)) === 1);

World::$rows = []; World::$next_id = 1;
$first = pass(['after_id' => 0]);
$second = pass(['after_id' => $first['next_after_id'], 'started_at' => $first['started_at'], 'totals' => ['read' => 25, 'not_read' => 0, 'with_proposals' => 25]]);
// the screen is closed here: no third batch
check('interrupted pass: rows of the 50 posts read, no marker, nothing half-written', count(World::rows_of('categories')) === 50 && World::rows_of('categories', 0) === [] && !$second['done'] && !$second['marker']);

World::$rows = []; World::$next_id = 1;
$ticks = [0.0, 0.0, 5.0, 11.0, 12.0, 13.0, 14.0, 15.0];
PostQuality_Categories::$clock = static function () use (&$ticks) { return count($ticks) > 1 ? array_shift($ticks) : $ticks[0]; };
$slow = pass(['after_id' => 0]);
check('a slow batch hands the rest back: not done, next_after_id is the last post read', $slow['done'] === false && $slow['read'] >= 1 && $slow['read'] < 25 && $slow['next_after_id'] === $slow['read'] && !$slow['marker']);
PostQuality_Categories::$clock = null;

World::reset();
caps('postquality_run_paid_agents', 'postquality_view_reviews');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress');
World::post(1, 'WordPress', 'fine'); World::post(2, "WordPress \xFF", 'broken'); World::post(3, 'WordPress', 'fine');
$run = full_pass();
check('an unreadable post is listed as not read with its reason; the others keep their rows', count($run['not_read']) === 1 && $run['not_read'][0]['post_id'] === 2 && $run['not_read'][0]['reason'] !== '' && count(World::rows_of('categories')) === 2);
check('no marker while a post is unread', World::rows_of('categories', 0) === [] && $run['marker'] === false);
World::$posts[2]['post_title'] = 'WordPress repaired';
$again = pass(['only' => [2], 'started_at' => $run['started_at'], 'totals' => ['read' => 2, 'not_read' => 0, 'with_proposals' => 2]]);
check('"Run again for the posts not read" reads only that post and then writes the marker', $again['read'] === 1 && $again['done'] && $again['marker'] && count(World::rows_of('categories', 2)) === 1 && data_of(World::rows_of('categories', 0)[0])['read'] === 3);

echo "Row — \"Run again\" with more posts than a batch: the rest comes back, nothing is dropped, the marker waits for the last\n";
World::reset();
caps('postquality_run_paid_agents', 'postquality_view_reviews');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress');
for ($i = 1; $i <= 30; $i++) { World::post($i, "WordPress \xFF $i", 'x'); }
$run = full_pass();
check('30 unreadable posts: 30 not read, no marker', count($run['not_read']) === 30 && World::rows_of('categories', 0) === []);
for ($i = 1; $i <= 30; $i++) { World::$posts[$i]['post_title'] = "WordPress $i"; }
$ids_unread = array_reverse(array_column($run['not_read'], 'post_id'));
$a = pass(['only' => $ids_unread, 'started_at' => $run['started_at'], 'totals' => ['read' => 0, 'not_read' => 0, 'with_proposals' => 0]]);
check('first retry batch reads ' . PostQuality_Categories::BATCH_SIZE . ', hands back the other 5, is not done, writes no marker', $a['read'] === 25 && $a['rest'] === [26, 27, 28, 29, 30] && $a['done'] === false && $a['marker'] === false && World::rows_of('categories', 0) === []);
$b = pass(['only' => $a['rest'], 'started_at' => $run['started_at'], 'totals' => ['read' => 25, 'not_read' => 0, 'with_proposals' => 25]]);
check('the second reads the last 5, is done and writes the marker with every post counted', $b['read'] === 5 && $b['rest'] === [] && $b['done'] && $b['marker'] && data_of(World::rows_of('categories', 0)[0])['read'] === 30 && count(World::rows_of('categories')) === 31);
World::$rows = []; World::$next_id = 1;
$ticks = [0.0, 0.0, 5.0, 11.0, 12.0];
PostQuality_Categories::$clock = static function () use (&$ticks) { return count($ticks) > 1 ? array_shift($ticks) : $ticks[0]; };
$slow = pass(['only' => [3, 1, 2, 4], 'started_at' => $run['started_at'], 'totals' => ['read' => 0, 'not_read' => 0, 'with_proposals' => 0]]);
PostQuality_Categories::$clock = null;
check('a slow retry batch hands back the posts it did not reach, in order, and is not done', $slow['done'] === false && $slow['read'] >= 1 && $slow['rest'] === array_slice([1, 2, 3, 4], $slow['read']) && !$slow['marker']);
$c = pass(['only' => [999], 'started_at' => $run['started_at'], 'totals' => ['read' => 0, 'not_read' => 1, 'with_proposals' => 0]]);
check('a retry with posts still unread before writes no marker; an id that is no published post is dropped, not looped on', $c['done'] && $c['rest'] === [] && $c['marker'] === false);

World::reset();
caps('postquality_run_paid_agents', 'postquality_view_reviews');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress');
World::post(1, 'WordPress', 'x'); World::post(2, 'WordPress', 'x');
World::$insert_fails_for = [1];
$run = full_pass();
check('a row that cannot be saved is not read; the other keeps its row; no marker', count($run['not_read']) === 1 && $run['not_read'][0]['post_id'] === 1 && count(World::rows_of('categories', 2)) === 1 && World::rows_of('categories', 0) === []);

/* ═══ Row: the marker's start time ══════════════════════════════════════ */
echo "Row — the marker takes the start time only inside the past 24 hours\n";
World::reset();
caps('postquality_run_paid_agents');
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress');
World::post(1, 'WordPress', 'x');
$old = gmdate('Y-m-d H:i:s', time() - 86400 - 60);
$future = gmdate('Y-m-d H:i:s', time() + 600);
foreach (['older than 24 hours' => $old, 'in the future' => $future, 'not a date' => 'yesterday', 'no seconds' => '2026-12-23 10:00'] as $label => $start) {
    $a = pass(['after_id' => 0, 'started_at' => $start]);
    check("$label: 400, no marker, nothing read", ($a['error'] ?? '') === 'pqm_bad_pass_start' && $a['status'] === 400 && World::$rows === []);
}
$a = pass(['after_id' => 25]);
check('a later batch without a start time: 400', ($a['error'] ?? '') === 'pqm_bad_pass_start');
$ok = pass(['after_id' => 0, 'started_at' => gmdate('Y-m-d H:i:s', time() - 3600)]);
check('one hour ago is accepted and written as the marker time', $ok['marker'] === true && World::rows_of('categories', 0)[0]['reviewed_at'] === gmdate('Y-m-d H:i:s', time() - 3600));

echo "Row — no category with names: nothing is read\n";
World::reset();
caps('postquality_run_paid_agents');
World::term(1, 'Uncategorized'); World::term(10, 'Empty', '');
World::post(1, 'x', 'x');
$a = pass(['after_id' => 0]);
check('answer says no names, done, no row, no marker', $a['no_names'] === true && $a['done'] === true && World::$rows === []);

/* ═══ Row: the list ═════════════════════════════════════════════════════ */
echo "Row — the list shows only posts the viewer may edit, filters by category, pages by row\n";
World::reset();
World::term(1, 'Uncategorized'); World::term(10, 'WordPress', 'WordPress'); World::term(11, 'Plugins', 'plugin');
foreach ([1, 2, 3, 4] as $i) { World::post($i, "WordPress plugin $i", 'x'); }
World::post(5, 'WordPress draft later', 'x');
caps('postquality_run_paid_agents');
full_pass();
World::$posts[5]['post_status'] = 'draft'; // unpublished since the pass
World::$posts[6] = World::$posts[4]; World::$posts[6]['ID'] = '6'; World::$posts[6]['post_password'] = 'pw'; // locked since the pass
World::$rows[200] = ['id' => '200', 'post_id' => '6', 'command' => 'categories', 'overall_score' => '0', 'status' => 'proposed', 'result_data' => json_encode(['proposals' => [['term_id' => 10, 'names' => [], 'reason' => 'r']], 'rejected' => []]), 'reviewed_at' => '', 'created_at' => ''];
caps('postquality_view_reviews', 'edit_post:1', 'edit_post:2', 'edit_post:5', 'edit_post:6');
$list = listing();
$seen = array_values(array_unique(array_column($list['items'], 'post_id')));
sort($seen);
check('only posts the viewer may edit and that are still published and public: 1 and 2', $seen === [1, 2]);
check('no author, count, ranking or score in an item', array_keys($list['items'][0]) === ['row_id', 'post_id', 'title', 'edit_link', 'term_id', 'term_name', 'names', 'reason']);
check('an item carries the title, the edit link, the category, the names found and the reason', $list['items'][0]['edit_link'] !== '' && $list['items'][0]['names'][0]['name'] !== '' && $list['items'][0]['reason'] !== '');
check('the answer offers the filter list and tells whether the viewer may run', count($list['categories']) === 2 && $list['can_run'] === false);
$only11 = listing(['term_id' => 11]);
check('the filter keeps the proposals of one category', $only11['items'] && array_unique(array_column($only11['items'], 'term_id')) === [11]);
caps('postquality_view_reviews'); // an author with no post of their own
check('a viewer who may edit none sees nothing', listing()['items'] === []);
caps('postquality_view_reviews', 'edit_post:1', 'edit_post:2');
$page1 = listing(['per_page' => 1]);
$page2 = listing(['per_page' => 1, 'before_id' => $page1['next']]);
check('paging by row: the cursor moves on and the pages do not repeat', count($page1['items']) >= 1 && $page1['next'] > 0 && $page2['items'] && $page2['items'][0]['row_id'] < $page1['items'][0]['row_id']);
$all = listing(['per_page' => 100]);
check('the last page has no cursor', $all['next'] === 0);

/* ═══ Row: gates ════════════════════════════════════════════════════════ */
echo "Row — the gates: Pro, then the capability, before anything is read\n";
World::reset();
PostQuality_Categories::register_routes();
$pass_route = $GLOBALS['pqm_routes']['post-quality/v1/categories/pass'] ?? [];
$list_route = $GLOBALS['pqm_routes']['post-quality/v1/categories/proposals'] ?? [];
check('both routes are registered with a permission_callback of this class', ($pass_route['permission_callback'] ?? null) === ['PostQuality_Categories', 'check_run_pass'] && ($list_route['permission_callback'] ?? null) === ['PostQuality_Categories', 'check_view_proposals']);
check('the pass route is POST, the list is GET', $pass_route['methods'] === WP_REST_Server::CREATABLE && $list_route['methods'] === WP_REST_Server::READABLE);
$cases = [
    'Administrator or Editor on Pro' => [true, ['postquality_run_paid_agents', 'postquality_view_reviews'], true, true],
    'Author on Pro (view only)'      => [true, ['postquality_view_reviews'], false, true],
    'Contributor / no capability'    => [true, [], false, false],
    'run capability without view'    => [true, ['postquality_run_paid_agents'], true, false],
    'not Pro, full capabilities'     => [false, ['postquality_run_paid_agents', 'postquality_view_reviews'], false, false],
];
foreach ($cases as $label => [$pro, $user_caps, $may_run, $may_view]) {
    World::$pro = $pro; caps(...$user_caps);
    check("$label: run " . ($may_run ? 'allowed' : 'refused') . ', list ' . ($may_view ? 'allowed' : 'refused'),
        call_user_func($pass_route['permission_callback']) === $may_run && call_user_func($list_route['permission_callback']) === $may_view);
}
World::reset();
$GLOBALS['submenu'] = [];
caps('postquality_view_reviews');
World::$pro = false; PostQuality_Categories::register_page();
check('no Categories page without Pro', ($GLOBALS['submenu'] ?? []) === []);
World::$pro = true; PostQuality_Categories::register_page();
check('on Pro the page is a submenu of the PostQuality menu behind postquality_view_reviews', ($GLOBALS['submenu'][0][0] ?? '') === 'postquality-dashboard' && ($GLOBALS['submenu'][0][3] ?? '') === 'postquality_view_reviews' && ($GLOBALS['submenu'][0][4] ?? '') === 'postquality-categories');
check('the pass route lives in a premium-only file listed in the main file\'s header', str_contains((string) file_get_contents(POSTQUALITY_PLUGIN_DIR . 'postquality.php'), '@fs_premium_only /includes/class-pqm-cron.php, /includes/class-pqm-categories.php'));

/* ═══ Row: the names field ══════════════════════════════════════════════ */
echo "Row — the names field: nonce, manage_categories, sanitising, the meta key\n";
World::reset();
World::term(10, 'WordPress');
$_POST = ['postquality_names' => "Word Press\n\n WordPress \n", 'postquality_names_nonce' => 'good-nonce'];
caps('edit_posts');
PostQuality_Categories::save_names(10);
check('without manage_categories nothing is saved', !isset(World::$terms[10]['meta']['postquality_names']));
caps('manage_categories');
World::$nonce_ok = false; PostQuality_Categories::save_names(10); World::$nonce_ok = true;
check('without a valid nonce nothing is saved', !isset(World::$terms[10]['meta']['postquality_names']));
unset($_POST['postquality_names_nonce']); PostQuality_Categories::save_names(10); $_POST['postquality_names_nonce'] = 'good-nonce';
check('without the nonce field (Quick Edit, import) the names are left alone', !isset(World::$terms[10]['meta']['postquality_names']));
PostQuality_Categories::save_names(10);
check('saved under the meta key postquality_names, sanitised, empty lines dropped', (World::$terms[10]['meta']['postquality_names'] ?? null) === "Word Press\nWordPress" && PostQuality_Categories::META_KEY === 'postquality_names');
$_POST['postquality_names'] = " \n ";
PostQuality_Categories::save_names(10);
check('an empty field removes the names: the category leaves the pass', !isset(World::$terms[10]['meta']['postquality_names']) && PostQuality_Categories::terms_with_names() === []);
ob_start(); PostQuality_Categories::render_add_field(); PostQuality_Categories::render_edit_field((object) ['term_id' => 10]); $html = ob_get_clean();
check('both screens show a "PostQuality names" field', substr_count($html, 'PostQuality names') === 2 && substr_count($html, 'name="postquality_names"') === 2);
World::$pro = false;
ob_start(); PostQuality_Categories::render_add_field(); PostQuality_Categories::render_edit_field((object) ['term_id' => 10]); $html = ob_get_clean();
$_POST['postquality_names'] = 'Kept out';
PostQuality_Categories::save_names(10);
check('without Pro (a lapsed license on the Pro build) the field is neither shown nor saved', $html === '' && !isset(World::$terms[10]['meta']['postquality_names']));
World::$pro = true;
$hooks_before = $GLOBALS['hooks'];
PostQuality_Categories::register_hooks();
check('the field and the page are hooked on the category screens and the menu', isset($GLOBALS['hooks']['category_add_form_fields'], $GLOBALS['hooks']['category_edit_form_fields'], $GLOBALS['hooks']['created_category'], $GLOBALS['hooks']['edited_category'], $GLOBALS['hooks']['admin_menu'], $GLOBALS['hooks']['rest_api_init']));

echo "Row — uninstall removes the names of every category\n";
$activator = (string) file_get_contents(POSTQUALITY_PLUGIN_DIR . 'includes/class-pqm-activator.php');
preg_match('/private static function remove_all\( bool \$network_user_meta \): void \{(.*?)\n    \}\n/s', $activator, $body); // uninstall()'s one removal list (PQM-96)
$line = "delete_metadata( 'term', 0, '" . PostQuality_Categories::META_KEY . "', '', true );";
check('PostQuality_Activator::uninstall() deletes the meta key of every term', str_contains($body[1] ?? '', $line));
check('outside any Pro block, so the Free build deletes it too (a site moved back to Free)', (bool) preg_match('/\n        ' . preg_quote($line, '/') . '/', $body[1] ?? ''));
World::reset();
World::term(10, 'A', 'x'); World::term(11, 'B', 'y'); World::term(12, 'C');
eval(str_replace('delete_metadata', 'delete_metadata', $line));
check('that call leaves no term with postquality_names', array_filter(array_column(World::$terms, 'meta')) === []);

echo "Row — the Free build holds no trace of the page, the field, the routes or the built screen\n";
$free_out = sys_get_temp_dir() . '/pqm-categories-free-' . getmypid();
$proc = proc_open([PHP_BINARY, dirname(__DIR__, 2) . '/bin/build-free.php', $free_out], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
stream_get_contents($pipes[1]); stream_get_contents($pipes[2]);
$built = proc_close($proc) === 0;
$tree  = '';
if ($built) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($free_out . '/postquality', FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($free_out . '/postquality/')));
        if (!str_starts_with($rel, 'vendor/') && preg_match('/\.(php|js|css|json)$/', $rel)) { $tree .= "\n== $rel\n" . file_get_contents($f->getPathname()); }
    }
}
check('the Free build is written', $built);
check('no class file and no admin/build/pro folder', $built && !file_exists($free_out . '/postquality/includes/class-pqm-categories.php') && !file_exists($free_out . '/postquality/admin/build/pro'));
check('no class, route, page, field or screen string in the Free tree', $built && !preg_match('/PostQuality_Categories::|class PostQuality_Categories|categories\/pass|categories\/proposals|postquality-categories|(?<!class-)pqm-categories|PostQuality names|category_add_form_fields/', $tree));
check("the meta key appears only in uninstall()'s delete", $built && substr_count($tree, "'postquality_names'") === 1 && str_contains($tree, $line));
if (is_dir($free_out)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($free_out, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname()); }
    rmdir($free_out);
}

harness_exit();
