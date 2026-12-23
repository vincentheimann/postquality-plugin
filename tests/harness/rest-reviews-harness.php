<?php
/**
 * REST reviews harness for story 5.4 (detail panel + trigger flow) — the
 * I/O & Edge-Case Matrix rows the plugin side owns: GET /reviews/{id}
 * shaping (int score, display date via get_date_from_gmt, 50-row limit,
 * raw result_data on bad JSON) and the `in_flight` derivation behind the
 * list's polling. Bug 31 adds POST /save-review's failure contract and
 * static checks that the n8n template speaks it (behavior per node lives
 * in template-failure-harness.php). WP + wpdb stubs copied from rest-posts-harness.php, no
 * WP install. Bug 137 adds the same-second rows: the latest row per post
 * and command is the highest id (the reviews order, the in_flight join and
 * latest_id(), read by the trigger).
 */

date_default_timezone_set('UTC');

define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');

$GLOBALS['tw'] = [
    'caps'      => ['postquality_view_reviews'],
    'user_id'   => 42,
    'user_meta' => [],
    'options'   => site_options(),
];
$GLOBALS['pqm_routes'] = [];

/* ─── Harness-specific WP stubs (the shared world is lib/wp-stubs.php) ── */
function plugin_dir_url($f) { return ''; }
/* The site's options every row starts from (the bootstrap's store); a row replaces tw.options through this. */
function site_options(array $extra = []): array { return $extra + ['date_format' => 'Y-m-d', 'time_format' => 'H:i', 'postquality_settings' => []]; }
function get_post($id) { return (int) $id === 7 ? (object) ['ID' => 7] : null; }
function current_time($type, $gmt = 0) { return '2026-10-06 12:00:00'; }
function current_user_can($cap) { return in_array($cap, $GLOBALS['tw']['caps'], true); }
function apply_filters($tag, $value) { return $value; }
function get_locale() { return 'en_US'; }
function switch_to_locale($l) { return false; } // already the site locale
function restore_previous_locale() { return false; }
function is_admin() { return false; }
function home_url($p = '') { return ($GLOBALS['tw']['home'] ?? 'https://example.com') . $p; }
function rest_url($p = '') { return 'http://example.test:8080/blog/?rest_route=/' . ltrim($p, '/'); } // plain permalinks, port, subdirectory
/* Story 35: postquality_n8n_payload() runs for real — post 7 is a page; post 8's type is not in REST. */
class WP_Post {
    public function __construct(public $ID = 0, public $post_name = '', public $post_type = 'post') {}
}
function rest_get_route_for_post($post) { return $post->ID === 7 ? '/wp/v2/pages/7' : ''; }
function get_post_field($field, $id) { return '<p>Body text.</p>'; }
function wp_strip_all_tags($s) { return strip_tags((string) $s); }
function has_excerpt($id) { return false; }
function wp_trim_words($s, $n = 55, $more = null) { return (string) $s; }
function get_the_title($id) { return 'A page'; }
function get_permalink($id) { return 'http://example.test:8080/blog/?page_id=' . $id; }
function get_post_meta($id, $key, $single) { return ''; }
/* WP core polyfills mb_substr (compat.php) when mbstring is missing, as on this CLI. */
if (!function_exists('mb_substr')) { function mb_substr($s, $start, $length = null, $encoding = null) { return substr($s, $start, $length); } }
function get_edit_post_link($id, $context = 'display') { return '/wp-admin/post.php?post=' . $id . '&action=edit'; }
/* Site timezone pinned to Europe/Zurich (UTC+2 in October): a stored GMT value must shift on display. */
function get_date_from_gmt($gmt, $format = 'Y-m-d H:i:s') {
    $d = new DateTime($gmt, new DateTimeZone('UTC'));
    $d->setTimezone(new DateTimeZone('Europe/Zurich'));
    return $d->format($format);
}
function register_rest_route($ns, $route, $args) { $GLOBALS['pqm_routes'][$ns . $route . (($args['methods'] ?? '') === 'DELETE' ? '#DELETE' : '')] = $args; } // PQM-52: the DELETE handler of /reviews/{id} is its own entry
function get_current_user_id() { return $GLOBALS['tw']['user_id']; }
function get_user_meta($uid, $key, $single) { return $GLOBALS['tw']['user_meta'][$uid][$key] ?? ''; }
function wp_date($format, $ts = null) {
    if ($format === 'Y-m' && $ts === null) { return '2026-10'; }
    return gmdate($format, $ts ?? time());
}
function wp_timezone() { return new DateTimeZone('UTC'); }

/* ─── wpdb stub ──────────────────────────────────────────────────────── */
class PQM_Stub_WPDB {
    public $prefix = 'wp_';
    public $posts = 'wp_posts';
    public $prepared = [];      // every prepare(): ['sql' => ..., 'args' => [...]]
    public $results_queue = []; // rows returned by successive get_results()
    public $results_sql = [];   // SQL of every get_results(), in call order

    public function prepare($sql, ...$args) {
        $this->prepared[] = ['sql' => $sql, 'args' => $args];
        return $sql;
    }
    public function get_results($sql, $output = ARRAY_A) {
        $this->results_sql[] = $sql;
        return array_shift($this->results_queue) ?: [];
    }
    public $var_queue = [];     // values returned by successive get_var(), 0 once empty
    public $var_sql = [];       // SQL of every get_var(), in call order
    public function get_var($sql) {
        $this->var_sql[] = $sql;
        return $this->var_queue ? array_shift($this->var_queue) : 0;
    }
    public $inserted = [];      // every insert(): ['table' => ..., 'data' => [...]]
    public $insert_id = 0;
    public $deleted = [];       // every delete(): ['table' => ..., 'where' => [...], 'format' => [...]] (PQM-52)
    public $delete_result = 1;  // what delete() answers: a row count, or false
    public function delete($table, $where, $format = null) {
        $this->deleted[] = ['table' => $table, 'where' => $where, 'format' => $format];
        return $this->delete_result;
    }
    public function insert($table, $data, $format = null) {
        $this->inserted[] = ['table' => $table, 'data' => $data];
        $this->insert_id = count($this->inserted);
        return 1;
    }
}

/* ─── Load the plugin bootstrap ──────────────────────────────────────── */
require __DIR__ . '/lib/wp-stubs.php'; // runner, WP classes, the common stubs, fs-stub.php
require dirname(__DIR__, 2) . '/postquality/postquality.php';

/* ─── Helpers ────────────────────────────────────────────────────────── */
function fresh_wpdb(array $results_queue): PQM_Stub_WPDB {
    global $wpdb;
    $wpdb = new PQM_Stub_WPDB();
    $wpdb->results_queue = $results_queue;
    return $wpdb;
}

/** One stored row as $wpdb returns it (strings, raw JSON). */
function stored_row(int $id, string $command, string $score, string $status, string $result, string $reviewed_at, ?string $created_at = null): array {
    return [
        'id'            => (string) $id,
        'post_id'       => '7',
        'command'       => $command,
        'overall_score' => $score,
        'status'        => $status,
        'result_data'   => $result,
        'reviewed_at'   => $reviewed_at,
        'created_at'    => $created_at ?? $reviewed_at,
    ];
}

/* Row: registration — /reviews/{id}: GET, the view-reviews gate plus the right to read the post (bug 153, post-rights-harness.php holds its rows) */
echo "Route registration\n";
PostQuality_REST_API::register_routes();
$route = $GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . '/reviews/(?P<post_id>\d+)'] ?? null;
check('/reviews/{id} registered as GET', $route !== null && $route['methods'] === WP_REST_Server::READABLE);
check('/reviews/{id} gated by check_read_reviews (bug 153)', ($route['permission_callback'] ?? null) === ['PostQuality_REST_API', 'check_read_reviews']);

/* Row: detail shape — same array as today plus int overall_score + reviewed_at_display */
echo "Detail shape\n";
$wpdb = fresh_wpdb([[
    stored_row(3, 'review', '72', 'ship', '{"structure":{"score":80},"top_edits":["Tighten the intro"]}', '2026-10-05 09:30:00'),
    stored_row(2, 'takeaways', '0', 'processing', '{"summary":"Running asynchronously in n8n..."}', '2026-10-05 09:29:00', gmdate('Y-m-d H:i:s', time() - 60)), // bug 142: a fresh placeholder (the stub's clock is fixed, the age rule reads time())
    stored_row(1, 'review', '41', 'needs_revision', 'not json', '2026-09-01 08:00:00'),
]]);
$res = PostQuality_REST_API::get_reviews_callback(new WP_REST_Request(['post_id' => '7']));
check('200 response', $res instanceof WP_REST_Response && $res->get_status() === 200);
$rows = $res->get_data();
check('response is the plain array of rows, newest first', is_array($rows) && count($rows) === 3 && $rows[0]['id'] === '3');
check('row keys: stored columns byte-identical, reviewed_at_display appended',
    array_keys($rows[0]) === ['id', 'post_id', 'command', 'overall_score', 'status', 'result_data', 'reviewed_at', 'created_at', 'reviewed_at_display']);
check('overall_score cast to int (72, 0, 41)',
    $rows[0]['overall_score'] === 72 && $rows[1]['overall_score'] === 0 && $rows[2]['overall_score'] === 41);
check('reviewed_at_display converts the stored GMT value to the site timezone (UTC+2) in the site format',
    $rows[0]['reviewed_at_display'] === '2026-10-05 11:30');
check('reviewed_at kept raw (GMT) beside the display value', $rows[0]['reviewed_at'] === '2026-10-05 09:30:00');
check('valid result_data decoded to an array',
    $rows[0]['result_data'] === ['structure' => ['score' => 80], 'top_edits' => ['Tighten the intro']]);
check('processing placeholder decoded too', $rows[1]['result_data'] === ['summary' => 'Running asynchronously in n8n...']);
check('invalid JSON stays the raw string', $rows[2]['result_data'] === 'not json');

/* Row: limit — up to 50 rows, prepared */
echo "Row limit\n";
$p = null;
foreach ($wpdb->prepared as $q) {
    if (strpos($q['sql'], 'FROM %i WHERE post_id = %d') !== false) { $p = $q; }
}
check('query is FROM %i WHERE post_id = %d ... LIMIT %d', $p !== null && str_ends_with($p['sql'], ' LIMIT %d'));
check('prepared with [table, 7, table, 7, 50]: the placeholder filter reads the same post', $p !== null && $p['args'] === ['wp_postquality_reviews', 7, 'wp_postquality_reviews', 7, 50]);

/* Bug 137, fast failure: a placeholder and its error row stored in the same second.
   The stub runs no SQL, so the order is asserted on the query: by id alone, the order
   every other reader's MAX(id) pick follows, with no reviewed_at before it. */
echo "Same-second rows (bug 137)\n";
check('fast failure: newest id first and nothing else, so the error row leads its placeholder of the same second',
    $p !== null && str_ends_with($p['sql'], ' ORDER BY id DESC LIMIT %d') && !str_contains($p['sql'], 'reviewed_at'));

/* Bug 142, the plan's matrix rows on the reading side. The stub runs no SQL: what a query drops is
   asserted on its text (the Local walk runs it on MySQL); what the route does with the rows it gets is run. */
echo "Placeholders (bug 142)\n";
$history_sql = $p['sql'];
check('placeholder + result, one command twice, two commands: a placeholder is returned only while it is the newest row of its post and command (MAX(id) per command), every other status is returned as stored',
    str_contains($history_sql, "WHERE post_id = %d AND ( status <> 'processing' OR id IN ( SELECT MAX(id) FROM %i WHERE post_id = %d GROUP BY command ) )"));
$limit_minutes = 15 * 60;
check('RUN_TIMEOUT is 15 minutes, a literal', PostQuality_DB::RUN_TIMEOUT === $limit_minutes);
$now = strtotime('2026-12-22 12:00:00 UTC');
check('run_cutoff(): GMT, exactly 15:00 before $now', PostQuality_DB::run_cutoff($now) === '2026-12-22 11:45:00');
$aged = static fn(int $seconds, string $status = 'processing') => ['status' => $status, 'created_at' => gmdate('Y-m-d H:i:s', $now - $seconds)];
check('alone, 14:50 (890 s): not expired, still in flight', PostQuality_DB::is_expired($aged(890), $now) === false);
check('alone, 15:10 (910 s): expired', PostQuality_DB::is_expired($aged(910), $now) === true);
check('at the limit: created_at = run_cutoff($now) is expired', PostQuality_DB::is_expired(['status' => 'processing', 'created_at' => PostQuality_DB::run_cutoff($now)], $now) === true);
check('one second later: still in flight', PostQuality_DB::is_expired($aged(899), $now) === false);
check('only a placeholder expires: a stored result of any age is not', PostQuality_DB::is_expired($aged(99999, 'needs_revision'), $now) === false && PostQuality_DB::is_expired($aged(99999, 'error'), $now) === false);
check('a row with no created_at never expires', PostQuality_DB::is_expired(['status' => 'processing'], $now) === false);
$reason = 'n8n did not call back within 15 minutes. Run the command again.';
fresh_wpdb([[
    stored_row(30, 'rewrite', '0', 'processing', '{"summary":"Running"}', '2026-01-02 08:00:00', '2026-01-02 08:00:00'), // existing site: months old, newest of its command
    stored_row(29, 'takeaways', '0', 'processing', '{"summary":"Running"}', '2026-12-22 11:59:00', gmdate('Y-m-d H:i:s', time() - 120)),
    stored_row(28, 'review', '71', 'needs_revision', '{"top_edits":["x"]}', '2026-12-22 11:00:00'),
]]);
$before = $GLOBALS['wpdb']->inserted;
$rows = PostQuality_REST_API::get_reviews_callback(new WP_REST_Request(['post_id' => '7']))->get_data();
check('expired newest placeholder: returned as a failed run, status error, the reason in result_data.error',
    $rows[0]['status'] === 'error' && $rows[0]['result_data'] === ['error' => $reason]);
check('the failed run keeps its id, command and dates: the rest of the row is as stored',
    $rows[0]['id'] === '30' && $rows[0]['command'] === 'rewrite' && $rows[0]['created_at'] === '2026-01-02 08:00:00');
check('a fresh placeholder stays processing, a stored result is untouched', $rows[1]['status'] === 'processing' && $rows[1]['result_data'] === ['summary' => 'Running'] && $rows[2]['status'] === 'needs_revision' && $rows[2]['overall_score'] === 71);
check('nothing is written, deleted or changed by reading', $GLOBALS['wpdb']->inserted === $before && $GLOBALS['wpdb']->inserted === []);
fresh_wpdb([[
    stored_row(32, 'review', '64', 'needs_revision', '{"top_edits":["y"]}', '2026-12-22 11:58:00'), // the late result of a run that expired, newer id
]]);
$rows = PostQuality_REST_API::get_reviews_callback(new WP_REST_Request(['post_id' => '7']))->get_data();
check('late result: the result is the outcome, no failure shown', count($rows) === 1 && $rows[0]['status'] === 'needs_revision' && $rows[0]['result_data'] === ['top_edits' => ['y']]);

/* Row: no reviews — 200 with an empty array */
echo "No reviews\n";
fresh_wpdb([]);
$res = PostQuality_REST_API::get_reviews_callback(new WP_REST_Request(['post_id' => '9']));
check('200 with []', $res->get_status() === 200 && $res->get_data() === []);

/* Row: blank reviewed_at → empty display, no PHP notice */
echo "Blank date\n";
fresh_wpdb([[stored_row(5, 'review', '10', 'major_revision', '{}', '0000-00-00 00:00:00')]]);
$rows = PostQuality_REST_API::get_reviews_callback(new WP_REST_Request(['post_id' => '7']))->get_data();
check('zero date → empty reviewed_at_display', $rows[0]['reviewed_at_display'] === '');

/* Row: failed run as the shipped template posts it — stored as-is, the client decides */
echo "Failed run rows\n";
fresh_wpdb([[
    stored_row(6, 'review', '0', 'error', '{"error":"Review Agent returned invalid JSON."}', '2026-10-05 10:00:00'),
    stored_row(5, 'seo', '0', '', '{}', '2026-10-05 09:59:00'),
]]);
$rows = PostQuality_REST_API::get_reviews_callback(new WP_REST_Request(['post_id' => '7']))->get_data();
check('stored error row keeps status error and its message', $rows[0]['status'] === 'error' && $rows[0]['result_data'] === ['error' => 'Review Agent returned invalid JSON.']);
check('pre-v3 template fallback row: empty status, empty result, score 0', $rows[1]['status'] === '' && $rows[1]['result_data'] === [] && $rows[1]['overall_score'] === 0);

/* ─── POST /save-review: the failure contract (bug 31) ───────────────── */

/** Calls save_review_callback with a body as the template posts it; returns [response, inserted row data]. */
function save_body(array $body): array {
    $wpdb = fresh_wpdb([]);
    $res  = PostQuality_REST_API::save_review_callback(new WP_REST_Request($body));
    return [$res, $wpdb->inserted[0]['data'] ?? null];
}

/* Row: failed run — error_message non-empty → stored status error + the message */
echo "Save failed run\n";
$GLOBALS['tw']['options'] = site_options();
[$res, $row] = save_body([
    'post_id' => 7, 'command' => 'review', 'overall_score' => 0, 'status' => '', 'result' => [],
    'workflow_version' => 3,
    'error_message' => 'Review Agent could not get an answer from the model: Your credit balance is too low.',
]);
check('201 response', $res instanceof WP_REST_Response && $res->get_status() === 201);
check('stored status is error', $row['status'] === 'error');
check('stored result carries the message', $row['result_data'] === json_encode(['error' => 'Review Agent could not get an answer from the model: Your credit balance is too low.']));
check('score 0, command kept', $row['overall_score'] === 0 && $row['command'] === 'review');
$seen = $GLOBALS['tw']['options']['postquality_workflow_version_seen'] ?? null;
check('workflow version recorded as {3, via command, at now}', is_array($seen) && $seen['version'] === 3 && $seen['via'] === 'command'
    && abs($seen['at'] - time()) <= 5 && postquality_workflow_report() === $seen);

/* Row: a paid command sent to the Free workflow (bug 178) — the body Error Fallback sends is stored as an error, and the report says free */
echo "Save paid command rejected by the Free workflow\n";
$GLOBALS['tw']['options'] = site_options();
[$res, $row] = save_body([
    'post_id' => 7, 'command' => 'sources', 'overall_score' => 0, 'status' => '', 'result' => [],
    'workflow_version' => 12, 'workflow_variant' => 'free',
    'error_message' => 'This workflow has no step for the "sources" command.',
]);
check('201, stored as an error with the sentence', $res instanceof WP_REST_Response && $res->get_status() === 201 && $row['status'] === 'error'
    && $row['command'] === 'sources' && $row['result_data'] === json_encode(['error' => 'This workflow has no step for the "sources" command.']));
check('the stored report says version 12, variant free', postquality_workflow_report()['version'] === 12 && (postquality_workflow_report()['variant'] ?? null) === 'free');
$save_args = $GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . '/save-review']['args'] ?? [];
check('save-review on the Pro build: the command enum holds sources and not foo, the workflow_variant enum holds free',
    in_array('sources', $save_args['command']['enum'] ?? [], true) && !in_array('foo', $save_args['command']['enum'] ?? [], true)
    && in_array('free', $save_args['workflow_variant']['enum'] ?? [], true));

/* Rows: the reason in plain words (bug 141) — the provider's own message, never n8n's JSON body */
echo "Save failed run: plain reason\n";
$reasons = [
    'n8n 2.48.5 shape (escaped JSON in a string)' => [
        '401 - "{\"type\":\"error\",\"error\":{\"type\":\"authentication_error\",\"message\":\"invalid x-api-key\"},\"request_id\":\"req_x\"}"',
        'invalid x-api-key',
    ],
    'unescaped JSON body' => ['400 - {"error":{"message":"max_tokens too large"}}', 'max_tokens too large'],
    'top-level message' => ['500 - {"message":"Overloaded"}', 'Overloaded'],
    'error as a string' => ['500 - {"error":"Bad gateway"}', 'Bad gateway'],
    'plain reason' => ['Review Agent returned no usable result. Run the command again.', 'Review Agent returned no usable result. Run the command again.'],
    'braces, not JSON' => ['Unexpected token { in prompt', 'Unexpected token { in prompt'],
    'JSON without a message' => ['500 - {"foo":1}', '500 - {"foo":1}'],
];
foreach ($reasons as $label => [$raw, $plain]) {
    check("parser: $label → " . var_export($plain, true), postquality_plain_error($raw) === $plain);
}
[, $row] = save_body([
    'post_id' => 7, 'command' => 'rewrite', 'overall_score' => 0, 'status' => 'error', 'result' => [],
    'error_message' => $reasons['n8n 2.48.5 shape (escaped JSON in a string)'][0],
]);
check('callback stores the provider message, no HTTP code or request id (n8n 2.48.5 shape)',
    $row['status'] === 'error' && $row['result_data'] === json_encode(['error' => 'invalid x-api-key']));
[, $row] = save_body([
    'post_id' => 7, 'command' => 'review', 'overall_score' => 0, 'status' => 'error', 'result' => [],
    'error_message' => '400 - {"error":{"message":"<b>max_tokens</b> too large"}}',
]);
check('the parsed reason still passes sanitize_text_field (tags stripped)', $row['result_data'] === json_encode(['error' => 'max_tokens too large']));

/* Row: success — error_message '' is ignored, status/result stored as posted */
echo "Save completed run\n";
$result = ['overall_score' => 72, 'structure' => ['score' => 80], 'top_edits' => ['Tighten the intro']];
[, $with]    = save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 3, 'error_message' => '']);
[, $without] = save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 3]);
check('stored status and result as posted', $with['status'] === 'ship' && $with['overall_score'] === 72 && $with['result_data'] === json_encode($result));
check('stored row identical to a body without error_message', $with === $without);

/* Rows: save without a result (bug 155) — a call reporting no error needs an array result */
echo "Save without a result (bug 155)\n";
$fixed_report = ['version' => 12, 'via' => 'test', 'at' => 1700000000];
$base = ['post_id' => 7, 'command' => 'review', 'overall_score' => 0, 'status' => '', 'workflow_version' => 12];
$refused = [
    'no result' => $base,
    'null result' => $base + ['result' => null],
    'string result' => $base + ['result' => 'done'],
    'empty string result' => $base + ['result' => ''],
    'int result' => $base + ['result' => 42],
    'false result' => $base + ['result' => false],
];
foreach ($refused as $label => $body) {
    $GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $fixed_report]);
    try {
        [$res, $row] = save_body($body);
        check("$label: 400 pqm_invalid_result", $res instanceof WP_Error && $res->get_error_code() === 'pqm_invalid_result' && ($res->get_error_data()['status'] ?? null) === 400);
        check("$label: no row, version report unchanged", $row === null && $GLOBALS['tw']['options']['postquality_workflow_version_seen'] === $fixed_report);
    } catch (TypeError $e) {
        check("$label: 400 pqm_invalid_result (TypeError: " . $e->getMessage() . ')', false);
    }
}
$accepted = [
    'object result' => [$base + ['result' => ['overall_score' => 72]], json_encode(['overall_score' => 72])],
    'empty object result' => [$base + ['result' => []], '[]'],
    'list result' => [$base + ['result' => [1, 2]], '[1,2]'],
    'error, no result' => [['status' => 'error', 'error_message' => 'Boom'] + $base, json_encode(['error' => 'Boom'])],
    'error, scalar result' => [['error_message' => 'Boom', 'result' => 'done'] + $base, json_encode(['error' => 'Boom'])],
];
foreach ($accepted as $label => [$body, $stored]) {
    $GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $fixed_report]);
    try {
        [$res, $row] = save_body($body);
        check("$label: 201, stored $stored", $res instanceof WP_REST_Response && $res->get_status() === 201 && ($row['result_data'] ?? null) === $stored);
    } catch (TypeError $e) {
        check("$label: 201 (TypeError: " . $e->getMessage() . ')', false);
    }
}
$GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $fixed_report]);
try {
    $wpdb = fresh_wpdb([]);
    $res = PostQuality_REST_API::save_review_callback(new WP_REST_Request(['post_id' => 9, 'command' => 'review']));
    check('missing post, no result: 404 pqm_invalid_post, no row', $res instanceof WP_Error && $res->get_error_code() === 'pqm_invalid_post' && $wpdb->inserted === []);
} catch (TypeError $e) {
    check('missing post, no result: 404 (TypeError: ' . $e->getMessage() . ')', false);
}
$GLOBALS['tw']['options'] = site_options();

/* Rows: the workflow version report — callback writer, legacy read, forget on serve */
echo "Workflow version report\n";
$ping_report = ['version' => 5, 'via' => 'test', 'at' => 1700000000];
$GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $ping_report]);
save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result]);
check('callback without workflow_version (0): last report untouched', $GLOBALS['tw']['options']['postquality_workflow_version_seen'] === $ping_report);
save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 5]);
check('callback with workflow_version 5: replaces a ping\'s report, via command',
    $GLOBALS['tw']['options']['postquality_workflow_version_seen']['via'] === 'command' && postquality_workflow_report()['version'] === 5);
/* Story 54: the callback states the template variant; absent = Pro */
save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 5, 'workflow_variant' => 'free']);
check('callback from the Free template: recorded with variant free', ($GLOBALS['tw']['options']['postquality_workflow_version_seen']['variant'] ?? null) === 'free'
    && postquality_workflow_report()['variant'] === 'free');
save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 5, 'workflow_variant' => 'pro']);
check('callback stating pro: recorded without a variant (absent = Pro)', !array_key_exists('variant', $GLOBALS['tw']['options']['postquality_workflow_version_seen'])
    && !array_key_exists('variant', postquality_workflow_report()));
$variant_arg = $GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . '/save-review']['args']['workflow_variant'] ?? [];
check('save-review workflow_variant: optional string, enum free/pro (400 on others), default pro',
    ($variant_arg['required'] ?? null) === false && ($variant_arg['type'] ?? null) === 'string'
    && ($variant_arg['enum'] ?? null) === ['free', 'pro'] && ($variant_arg['default'] ?? null) === 'pro');
foreach ([4, '4'] as $legacy) { // WP returns a stored scalar as a string
    $GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $legacy]);
    check('legacy int option (' . gettype($legacy) . ') read as {4, via command, at 0}', postquality_workflow_report() === ['version' => 4, 'via' => 'command', 'at' => 0]);
}
$GLOBALS['tw']['options'] = site_options();
check('option absent: no report', postquality_workflow_report() === null);
/* n8n provisioning entry 7: a test's mis-wiring sentence rides with the report; only a test clears it */
$sentence = 'In n8n, no credential is set on Update WP Post (Rewrite): add one there, publish the workflow, then check again.';
$GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $ping_report + ['miswired' => $sentence]]);
check('a stored sentence: the report carries miswired', postquality_workflow_report() === $ping_report + ['miswired' => $sentence]);
save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 5]);
check('a command\'s callback while a sentence is stored: via command, the sentence kept', postquality_workflow_report()['via'] === 'command'
    && postquality_workflow_report()['miswired'] === $sentence);
$GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $ping_report + ['miswired' => '']]);
check('an empty sentence: the report carries no miswired key', postquality_workflow_report() === $ping_report);
$GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $ping_report + ['miswired' => $sentence]]);
PostQuality_REST_API::workflow_callback();
check('GET /workflow (a serve) forgets the report, the sentence with it', postquality_workflow_report() === null);
$GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => $ping_report]);
$res = PostQuality_REST_API::workflow_callback();
check('GET /workflow (n8n Import from URL): serves the template and forgets the report',
    $res instanceof WP_REST_Response && isset($res->get_data()->nodes) && !isset($GLOBALS['tw']['options']['postquality_workflow_version_seen'])
    && postquality_workflow_report() === null);

/* Provisioning entry 3: the per-site webhook path */
$served  = json_decode(json_encode($res->get_data()), true);
$trigger = array_column($served['nodes'], null, 'name')['Webhook Trigger'];
check('GET /workflow: the trigger path is pqm-execute-example-com, no __PQM_ placeholder left',
    $trigger['parameters']['path'] === 'pqm-execute-example-com' && postquality_webhook_path() === 'pqm-execute-example-com'
    && !str_contains(json_encode($served), '__PQM_'));
check('GET /workflow: Respond Accepted replies and Parse Input stamps POSTQUALITY_WORKFLOW_VERSION',
    json_decode(array_column($served['nodes'], null, 'name')['Respond Accepted']['parameters']['responseBody'], true) === ['ok' => true, 'workflow_version' => POSTQUALITY_WORKFLOW_VERSION, 'workflow_revision' => POSTQUALITY_WORKFLOW_REVISION]
    && str_contains(array_column($served['nodes'], null, 'name')['Parse Input']['parameters']['jsCode'], 'workflow_version: ' . POSTQUALITY_WORKFLOW_VERSION . ','));
foreach ([
    'https://Blog.Example.com'      => 'pqm-execute-blog-example-com', // capitals
    'https://my_blog.example.com/x' => 'pqm-execute-my-blog-example-com', // a non-slug char, the path ignored
    'https://.example.com.'         => 'pqm-execute-example-com', // no leading/trailing dash
    '/'                             => 'pqm-execute-my-site', // host unknown, as the credential names
] as $home => $want) {
    $GLOBALS['tw']['home'] = $home;
    check("webhook path for home $home: $want", postquality_webhook_path() === $want);
}
unset($GLOBALS['tw']['home']);
$admin_src = file_get_contents(dirname(__DIR__, 2) . '/postquality/admin/class-pqm-admin.php');
check('Download forgets the report only once the template is found (after the not-found wp_die)',
    (bool) preg_match("/function download_workflow\(\).*?postquality_workflow_json\(\).*?wp_die\(.*?delete_option\('postquality_workflow_version_seen'\).*?echo \\\$json/s", $admin_src));
$GLOBALS['tw']['options'] = site_options();

/* ─── Template contract (static checks on templates/n8n-workflow.json) ── */
echo "Template contract\n";
$tpl   = json_decode(file_get_contents(dirname(__DIR__, 2) . '/postquality/templates/n8n-workflow.json'), true);
$nodes = array_column($tpl['nodes'], null, 'name');
check('template parses', is_array($tpl) && isset($nodes['POST Result to WordPress']));
check('POST body forwards error_message only for failure items',
    strpos($nodes['POST Result to WordPress']['parameters']['body'], "error_message: \$json.error ? (\$json.message ||") !== false);
$missing = [];
foreach ($nodes as $name => $n) {
    foreach (explode("\n", $n['parameters']['jsCode'] ?? '') as $line) {
        // Only Parse Input's rejection (bug 178, `{ ...item, error: true }`) may lack a message: it is the command item, and Error Fallback adds the sentence
        $is_rejection = $name === 'Parse Input' && trim($line) === 'return [{ json: { ...item, error: true } }];';
        if (strpos($line, 'error: true') !== false && strpos($line, 'message') === false && !$is_rejection) { $missing[] = $name; }
    }
}
check('every Code node line containing "error: true" also mentions message', $missing === []);
$into_update = [];
foreach ($tpl['connections'] as $from => $c) {
    foreach ($c['main'] as $out => $targets) {
        foreach ($targets as $t) {
            if ($t['node'] === 'Update WP Post (Rewrite)') { $into_update[] = "$from#$out"; }
        }
    }
}
check('Update WP Post (Rewrite) reached only through Rewrite Parsed? (true output)', $into_update === ['Rewrite Parsed?#0']);
preg_match_all('/workflow_version: (\d+)/', $nodes['Parse Input']['parameters']['jsCode'], $m);
check('every Parse Input stamp === POSTQUALITY_WORKFLOW_VERSION (the command item\'s and, story 2, the ping item\'s)', count($m[1]) === 2 && array_unique(array_map('intval', $m[1])) === [POSTQUALITY_WORKFLOW_VERSION]);

/* PQM-58: the template revision, stamped where the version is, in both templates, equal to the plugin's constant */
echo "Template revision (PQM-58)\n";
check('POSTQUALITY_WORKFLOW_REVISION is a whole number above 0', is_int(POSTQUALITY_WORKFLOW_REVISION) && POSTQUALITY_WORKFLOW_REVISION > 0);
foreach (['n8n-workflow.json' => 'Pro', 'n8n-workflow-free.json' => 'Free'] as $file => $label) {
    $t  = json_decode(file_get_contents(dirname(__DIR__, 2) . '/postquality/templates/' . $file), true);
    $tn = array_column($t['nodes'], null, 'name');
    preg_match_all('/workflow_revision: (\d+)/', $tn['Parse Input']['parameters']['jsCode'], $rm);
    $reply = json_decode($tn['Respond Accepted']['parameters']['responseBody'] ?? '', true); // the immediate reply since PQM-86
    check("$label: Parse Input stamps the revision on the command item and the ping item, === the constant",
        count($rm[1]) === 2 && array_unique(array_map('intval', $rm[1])) === [POSTQUALITY_WORKFLOW_REVISION]
        && (bool) preg_match('/^  workflow_version: \d+,\n(  workflow_variant: \'free\',\n)?  workflow_revision: \d+,$/m', $tn['Parse Input']['parameters']['jsCode']));
    check("$label: the immediate reply (Respond Accepted) carries workflow_revision === the constant", ($reply['workflow_revision'] ?? null) === POSTQUALITY_WORKFLOW_REVISION
        && ($reply['workflow_version'] ?? null) === POSTQUALITY_WORKFLOW_VERSION);
    check("$label: the callback body sends workflow_revision from the item, 0 when absent",
        str_contains($tn['POST Result to WordPress']['parameters']['body'], 'workflow_revision: $json.workflow_revision || 0, '));
}
$revision_arg = $GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . '/save-review']['args']['workflow_revision'] ?? [];
check('save-review workflow_revision: optional integer, default 0', ($revision_arg['required'] ?? null) === false && ($revision_arg['type'] ?? null) === 'integer' && ($revision_arg['default'] ?? null) === 0);
$GLOBALS['tw']['options'] = site_options();
save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 12, 'workflow_revision' => 1]);
check('a callback with workflow_revision 1: recorded beside the version', ($GLOBALS['tw']['options']['postquality_workflow_version_seen']['revision'] ?? null) === 1
    && postquality_workflow_report()['revision'] === 1 && postquality_workflow_report()['version'] === 12);
save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 12]);
check('a callback without workflow_revision (every workflow before PQM-58): no revision stored, the report reads 0',
    !array_key_exists('revision', $GLOBALS['tw']['options']['postquality_workflow_version_seen']) && (postquality_workflow_report()['revision'] ?? 0) === 0);
$GLOBALS['tw']['options'] = site_options(['postquality_workflow_version_seen' => ['version' => 12, 'via' => 'test', 'at' => 1700000000, 'revision' => '3']]);
check('a stored revision reads as a whole number', postquality_workflow_report()['revision'] === 3);
// PQM-58 review: the callback passed the token check, but its revision is still bounded: the review is saved whatever the value.
foreach (['PHP_INT_MIN' => [PHP_INT_MIN, null], 'negative' => [-5, null], 'PHP_INT_MAX' => [PHP_INT_MAX, 1000000]] as $label => [$forged, $stored]) {
    $GLOBALS['tw']['options'] = site_options();
    [$res, $row] = save_body(['post_id' => 7, 'command' => 'review', 'overall_score' => 72, 'status' => 'ship', 'result' => $result, 'workflow_version' => 12, 'workflow_revision' => $forged]);
    check("a callback with a forged workflow_revision ($label): saved (201), the version recorded, revision " . ($stored ?? 'none'),
        $res instanceof WP_REST_Response && $res->get_status() === 201 && $row !== null && postquality_workflow_report()['version'] === 12
        && ($GLOBALS['tw']['options']['postquality_workflow_version_seen']['revision'] ?? null) === $stored);
}
$GLOBALS['tw']['options'] = site_options();

/* ─── Story 35: the n8n connection is secured and host-agnostic ──────── */
echo "Secured, host-agnostic connection (story 35)\n";
check('POSTQUALITY_WORKFLOW_VERSION is 12', POSTQUALITY_WORKFLOW_VERSION === 12);
$trigger = $nodes['Webhook Trigger'];
check('PQM-86: the Webhook Trigger answers through the Respond to Webhook nodes, with no Response Data of its own',
    ($trigger['parameters']['responseMode'] ?? null) === 'responseNode' && !isset($trigger['parameters']['options']['responseData']));
check('Respond Accepted answers {"ok":true,"workflow_version":…,"workflow_revision":…} with code 200 (the ping handshake), then Route Command runs',
    $nodes['Respond Accepted']['type'] === 'n8n-nodes-base.respondToWebhook' && $nodes['Respond Accepted']['parameters']['respondWith'] === 'json'
    && !isset($nodes['Respond Accepted']['parameters']['options']['responseCode'])
    && json_decode($nodes['Respond Accepted']['parameters']['responseBody'], true) === ['ok' => true, 'workflow_version' => POSTQUALITY_WORKFLOW_VERSION, 'workflow_revision' => POSTQUALITY_WORKFLOW_REVISION]
    && ($tpl['connections']['Respond Accepted']['main'][0][0]['node'] ?? null) === 'Route Command');
check('Respond Refused answers 400 {ok: false, error: <message>} and ends the run (no callback)',
    $nodes['Respond Refused']['type'] === 'n8n-nodes-base.respondToWebhook' && ($nodes['Respond Refused']['parameters']['options']['responseCode'] ?? null) === 400
    && $nodes['Respond Refused']['parameters']['responseBody'] === '={{ JSON.stringify({ ok: false, error: $json.message }) }}'
    && empty($tpl['connections']['Respond Refused']['main'][0] ?? []));
check('Parse Input → Call Accepted? → (true) Respond Accepted, (false) Respond Refused',
    ($tpl['connections']['Parse Input']['main'][0][0]['node'] ?? null) === 'Call Accepted?'
    && ($tpl['connections']['Call Accepted?']['main'][0][0]['node'] ?? null) === 'Respond Accepted'
    && ($tpl['connections']['Call Accepted?']['main'][1][0]['node'] ?? null) === 'Respond Refused');
check('Webhook Trigger checks Header Auth with the per-site credential',
    ($trigger['parameters']['authentication'] ?? null) === 'headerAuth'
    && ($trigger['credentials'] ?? null) === ['httpHeaderAuth' => ['name' => 'PostQuality webhook - __PQM_SITE_HOST__']]);
$rewrite_url = $nodes['Update WP Post (Rewrite)']['parameters']['url'];
check('rewrite PATCHes the payload\'s post_rest_url as-is (no scheme, host or /wp-json assembled)',
    $rewrite_url === "={{ \$('Parse Input').first().json.post_rest_url }}");
check('Parse Input passes post_rest_url through',
    str_contains($nodes['Parse Input']['parameters']['jsCode'], "post_rest_url: body.post_rest_url || ''"));

/* ─── Story 2: the test ping's callback — the template's way back and the route it lands on ── */
echo "Round-trip ping (story 2)\n";
check('Ping OK → Result Ready → POST Result to WordPress, passing the item through with the result fields a review carries',
    ($tpl['connections']['Ping OK']['main'][0][0]['node'] ?? null) === 'Result Ready'
    && ($tpl['connections']['Result Ready']['main'][0][0]['node'] ?? null) === 'POST Result to WordPress'
    && str_contains($nodes['Ping OK']['parameters']['jsCode'], "return [{ json: { ...d, overall_score: 0, status: '', result: '{}' } }];"));
check('Parse Input\'s ping item carries callback_url, auth_token and the stamp (one line)',
    (bool) preg_match("/^  return \[\{ json: \{ command: 'ping', ping: true, error: false, callback_url: callbackUrl, auth_token: authToken, notification_url: '', workflow_version: " . POSTQUALITY_WORKFLOW_VERSION . ", workflow_revision: " . POSTQUALITY_WORKFLOW_REVISION . " \} \}\];$/m", $nodes['Parse Input']['parameters']['jsCode']));
$ping_route = $GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . '/ping/(?P<id>[A-Za-z0-9]{20})'] ?? null;
check('POST /ping/{id} registered: a 20-character id, check_ping_token, ping_callback', is_array($ping_route) && $ping_route['methods'] === 'POST'
    && $ping_route['permission_callback'] === ['PostQuality_REST_API', 'check_ping_token'] && $ping_route['callback'] === ['PostQuality_REST_API', 'ping_callback']);
check('the pending ping lives in PostQuality_Admin::PING_OPTION = postquality_ping, claimable for PING_LIVE = 60 s, waited for PING_WAIT = 8 s',
    PostQuality_Admin::PING_OPTION === 'postquality_ping' && PostQuality_Admin::PING_LIVE === 60 && PostQuality_Admin::PING_WAIT === 8);
$GLOBALS['tw']['options'] = site_options(['postquality_settings' => ['webhook_token' => 'tok-2']]);
$ping_id   = 'abcdefghij0123456789';
$pending   = ['id' => $ping_id, 'at' => time()];
$callback  = static function (string $id, string $token) use ($ping_route) {
    $request = new WP_REST_Request(['id' => $id], null, ['X-PQM-Token' => $token]);
    $GLOBALS['tw']['writes'] = [];
    if (!call_user_func($ping_route['permission_callback'], $request)) { return 'refused'; }
    return call_user_func($ping_route['callback'], $request);
};
$GLOBALS['tw']['options']['postquality_ping'] = $pending;
$res = $callback($ping_id, 'tok-2');
check('right token, the pending id: 200 {ok: true}, the pending ping marked received (id and at kept)', $res instanceof WP_REST_Response && $res->get_status() === 200
    && $res->get_data() === ['ok' => true] && $GLOBALS['tw']['options']['postquality_ping'] === ['state' => 'received'] + $pending && $GLOBALS['tw']['writes'] === ['postquality_ping']);
$GLOBALS['tw']['options']['postquality_ping'] = $pending;
$res = $callback($ping_id, 'not-this-sites-token');
check('wrong token, the pending id: refused, the pending ping marked refused (the waiting test names the token)', $res === 'refused'
    && $GLOBALS['tw']['options']['postquality_ping'] === ['state' => 'refused'] + $pending && $GLOBALS['tw']['writes'] === ['postquality_ping']);
$GLOBALS['tw']['options']['postquality_ping'] = $pending;
$res = $callback('zzzzzzzzzzzzzzzzzzzz', 'not-this-sites-token');
check('wrong token, another id: refused, nothing written', $res === 'refused' && $GLOBALS['tw']['options']['postquality_ping'] === $pending && $GLOBALS['tw']['writes'] === []);
$res = $callback('zzzzzzzzzzzzzzzzzzzz', 'tok-2');
check('right token, an unknown id: 404 pqm_ping_unknown, nothing written', $res instanceof WP_Error && $res->get_error_code() === 'pqm_ping_unknown'
    && $res->get_error_data() === ['status' => 404] && $GLOBALS['tw']['options']['postquality_ping'] === $pending && $GLOBALS['tw']['writes'] === []);
$stale = ['id' => $ping_id, 'at' => time() - 61];
$GLOBALS['tw']['options']['postquality_ping'] = $stale;
$res = $callback($ping_id, 'tok-2');
check('right token, the id of a ping older than 60 s: 404, nothing written', $res instanceof WP_Error && $res->get_error_code() === 'pqm_ping_unknown'
    && $GLOBALS['tw']['options']['postquality_ping'] === $stale && $GLOBALS['tw']['writes'] === []);
$res = $callback($ping_id, 'not-this-sites-token');
check('wrong token, the id of a stale ping: refused, nothing written', $res === 'refused' && $GLOBALS['tw']['options']['postquality_ping'] === $stale && $GLOBALS['tw']['writes'] === []);
unset($GLOBALS['tw']['options']['postquality_ping']);
$res = $callback($ping_id, 'tok-2');
check('no pending ping at all: 404, nothing written', $res instanceof WP_Error && $res->get_error_code() === 'pqm_ping_unknown' && $GLOBALS['tw']['writes'] === []);
$GLOBALS['tw']['options']['postquality_ping'] = $pending;
$GLOBALS['tw']['caps'][] = 'postquality_run_free_agents';
$res = $callback($ping_id, '');
check('a logged-in user who may run agents, without the header: refused, as on /save-review (bug 153: the token only), the pending ping marked refused',
    $res === 'refused' && $GLOBALS['tw']['options']['postquality_ping'] === ['state' => 'refused'] + $pending);
$GLOBALS['tw']['caps'] = ['postquality_view_reviews'];
check('/ping/{id} ignores workflow_variant and every other field: no args schema', !isset($ping_route['args']));
check('uninstall removes the pending ping option', str_contains(file_get_contents(dirname(__DIR__, 2) . '/postquality/includes/class-pqm-activator.php'), "'postquality_ping'") && str_contains(file_get_contents(dirname(__DIR__, 2) . '/postquality/includes/class-pqm-activator.php'), 'delete_option( $new );')); // story 91: every mapped option, new and old
$GLOBALS['tw']['options'] = site_options();

/* Payload: the post's own REST address, '' when its type is not in REST */
$payload = postquality_n8n_payload(new WP_Post(7, 'a-page', 'page'), 'rewrite', postquality_get_settings());
check('payload post_rest_url = rest_url() of the post\'s own route (page, plain permalinks, port, subdirectory)',
    $payload['post_rest_url'] === 'http://example.test:8080/blog/?rest_route=/wp/v2/pages/7');
$payload = postquality_n8n_payload(new WP_Post(8, 'hidden', 'pqm_private_type'), 'rewrite', postquality_get_settings());
check('post type not in REST → post_rest_url \'\'', $payload['post_rest_url'] === '');

/* Headers: one home for the token header, used by Run, cron and ping */
check('postquality_n8n_headers(): JSON content type + X-PQM-Token = the webhook token',
    postquality_n8n_headers(['webhook_token' => 'tok-35']) === ['Content-Type' => 'application/json', 'X-PQM-Token' => 'tok-35']);
$sources = implode('', array_map(static fn($f) => file_get_contents(dirname(__DIR__, 2) . '/postquality/' . $f),
    ['includes/class-pqm-rest-api.php', 'includes/class-pqm-cron.php', 'admin/class-pqm-admin.php']));
check('every wp_remote_post to n8n sends postquality_n8n_headers() (Run, cron, ping)',
    substr_count($sources, 'wp_remote_post(') === 3 && substr_count($sources, 'postquality_n8n_headers(') === 3
    && !str_contains($sources, "'headers' => ['Content-Type'") && !str_contains($sources, "'headers' => [ 'Content-Type'"));

/* ─── in_flight derivation (PostQuality_DB::get_in_flight_for_posts) ─────────── */

/* Row: list in-flight — latest row per post+command is processing → in_flight */
echo "In flight\n";
$wpdb = fresh_wpdb([[
    ['post_id' => '7', 'command' => 'takeaways'],
    ['post_id' => '7', 'command' => 'review'],
    ['post_id' => '9', 'command' => 'seo'],
]]);
$map = PostQuality_DB::get_in_flight_for_posts([7, 9, 11]);
check('map keyed by post_id → commands, posts with nothing in flight absent',
    $map === [7 => ['takeaways', 'review'], 9 => ['seo']]);
$sql = $wpdb->results_sql[0];
check('one query', count($wpdb->results_sql) === 1);
check('picks the latest row per post+command as MAX(id), grouped per command, and joins on that id (bug 137: newer run, other command of the same second)',
    strpos($sql, 'SELECT MAX(id) AS max_id') !== false
    && strpos($sql, 'GROUP BY post_id, command') !== false
    && strpos($sql, ') r2 ON r1.id = r2.max_id') !== false);
check('fast failure / fast success: no reviewed_at in the pick, so a result in its placeholder\'s second is the latest and nothing is in flight',
    strpos($sql, 'reviewed_at') === false);
check('filters on the processing status of that latest row, younger than 15 minutes (bug 142)', strpos($sql, "WHERE r1.status = 'processing' AND r1.created_at > %s") !== false);
$args = $wpdb->prepared[0]['args'];
check('post ids prepared as %d placeholders, then the GMT cutoff (RUN_TIMEOUT before now)',
    array_slice($args, 0, 3) === [7, 9, 11] && count($args) === 4
    && in_array($args[3], [PostQuality_DB::run_cutoff(), PostQuality_DB::run_cutoff(time() - 1)], true)
    && strpos($wpdb->prepared[0]['sql'], 'IN (%d,%d,%d)') !== false);

/* Row: empty id list — no query at all */
echo "In flight, no posts\n";
$wpdb = fresh_wpdb([]);
check('[] → [] without touching wpdb', PostQuality_DB::get_in_flight_for_posts([]) === [] && $wpdb->results_sql === []);

/* Row: nothing processing — empty map */
echo "In flight, none\n";
fresh_wpdb([[]]);
check('no processing rows → []', PostQuality_DB::get_in_flight_for_posts([7]) === []);

/* Bug 137: latest_id() — the trigger's read of a post's newest row of one command */
echo "Latest id (bug 137)\n";
$wpdb = fresh_wpdb([]);
$wpdb->var_queue = ['12', null]; // $wpdb answers a string, or null when the post has no row of that command
check('latest_id() casts MAX(id) to int', PostQuality_DB::latest_id(7, 'review') === 12);
check('no row of that command → 0', PostQuality_DB::latest_id(7, 'Takeaways') === 0);
check('one query per call: MAX(id) of that post and command, prepared',
    count($wpdb->var_sql) === 2
    && $wpdb->prepared[0]['sql'] === 'SELECT MAX(id) FROM %i WHERE post_id = %d AND command = %s'
    && $wpdb->prepared[0]['args'] === ['wp_postquality_reviews', 7, 'review']);
check('the command is sanitized like save_review() stores it', $wpdb->prepared[1]['args'] === ['wp_postquality_reviews', 7, 'takeaways']);

/* ─── PQM-52: DELETE /reviews/{post_id} ──────────────────────────────── */
echo "Delete a post's results (PQM-52)\n";
PostQuality_REST_API::register_routes();
$del = $GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . '/reviews/(?P<post_id>\d+)#DELETE'] ?? null;
check('/reviews/{id} registered for DELETE, beside the GET route', $del !== null && $del['methods'] === WP_REST_Server::DELETABLE);
check('DELETE gated by check_delete_reviews', ($del['permission_callback'] ?? null) === ['PostQuality_REST_API', 'check_delete_reviews']);
check('the GET route stays read-only with its own gate', ($GLOBALS['pqm_routes'][POSTQUALITY_REST_NAMESPACE . '/reviews/(?P<post_id>\d+)']['methods'] ?? '') === WP_REST_Server::READABLE);

$del_request = static fn(int $id) => new WP_REST_Request(['post_id' => (string) $id]);
function delete_world(array $in_flight_rows = [], bool $connected = true, array $options = []): PQM_Stub_WPDB {
    $GLOBALS['tw']['options'] = site_options($options + ['postquality_settings' => $connected ? ['n8n_webhook_url' => 'https://n8n.example/webhook/x'] : []]);
    // get_in_flight_for_posts() reads get_results() once; has_result() reads get_var() once (only when the site is connected and has no flag)
    return fresh_wpdb([$in_flight_rows]);
}

/* success: only that post's rows, by post_id, %d, the count comes back */
$wpdb = delete_world();
$wpdb->delete_result = 4;
$res = PostQuality_REST_API::delete_reviews_callback($del_request(7));
check('success: 200 with { deleted: 4 }', $res instanceof WP_REST_Response && $res->get_status() === 200 && $res->get_data() === ['deleted' => 4]);
check('one delete(), on the reviews table, WHERE post_id = 7 only, format %d',
    count($wpdb->deleted) === 1 && $wpdb->deleted[0] === ['table' => 'wp_postquality_reviews', 'where' => ['post_id' => 7], 'format' => ['%d']]);
check('nothing else written: no insert, no quota meta, no option', $wpdb->inserted === [] && $GLOBALS['tw']['user_meta'] === [] && !isset($GLOBALS['tw']['options']['postquality_setup_progress']));

/* another post id reaches delete() with that id, never 7 */
$wpdb = delete_world();
PostQuality_REST_API::delete_reviews_callback($del_request(9));
check('post 9: where post_id = 9', $wpdb->deleted[0]['where'] === ['post_id' => 9]);

/* nothing to delete: 200, zero */
$wpdb = delete_world();
$wpdb->delete_result = 0;
check('a post with no rows: 200 with { deleted: 0 }', PostQuality_REST_API::delete_reviews_callback($del_request(7))->get_data() === ['deleted' => 0]);

/* a failed query */
$wpdb = delete_world();
$wpdb->delete_result = false;
$res = PostQuality_REST_API::delete_reviews_callback($del_request(7));
check('a failed delete: 500 pqm_reviews_delete_failed', $res instanceof WP_Error && $res->get_error_code() === 'pqm_reviews_delete_failed' && $res->get_error_data()['status'] === 500);

/* in flight: 409, nothing deleted, nothing recorded */
$wpdb = delete_world([['post_id' => '7', 'command' => 'rewrite']]);
$res = PostQuality_REST_API::delete_reviews_callback($del_request(7));
check('a command in flight on the post: 409 pqm_reviews_in_flight', $res instanceof WP_Error && $res->get_error_code() === 'pqm_reviews_in_flight' && $res->get_error_data()['status'] === 409);
check('409: nothing deleted, no setup flag written', $wpdb->deleted === [] && !isset($GLOBALS['tw']['options']['postquality_setup_progress']));
check('the in-flight check asks for this post only', $wpdb->prepared[0]['args'][0] === 7 && str_contains($wpdb->prepared[0]['sql'], 'IN (%d)'));

/* an expired placeholder is not in flight (the stub runs no SQL: the query carries the cutoff) */
$wpdb = delete_world();
PostQuality_REST_API::delete_reviews_callback($del_request(7));
check('the in-flight query keeps the 15-minute cutoff, so a stale placeholder does not block the delete', in_array(PostQuality_DB::run_cutoff(), array_slice($wpdb->prepared[0]['args'], 1), true) || in_array(PostQuality_DB::run_cutoff(time() - 1), array_slice($wpdb->prepared[0]['args'], 1), true));

/* setup flag: a site that counts as set up only through a stored Review keeps counting */
$wpdb = delete_world([], true);            // connected, no flag
$wpdb->var_queue = ['1'];                  // has_result(): a Review result exists
PostQuality_REST_API::delete_reviews_callback($del_request(7));
check('set up through a stored Review result: complete is recorded before the rows go', ($GLOBALS['tw']['options']['postquality_setup_progress']['complete'] ?? false) === true && count($wpdb->deleted) === 1);

$wpdb = delete_world([], true, ['postquality_setup_progress' => ['complete' => true, 'steps' => ['connect' => true], 'manual' => true]]);
PostQuality_REST_API::delete_reviews_callback($del_request(7));
check('already flagged complete: the option is left exactly as it was', $GLOBALS['tw']['options']['postquality_setup_progress'] === ['complete' => true, 'steps' => ['connect' => true], 'manual' => true]);

$wpdb = delete_world([], true);             // connected, no flag, no Review result
$wpdb->var_queue = [0];
PostQuality_REST_API::delete_reviews_callback($del_request(7));
check('not set up (no flag, no Review result): no flag is invented', !isset($GLOBALS['tw']['options']['postquality_setup_progress']) && count($wpdb->deleted) === 1);

$wpdb = delete_world([], false);            // not connected: not set up whatever is stored
PostQuality_REST_API::delete_reviews_callback($del_request(7));
check('not connected: no flag written', !isset($GLOBALS['tw']['options']['postquality_setup_progress']));

/* a result that arrives after the delete (a run older than 15 minutes, or one started between the
   in-flight check and the delete) is stored as a new row: save_review() inserts, it never updates a
   placeholder, so nothing fails and nothing points at a deleted row */
$wpdb = delete_world();
PostQuality_REST_API::delete_reviews_callback($del_request(7));
$res = PostQuality_REST_API::save_review_callback(new WP_REST_Request(['post_id' => 7, 'command' => 'review', 'overall_score' => 70, 'status' => 'ship', 'result' => ['top_edits' => []]]));
check('a result arriving after the delete: 201, stored as one new row of that post',
    $res instanceof WP_REST_Response && $res->get_status() === 201 && count($wpdb->deleted) === 1
    && count($wpdb->inserted) === 1 && (int) $wpdb->inserted[0]['data']['post_id'] === 7 && $wpdb->inserted[0]['data']['status'] === 'ship');

/* the DB method alone */
$wpdb = fresh_wpdb([]);
check('PostQuality_DB::delete_for_post() returns the row count', PostQuality_DB::delete_for_post(5) === 1 && $wpdb->deleted[0]['where'] === ['post_id' => 5]);

harness_exit();
