<?php
/**
 * Template failure harness for bug 31 — every row of the plan's I/O &
 * Edge-Case Matrix proven by running the real node code of
 * postquality/templates/n8n-workflow.json through `node`:
 * each Code node's jsCode runs with stubbed `$input.first().json` and
 * `$('<Node>').first().json`, then the POST Result to WordPress body
 * expression is evaluated on the resulting item. Needs Node.js on PATH;
 * fails loudly without it. No n8n, no WP install.
 *
 * Bug 97: the notification branch's expressions are evaluated with $json =
 * WordPress's /save-review reply and Result Ready stubbed with the item, on
 * both templates (the Free one is derived from this one).
 *
 * Bug 121: replies that parse but hold no result run through each Parse node
 * of the template that carries it (five on Pro, Review and Takeaways on Free);
 * a node that throws counts as a failed row, since n8n ends the run there,
 * before the callback.
 */

require __DIR__ . '/lib/wp-stubs.php'; // the runner (check(), harness_exit()); no plugin code is loaded here

$tpl = json_decode(file_get_contents(dirname(__DIR__, 2) . '/postquality/templates/n8n-workflow.json'), true);
if (!is_array($tpl)) { fwrite(STDERR, "FATAL: template is not valid JSON\n"); exit(1); }
$NODES = array_column($tpl['nodes'], null, 'name');
$FREE_NODES = array_column(json_decode(file_get_contents(dirname(__DIR__, 2) . '/postquality/templates/n8n-workflow-free.json'), true)['nodes'], null, 'name');

/* ─── node runner ────────────────────────────────────────────────────── */
exec('node --version 2>&1', $out, $code);
if ($code !== 0) { fwrite(STDERR, "FATAL: `node` is not on PATH; this harness runs the template's Code nodes through Node.js.\n"); exit(1); }

$runner = sys_get_temp_dir() . '/pqm-n8n-runner-' . getmypid() . '.js';
file_put_contents($runner, <<<'JS'
const spec = JSON.parse(require('fs').readFileSync(0, 'utf8'));
const AsyncFunction = (async () => {}).constructor;
const $input = { first: () => ({ json: spec.input }) };
const $ = (name) => {
  if (!(name in (spec.nodes || {}))) throw new Error('unstubbed node reference: ' + name);
  return { first: () => ({ json: spec.nodes[name] }) };
};
const fn = 'code' in spec
  ? new AsyncFunction('$input', '$', spec.code)
  : new AsyncFunction('$json', '$', 'return (' + spec.expr + ');');
fn('code' in spec ? $input : spec.input, $)
  .then((r) => process.stdout.write(JSON.stringify({ ok: r === undefined ? null : r })))
  .catch((e) => process.stdout.write(JSON.stringify({ fail: String(e && e.stack || e) })));
JS);
register_shutdown_function(fn() => @unlink($runner));

/** Runs a spec through `node`; with $may_throw, null when the code throws (otherwise that stops the harness). */
function run_node(array $spec, bool $may_throw = false) {
    global $runner;
    $p = proc_open(['node', $runner], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fwrite($pipes[0], json_encode($spec));
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    proc_close($p);
    $res = json_decode($stdout, true);
    if ($may_throw && isset($res['fail'])) {
        return null;
    }
    if (!is_array($res) || isset($res['fail'])) {
        fwrite(STDERR, "FATAL: node run failed\n" . ($res['fail'] ?? $stdout . $stderr) . "\n");
        exit(1);
    }
    return $res['ok'];
}

/** Runs a Code node of $nodes (the Pro template's by default) and returns the json of its first output item; with $may_throw, null when the node throws. */
function run_code(string $node, array $input, array $refs = [], ?array $nodes = null, bool $may_throw = false): ?array {
    global $NODES;
    $items = run_node(['code' => ($nodes ?? $NODES)[$node]['parameters']['jsCode'], 'input' => $input, 'nodes' => (object) $refs], $may_throw);
    return $items === null ? null : $items[0]['json'];
}

/** Evaluates an n8n `={{ … }}` expression against $json, with `$('<Node>').first().json` stubbed by $refs. */
function run_expr(string $expr, array $json, array $refs = []) {
    if (!preg_match('/^=\{\{(.*)\}\}$/s', $expr, $m)) { fwrite(STDERR, "FATAL: not a single n8n expression: $expr\n"); exit(1); }
    return run_node(['expr' => trim($m[1]), 'input' => $json, 'nodes' => (object) $refs]);
}

/** The body POST Result to WordPress of $nodes (the Pro template's by default) sends for an item (decoded). */
function post_body(array $item, ?array $nodes = null): array {
    global $NODES;
    return json_decode(run_expr(($nodes ?? $NODES)['POST Result to WordPress']['parameters']['body'], $item), true);
}

/** Today's (v2) body expression, to prove completing runs post the same review fields. */
const V2_BODY = "={{ JSON.stringify({ post_id: \$json.post_id, command: \$json.command, overall_score: \$json.overall_score || 0, status: \$json.status || '', result: JSON.parse(\$json.result || '{}'), workflow_version: \$json.workflow_version || 0 }) }}";

/** Which node an IF output index leads to. */
function if_target(string $if, int $output): ?string {
    global $tpl;
    return $tpl['connections'][$if]['main'][$output][0]['node'] ?? null;
}

/* ─── Parse Input item, produced by the real Parse Input node (of $nodes, the Pro template's by default) ── */
function parsed_input(string $command, array $extra = [], ?array $nodes = null): array {
    return run_code('Parse Input', ['body' => $extra + [
        'command'      => $command,
        'post_id'      => 7,
        'callback_url' => 'https://example.test/wp-json/post-quality/v1/save-review',
        'auth_token'   => 'token',
        'title'        => 'A post title',
        'link'         => 'https://example.test/a-post-title/',
        'post_rest_url' => 'http://example.test:8080/blog/?rest_route=/wp/v2/pages/7',
        'content'      => 'Body text.',
    ]], [], $nodes);
}

echo "Parse Input\n";
$base = parsed_input('review');
check('stamps workflow_version 12', $base['workflow_version'] === 12 && $base['error'] === false);
check('passes post_rest_url through unchanged (story 35)', $base['post_rest_url'] === 'http://example.test:8080/blog/?rest_route=/wp/v2/pages/7');

/* Row (story 2): the test ping — Parse Input → Ping OK → the body POST Result to WordPress sends back */
echo "Round-trip ping\n";
$ping_url = 'https://example.test/wp-json/post-quality/v1/ping/abcdefghij0123456789';
$ping = run_code('Parse Input', ['body' => ['command' => 'ping', 'source' => 'pqm-test-connection', 'callback_url' => $ping_url, 'auth_token' => 'token']]);
check('Parse Input: the ping item carries the callback address and token, stamps 11, no post, no notification',
    $ping['command'] === 'ping' && $ping['ping'] === true && $ping['error'] === false && $ping['callback_url'] === $ping_url && $ping['auth_token'] === 'token'
    && $ping['notification_url'] === '' && $ping['workflow_version'] === 12 && !array_key_exists('post_id', $ping));
$ok = run_code('Ping OK', $ping);
check('Ping OK passes the item through with score 0, status \'\', result \'{}\' (no error)', $ok['callback_url'] === $ping_url && $ok['auth_token'] === 'token'
    && $ok['overall_score'] === 0 && $ok['status'] === '' && $ok['result'] === '{}' && $ok['error'] === false && $ok['workflow_version'] === 12);
check('Ping OK → Result Ready → POST Result to WordPress, the same connections every review takes',
    if_target('Ping OK', 0) === 'Result Ready' && if_target('Result Ready', 0) === 'POST Result to WordPress');
check('the callback body: command ping, no post_id, score 0, status \'\', result {}, version 12, error_message \'\'',
    post_body($ok) === ['command' => 'ping', 'overall_score' => 0, 'status' => '', 'result' => [], 'workflow_version' => 12, 'workflow_revision' => 2, 'error_message' => '']);
$post_node = $NODES['POST Result to WordPress']['parameters'];
check('the callback node reads its address and X-PQM-Token header from the item: /ping/{id} and the site\'s token', run_expr($post_node['url'], $ok) === $ping_url
    && run_expr(array_column($post_node['headerParameters']['parameters'], 'value', 'name')['X-PQM-Token'], $ok) === 'token');
check('the item ends there: notification_url is \'\', so Has Notification URL? sends none', ($ok['notification_url'] ?? null) === '');

$agents = [
    'Review'    => 'Parse Review Result',
    'Takeaways' => 'Parse Takeaways Result',
    'Sources'   => 'Parse Sources Result',
    'SEO'       => 'Parse SEO Result',
    'Audit'     => 'Parse Audit Result',
    'Rewrite'   => 'Parse Rewrite Response',
];

/** Node references a Parse node reads: Parse Input and its Build node (a built request unless $built is given). */
function parse_refs(array $base, string $parse, ?array $built = null): array {
    global $agents;
    return ['Parse Input' => $base, 'Build ' . array_search($parse, $agents, true) . ' Body' => $built ?? $base + ['claudeBody' => '{}']];
}

/* Row: Build node failure (empty post) — the Claude call then fails too; the Build reason wins */
echo "Build node failure\n";
$empty_post = ['error' => true, 'message' => 'Post not found or empty.'];
foreach ($agents as $agent => $parse) {
    $item = run_code($parse, ['error' => ['message' => 'Bad request - please check your parameters']], parse_refs($base, $parse, $empty_post));
    check("$parse: message is the Build node's reason", $item['error'] === true && $item['message'] === "$agent Agent: Post not found or empty."
        && post_body($item)['error_message'] === "$agent Agent: Post not found or empty.");
}

/* Row: model API error — n8n "continue on error" item carries json.error */
echo "Model API error\n";
$api_error = ['error' => [
    'message'     => 'Bad request - please check your parameters',
    'description' => 'Your credit balance is too low to access the Anthropic API.',
    'httpCode'    => '400',
]];
foreach ($agents as $agent => $parse) {
    $item = run_code($parse, $api_error, parse_refs($base, $parse));
    $want = "$agent Agent could not get an answer from the model: Your credit balance is too low to access the Anthropic API.";
    $body = post_body($item);
    check("$parse: error true, message names the agent and the API text", $item['error'] === true && $item['message'] === $want);
    check("$parse: POST body error_message = message, status '', result {}",
        $body['error_message'] === $want && $body['status'] === '' && $body['result'] === [] && $body['post_id'] === 7 && $body['workflow_version'] === 12);
}
$item = run_code('Parse Review Result', ['error' => ['message' => 'connect ECONNREFUSED']], parse_refs($base, 'Parse Review Result'));
check('no description → falls back to the error message', $item['message'] === 'Review Agent could not get an answer from the model: connect ECONNREFUSED');
$item = run_code('Parse Review Result', ['error' => 'timeout of 120000ms exceeded'], parse_refs($base, 'Parse Review Result'));
check('string error → used as is', $item['message'] === 'Review Agent could not get an answer from the model: timeout of 120000ms exceeded');
$status_code_error = ['error' => [
    'name'       => 'StatusCodeError',
    'statusCode' => 400,
    'message'    => '400 - "{\"type\":\"error\",\"error\":{\"type\":\"invalid_request_error\",\"message\":\"Your credit balance is too low to access the Anthropic API.\"}}"',
    'error'      => ['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'Your credit balance is too low to access the Anthropic API.']],
]];
foreach ($agents as $agent => $parse) {
    $item = run_code($parse, $status_code_error, parse_refs($base, $parse));
    check("$parse: StatusCodeError → the provider's plain text", $item['message'] === "$agent Agent could not get an answer from the model: Your credit balance is too low to access the Anthropic API.");
}
$item = run_code('Parse Review Result', ['error' => ['message' => '502 - "Bad Gateway"', 'error' => 'Bad Gateway']], parse_refs($base, 'Parse Review Result'));
check('StatusCodeError with a string body → the body as is', $item['message'] === 'Review Agent could not get an answer from the model: Bad Gateway');

/* Row (PQM-67): a 429 from the provider gets one plain message; any other HTTP error keeps its text. */
echo "Rate limit (429)\n";
$rate_hint = "Try spacing your requests out using the batching settings under 'Options'";
$rate_items = [
    'httpCode 429' => ['error' => ['message' => 'The service is receiving too many requests from you', 'description' => $rate_hint, 'httpCode' => '429']],
    'hint text only' => ['error' => ['message' => 'The service is receiving too many requests from you', 'description' => $rate_hint]],
    'statusCode 429' => ['error' => ['name' => 'StatusCodeError', 'statusCode' => 429, 'message' => '429 - "rate limited"']],
];
foreach ($agents as $agent => $parse) {
    $tail = $agent === 'Rewrite' ? 'so your post was not changed' : 'so nothing was saved';
    $want = "$agent Agent: the AI provider's rate limit was reached, $tail. Run the command again in a few minutes.";
    foreach ($rate_items as $label => $rate_item) {
        $item = run_code($parse, $rate_item, parse_refs($base, $parse));
        $body = post_body($item);
        check("$parse, $label: the plain rate-limit message, no score, no result",
            $item['error'] === true && $item['message'] === $want && $body['error_message'] === $want
            && $body['status'] === '' && $body['overall_score'] === 0 && $body['result'] === []);
    }
    $other = ['error' => ['message' => 'Service unavailable - try again later', 'description' => 'The service is overloaded', 'httpCode' => '503']];
    $item = run_code($parse, $other, parse_refs($base, $parse));
    check("$parse: another HTTP error keeps today's message", $item['message'] === "$agent Agent could not get an answer from the model: The service is overloaded");
}

/** The four plain messages of the stop-reason contract (workflow version 12), per agent. */
function msg_cut(string $agent): string {
    $kept = $agent === 'Rewrite' ? 'so your post was not changed' : 'so nothing was saved';
    return "$agent Agent returned an answer that was cut off before it ended, $kept. Run the command again; if it stops again, the post may be too long for one run.";
}
function msg_refused(string $agent): string {
    $kept = $agent === 'Rewrite' ? 'so your post was not changed' : 'so nothing was saved';
    return "$agent Agent: Claude declined to answer for this post, $kept. Run the command again, or ask an administrator to pick another model in Settings → AI.";
}
function msg_empty(string $agent): string {
    $kept = $agent === 'Rewrite' ? 'so your post was not changed' : 'so nothing was saved';
    return "$agent Agent returned an empty answer, $kept. Run the command again.";
}
function msg_unreadable(string $agent): string {
    return $agent === 'Rewrite' ? 'Rewrite Agent: could not find CONTENT_HTML delimiter.'
        : "$agent Agent returned an answer that could not be read, so nothing was saved. Run the command again.";
}

/* Row: unparseable output — 2xx but not JSON / no delimiter (bug 117: a reply with no object keeps a distinct message) */
echo "Unparseable output\n";
$garbage = ['content' => [['type' => 'text', 'text' => 'Sorry, I cannot help with that.']], 'stop_reason' => 'end_turn'];
foreach ($agents as $agent => $parse) {
    $item = run_code($parse, $garbage, parse_refs($base, $parse));
    $want = msg_unreadable($agent);
    check("$parse: the unreadable-answer message, forwarded as error_message", $item['error'] === true && $item['message'] === $want && post_body($item)['error_message'] === $want);
}

/* Row (story 164, PQM-65): HTTP 200 with no text block or a stop reason that says why. An error with a distinct
   plain message per cause, never a score; a node that throws counts as a failed row (n8n would end the run
   before the callback). */
echo "Reply with no text block, cut off, refused\n";
$thinking = [['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'], ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig']];
$cut_object = '{"overall_score": 72, "status": "ship", "structure": {"score": 80, "issues": ["The second para';
$cases = [ // case => [reply, message builder]
    'empty content'                    => [['content' => [], 'stop_reason' => 'end_turn'], 'msg_empty'],
    'blank text'                       => [['content' => [['type' => 'text', 'text' => " \n"]], 'stop_reason' => 'end_turn'], 'msg_empty'],
    'thinking blocks only, end_turn'   => [['content' => $thinking, 'stop_reason' => 'end_turn'], 'msg_empty'],
    'thinking blocks only, max_tokens' => [['content' => $thinking, 'stop_reason' => 'max_tokens'], 'msg_cut'],
    'cut-off object, max_tokens'       => [['content' => [['type' => 'text', 'text' => $cut_object]], 'stop_reason' => 'max_tokens'], 'msg_cut'],
    'cut-off object in a fence'        => [['content' => [['type' => 'text', 'text' => "```json\n" . $cut_object]], 'stop_reason' => 'max_tokens'], 'msg_cut'],
    'cut-off rewrite, no end delimiter' => [['content' => [['type' => 'text', 'text' => '<<<CONTENT_HTML>>><p>The first para']], 'stop_reason' => 'max_tokens'], 'msg_cut'],
    'context window filled'            => [['content' => [['type' => 'text', 'text' => $cut_object]], 'stop_reason' => 'model_context_window_exceeded'], 'msg_cut'],
    'refusal with no text'             => [['content' => [], 'stop_reason' => 'refusal'], 'msg_refused'],
    'refusal with partial text'        => [['content' => [['type' => 'text', 'text' => 'I cannot']], 'stop_reason' => 'refusal'], 'msg_refused'],
];
foreach ($cases as $case => [$reply, $builder]) {
    foreach ($agents as $agent => $parse) {
        $item = run_code($parse, $reply, parse_refs($base, $parse), null, true);
        $want = $builder($agent);
        $body = $item === null ? null : post_body($item);
        check("$parse, $case: error true, \"" . substr($want, strlen($agent) + 1, 28) . "…\", the same error_message in the callback, no score",
            $item !== null && $item['error'] === true && $item['message'] === $want
            && $body['error_message'] === $want && $body['status'] === '' && $body['overall_score'] === 0 && $body['result'] === []);
    }
}
// The three causes read differently, and each says what to do.
foreach ($agents as $agent => $parse) {
    check("$agent: cut off, refused, empty and unreadable are four distinct messages",
        count(array_unique([msg_cut($agent), msg_refused($agent), msg_empty($agent), msg_unreadable($agent)])) === 4);
}
// A complete object that ended with end_turn is stored: the stop reason only matters when it says the answer is cut off or refused.
$item = run_code('Parse Review Result', ['content' => [['type' => 'text', 'text' => json_encode(['overall_score' => 72, 'status' => 'ship'])]], 'stop_reason' => 'end_turn'], parse_refs($base, 'Parse Review Result'));
check('Review, end_turn with the object: stored, no message', $item['error'] === false && $item['overall_score'] === 72);

/* Row: rewrite parse failure — Rewrite Parsed? sends it away from Update WP Post */
echo "Rewrite parse failure\n";
$rw_base = parsed_input('rewrite');
$failed  = run_code('Parse Rewrite Response', $garbage, parse_refs($rw_base, 'Parse Rewrite Response'));
$cond    = $NODES['Rewrite Parsed?']['parameters']['conditions']['conditions'][0];
check('Rewrite Parsed? tests a boolean "is true"', $cond['operator']['type'] === 'boolean' && $cond['operator']['operation'] === 'true');
check('Rewrite Parsed? on error: true → false', run_expr($cond['leftValue'], $failed) === false);
check('false output → Format Rewrite Confirmation', if_target('Rewrite Parsed?', 1) === 'Format Rewrite Confirmation');
$out = run_code('Format Rewrite Confirmation', $failed, ['Parse Rewrite Response' => $failed]);
check('Format Rewrite Confirmation keeps it a failure', $out['error'] === true && post_body($out)['error_message'] === 'Rewrite Agent: could not find CONTENT_HTML delimiter.');
// PQM-65: a cut-off rewrite never reaches Update WP Post, even when both CONTENT_HTML delimiters made it into the text.
$cut_rw = run_code('Parse Rewrite Response', ['content' => [['type' => 'text', 'text' => "<<<CONTENT_HTML>>>\n<p>Whole.</p>\n<<<END_CONTENT_HTML>>>\n\n<<<EXCERPT>>>\nOne sen"]], 'stop_reason' => 'max_tokens'], parse_refs($rw_base, 'Parse Rewrite Response'));
check('Rewrite cut off after its HTML: the cut-off message, Rewrite Parsed? → false, no rewritten_html',
    $cut_rw['error'] === true && $cut_rw['message'] === msg_cut('Rewrite') && run_expr($cond['leftValue'], $cut_rw) === false && !array_key_exists('rewritten_html', $cut_rw));
$out = run_code('Format Rewrite Confirmation', $cut_rw, ['Parse Rewrite Response' => $cut_rw]);
check('Format Rewrite Confirmation sends the cut-off message on', $out['error'] === true && post_body($out)['error_message'] === msg_cut('Rewrite'));

$good_rw = ['content' => [['type' => 'text', 'text' => "<<<CONTENT_HTML>>><p>New body.</p><<<END_CONTENT_HTML>>>\n<<<EXCERPT>>>New excerpt.<<<END_EXCERPT>>>"]]];
$parsed  = run_code('Parse Rewrite Response', $good_rw, parse_refs($rw_base, 'Parse Rewrite Response'));
check('Rewrite Parsed? on a parsed rewrite → true', $parsed['error'] === false && run_expr($cond['leftValue'], $parsed) === true);
check('true output → Update WP Post (Rewrite)', if_target('Rewrite Parsed?', 0) === 'Update WP Post (Rewrite)');

/* Row: rewrite save failure — Update WP Post returns json.error (or code / data.status) */
echo "Rewrite save failure\n";
$out = run_code('Format Rewrite Confirmation',
    ['error' => ['message' => 'Forbidden - perhaps check your credentials?', 'description' => 'Sorry, you are not allowed to edit this post.']],
    ['Parse Rewrite Response' => $parsed]);
check('wp.error → failure with the save reason', $out['error'] === true && $out['message'] === 'Could not save the rewrite to WordPress: Sorry, you are not allowed to edit this post.');
check('not reported as rewritten', post_body($out)['status'] === '' && post_body($out)['error_message'] === $out['message']);
$out = run_code('Format Rewrite Confirmation',
    ['code' => 'rest_cannot_edit', 'message' => 'Sorry, you are not allowed to edit this post.', 'data' => ['status' => 403]],
    ['Parse Rewrite Response' => $parsed]);
check('wp.code body → failure with the WP message', $out['error'] === true && $out['message'] === 'Could not save the rewrite to WordPress: Sorry, you are not allowed to edit this post.');
$out = run_code('Format Rewrite Confirmation',
    ['error' => [
        'name'       => 'StatusCodeError',
        'statusCode' => 403,
        'message'    => '403 - "{\"code\":\"rest_cannot_edit\",\"message\":\"Sorry, you are not allowed to edit this post.\",\"data\":{\"status\":403}}"',
        'error'      => ['code' => 'rest_cannot_edit', 'message' => 'Sorry, you are not allowed to edit this post.', 'data' => ['status' => 403]],
    ]],
    ['Parse Rewrite Response' => $parsed]);
check('StatusCodeError (WP body under error.error) → the WP plain text', $out['error'] === true && $out['message'] === 'Could not save the rewrite to WordPress: Sorry, you are not allowed to edit this post.');

/* Row: Format Score on an empty post — the failure item keeps post_id/callback so it can be stored */
echo "Score, post not found\n";
$no_title = parsed_input('score');
$no_title['title'] = '';
$out  = run_code('Format Score', $no_title);
$body = post_body($out);
check('POST body carries post_id 7 and error_message "Post not found."', $out['callback_url'] !== '' && $body['post_id'] === 7 && $body['command'] === 'score' && $body['error_message'] === 'Post not found.');

/* Row: unhandled command — Error Fallback names it (a paid command on the Free template, bug 178; apply left every list with PQM-85) */
echo "Unhandled command\n";
$unhandled = parsed_input('sources', [], $FREE_NODES);
$out   = run_code('Error Fallback', $unhandled, [], $FREE_NODES);
$body  = post_body($out);
check('Error Fallback: error true, message names the command, no download advice',
    $out['error'] === true && $out['message'] === 'This workflow has no step for the "sources" command.');
check('POST body: error_message = message, command sources, post_id kept',
    $body['error_message'] === $out['message'] && $body['command'] === 'sources' && $body['post_id'] === 7 && $body['status'] === '');
check('PQM-85: apply is in neither template\'s Parse Input list',
    !str_contains($NODES['Parse Input']['parameters']['jsCode'], "'apply'") && !str_contains($FREE_NODES['Parse Input']['parameters']['jsCode'], "'apply'"));

/* Row: success — body adds error_message '' only */
echo "Success\n";
$review_json = json_encode(['overall_score' => 72, 'status' => 'ship', 'structure' => ['score' => 80], 'readability' => ['score' => 70], 'engagement' => ['score' => 65], 'credibility' => ['score' => 75], 'top_edits' => ['a', 'b', 'c']]);
$successes = [
    'review'  => run_code('Parse Review Result', ['content' => [['type' => 'text', 'text' => $review_json]]], parse_refs($base, 'Parse Review Result')),
    'rewrite' => run_code('Format Rewrite Confirmation', ['id' => 7, 'status' => 'pending'], ['Parse Rewrite Response' => $parsed]),
    'score'   => run_code('Format Score', parsed_input('score')),
];
foreach ($successes as $cmd => $item) {
    $body = post_body($item);
    $v2   = json_decode(run_expr(V2_BODY, $item), true);
    check("$cmd: error_message is ''", $body['error_message'] === '');
    check("$cmd: workflow_revision 2 (PQM-58; 2 since PQM-71/86)", ($body['workflow_revision'] ?? null) === 2);
    unset($body['error_message'], $body['workflow_revision']);
    check("$cmd: every other field identical to the v2 body", $body === $v2 && $v2['status'] !== '');
}
check('rewrite success still stored as rewritten', $successes['rewrite']['status'] === 'rewritten');

/* ─── Bug 117: the five Parse nodes read the JSON object out of any reply around it ── */
echo "Reply shapes (bug 117)\n";

/** Claude's reply: $text in one text block. */
function text_reply(string $text): array {
    return ['content' => [['type' => 'text', 'text' => $text]]];
}

/** Every matrix shape that wraps the object ($j compact, $p pretty-printed) and must read like the bare object. */
function reply_shapes(string $j, string $p): array {
    return [
        'fenced'                                 => "```json\n$p\n```",
        'a passage holding braces, then fenced'  => "<thinking>\nThe claim needs {a source}; the object ends {\"last\": true}.\n</thinking>\n\n```json\n$p\n```",
        'fenced, then prose'                     => "```json\n$p\n```\n\nOne closing sentence.",
        'two passages, then fenced'              => "<thinking>First, the structure.</thinking>\n<thinking>Then {the sources}.</thinking>\n```json\n$p\n```",
        'a passage, then the bare object'        => "<thinking>Read the post.</thinking>\n$j",
        'fenced, then a passage without braces'  => "```json\n$p\n```\n<thinking>Nothing to add.</thinking>",
    ];
}

// One string each node reads holds a brace pair, a ```js fence and a quoted <thinking> pair (matrix rows 5 and 7).
$tricky = "Show the rule in code: ```js\nconst rule = { max: 25 };\n``` then explain <thinking>...</thinking> in a sentence.";
$review = json_decode($review_json, true);
$review['top_edits'][0] = $tricky;
// PQM-74: Takeaways answers a proposal (no checks); the Audit prompt still asks for its own takeaways checks.
$takeaways = ['block_found' => true, 'current_items' => ['An old item.'], 'notes' => ['The second item repeats the title.'], 'rewritten_items' => [$tricky, 'Two.', 'Three.']];
$audit_takeaways = ['block_found' => true, 'position_correct' => true, 'count' => 3, 'count_ok' => true, 'items_are_specific' => true,
    'items_within_word_limit' => true, 'issues' => ['The second item repeats the title.'], 'rewritten_items' => [$tricky, 'Two.', 'Three.']];
$sources = ['total_claims' => 2, 'sourced' => 1, 'unsourced_critical' => 1,
    'claims' => [['claim' => 'Most readers skim.', 'severity' => 'critical', 'issue' => 'No source.', 'suggestion' => $tricky]],
    'overall_verdict' => 'needs_sources', 'rewritten_sources' => ['A reading study, 2024.']];
$seo = ['keyphrase_assessment' => 'ok', 'keyphrase_reason' => 'It leads the title.', 'keyphrase_changed' => false, 'proposed_keyphrase' => '',
    'metadesc_assessment' => 'weak', 'metadesc_reason' => $tricky, 'metadesc_changed' => true, 'proposed_metadesc' => 'A shorter description.', 'char_count' => 22];
$reply_objects = [ // agent => [object, overall_score, status]
    'Review'    => [$review, 72, 'ship'],
    'Takeaways' => [$takeaways, 0, ''], // PQM-74: a proposal, no score and no status
    'Sources'   => [$sources, 55, 'needs_revision'],
    'SEO'       => [$seo, 55, 'needs_revision'],
    'Audit'     => [['review' => $review, 'takeaways' => $audit_takeaways, 'sources' => $sources, 'seo' => $seo], 72, 'ship'],
];
foreach ($reply_objects as $agent => [$obj, $score, $status]) {
    $parse = $agents[$agent];
    $j = json_encode($obj, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); // literal </thinking> in the text, as Claude writes it
    $p = json_encode($obj, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $bare      = run_code($parse, text_reply($j), parse_refs($base, $parse));
    $bare_body = post_body($bare);
    check("$parse, bare: score $score, status $status, the object stored whole",
        $bare['error'] === false && $bare_body['overall_score'] === $score && $bare_body['status'] === $status
        && $bare_body['result'] === $obj && json_decode($bare['result'], true) === $obj && $bare_body['error_message'] === '');
    foreach (reply_shapes($j, $p) as $shape => $text) {
        $item = run_code($parse, text_reply($text), parse_refs($base, $parse));
        check("$parse, $shape: the bare run's item and callback body", $item === $bare && post_body($item) === $bare_body);
    }
    $item = run_code($parse, text_reply("```json\n$p\n```\n<thinking>One more {thought}.</thinking>"), parse_refs($base, $parse));
    check("$parse, fenced, then a passage holding a brace: the unreadable-answer message",
        $item['error'] === true && $item['message'] === msg_unreadable($agent) && post_body($item)['error_message'] === $item['message']);
    // PQM-65: the stop reason is read before the parse, so a cut-off answer whose text still parses is never stored.
    $item = run_code($parse, text_reply($j) + ['stop_reason' => 'max_tokens'], parse_refs($base, $parse));
    check("$parse, a whole object but max_tokens: the cut-off message, no score",
        $item['error'] === true && $item['message'] === msg_cut($agent) && post_body($item)['overall_score'] === 0 && post_body($item)['result'] === []);
}

/* ─── Bug 97: the notification branch reads the item at Result Ready, not WordPress's reply ── */
const RESULT_NODES = ['Format Score', 'Parse Review Result', 'Parse Takeaways Result', 'Parse Sources Result', 'Parse SEO Result',
    'Parse Audit Result', 'Format Rewrite Confirmation', 'Error Fallback', 'Ping OK'];

/** The nodes whose outputs lead into $node. */
function feeders(array $t, string $node): array {
    $from = [];
    foreach ($t['connections'] as $name => $c) {
        foreach ($c['main'] as $targets) {
            foreach ($targets as $to) { if ($to['node'] === $node) { $from[] = $name; } }
        }
    }
    return $from;
}

/** What the notification branch reads once POST Result to WordPress answered $reply (its $json), with Result Ready holding $item. */
function notification(array $t, array $item, array $reply): array {
    $nodes = array_column($t['nodes'], null, 'name');
    $refs  = ['Result Ready' => $item];
    $send  = $nodes['Send Notification']['parameters'];
    return [
        'if'   => run_expr($nodes['Has Notification URL?']['parameters']['conditions']['conditions'][0]['leftValue'], $reply, $refs),
        'url'  => run_expr($send['url'], $reply, $refs),
        'text' => run_expr(array_column($send['bodyParameters']['parameters'], 'value', 'name')['text'], $reply, $refs),
    ];
}

$hook    = 'https://chat.example.test/hooks/abc';
$saved   = ['success' => true, 'id' => 12, 'message' => 'Review saved for post 7 (score).']; // the /save-review reply
$refused = ['error' => ['message' => 'Forbidden - perhaps check your credentials?', 'description' => 'Sorry, you are not allowed to do that.', 'httpCode' => '403']];
$review_base = parsed_input('review', ['notification_url' => $hook]);
$score_item  = run_code('Format Score', parsed_input('score', ['notification_url' => $hook]));
$review_item = run_code('Parse Review Result', ['content' => [['type' => 'text', 'text' => $review_json]]], parse_refs($review_base, 'Parse Review Result'));
$no_post     = run_code('Format Score', ['title' => ''] + parsed_input('score', ['notification_url' => $hook]));
$api_failed  = run_code('Parse Review Result', $api_error, parse_refs($review_base, 'Parse Review Result'));
$bad_json    = run_code('Parse Review Result', $garbage, parse_refs($review_base, 'Parse Review Result'));
$fallback    = run_code('Error Fallback', parsed_input('sources', ['notification_url' => $hook], $FREE_NODES), [], $FREE_NODES);
$no_address  = run_code('Format Score', parsed_input('score'));
$rw_failed_in   = run_code('Parse Rewrite Response', $garbage, parse_refs(parsed_input('rewrite', ['notification_url' => $hook]), 'Parse Rewrite Response'));
$rewrite_failed = run_code('Format Rewrite Confirmation', $rw_failed_in, ['Parse Rewrite Response' => $rw_failed_in]);
check('the items under test: two reports with a chat_message, three errors without one, the fallback with its own',
    str_starts_with($score_item['chat_message'], '### 📊 Post Score Report') && str_starts_with($review_item['chat_message'], '### ✍️ Content Review Report')
    && !isset($no_post['chat_message']) && !isset($api_failed['chat_message']) && !isset($bad_json['chat_message'])
    && $fallback['chat_message'] === '❌ ' . $fallback['message'] && $no_address['notification_url'] === '');

$variants = ['Pro' => $tpl, 'Free' => json_decode(file_get_contents(dirname(__DIR__, 2) . '/postquality/templates/n8n-workflow-free.json'), true)];
foreach ($variants as $variant => $t) {
    echo "Notification ($variant template)\n";
    $nodes = array_column($t['nodes'], null, 'name');
    $want  = array_values(array_intersect(RESULT_NODES, array_keys($nodes)));
    $got   = feeders($t, 'Result Ready');
    sort($want);
    sort($got);
    check("Result Ready is a No Operation node, pqm-node-112", ($nodes['Result Ready']['type'] ?? null) === 'n8n-nodes-base.noOp' && ($nodes['Result Ready']['id'] ?? null) === 'pqm-node-112');
    check('every one of the ' . count($want) . ' result nodes feeds Result Ready', $got === $want && count($want) === ($variant === 'Pro' ? 9 : 5));
    check('Result Ready alone feeds POST Result to WordPress, which feeds Has Notification URL?, whose true output is Send Notification',
        feeders($t, 'POST Result to WordPress') === ['Result Ready']
        && ($t['connections']['Result Ready']['main'] ?? null) === [[['node' => 'POST Result to WordPress', 'type' => 'main', 'index' => 0]]]
        && feeders($t, 'Has Notification URL?') === ['POST Result to WordPress']
        && ($t['connections']['Has Notification URL?']['main'][0][0]['node'] ?? null) === 'Send Notification');
    check('a refused save still reaches the IF: POST Result to WordPress keeps onError continueRegularOutput',
        ($nodes['POST Result to WordPress']['onError'] ?? null) === 'continueRegularOutput');
    $cond = $nodes['Has Notification URL?']['parameters']['conditions']['conditions'][0];
    check('Has Notification URL? is true when its value is not \'\'', $cond['operator'] === ['type' => 'string', 'operation' => 'notEquals'] && $cond['rightValue'] === '');

    foreach (['score' => $score_item, 'review' => $review_item] as $cmd => $item) {
        check("$cmd report: the IF and the POST read the item's address, the text is its chat_message",
            notification($t, $item, $saved) === ['if' => $hook, 'url' => $hook, 'text' => $item['chat_message']]);
    }
    foreach (['score, post not found' => $no_post, 'review, model error' => $api_failed, 'review, invalid JSON' => $bad_json] as $case => $item) {
        check("$case: no chat_message, so the text is '❌ ' + message", notification($t, $item, $saved) === ['if' => $hook, 'url' => $hook, 'text' => '❌ ' . $item['message']]);
    }
    check('unknown command: Error Fallback\'s own chat_message', notification($t, $fallback, $saved) === ['if' => $hook, 'url' => $hook, 'text' => $fallback['chat_message']]);
    if ($variant === 'Pro') {
        check('rewrite error: Format Rewrite Confirmation\'s chat_message is \'❌ \' + message', notification($t, $rewrite_failed, $saved) === ['if' => $hook, 'url' => $hook, 'text' => '❌ ' . $rewrite_failed['message']]);
    }
    check('no address: the IF reads \'\', so nothing is posted', notification($t, $no_address, $saved)['if'] === '');
    check('ping: the IF reads \'\', so nothing is posted', notification($t, $ok, $saved)['if'] === '');
    check('save refused (the 4xx error item goes on): the report still goes to the address',
        notification($t, $score_item, $refused) === ['if' => $hook, 'url' => $hook, 'text' => $score_item['chat_message']]);
}

/* ─── Bug 121: a reply without the fields the score and status come from is an error, and every reply reports back ── */
$json_text = static fn(array $obj) => json_encode($obj, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$without   = static fn(array $obj, string $field) => array_diff_key($obj, [$field => true]);
$audit     = $reply_objects['Audit'][0];
$no_result = [ // label => Claude's reply text
    'a bare {}'                             => '{}',
    'a sentence holding {}'                 => 'I cannot review an empty post, so I return {}.',
    'an object holding only an error field' => '{"error": "no content"}',
];
$lacking = [ // agent => [label => the bug 117 object without one field its score or status comes from, a score the site cannot take, or a status outside the three]
    'Review'    => ['without status' => $without($review, 'status'), 'overall_score "72/100"' => ['overall_score' => '72/100'] + $review,
        // Number() reads null, '' and a boolean as 0 or 1, a made-up score; /save-review takes only a string status
        'overall_score null' => ['overall_score' => null] + $review, 'overall_score ""' => ['overall_score' => ''] + $review,
        'overall_score true' => ['overall_score' => true] + $review, 'status 1' => ['status' => 1] + $review,
        'status ["ship"]' => ['status' => ['ship']] + $review, 'status {}' => ['status' => new stdClass()] + $review,
        // a status is usable only as ship, needs_revision or major_revision (owner, review pass 4): an empty one would be made up,
        // a longer one fails the 20-character column, and the site's sanitizer rewrites "<" (to 23 characters here) and blanks " "
        'status ""' => ['status' => ''] + $review, 'status "major_revision_needed" (21 characters)' => ['status' => 'major_revision_needed'] + $review,
        'status "Ship"' => ['status' => 'Ship'] + $review, 'status "needs_minor_revision" (20 characters)' => ['status' => 'needs_minor_revision'] + $review,
        'status "needs_revision (<50)"' => ['status' => 'needs_revision (<50)'] + $review, 'status " "' => ['status' => ' '] + $review],
    'Takeaways' => ['without rewritten_items' => $without($takeaways, 'rewritten_items'), 'rewritten_items []' => ['rewritten_items' => []] + $takeaways,
        'rewritten_items of blanks and non-strings' => ['rewritten_items' => ['', '  ', null, 3]] + $takeaways], // PQM-74: the proposal is the result
    'Sources'   => ['without overall_verdict' => $without($sources, 'overall_verdict')],
    'SEO'       => ['without metadesc_assessment' => $without($seo, 'metadesc_assessment')],
    'Audit'     => ['review without overall_score' => ['review' => $without($review, 'overall_score')] + $audit,
        'review.overall_score null' => ['review' => ['overall_score' => null] + $review] + $audit,
        'review.status 1' => ['review' => ['status' => 1] + $review] + $audit,
        'review.status ""' => ['review' => ['status' => ''] + $review] + $audit,
        'review.status "Ship"' => ['review' => ['status' => 'Ship'] + $review] + $audit],
];
$wrong_type = [ // agent => [label, the bug 117 object with one field the report reads in a type it cannot read]
    'Review'    => ['top_edits "x"', ['top_edits' => 'x'] + $review],
    'Takeaways' => ['rewritten_items "x"', ['rewritten_items' => 'x'] + $takeaways],
    'Sources'   => ['claims [null]', ['claims' => [null]] + $sources],
    'SEO'       => ['keyphrase_reason {"toString": 1}', ['keyphrase_reason' => ['toString' => 1]] + $seo], // joining it to the text throws
    'Audit'     => ['review.top_edits "x"', ['review' => ['top_edits' => 'x'] + $review] + $audit],
];
$results = [ // replies that hold their results: [node, label, the object, the score sent, the status]
    // PQM-74: a post without a block, or a reply in the old checked shape, is a proposal: never marked down (score 0, no status)
    ['Parse Takeaways Result', 'no block found', ['block_found' => false, 'current_items' => [], 'notes' => []] + $takeaways, 0, ''],
    ['Parse Takeaways Result', 'block_found null, no notes', ['block_found' => null] + $without($takeaways, 'notes'), 0, ''],
    ['Parse Takeaways Result', 'the old checked shape, every check failed', ['position_correct' => false, 'count_ok' => false, 'items_are_specific' => false] + $audit_takeaways, 0, ''],
    ['Parse Review Result', 'overall_score 72.5', ['overall_score' => 72.5] + $review, 73, 'ship'], // the site takes only a whole number
    ['Parse Review Result', 'overall_score "72"', ['overall_score' => '72'] + $review, 72, 'ship'],
    ['Parse Audit Result', 'review.overall_score 72.5', ['review' => ['overall_score' => 72.5] + $review] + $audit, 73, 'ship'],
];
foreach ($variants as $variant => $t) {
    echo "Replies without results ($variant template, bug 121)\n";
    $nodes = array_column($t['nodes'], null, 'name');
    foreach (array_keys($reply_objects) as $agent) {
        $parse = $agents[$agent];
        if (!isset($nodes[$parse])) {
            continue; // the Free template carries Review and Takeaways only
        }
        $want    = "$agent Agent returned no usable result. Run the command again.";
        $from    = parsed_input(strtolower($agent), ['notification_url' => $hook], $nodes);
        $replies = $no_result + array_map($json_text, $lacking[$agent]) + [$wrong_type[$agent][0] => $json_text($wrong_type[$agent][1])];
        foreach ($replies as $label => $text) {
            $item = run_code($parse, text_reply($text), parse_refs($from, $parse), $nodes, true);
            $body = $item === null ? null : post_body($item, $nodes);
            check("$parse, $label: \"$want\", sent back and notified", $item !== null && $item['error'] === true && $item['message'] === $want
                && $body['error_message'] === $want && $body['status'] === '' && $body['result'] === [] && $body['post_id'] === 7 && $body['command'] === strtolower($agent)
                && notification($t, $item, $saved) === ['if' => $hook, 'url' => $hook, 'text' => '❌ ' . $want]);
        }
    }
    $no_block = ['block_found' => false, 'current_items' => [], 'notes' => [], 'rewritten_items' => ['One.', 'Two.']];
    $item = run_code('Parse Takeaways Result', text_reply($json_text($no_block)), parse_refs(parsed_input('takeaways', ['notification_url' => $hook], $nodes), 'Parse Takeaways Result'), $nodes, true);
    $body = $item === null ? null : post_body($item, $nodes);
    check('PQM-74, Parse Takeaways Result, no block in the post: the proposal leads the report, no check table, score 0, no status, notified',
        $item !== null && $item['error'] === false && $body['overall_score'] === 0 && $body['status'] === '' && $body['result'] === $no_block
        && str_contains($item['chat_message'], "✏️ **Proposed takeaways:**\n1. One.\n2. Two.") && !str_contains($item['chat_message'], '❌')
        && !str_contains($item['chat_message'], '| Check |') && str_contains($item['chat_message'], 'insert the proposal if you want one')
        && notification($t, $item, $saved) === ['if' => $hook, 'url' => $hook, 'text' => $item['chat_message']]);
    $tk = built_prompt('Build Takeaways Body', 'takeaways', '', $nodes)[0];
    check("PQM-74 ($variant): the Takeaways prompt states no place or count the post must have, and its example has no figure",
        stripos($tk, 'Must exist') === false && stripos($tk, 'very first element') === false && stripos($tk, 'Must contain') === false
        && str_contains($tk, "follow the blog's editorial advice when it says so") && preg_match('/FEW-SHOT EXAMPLES:\n[^\n]*\n[^\n]*/', $tk, $ex) === 1 && !preg_match('/\d/', $ex[0])
        && str_contains($tk, 'not at fault'));
    foreach ($results as [$parse, $label, $obj, $score, $status]) {
        if (!isset($nodes[$parse])) {
            continue; // Audit: Pro only
        }
        $from = parsed_input(strtolower(array_search($parse, $agents, true)), ['notification_url' => $hook], $nodes);
        $item = run_code($parse, text_reply($json_text($obj)), parse_refs($from, $parse), $nodes, true);
        $body = $item === null ? null : post_body($item, $nodes);
        check("$parse, $label: a result, score $score, status $status, the object stored, notified",
            $item !== null && $item['error'] === false && $body['overall_score'] === $score && $body['status'] === $status && $body['result'] === $obj
            && $body['error_message'] === '' && notification($t, $item, $saved) === ['if' => $hook, 'url' => $hook, 'text' => $item['chat_message']]);
    }
}

/* ─── Bug 178: a command the workflow holds no step for reaches the site with its callback, so the row ends as an error ── */
$free_t     = $variants['Free'];
$free_nodes = array_column($free_t['nodes'], null, 'name');
foreach (['sources', 'seo', 'audit', 'rewrite'] as $paid) {
    echo "Paid command on the Free template ($paid)\n";
    $in = parsed_input($paid, ['notification_url' => $hook], $free_nodes);
    check("$paid: the rejected item keeps callback, token and post, error true, version 12, variant free",
        $in['error'] === true && $in['command'] === $paid && $in['post_id'] === 7 && $in['auth_token'] === 'token'
        && $in['callback_url'] === 'https://example.test/wp-json/post-quality/v1/save-review' && $in['workflow_version'] === 12 && ($in['workflow_variant'] ?? null) === 'free');
    $out  = run_code('Error Fallback', $in, [], $free_nodes);
    $body = post_body($out, $free_nodes);
    check("$paid: the POST body carries post, command, variant free and the sentence as error_message",
        $out['error'] === true && $body['post_id'] === 7 && $body['command'] === $paid && ($body['workflow_variant'] ?? null) === 'free'
        && $body['error_message'] === 'This workflow has no step for the "' . $paid . '" command.');
    check("$paid: the notification gets Error Fallback's chat_message",
        notification($free_t, $out, $saved) === ['if' => $hook, 'url' => $hook, 'text' => $out['chat_message']]);
}
/* ─── PQM-71: no house tone by default, the Editorial Standards as advice kept apart from the post, the author's voice kept ── */
const PQM71_HEADING = "THE BLOG'S EDITORIAL ADVICE (follow where it fits the author's voice):";
const PQM71_LINE    = "Keep the author's own voice, and speak about the post, not the writer.";
/** The system prompt and the user message a Build node sends, for a post with these Editorial Standards. */
function built_prompt(string $build, string $command, string $voice, array $nodes): array {
    $item = parsed_input($command, ['brand_voice' => $voice, 'content_html' => '<p>Body text.</p>', 'excerpt' => 'An excerpt.'], $nodes);
    $body = json_decode(run_code($build, $item, [], $nodes)['claudeBody'], true);
    return [$body['system'], $body['messages'][0]['content']];
}
foreach ($variants as $variant => $t) {
    echo "Prompts: voice and advice ($variant template)\n";
    $tn     = array_column($t['nodes'], null, 'name');
    $builds = array_filter(['Build Review Body' => 'review', 'Build Takeaways Body' => 'takeaways', 'Build Rewrite Body' => 'rewrite', 'Build SEO Body' => 'seo'], static fn($n) => isset($tn[$n]), ARRAY_FILTER_USE_KEY);
    $codes  = implode("\n", array_map(static fn($n) => $n['parameters']['jsCode'] ?? '', $t['nodes']));
    check("$variant: no prompt carries the old fallback tone, calls the standards rules, or asks for an expert tone (AC 1, 2, 3)",
        stripos($codes, 'Professional yet accessible') === false && stripos($codes, 'Active voice preferred') === false
        && stripos($codes, 'VOICE RULES') === false && stripos($codes, 'expert tone') === false);
    foreach ($builds as $build => $command) {
        [$system] = built_prompt($build, $command, '', $tn);
        check("$variant, $build, no Editorial Standards: no advice heading and no tone (AC 1)",
            !str_contains($system, PQM71_HEADING) && stripos($system, 'professional yet accessible') === false);
        [$system, $user] = built_prompt($build, $command, 'House advice: short paragraphs.', $tn);
        check("$variant, $build, Editorial Standards set: under the advice heading in the system prompt, never in the post's message (AC 2)",
            str_contains($system, PQM71_HEADING . "\nHouse advice: short paragraphs.") && !str_contains($user, 'House advice') && str_contains($user, 'Body text.') && !str_contains($system, 'Body text.'));
    }
    foreach (array_intersect_key($builds, ['Build Review Body' => 1, 'Build Rewrite Body' => 1]) as $build => $command) {
        check("$variant, $build: the one neutral line on the author's voice (AC 5)", substr_count(built_prompt($build, $command, '', $tn)[0], PQM71_LINE) === 1);
    }
    check("$variant: Review's Credibility pillar asks for evidence and experience (AC 3)",
        str_contains(built_prompt('Build Review Body', 'review', '', $tn)[0], "4. Credibility (E-E-A-T): Trustworthiness, claims backed by evidence or sources, and the author's own experience."));
    if (isset($tn['Build SEO Body'])) {
        $seo = built_prompt('Build SEO Body', 'seo', '', $tn)[0];
        check("$variant: the SEO prompt has no MUST and no example phrase (AC 4)", !str_contains($seo, 'MUST') && !str_contains($seo, 'Read more to find out') && str_contains($seo, "its style follows the blog's editorial advice"));
    }
}

/* ─── PQM-73: the chat report leads with what would make the post stronger, then the overall line, then the table, out of 100 ── */
$review_73 = json_decode($review_json, true); // overall 72, pillars 80 / 70 / 65 / 75, top edits a, b, c
$audit_73  = ['review' => $review_73, 'takeaways' => $audit_takeaways, 'sources' => $sources, 'seo' => $seo];
foreach ($variants as $variant => $t) {
    echo "Chat report order and scale ($variant template)\n";
    $tn = array_column($t['nodes'], null, 'name');
    $reports = ['Parse Review Result' => ['review', $review_73]];
    if (isset($tn['Parse Audit Result'])) {
        $reports['Parse Audit Result'] = ['audit', $audit_73];
    }
    foreach ($reports as $parse => [$command, $obj]) {
        $item = run_code($parse, text_reply(json_encode($obj)), parse_refs(parsed_input($command, [], $tn), $parse), $tn);
        $chat = $item['chat_message'];
        $edits   = strpos($chat, "🔧 **What would make this post stronger:**\n1. a\n2. b\n3. c");
        $overall = strpos($chat, '**Overall: 🟢 Ready to ship** (72/100)');
        $table   = strpos($chat, '| Dimension |');
        check("$variant, $parse: the edits first, then the overall line, then the table",
            $edits !== false && $overall !== false && $table !== false && $edits < $overall && $overall < $table);
        check("$variant, $parse: scores out of 100, never out of 10", str_contains($chat, '80/100') && str_contains($chat, '65/100') && !str_contains($chat, '/10 ') && !str_contains($chat, '/10)') && !preg_match('#\d/10\b#', $chat));
        check("$variant, $parse: no grade word beyond the status label",
            !preg_match('/\b(Exceptional|Strong|Decent|Weak|Poor|Excellent|Bad|Fail(ed)?)\b/i', $chat));
        check("$variant, $parse: the stored score and status are unchanged (72, ship)", post_body($item, $tn)['overall_score'] === 72 && post_body($item, $tn)['status'] === 'ship');
    }
}

/* ─── PQM-86: a call no site could store a result for is refused at once, with no callback ── */
foreach ($variants as $variant => $t) {
    echo "Refused at once ($variant template)\n";
    $tn       = array_column($t['nodes'], null, 'name');
    $accepted = $tn['Call Accepted?']['parameters']['conditions']['conditions'][0]['leftValue'];
    $refusal  = $tn['Respond Refused']['parameters']['responseBody'];
    $payload  = ['post_id' => 7, 'callback_url' => 'https://example.test/wp-json/post-quality/v1/save-review', 'auth_token' => 'secret-token', 'content' => 'Body text.'];
    $calls    = [
        'no command'             => $payload,
        'an empty command'       => ['command' => '  '] + $payload,
        'no post_id'             => ['command' => 'review'] + array_diff_key($payload, ['post_id' => true]),
        'apply (removed, PQM-85)' => ['command' => 'apply'] + $payload,
        'an unknown command'     => ['command' => 'foo'] + $payload,
    ];
    foreach ($calls as $label => $body) {
        $item = run_code('Parse Input', ['body' => $body], [], $tn);
        check("$variant, $label: Parse Input gives only refused, error and a plain message (no token, no payload)",
            array_keys($item) === ['refused', 'error', 'message'] && $item['refused'] === true && $item['error'] === true
            && is_string($item['message']) && $item['message'] !== '' && !str_contains(json_encode($item), 'secret-token'));
        check("$variant, $label: Call Accepted? is false, so Respond Refused answers it", run_expr($accepted, $item) === false);
        check("$variant, $label: Respond Refused's body is {ok: false, error: <the message>}",
            json_decode(run_expr($refusal, $item), true) === ['ok' => false, 'error' => $item['message']]);
    }
    $no_post = run_code('Parse Input', ['body' => $calls['no post_id']], [], $tn);
    check("$variant: the messages tell the three cases apart",
        str_contains(run_code('Parse Input', ['body' => $payload], [], $tn)['message'], 'no command')
        && str_contains($no_post['message'], 'no post_id')
        && str_contains(run_code('Parse Input', ['body' => $calls['an unknown command']], [], $tn)['message'], 'not one PostQuality knows'));
    foreach (['review' => parsed_input('review', [], $tn), 'ping' => run_code('Parse Input', ['body' => ['command' => 'ping']], [], $tn)] as $label => $item) {
        check("$variant, $label: Call Accepted? is true, so Respond Accepted answers and the run goes on", run_expr($accepted, $item) === true && !isset($item['refused']));
    }
    check("$variant: Respond Refused ends the run: nothing after it, so no callback", empty($t['connections']['Respond Refused']['main'][0] ?? []));
}
$foo_free = parsed_input('sources', [], $free_nodes);
check('Free: a paid command is no refusal: it keeps its callback fields for Error Fallback (bug 178)', !isset($foo_free['refused']) && $foo_free['error'] === true && $foo_free['post_id'] === 7);
check('Free: a held command stays an item with error false', parsed_input('review', [], $free_nodes)['error'] === false);

/* ─── Bug 165: an unscored metric reads "—", and a failure without details no longer points at n8n's log ── */
$fallback_165 = 'The workflow could not complete this command. Run it again.';
foreach ($variants as $variant => $t) {
    $nodes = [];
    foreach ($t['nodes'] as $n) {
        $nodes[$n['name']] = $n;
    }
    $report = function (int $seo, int $read) use ($nodes, $hook): string {
        return run_code('Format Score', parsed_input('score', ['notification_url' => $hook, 'seo_score' => $seo, 'readability_score' => $read], $nodes), [], $nodes)['chat_message'];
    };
    $both = $report(0, 0);
    check("Bug 165 ($variant): both unscored, the cells read \"—\" and no \"N/A\"",
        str_contains($both, "| 🔍 Yoast SEO | — | ⚪ Not yet scored |") && str_contains($both, "| 📖 Readability | — | ⚪ Not yet scored |") && !str_contains($both, 'N/A'));
    $one = $report(72, 0);
    check("Bug 165 ($variant): one scored, 7.2/10 Good and Readability \"—\"",
        str_contains($one, "| 🔍 Yoast SEO | 7.2/10 | 🟢 Good |") && str_contains($one, "| 📖 Readability | — | ⚪ Not yet scored |") && !str_contains($one, 'N/A'));
    $bands = $report(55, 40);
    check("Bug 165 ($variant): bands unchanged, 5.5/10 Needs improvement and 4.0/10 Needs work",
        str_contains($bands, "| 🔍 Yoast SEO | 5.5/10 | 🟠 Needs improvement |") && str_contains($bands, "| 📖 Readability | 4.0/10 | 🔴 Needs work |"));
    $base = parsed_input('review', ['notification_url' => $hook], $nodes);
    foreach (['absent' => ['error' => true] + array_diff_key($base, ['message' => 1]), 'empty' => ['error' => true, 'message' => ''] + $base] as $label => $item) {
        $body = post_body($item, $nodes);
        check("Bug 165 ($variant): failure with message $label, error_message is the new sentence, no \"execution log\"",
            $body['error_message'] === $fallback_165 && !str_contains($body['error_message'], 'execution log'));
    }
    check("Bug 165 ($variant): failure with a message keeps it; success sends ''",
        post_body(['error' => true, 'message' => 'Post not found.'] + $base, $nodes)['error_message'] === 'Post not found.'
        && post_body(['error' => false] + $base, $nodes)['error_message'] === '');
}

harness_exit();
