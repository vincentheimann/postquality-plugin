<?php
/**
 * CLI harness for PQM-67: a scheduled batch reaches n8n one post at a time,
 * START_GAP seconds apart, through the chained single event
 * PostQuality_Cron::SEND_HOOK. WP-Cron is a queue on a virtual clock here:
 * each scheduled event is due at the clock of its scheduling plus the delay
 * the code asked for, and the runner runs due events in order, late when a
 * row says so. Every row of the plan's cron matrix, plus the one gap the
 * PHP and the JS share.
 */

define('ABSPATH', __DIR__ . '/');
define('WEEK_IN_SECONDS', 604800);

/* ─── Test world ─────────────────────────────────────────────────────── */
$GLOBALS['tw'] = [
    'settings' => [],
    'is_pro'   => true,
    'batch'    => [],   // what get_posts_needing_review() answers
    'now'      => 0,    // the virtual clock, seconds
    'queue'    => [],   // [due, hook, args] scheduled single events
    'sends'    => [],   // [clock, post_id, command] of each webhook
    'report'   => null,
];

function postquality_get_settings() {
    return array_merge([
        'n8n_webhook_url'   => 'https://n8n.example/webhook',
        'webhook_token'     => 'tok',
        'cron_command'      => 'review',
        'cron_batch_size'   => 5,
        'cron_min_score'    => 60,
        'cron_max_age_days' => 30,
    ], $GLOBALS['tw']['settings']);
}
function apply_filters($tag, $value) { return $tag === 'postquality_is_pro' ? $GLOBALS['tw']['is_pro'] : $value; }
function postquality_workflow_report() { return $GLOBALS['tw']['report']; }
function current_user_can($cap) { return false; }
function get_role($r) { return null; }
function get_post($id) { return (object) ['ID' => $id, 'post_status' => 'publish', 'post_title' => "Post $id"]; }
function postquality_n8n_payload($post, $command, $settings) { return ['command' => $command, 'post_id' => $post->ID]; }
function postquality_n8n_headers($settings) { return ['X-PQM-Token' => $settings['webhook_token']]; }
function wp_remote_post($url, $args) {
    $body = json_decode($args['body'], true);
    $GLOBALS['tw']['sends'][] = [$GLOBALS['tw']['now'], $body['post_id'], $body['command']];
    return ['response' => ['code' => 200]];
}
function wp_json_encode($v) { return json_encode($v); }
/* The delay the code asks for is $ts - time(); the event is due that long after the virtual clock.
   The clock may tick between the code's time() and this one: a delay one second short is that tick,
   read as the gap; every raw delay is kept, and the gap row checks that at least one was exact. */
function wp_schedule_single_event($ts, $hook, $args) {
    $delay = $ts - time();
    $GLOBALS['tw']['raw_delays'][] = $delay;
    $GLOBALS['tw']['queue'][] = [$GLOBALS['tw']['now'] + ($delay === PostQuality_Cron::START_GAP - 1 ? $delay + 1 : $delay), $hook, $args];
    return true;
}
function wp_unschedule_hook($hook) {
    $before = count($GLOBALS['tw']['queue']);
    $GLOBALS['tw']['queue'] = array_values(array_filter($GLOBALS['tw']['queue'], static fn($e) => $e[1] !== $hook));
    return $before - count($GLOBALS['tw']['queue']);
}
function wp_next_scheduled($hook) { return false; }
function wp_schedule_event($ts, $recurrence, $hook) { return true; }
function wp_unschedule_event($ts, $hook) { return true; }
function wp_clear_scheduled_hook($hook) { return 0; }

class PostQuality_DB {
    public static function get_posts_needing_review(int $min_score = 60, int $max_age_days = 30, int $limit = 10, string $command = 'review'): array {
        return array_slice($GLOBALS['tw']['batch'], 0, $limit);
    }
}

require __DIR__ . '/lib/wp-stubs.php';
$base = dirname(__DIR__, 2) . '/postquality';
require $base . '/includes/class-pqm-license.php';
require $base . '/includes/class-pqm-features.php';
require $base . '/includes/class-pqm-cron.php';

/* ─── Helpers ────────────────────────────────────────────────────────── */
function reset_world(array $ids, array $settings = []): void {
    $GLOBALS['tw'] = array_merge($GLOBALS['tw'], [
        'settings' => $settings, 'is_pro' => true, 'now' => 0, 'queue' => [], 'sends' => [], 'report' => null,
        'batch' => array_map(static fn($id) => ['post_id' => (string) $id], $ids), // $wpdb answers strings
    ]);
}

/**
 * Runs WP-Cron until no event is left: the earliest due event first, each
 * `$late` seconds after it fell due. Returns how many posts each run sent.
 */
function drain(int $late = 0, ?callable $between = null): array {
    $per_run = [];
    while ($GLOBALS['tw']['queue']) {
        usort($GLOBALS['tw']['queue'], static fn($a, $b) => $a[0] <=> $b[0]);
        [$due, $hook, $args] = array_shift($GLOBALS['tw']['queue']);
        $GLOBALS['tw']['now'] = max($GLOBALS['tw']['now'], $due + $late);
        if ($between) { $between(); }
        check("the event is the send hook, with the rest of the batch and the command", $hook === PostQuality_Cron::SEND_HOOK && count($args) === 2);
        $before = count($GLOBALS['tw']['sends']);
        PostQuality_Cron::send_next(...$args);
        $per_run[] = count($GLOBALS['tw']['sends']) - $before;
    }
    return $per_run;
}

/** The smallest gap between two sends, in seconds (PHP_INT_MAX for fewer than two). */
function min_gap(): int {
    $times = array_column($GLOBALS['tw']['sends'], 0);
    $gap = PHP_INT_MAX;
    for ($i = 1; $i < count($times); $i++) { $gap = min($gap, $times[$i] - $times[$i - 1]); }
    return $gap;
}

/* ─── The gap ────────────────────────────────────────────────────────── */
echo "The gap\n";
check('START_GAP is 10 seconds: at most six starts a minute', PostQuality_Cron::START_GAP === 10);
$bulk = (string) file_get_contents(dirname(__DIR__, 2) . '/src/post-reviews/bulk-bar.js');
check('the bulk bar spaces its starts by the same gap (START_GAP_MS = 10000)', (bool) preg_match('/export const START_GAP_MS = 10000;/', $bulk));
check('the send hook is postquality_cron_send_next', PostQuality_Cron::SEND_HOOK === 'postquality_cron_send_next');
$main = (string) file_get_contents($base . '/postquality.php');
check('the send hook is wired to send_next() with its two arguments, in the Pro-only cron block',
    (bool) preg_match("/is__premium_only\(\) \) \{[^}]*add_action\('postquality_cron_send_next', \['PostQuality_Cron', 'send_next'\], 10, 2\)/s", $main));

/* ─── Row: cron, 3 posts ─────────────────────────────────────────────── */
echo "Cron, 3 posts: one now, the others 10 s apart\n";
reset_world([11, 12, 13]);
PostQuality_Cron::run_scheduled_review();
check('the run itself sends the first post only', array_column($GLOBALS['tw']['sends'], 1) === [11]);
check('and schedules one event 10 s later carrying the other two', count($GLOBALS['tw']['queue']) === 1
    && $GLOBALS['tw']['queue'][0][0] === 10 && $GLOBALS['tw']['queue'][0][2] === [[12, 13], 'review']);
$per_run = drain();
check('every post sent exactly once, in order: none lost', array_column($GLOBALS['tw']['sends'], 1) === [11, 12, 13]);
check('sent at 0, 10 and 20 s', array_column($GLOBALS['tw']['sends'], 0) === [0, 10, 20]);
check('one post per event run', $per_run === [1, 1]);
check('each with the scheduled command', array_unique(array_column($GLOBALS['tw']['sends'], 2)) === ['review']);

/* ─── Row: a full batch of 20 (the form's maximum) ───────────────────── */
echo "Cron, 20 posts\n";
reset_world(range(101, 120), ['cron_batch_size' => 20, 'cron_command' => 'seo']);
PostQuality_Cron::run_scheduled_review();
drain();
check('20 sends, every id once', array_column($GLOBALS['tw']['sends'], 1) === range(101, 120));
check('no two within 10 s, the last at 190 s', min_gap() === 10 && end($GLOBALS['tw']['sends'])[0] === 190);
check('no more than 6 in any 60 s window', (static function (): bool {
    $t = array_column($GLOBALS['tw']['sends'], 0);
    foreach ($t as $start) { if (count(array_filter($t, static fn($x) => $x >= $start && $x < $start + 60)) > 6) { return false; } }
    return true;
})());

/* ─── Row: late WP-Cron ──────────────────────────────────────────────── */
echo "Cron, WP-Cron runs late (a quiet site)\n";
reset_world([21, 22, 23, 24]);
PostQuality_Cron::run_scheduled_review();
$per_run = drain(300); // each event runs 5 minutes after it fell due
check('still one post per run, never a burst', $per_run === [1, 1, 1]);
check('all four sent, the gap never under 10 s', array_column($GLOBALS['tw']['sends'], 1) === [21, 22, 23, 24] && min_gap() >= 10);

/* ─── Row: the gate lapses mid-chain ─────────────────────────────────── */
echo "Cron, the site loses what the batch needs before the next event\n";
foreach ([
    'the webhook URL is cleared'                => static function () { $GLOBALS['tw']['settings']['n8n_webhook_url'] = ''; },
    'the license lapses (a paid command)'       => static function () { $GLOBALS['tw']['is_pro'] = false; },
    'the workflow is reported Free (bug 177)'   => static function () { $GLOBALS['tw']['report'] = ['version' => 11, 'via' => 'test', 'at' => 1, 'variant' => 'free']; },
] as $label => $lapse) {
    reset_world([31, 32, 33], ['cron_command' => 'seo']);
    PostQuality_Cron::run_scheduled_review();
    drain(0, $lapse);
    check("$label: the chain stops, nothing more is sent", array_column($GLOBALS['tw']['sends'], 1) === [31] && $GLOBALS['tw']['queue'] === []);
}

/* ─── Row: one batch at a time ───────────────────────────────────────── */
echo "Cron, a new batch while one is still being sent (a settings save, or a late WP-Cron)\n";
reset_world([61, 62, 63]);
PostQuality_Cron::run_scheduled_review();          // 61 sent, 62 and 63 waiting
$GLOBALS['tw']['batch'] = [['post_id' => '62'], ['post_id' => '63']]; // the unsent posts have no row: selected again
PostQuality_Cron::run_scheduled_review();          // the new batch replaces the waiting one
check('one chain waiting, not two', count($GLOBALS['tw']['queue']) === 1 && $GLOBALS['tw']['queue'][0][2] === [[63], 'review']);
drain();
check('every post sent exactly once: the waiting chain is replaced, not doubled', array_column($GLOBALS['tw']['sends'], 1) === [61, 62, 63]);

echo "Cron, scheduled reviews switched off (or the plugin deactivated) while a batch is being sent\n";
reset_world([71, 72, 73]);
PostQuality_Cron::run_scheduled_review();
$GLOBALS['tw']['settings']['cron_enabled'] = false;
PostQuality_Cron::schedule();                      // the settings save runs clear_scheduled_events()
drain();
check('the waiting posts are not sent', array_column($GLOBALS['tw']['sends'], 1) === [71] && $GLOBALS['tw']['queue'] === []);
reset_world([74, 75]);
PostQuality_Cron::run_scheduled_review();
PostQuality_Cron::clear_scheduled_events();        // the deactivation hook
check('deactivation drops the waiting post', $GLOBALS['tw']['queue'] === []);

/* ─── Edges ──────────────────────────────────────────────────────────── */
echo "Edges\n";
reset_world([41]);
PostQuality_Cron::run_scheduled_review();
check('a batch of one: one send, no event', count($GLOBALS['tw']['sends']) === 1 && $GLOBALS['tw']['queue'] === []);
reset_world([]);
PostQuality_Cron::run_scheduled_review();
check('an empty batch: no send, no event', $GLOBALS['tw']['sends'] === [] && $GLOBALS['tw']['queue'] === []);
reset_world([]);
PostQuality_Cron::send_next(['0', 'x', -5, '52'], 'review');
check('send_next() keeps only post ids (absint, no zero)', array_column($GLOBALS['tw']['sends'], 1) === [5]
    && $GLOBALS['tw']['queue'][0][2] === [[52], 'review']);

/* ─── The stub's tolerance hides nothing ─────────────────────────────── */
$raw = $GLOBALS['tw']['raw_delays'];
check('every delay the code asked for was the gap (one second short only on a clock tick, and not every time)',
    max($raw) === PostQuality_Cron::START_GAP && min($raw) >= PostQuality_Cron::START_GAP - 1
    && count(array_filter($raw, static fn($d) => $d === PostQuality_Cron::START_GAP)) > count($raw) / 2);

/* ─── Row: a failed Review can be run again ──────────────────────────── */
echo "A failed Review is picked again\n";
$db = (string) file_get_contents($base . '/includes/class-pqm-db.php');
check('the next batch selects a post whose newest row scores under the minimum (a failed row stores 0)', str_contains($db, 'OR ( lr.overall_score < %d AND ( lr.status IN (\'error\', \'\', \'processing\') OR GREATEST('));
$rest = (string) file_get_contents($base . '/includes/class-pqm-rest-api.php');
$tpl = (string) file_get_contents($base . '/templates/n8n-workflow.json');
check('a failed run reaches the site with score 0 (the callback sends `overall_score || 0`, stored absint)',
    str_contains($tpl, 'overall_score: $json.overall_score || 0') && str_contains($rest, "\$score   = absint( \$request->get_param( 'overall_score' ) );"));

harness_exit();
