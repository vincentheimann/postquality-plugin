<?php
/**
 * Template guard harness for story 4.3 (CAP-4) — fails, naming the cause,
 * when postquality/templates/n8n-workflow.json is invalid JSON,
 * carries a placeholder postquality_workflow_json() does not fill (or lacks one it
 * fills), contains a site-specific string or any literal URL but the Claude
 * API's, or has a Code node whose jsCode does not parse.
 * Code nodes are compiled by Node.js, never run. Needs Node.js on PATH;
 * fails loudly without it. No n8n, no WP install.
 *
 * Story 54 (ADR 0014): every check runs on both templates, and the Free
 * one (templates/n8n-workflow-free.json) must equal a fresh derivation by
 * bin/derive-free-template.php, carry none of the paid branches and state
 * its variant, while the Pro one states none (absent = Pro).
 *
 * Provisioning entry 3: the Webhook Trigger's path must be the per-site
 * placeholder __PQM_WEBHOOK_PATH__, never a literal (spike finding 5).
 *
 * Chore 105: n8n's publish checks, mirrored for what the templates use, so a
 * template n8n would refuse (since 2.43.0: a required input left unconnected,
 * HTTP 400 on /activate and on a PUT republish) fails here first: every node
 * reachable from the Webhook Trigger, every connection joining existing nodes,
 * every type@typeVersion on the reviewed list with its required inputs
 * connected, no deprecated node. Negative rows run the same functions on
 * in-memory copies of both templates.
 */

require __DIR__ . '/lib/wp-stubs.php'; // the runner (check(), harness_exit()); no plugin code is loaded here

/** Must match the str_replace() in postquality_workflow_json() (includes/pqm-functions.php). */
const FILLED_PLACEHOLDERS = ['__PQM_SITE_HOST__', '__PQM_WEBHOOK_PATH__'];

/** Hosts the template may name literally; every WordPress address arrives at runtime. */
const ALLOWED_HOSTS = ['api.anthropic.com'];

/** Keys of a bare export; an instance export adds id, versionId, meta.instanceId, pinData, tags… */
const TOP_LEVEL_KEYS = ['active', 'connections', 'name', 'nodes', 'settings'];

/**
 * Chore 105: every node type@typeVersion the templates may use → the input
 * types n8n marks `required: true` on it, read in the node's source at the
 * tag below. Core `main` inputs are plain strings there, never required. A
 * type@typeVersion added to a template fails until someone reads its inputs
 * at the target n8n tag and lists it here. The reachability walk in
 * pqm_publish_checks() follows `main` connections only, so an AI sub-node
 * (fed through `ai_*` connections) would always read unreachable: adding an
 * AI node means extending that walk to the `ai_*` connections first.
 */
const REVIEWED_AT = 'n8n@2.46.4';
const REVIEWED_NODE_TYPES = [
    'n8n-nodes-base.webhook@2'     => [],
    'n8n-nodes-base.code@2'        => [],
    'n8n-nodes-base.switch@2'      => [],
    'n8n-nodes-base.httpRequest@4' => [],
    'n8n-nodes-base.if@2'          => [],
    'n8n-nodes-base.noOp@1'        => [],
    // PQM-86: main input only, none required (RespondToWebhook.node.ts at n8n@2.46.4: `inputs: [NodeConnectionTypes.Main]`; 1.1 returns its input items).
    'n8n-nodes-base.respondToWebhook@1.1' => [],
];

/** Node types n8n deprecates; none may appear in a template. */
const DEPRECATED_NODE_TYPES = ['n8n-nodes-base.function', 'n8n-nodes-base.functionItem', '@n8n/n8n-nodes-langchain.code'];

/**
 * Chore 105: n8n's publish checks as the templates meet them. Returns
 * key => [label, problem]; problem is '' when the check passes.
 */
function pqm_publish_checks(array $tpl, array $reviewed = REVIEWED_NODE_TYPES): array {
    $nodes = array_column($tpl['nodes'], null, 'name');
    $connections = $tpl['connections'] ?? [];

    // Reachable: breadth-first over main connections from the Webhook Trigger.
    // A disabled node passes its input on at run time, so the walk goes through
    // it, but it counts as unreachable: n8n validates enabled, reachable nodes only.
    $queue = array_keys(array_filter($nodes, static fn($n) => ($n['type'] ?? '') === 'n8n-nodes-base.webhook'));
    $seen = array_fill_keys($queue, true);
    while ($queue) {
        foreach ($connections[array_shift($queue)]['main'] ?? [] as $targets) {
            foreach ($targets ?? [] as $t) {
                $to = $t['node'] ?? '';
                if (isset($nodes[$to]) && !isset($seen[$to])) { $seen[$to] = true; $queue[] = $to; }
            }
        }
    }
    $unreachable = [];
    foreach ($nodes as $name => $n) {
        if (!isset($seen[$name]) || !empty($n['disabled'])) { $unreachable[] = $name . (!empty($n['disabled']) ? ' (disabled)' : ''); }
    }

    // Connections join existing nodes; arrivals per target and input type, from enabled nodes only.
    $dangling = []; $arrivals = [];
    foreach ($connections as $from => $by_type) {
        if (!isset($nodes[$from])) { $dangling[] = $from; }
        foreach ($by_type as $type => $outputs) {
            foreach ($outputs as $targets) {
                foreach ($targets ?? [] as $t) {
                    $to = $t['node'] ?? '';
                    if (!isset($nodes[$to])) { $dangling[] = "$from → $to"; }
                    elseif (empty($nodes[$from]['disabled'])) { $arrivals[$to][$t['type'] ?? $type] = true; }
                }
            }
        }
    }

    $unreviewed = []; $unconnected = []; $deprecated = [];
    foreach ($nodes as $name => $n) {
        $key = ($n['type'] ?? '?') . '@' . ($n['typeVersion'] ?? '?');
        if (!array_key_exists($key, $reviewed)) { $unreviewed[$key] = $key; }
        $required = empty($n['disabled']) ? ($reviewed[$key] ?? []) : [];
        foreach ($required as $input) {
            if (!isset($arrivals[$name][$input])) { $unconnected[] = "$name ($input)"; }
        }
        if (in_array($n['type'] ?? '', DEPRECATED_NODE_TYPES, true)) { $deprecated[] = "$name ({$n['type']})"; }
    }

    $list = static fn(string $prefix, array $items) => $items ? $prefix . implode(', ', $items) : '';
    return [
        'reachable'  => ['every node is reachable from the Webhook Trigger by main connections, none disabled',
                         $list('unreachable: ', $unreachable)],
        'joined'     => ['every connection joins existing nodes', $list('', $dangling)],
        'reviewed'   => ['every node type@typeVersion was reviewed at ' . REVIEWED_AT,
                         $list('not reviewed: ', array_values($unreviewed))
                         . ($unreviewed ? ' (read its inputs at the target n8n tag, then list it in REVIEWED_NODE_TYPES)' : '')],
        'required'   => ['every required input of a reviewed node type is connected (n8n refuses to publish otherwise since 2.43.0)',
                         $list('not connected: ', $unconnected)],
        'deprecated' => ['no deprecated node type', $list('found: ', $deprecated)],
    ];
}

exec('node --version 2>&1', $out, $code);
if ($code !== 0) { fwrite(STDERR, "FATAL: `node` is not on PATH; this harness compiles the template's Code nodes with Node.js.\n"); exit(1); }

$runner = sys_get_temp_dir() . '/pqm-n8n-compile-' . getmypid() . '.js';
file_put_contents($runner, <<<'JS'
const nodes = JSON.parse(require('fs').readFileSync(0, 'utf8'));
const AsyncFunction = (async () => {}).constructor;
const errors = {};
for (const [name, code] of Object.entries(nodes)) {
  try { new AsyncFunction('$input', '$', '$json', code); errors[name] = null; }
  catch (e) { errors[name] = String(e && e.message || e); }
}
process.stdout.write(JSON.stringify(errors));
JS);
register_shutdown_function(fn() => @unlink($runner));

$dir = dirname(__DIR__, 2) . '/postquality/templates';
$templates = [];
foreach (['n8n-workflow.json' => 'Pro', 'n8n-workflow-free.json' => 'Free'] as $file => $variant) {
    echo "\n=== $variant template ($file) ===\n";
    $raw = (string) @file_get_contents("$dir/$file");

    echo "Valid JSON\n";
    $tpl = json_decode($raw, true);
    if (!is_array($tpl) || !is_array($tpl['nodes'] ?? null)) {
        fwrite(STDERR, "FATAL: $file is not valid JSON (" . json_last_error_msg() . ")\n");
        exit(1);
    }
    $templates[$variant] = ['raw' => $raw, 'tpl' => $tpl];
    check('template parses as a workflow with a nodes array', true);

    echo "Placeholders\n";
    preg_match_all('/__PQM_[A-Z0-9_]+__/', $raw, $m);
    $unknown = array_values(array_diff(array_unique($m[0]), FILLED_PLACEHOLDERS));
    check('every placeholder is one postquality_workflow_json() fills'
        . ($unknown ? ' — unknown: ' . implode(', ', $unknown) . ' (fill it in postquality_workflow_json() and list it in FILLED_PLACEHOLDERS)' : ''),
        !$unknown);
    $absent = array_values(array_diff(FILLED_PLACEHOLDERS, $m[0]));
    check('every placeholder postquality_workflow_json() fills is in the template'
        . ($absent ? ' — missing: ' . implode(', ', $absent) : ''),
        !$absent);

    echo "Site-specific strings\n";
    preg_match_all('#https?://([^/"\s\\\\:?]+)#i', $raw, $m);
    $hosts = array_values(array_diff(array_unique(array_map('strtolower', $m[1])), ALLOWED_HOSTS));
    check('every literal URL host is allow-listed' . ($hosts ? ' — not allowed: ' . implode(', ', $hosts) : ''), !$hosts);
    preg_match_all('#https?://[^"\s\\\\]*#', $raw, $m);
    $urls = array_values(array_unique($m[0]));
    check('the only literal URL is the Claude API (https://api.anthropic.com/v1/messages)'
        . ($urls !== ['https://api.anthropic.com/v1/messages'] ? ' — found: ' . ($urls ? implode(', ', $urls) : 'none') : ''),
        $urls === ['https://api.anthropic.com/v1/messages']);

    preg_match_all('/\blocalhost\b|\b\d{1,3}(?:\.\d{1,3}){3}\b/i', $raw, $m);
    check('no localhost or IP address' . ($m[0] ? ' — found: ' . implode(', ', array_unique($m[0])) : ''), !$m[0]);

    $keys = array_keys($tpl);
    sort($keys);
    $extra = array_values(array_diff($keys, TOP_LEVEL_KEYS));
    check('top-level keys are a bare export' . ($extra ? ' — instance keys: ' . implode(', ', $extra) : ''), $keys === TOP_LEVEL_KEYS);

    $bad_ids = []; $webhook_ids = []; $cred_ids = [];
    foreach ($tpl['nodes'] as $node) {
        $name = $node['name'] ?? '?';
        if (!preg_match('/^pqm-node-\d+$/', (string) ($node['id'] ?? ''))) { $bad_ids[] = $name; }
        if (array_key_exists('webhookId', $node)) { $webhook_ids[] = $name; }
        foreach ($node['credentials'] ?? [] as $type => $cred) {
            if (array_keys((array) $cred) !== ['name']) { $cred_ids[] = "$name ($type)"; }
        }
    }
    check('every node id is a pqm-node-N id' . ($bad_ids ? ' — not: ' . implode(', ', $bad_ids) : ''), !$bad_ids);
    check('no node carries a webhookId' . ($webhook_ids ? ' — on: ' . implode(', ', $webhook_ids) : ''), !$webhook_ids);
    check('credentials carry a name only, never an id' . ($cred_ids ? ' — on: ' . implode(', ', $cred_ids) : ''), !$cred_ids);

    $trigger_path = array_column($tpl['nodes'], null, 'name')['Webhook Trigger']['parameters']['path'] ?? null;
    check('the Webhook Trigger path is the per-site placeholder __PQM_WEBHOOK_PATH__'
        . ($trigger_path !== '__PQM_WEBHOOK_PATH__' ? ' — found: ' . var_export($trigger_path, true) : ''),
        $trigger_path === '__PQM_WEBHOOK_PATH__');

    echo "n8n publish checks (chore 105)\n";
    foreach (pqm_publish_checks($tpl) as [$label, $problem]) {
        check($label . ($problem !== '' ? " — $problem" : ''), $problem === '');
    }

    echo "Code nodes parse\n";
    $code_nodes = [];
    foreach ($tpl['nodes'] as $node) {
        if (($node['type'] ?? '') === 'n8n-nodes-base.code') {
            $code_nodes[$node['name']] = (string) ($node['parameters']['jsCode'] ?? '');
        }
    }
    check('the template has Code nodes to compile', count($code_nodes) > 0);

    $p = proc_open(['node', $runner], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fwrite($pipes[0], json_encode((object) $code_nodes));
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    proc_close($p);
    $errors = json_decode($stdout, true);
    if (!is_array($errors)) { fwrite(STDERR, "FATAL: node compile run failed\n$stdout$stderr\n"); exit(1); }

    foreach ($code_nodes as $name => $_) {
        $err = array_key_exists($name, $errors) ? $errors[$name] : 'not compiled';
        check("$name jsCode parses" . ($err !== null ? " — $err" : ''), $err === null);
    }
}

/* ─── Chore 105: each publish check fails a copy n8n would refuse ──────── */
echo "\n=== n8n publish checks on refused copies (chore 105) ===\n";
foreach ($templates as $variant => ['tpl' => $tpl]) {
    $first = static fn(string $type) => array_values(array_filter($tpl['nodes'], static fn($n) => $n['type'] === $type))[0]['name'];
    $at = static fn(string $name) => array_search($name, array_column($tpl['nodes'], 'name'), true);
    $code = $first('n8n-nodes-base.code');
    $http = $first('n8n-nodes-base.httpRequest');
    $noop = $first('n8n-nodes-base.noOp');
    $rows = [];

    $copy = $tpl;
    $copy['nodes'][] = ['parameters' => [], 'id' => 'pqm-node-999', 'name' => 'Orphan Node', 'type' => 'n8n-nodes-base.noOp', 'typeVersion' => 1, 'position' => [0, 0]];
    $rows[] = ['a node no main connection reaches', $copy, REVIEWED_NODE_TYPES, ['reachable'], ['Orphan Node']];

    $copy = $tpl;
    $copy['nodes'][$at('Parse Input')]['disabled'] = true;
    $rows[] = ['a disabled node', $copy, REVIEWED_NODE_TYPES, ['reachable'], ['Parse Input (disabled)']];

    $copy = $tpl;
    $copy['connections']['Webhook Trigger']['main'][0][] = ['node' => 'Missing Node', 'type' => 'main', 'index' => 0];
    $rows[] = ['a connection to a missing node', $copy, REVIEWED_NODE_TYPES, ['joined'], ['Webhook Trigger → Missing Node']];

    $copy = $tpl;
    $copy['nodes'][$at($http)]['typeVersion'] = 4.2;
    $rows[] = ['an unreviewed type@typeVersion', $copy, REVIEWED_NODE_TYPES, ['reviewed'],
        ['n8n-nodes-base.httpRequest@4.2', 'read its inputs at the target n8n tag']];

    $copy = $tpl;
    $copy['nodes'][$at($code)]['type'] = 'n8n-nodes-base.function';
    $copy['nodes'][$at($code)]['typeVersion'] = 1;
    $rows[] = ['a deprecated Function node', $copy, REVIEWED_NODE_TYPES, ['reviewed', 'deprecated'], ["$code (n8n-nodes-base.function)"]];

    $rows[] = ['a reviewed type whose required input nothing feeds', $tpl,
        ['n8n-nodes-base.noOp@1' => ['ai_languageModel']] + REVIEWED_NODE_TYPES, ['required'], ["$noop (ai_languageModel)"]];

    foreach ($rows as [$what, $copy, $reviewed, $want, $needles]) {
        $failing = array_filter(pqm_publish_checks($copy, $reviewed), static fn($c) => $c[1] !== '');
        $text = $failing ? implode(' | ', array_column($failing, 1)) : 'nothing failed';
        $named = !array_filter($needles, static fn($s) => !str_contains($text, $s));
        check("$variant copy with $what fails " . implode(' + ', $want) . " — $text", array_keys($failing) === $want && $named);
    }
}

/* ─── Story 54: the Free template (ADR 0014) ──────────────────────────── */
echo "\n=== Free template: derived, no paid branch, variant stated ===\n";
const PAID_COMMANDS = ['sources', 'seo', 'audit', 'rewrite'];
const PAID_NODES = [
    'Build Sources Body', 'Claude - Sources Agent', 'Parse Sources Result',
    'Build SEO Body', 'Claude - SEO Agent', 'Parse SEO Result',
    'Build Audit Body', 'Claude - Audit Agent', 'Parse Audit Result',
    'Build Rewrite Body', 'Claude - Rewrite Agent', 'Parse Rewrite Response',
    'Rewrite Parsed?', 'Update WP Post (Rewrite)', 'Format Rewrite Confirmation',
];
require dirname(__DIR__, 2) . '/bin/derive-free-template.php';
$pro  = $templates['Pro']['tpl'];
$free = $templates['Free']['tpl'];

$derived = json_decode(json_encode(pqm_derive_free_template(json_decode($templates['Pro']['raw']))), true);
$drift = null;
if ($derived !== $free) {
    $by_name = static fn(array $t) => array_column($t['nodes'], null, 'name');
    $want = $by_name($derived);
    $have = $by_name($free);
    foreach (array_unique(array_merge(array_keys($want), array_keys($have))) as $name) {
        if (($want[$name] ?? null) !== ($have[$name] ?? null)) { $drift = "node '$name'"; break; }
    }
    $drift ??= $derived['connections'] !== $free['connections'] ? 'connections' : 'top-level keys';
}
check('n8n-workflow-free.json equals a fresh derivation from the Pro template'
    . ($drift ? " — first difference: $drift (run php bin/derive-free-template.php)" : ''), $drift === null);

$names = array_column($free['nodes'], 'name');
check('none of the 15 paid nodes is left' . (array_intersect(PAID_NODES, $names) ? ' — found: ' . implode(', ', array_intersect(PAID_NODES, $names)) : ''),
    !array_intersect(PAID_NODES, $names) && !array_diff(PAID_NODES, array_column($pro['nodes'], 'name')));
check('every other Pro node is kept', array_values(array_diff(array_column($pro['nodes'], 'name'), PAID_NODES)) === $names);
$nodes = array_column($free['nodes'], null, 'name');
$route = $nodes['Route Command']['parameters'];
$rules = array_column($route['rules']['rules'], 'value2');
check('Route Command knows score, review, takeaways, ping, then the FALLBACK rule (bug 178)', $rules === ['score', 'review', 'takeaways', 'ping', 'FALLBACK']);
check('Ping OK is the output of the ping rule', $free['connections']['Route Command']['main'][3][0]['node'] === 'Ping OK');
check('Ping OK keeps its way to POST Result to WordPress through Result Ready (story 2: the Free ping proves the round trip too; bug 97)',
    ($free['connections']['Ping OK']['main'][0][0]['node'] ?? null) === 'Result Ready'
    && ($free['connections']['Result Ready']['main'][0][0]['node'] ?? null) === 'POST Result to WordPress');
preg_match('/const validCommands = \[([^\]]*)\]/', $nodes['Parse Input']['parameters']['jsCode'], $m);
preg_match_all("/'([a-z_]+)'/", $m[1] ?? '', $valid);
check('Parse Input accepts score, review, takeaways only (apply removed, PQM-85)', $valid[1] === ['score', 'review', 'takeaways']);
/** Bug 178: Route Command's rule values that Parse Input would reject: a rejected item keeps its real command, so any such rule would send it to an agent. */
function rules_outside_parse_input(array $t, ?array $extra_rules = null): array {
    $n = array_column($t['nodes'], null, 'name');
    preg_match('/const validCommands = \[([^\]]*)\]/', $n['Parse Input']['parameters']['jsCode'], $vm);
    preg_match_all("/'([a-z_]+)'/", $vm[1] ?? '', $vc);
    // the FALLBACK rule (bug 178) leads to Error Fallback, not to an agent
    $rule_values = array_diff(array_column($n['Route Command']['parameters']['rules']['rules'], 'value2'), ['FALLBACK']);
    return array_values(array_diff([...$rule_values, ...($extra_rules ?? [])], [...$vc[1], 'ping']));
}
foreach (['Pro' => $pro, 'Free' => $free] as $variant => $t) {
    check("$variant: every Route Command rule is a command Parse Input accepts, or ping (a rejected item never reaches an agent)", rules_outside_parse_input($t) === []);
}
/** Bug 178: why Error Fallback never ran. n8n's Switch v2 refuses a fallbackOutput past its rules ("The ouput 4 is not allowed. It has to be between 0 and 3!", n8n 2.50.17): the fallback is the output of an existing rule, here the last one, FALLBACK, wired to Error Fallback. Returns the faults. */
function route_fallback_faults(array $t): array {
    $n     = array_column($t['nodes'], null, 'name')['Route Command']['parameters'];
    $rules = array_column($n['rules']['rules'], 'value2');
    $fb    = $n['fallbackOutput'] ?? null;
    $out   = $t['connections']['Route Command']['main'][$fb] ?? null;
    $faults = [];
    if (!is_int($fb) || $fb < 0 || $fb > count($rules) - 1) { $faults[] = 'fallbackOutput outside 0..' . (count($rules) - 1); }
    elseif ($rules[$fb] !== 'FALLBACK') { $faults[] = 'fallbackOutput is not the FALLBACK rule'; }
    if (!is_array($out) || count($out) !== 1 || ($out[0]['node'] ?? null) !== 'Error Fallback') { $faults[] = 'the fallback output does not lead only to Error Fallback'; }
    return $faults;
}
foreach (['Pro' => $pro, 'Free' => $free] as $variant => $t) {
    check("$variant: Route Command's fallbackOutput is an existing rule's output (n8n's range check), the FALLBACK rule, wired only to Error Fallback", route_fallback_faults($t) === []);
}
$v11 = $pro;
foreach ($v11['nodes'] as &$vn) {
    if ($vn['name'] === 'Route Command') { array_pop($vn['parameters']['rules']['rules']); $vn['parameters']['fallbackOutput'] = count($vn['parameters']['rules']['rules']); }
}
unset($vn);
check('a copy with the v11 shape (fallbackOutput = count(rules), no FALLBACK rule) fails the range check', route_fallback_faults($v11) !== []);
check('the rule check fails on a rule Parse Input does not list (extra rule "foo")', rules_outside_parse_input($pro, ['foo']) === ['foo'] && rules_outside_parse_input($free, ['sources']) === ['sources']);
/* PQM-86: Parse Input names every command any PostQuality template knows, so a call naming none of them is
   refused at once while a paid one on the Free template still reaches Error Fallback and is stored (bug 178).
   That one line is the only place the Free template may name a paid command. */
$known_line = "const knownCommands = ['score', 'review', 'takeaways', 'sources', 'seo', 'audit', 'rewrite', 'ping'];\n";
$free_code  = array_column($free['nodes'], null, 'name')['Parse Input']['parameters']['jsCode'];
check('PQM-86: the Free Parse Input carries the full knownCommands line exactly once, as the Pro one does',
    substr_count($free_code, $known_line) === 1 && substr_count($pro_code = array_column($pro['nodes'], null, 'name')['Parse Input']['parameters']['jsCode'], $known_line) === 1);
$free_scan = $free;
foreach ($free_scan['nodes'] as &$scan_node) {
    if ($scan_node['name'] === 'Parse Input') { $scan_node['parameters']['jsCode'] = str_replace($known_line, '', $scan_node['parameters']['jsCode']); }
}
unset($scan_node);
$quoted = [];
array_walk_recursive($free_scan, static function ($v) use (&$quoted) {
    if (is_string($v) && (in_array($v, PAID_COMMANDS, true) || preg_match('/[\'"](' . implode('|', PAID_COMMANDS) . ')[\'"]/', $v))) { $quoted[] = $v; }
});
check('no paid command key anywhere in the Free template' . ($quoted ? ' — e.g. ' . substr($quoted[0], 0, 80) : ''), !$quoted);
$cred_types = [];
foreach ($free['nodes'] as $node) { $cred_types += array_flip(array_keys($node['credentials'] ?? [])); }
check('only Header Auth credentials are left (the WordPress one went with the rewrite)', array_keys($cred_types) === ['httpHeaderAuth']);

$pro_nodes = array_column($pro['nodes'], null, 'name');
$pro_reply = json_decode($pro_nodes['Respond Accepted']['parameters']['responseBody'], true);
check('the immediate reply (Respond Accepted, PQM-86) states variant free, same version as the Pro one',
    json_decode($nodes['Respond Accepted']['parameters']['responseBody'], true) === $pro_reply + ['workflow_variant' => 'free']);
check("Parse Input stamps workflow_variant: 'free' under its workflow_version",
    (bool) preg_match("/workflow_version: \d+,\n\s*workflow_variant: 'free',/", $nodes['Parse Input']['parameters']['jsCode']));
check('the result callback forwards the variant',
    str_contains($nodes['POST Result to WordPress']['parameters']['body'], 'workflow_variant: $json.workflow_variant, '));
check('the Pro template states no variant (absent = Pro)', !str_contains($templates['Pro']['raw'], 'workflow_variant'));

harness_exit();
