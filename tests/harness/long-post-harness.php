<?php
/**
 * CLI harness — PQM-66: a long post is never shortened by Rewrite, and a
 * result says when its agent read only the start of the post. Runs the real
 * postquality_n8n_payload(), POST /trigger-review and POST /save-review over
 * posts on each side of each limit: the plain text (15,000 characters, Review,
 * Sources, SEO, Audit), the HTML (20,000, Takeaways and Rewrite) and the
 * template's own cut of Audit's HTML (12,000). Characters, not bytes: the
 * texts are built from a two-byte letter where it matters.
 * WP stubs copied from rest-reviews-harness.php, no WP install.
 * Run: php long-post-harness.php
 */

define('ABSPATH', __DIR__ . '/');

$GLOBALS['tw'] = [
    'caps'          => ['postquality_view_reviews', 'postquality_run_free_agents', 'postquality_run_paid_agents'],
    'user_id'       => 42,
    'user_meta'     => [],
    'options'       => ['date_format' => 'Y-m-d', 'time_format' => 'H:i', 'postquality_settings' => [
        'n8n_webhook_url' => 'https://n8n.example/webhook/pqm-execute-x',
        'webhook_token'   => 'tok-66',
    ]],
    'html'          => '<p>Body text.</p>', // the post's stored content
    'webhook_calls' => 0,
    'webhook_body'  => null,
];
$GLOBALS['pqm_routes'] = [];

/* ─── Harness-specific WP stubs (the shared world is lib/wp-stubs.php) ── */
function plugin_dir_url($f) { return ''; }
function current_time($type, $gmt = 0) { return '2026-12-23 12:00:00'; }
function current_user_can($cap) { return in_array($cap, $GLOBALS['tw']['caps'], true); }
function apply_filters($tag, $value, ...$a) { return $value; }
function get_locale() { return 'en_US'; }
function switch_to_locale($l) { return false; }
function restore_previous_locale() { return false; }
function is_admin() { return false; }
function home_url($p = '') { return 'https://example.test' . $p; }
function rest_url($p = '') { return 'https://example.test/wp-json/' . ltrim($p, '/'); }
class WP_Post {
    public $ID = 7;
    public $post_name = 'a-long-post';
    public $post_type = 'post';
    public $post_status = 'publish';
    public $post_title = 'A long post';
    public $post_content = '';
}
function get_post($id) {
    if ((int) $id !== 7) { return null; }
    $post = new WP_Post();
    $post->post_content = $GLOBALS['tw']['html'];
    return $post;
}
function rest_get_route_for_post($post) { return '/wp/v2/posts/' . $post->ID; }
function get_post_field($field, $id) { return $GLOBALS['tw']['html']; }
function wp_strip_all_tags($s) { return strip_tags((string) $s); }
function has_excerpt($id) { return false; }
function wp_trim_words($s, $n = 55, $more = null) { return mb_substr((string) $s, 0, 40); }
function get_the_title($id) { return 'A long post'; }
function get_permalink($id) { return 'https://example.test/a-long-post/'; }
function get_post_meta($id, $key, $single) { return ''; }
function get_edit_post_link($id, $context = 'display') { return '/wp-admin/post.php?post=' . $id . '&action=edit'; }
function register_rest_route($ns, $route, $args) { $GLOBALS['pqm_routes'][$ns . $route] = $args; }
function get_current_user_id() { return $GLOBALS['tw']['user_id']; }
function get_user_meta($uid, $key, $single) { return $GLOBALS['tw']['user_meta'][$uid][$key] ?? ''; }
function update_user_meta($uid, $key, $value) { $GLOBALS['tw']['user_meta'][$uid][$key] = $value; return true; }
function wp_date($format, $ts = null) { return gmdate($format, $ts ?? time()); }
function wp_timezone() { return new DateTimeZone('UTC'); }
function number_format_i18n($n, $d = 0) { return number_format((float) $n, $d); }
function wp_remote_post($url, $args) {
    $GLOBALS['tw']['webhook_calls']++;
    $GLOBALS['tw']['webhook_body'] = json_decode($args['body'], true);
    return ['response' => ['code' => 200]];
}
/* WP core polyfills mb_strlen and mb_substr (compat.php) when mbstring is missing, as on this CLI: UTF-8 aware here too. */
if (!function_exists('mb_strlen')) { function mb_strlen($s, $encoding = null) { return (int) preg_match_all('/./us', (string) $s); } }
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $length = null, $encoding = null) {
        return implode('', array_slice(preg_split('//u', (string) $s, -1, PREG_SPLIT_NO_EMPTY), $start, $length));
    }
}

/* ─── wpdb stub: the processing placeholder and the stored results ───── */
class PQM_Stub_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $inserted = [];
    public $insert_id = 0;
    public function prepare($sql, ...$args) { return $sql; }
    public function get_var($sql) { return $this->insert_id ? (string) $this->insert_id : null; }
    public function get_results($sql, $output = 'ARRAY_A') { return []; }
    public function insert($table, $data, $format = null) {
        $this->inserted[] = ['table' => $table, 'data' => $data];
        $this->insert_id = count($this->inserted);
        return 1;
    }
}
$wpdb = new PQM_Stub_WPDB();

require __DIR__ . '/lib/wp-stubs.php'; // runner, WP classes, the common stubs, fs-stub.php
require dirname(__DIR__, 2) . '/postquality/postquality.php';
postquality_fs()->pro = true; // Rewrite, Sources, SEO and Audit are paid

/* ─── Helpers ────────────────────────────────────────────────────────── */
/** A paragraph of $chars characters of plain text: 'é' is two bytes, one character. */
function text_post(int $chars, string $letter = 'é'): string { return '<p>' . str_repeat($letter, $chars) . '</p>'; }
/** A post of exactly $chars HTML characters whose plain text is one letter (and up to three spaces). */
function html_post(int $chars): string { return '<p>x</p>' . str_repeat('<br>', intdiv($chars - 8, 4)) . str_repeat(' ', ($chars - 8) % 4); }
function reset_world(string $html): void {
    $GLOBALS['tw']['html'] = $html;
    $GLOBALS['tw']['webhook_calls'] = 0;
    $GLOBALS['tw']['webhook_body'] = null;
    $GLOBALS['wpdb'] = new PQM_Stub_WPDB();
}
function trigger(string $command) {
    return PostQuality_REST_API::trigger_review_callback(new WP_REST_Request(['post_id' => 7, 'command' => $command]));
}
/** POST /save-review as the template sends a result; returns the stored result_data, decoded. */
function saved(string $command, array $extra = []): ?array {
    $GLOBALS['wpdb'] = new PQM_Stub_WPDB();
    PostQuality_REST_API::save_review_callback(new WP_REST_Request($extra + [
        'post_id' => 7, 'command' => $command, 'overall_score' => 70, 'status' => 'needs_revision', 'result' => ['summary' => 'ok'],
    ]));
    $row = $GLOBALS['wpdb']->inserted[0]['data'] ?? null;
    return $row === null ? null : json_decode($row['result_data'], true);
}
function partial(string $command, array $extra = []): bool { return (saved($command, $extra)['partial_read'] ?? null) === true; }

/* ─── The fixtures are what they claim ───────────────────────────────── */
echo "Fixtures\n";
check('text_post(15000): 15,000 characters of text, 30,000 bytes', mb_strlen(strip_tags(text_post(15000))) === 15000 && strlen(strip_tags(text_post(15000))) === 30000);
foreach ([12000, 12001, 20000, 20001] as $n) {
    check("html_post($n): $n HTML characters, one letter of text", mb_strlen(html_post($n)) === $n && trim(strip_tags(html_post($n))) === 'x');
}

/* ─── The limits and the character count ─────────────────────────────── */
echo "\nLimits\n";
check('the limits: text 15,000, HTML 20,000, Audit HTML 12,000',
    POSTQUALITY_TEXT_LIMIT === 15000 && POSTQUALITY_HTML_LIMIT === 20000 && POSTQUALITY_AUDIT_HTML_LIMIT === 12000);
check('postquality_longer_than counts characters: 15,000 two-byte letters are not over 15,000', !postquality_longer_than(str_repeat('é', 15000), 15000));
check('15,001 two-byte letters are over 15,000', postquality_longer_than(str_repeat('é', 15001), 15000));
check('a text at the limit is not over it, one more is', !postquality_longer_than(str_repeat('a', 20000), 20000) && postquality_longer_than(str_repeat('a', 20001), 20000));

/* ─── The payload's cuts ─────────────────────────────────────────────── */
echo "\nPayload over both limits\n";
reset_world(text_post(25000));
$payload = postquality_n8n_payload(get_post(7), 'review', postquality_get_settings());
check('content: the first 15,000 characters of the text', mb_strlen($payload['content']) === 15000 && $payload['content'] === str_repeat('é', 15000));
check('content_html: the first 20,000 characters of the HTML', mb_strlen($payload['content_html']) === 20000 && str_starts_with($payload['content_html'], '<p>é'));
check('both are whole characters (valid UTF-8)', preg_match('//u', $payload['content']) === 1 && preg_match('//u', $payload['content_html']) === 1);
reset_world('<p>Body text.</p>');
$payload = postquality_n8n_payload(get_post(7), 'review', postquality_get_settings());
check('a short post goes whole', $payload['content'] === 'Body text.' && $payload['content_html'] === '<p>Body text.</p>');

/* ─── Rewrite is refused over the HTML limit ─────────────────────────── */
echo "\nRewrite over the HTML limit\n";
reset_world(html_post(20001));
$r = trigger('rewrite');
check('refused: WP_Error pqm_post_too_long, status 400', $r instanceof WP_Error && $r->get_error_code() === 'pqm_post_too_long' && ($r->get_error_data()['status'] ?? null) === 400);
check('the message says why, with both counts', $r instanceof WP_Error
    && $r->get_error_message() === 'This post is too long for Rewrite: Rewrite reads up to 20,000 characters, formatting included, and this post has 20,001, so its end would be lost. Your post is unchanged: Review and the other agents still run on it.');
check('nothing is sent to n8n', $GLOBALS['tw']['webhook_calls'] === 0);
check('nothing is stored: no placeholder, no quota row', $GLOBALS['wpdb']->inserted === [] && $GLOBALS['tw']['user_meta'] === []);

echo "\nRewrite at the HTML limit\n";
reset_world(html_post(20000));
$r = trigger('rewrite');
check('runs: success, one webhook call', $r instanceof WP_REST_Response && $r->get_data()['success'] === true && $GLOBALS['tw']['webhook_calls'] === 1);
check('the whole post is sent', mb_strlen($GLOBALS['tw']['webhook_body']['content_html']) === 20000 && $GLOBALS['tw']['webhook_body']['content_html'] === html_post(20000));

echo "\nRewrite of 20,000 two-byte letters (40,000 bytes)\n";
reset_world(str_repeat('é', 20000));
$r = trigger('rewrite');
check('runs: characters are counted, not bytes', $r instanceof WP_REST_Response && $GLOBALS['tw']['webhook_calls'] === 1);

echo "\nThe other agents still run on a long post\n";
foreach (['review', 'takeaways', 'sources', 'seo', 'audit'] as $command) {
    reset_world(text_post(25000));
    $r = trigger($command);
    check("$command: runs, the payload cut as before", $r instanceof WP_REST_Response && $GLOBALS['tw']['webhook_calls'] === 1
        && mb_strlen($GLOBALS['tw']['webhook_body']['content']) === 15000);
}

/* ─── A result says when its agent read only the start ───────────────── */
echo "\nStored results: the text limit (Review, Sources, SEO)\n";
foreach (['review', 'sources', 'seo'] as $command) {
    reset_world(text_post(15001));
    check("$command, text of 15,001 characters: partial_read true", partial($command));
    reset_world(text_post(15000));
    check("$command, text of 15,000 characters (30,000 bytes): no partial_read", !array_key_exists('partial_read', saved($command)));
    reset_world(html_post(20001));
    check("$command, long HTML but one letter of text: no partial_read (it reads the text)", !array_key_exists('partial_read', saved($command)));
}

echo "\nStored results: the HTML limit (Takeaways)\n";
reset_world(html_post(20001));
check('takeaways, HTML of 20,001 characters: partial_read true', partial('takeaways'));
reset_world(html_post(20000));
check('takeaways, HTML of 20,000 characters: no partial_read', !array_key_exists('partial_read', saved('takeaways')));
reset_world(html_post(20001));
check('rewrite: never flagged (refused over the limit; its callback comes after it replaced the post)', !array_key_exists('partial_read', saved('rewrite')));

echo "\nStored results: Audit (text 15,000, the template's HTML cut 12,000)\n";
reset_world(html_post(12001));
check('audit, HTML of 12,001 characters: partial_read true', partial('audit'));
reset_world(html_post(12000));
check('audit, HTML of 12,000 characters: no partial_read', !array_key_exists('partial_read', saved('audit')));
reset_world(text_post(15001, 'a'));
check('audit, text of 15,001 characters: partial_read true', partial('audit'));
// PQM-84: the template cuts by UTF-16 code units, where an emoji counts as two.
$emoji = "\u{1F600}";
$with_emoji = '<p>x</p>' . str_repeat($emoji, 200) . str_repeat('a', 11900 - 8 - 200);
reset_world($with_emoji);
check('audit, HTML of 11,900 characters with 200 emoji (12,100 UTF-16 units): partial_read true', mb_strlen($with_emoji) === 11900 && partial('audit'));
reset_world(html_post(11900));
check('audit, HTML of 11,900 characters without emoji: no partial_read', !array_key_exists('partial_read', saved('audit')));
reset_world('<p>x</p>' . str_repeat($emoji, 5990) . str_repeat('a', 12));
check('audit, HTML of exactly 12,000 UTF-16 units with emoji: no partial_read', !array_key_exists('partial_read', saved('audit')));
reset_world('<p>x</p>' . str_repeat($emoji, 5990) . str_repeat('a', 13));
check('audit, HTML of 12,001 UTF-16 units with emoji: partial_read true', partial('audit'));
reset_world('<p>x</p>' . str_repeat($emoji, 200) . str_repeat('a', 11700));
check('takeaways: HTML cut in PHP still counts characters (11,908 is under 20,000)', !array_key_exists('partial_read', saved('takeaways')));
check('postquality_longer_than_utf16: an emoji counts two, a letter one', postquality_longer_than_utf16(str_repeat($emoji, 6001), 12000) && !postquality_longer_than_utf16(str_repeat($emoji, 6000), 12000) && !postquality_longer_than_utf16(str_repeat('é', 12000), 12000));

echo "\nStored results: what never carries the flag\n";
reset_world(text_post(25000));
check('score reads no text: no partial_read', !array_key_exists('partial_read', saved('score')));
$stored = saved('review', ['status' => '', 'error_message' => 'Review Agent returned invalid JSON.']);
check('an error row of a long post is stored as before', $stored === ['error' => 'Review Agent returned invalid JSON.']);
$stored = saved('review', ['status' => '', 'result' => []]);
check('the pre-v3 failure shape (empty status, empty result) stays empty, so the screens still read it as failed', $stored === []);
reset_world('<p>Body text.</p>');
check('a short post: the result is stored exactly as sent', saved('review') === ['summary' => 'ok']);
reset_world(text_post(15001));
check('the flag is added beside the agent\'s own keys, which stay', saved('review') === ['summary' => 'ok', 'partial_read' => true]);

/* ─── The template still cuts where the constants say ────────────────── */
echo "\nTemplate (read only here: PQM-66 changes no workflow)\n";
$template = (string) file_get_contents(dirname(__DIR__, 2) . '/postquality/templates/n8n-workflow.json');
$nodes = [];
foreach (json_decode($template, true)['nodes'] ?? [] as $node) { $nodes[$node['name']] = $node['parameters']; }
check('Build Audit Body puts the first POSTQUALITY_AUDIT_HTML_LIMIT characters of content_html in its prompt',
    str_contains($nodes['Build Audit Body']['jsCode'] ?? '', "(d.content_html || '').substring(0, " . POSTQUALITY_AUDIT_HTML_LIMIT . ')'));
check('Build Rewrite Body sends content_html, and Update WP Post (Rewrite) writes rewritten_html over the post content (why Rewrite is refused)',
    str_contains($nodes['Build Rewrite Body']['jsCode'] ?? '', '${d.content_html}')
    && in_array(['name' => 'content', 'value' => '={{ $json.rewritten_html }}'], $nodes['Update WP Post (Rewrite)']['bodyParameters']['parameters'] ?? [], true));

harness_exit();
