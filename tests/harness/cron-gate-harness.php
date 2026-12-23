<?php
/**
 * CLI harness for story 6 (cron under the gate) — WP stubs, no WP install.
 * Exercises every row of the plan's I/O & Edge-Case Matrix against
 * PostQuality_Features::plan_allows() and PostQuality_Cron::run_scheduled_review().
 */

define('ABSPATH', __DIR__ . '/');
define('WEEK_IN_SECONDS', 604800);

/* ─── Mutable test world ─────────────────────────────────────────────── */
$GLOBALS['tw'] = [
    'settings'      => [],             // merged over defaults in postquality_get_settings()
    'is_pro'        => false,          // what the postquality_is_pro filter answers
    'user_caps'     => [],             // capability => true (for why_not() checks)
    'batch_posts'   => [['post_id' => 1], ['post_id' => 2], ['post_id' => 3]],
    'db_queries'    => 0,              // PostQuality_DB::get_posts_needing_review() calls
    'db_command'    => null,           // the $command it last received (ticket 3)
    'sent_commands' => [],             // the command of each webhook payload
    'webhook_calls' => 0,              // wp_remote_post() calls
    'webhook_headers' => [],           // the headers of each wp_remote_post() (story 35)
    'user_meta'     => [],             // user_id => [key => value]
];

/* ─── WP stubs ───────────────────────────────────────────────────────── */
function postquality_get_settings() {
    return array_merge([
        'n8n_webhook_url'   => 'https://n8n.example/webhook',
        'webhook_token'     => 'tok-35',
        'cron_command'      => 'review',
        'cron_batch_size'   => 5,
        'cron_min_score'    => 60,
        'cron_max_age_days' => 30,
    ], $GLOBALS['tw']['settings']);
}
function apply_filters($tag, $value) {
    if ($tag === 'postquality_is_pro') { return $GLOBALS['tw']['is_pro']; }
    return $value;
}
/* Bug 177: the stored workflow report the Pro gate reads (the real reader is in pqm-functions.php, not loaded here). */
function postquality_workflow_report() { return $GLOBALS['tw']['report'] ?? null; }
function wp_clear_scheduled_hook($hook) { $GLOBALS['tw']['cleared'][] = $hook; return 0; }
function current_user_can($cap) { return !empty($GLOBALS['tw']['user_caps'][$cap]); }
function get_user_meta($uid, $key, $single) { return $GLOBALS['tw']['user_meta'][$uid][$key] ?? ''; }
function update_user_meta($uid, $key, $value) { $GLOBALS['tw']['user_meta'][$uid][$key] = $value; return true; }
function get_role($r) { return null; }
function get_post($id) {
    return (object)['ID' => $id, 'post_status' => 'publish', 'post_title' => 'Test Post'];
}
function postquality_n8n_payload($post, $command, $settings) { $GLOBALS['tw']['sent_commands'][] = $command; return ['command' => $command, 'post_id' => $post->ID]; }
/* Same shape as the real helper (unit-tested in rest-reviews-harness.php, which loads the bootstrap). */
function postquality_n8n_headers($settings) { return ['Content-Type' => 'application/json', 'X-PQM-Token' => (string) ($settings['webhook_token'] ?? '')]; }
function wp_remote_post($url, $args) {
    $GLOBALS['tw']['webhook_calls']++;
    $GLOBALS['tw']['webhook_headers'][] = $args['headers'] ?? null;
    return ['response' => ['code' => 200]];
}
/* WP-Cron stubs — a hook => timestamp map (ticket 13: schedule() clears the event). */
$GLOBALS['tw']['events'] = [];
function wp_next_scheduled($hook) { return $GLOBALS['tw']['events'][$hook] ?? false; }
function wp_unschedule_event($ts, $hook) { unset($GLOBALS['tw']['events'][$hook]); return true; }
function wp_schedule_event($ts, $recurrence, $hook) { $GLOBALS['tw']['events'][$hook] = $ts; return true; }
/* PQM-67: the batch's chained event runs at once here, so each row sees the whole batch; start-spacing-harness.php proves the spacing. */
function wp_schedule_single_event($ts, $hook, $args) { PostQuality_Cron::send_next(...$args); return true; }
function wp_unschedule_hook($hook) { $GLOBALS['tw']['unscheduled'][] = $hook; return 0; }

/* PostQuality_DB stub — counts queries so the gated skip can prove "before any DB query";
   same signature as the real one, records the command it selects by (ticket 3). */
class PostQuality_DB {
    public static function get_posts_needing_review(int $min_score = 60, int $max_age_days = 30, int $limit = 10, string $command = 'review'): array {
        $GLOBALS['tw']['db_queries']++;
        $GLOBALS['tw']['db_command'] = $command;
        return $GLOBALS['tw']['batch_posts'];
    }
}

/* ─── Load plugin classes ────────────────────────────────────────────── */
require __DIR__ . '/lib/wp-stubs.php'; // runner, WP classes, the common stubs, fs-stub.php
$base = dirname(__DIR__, 2) . '/postquality';
require $base . '/includes/class-pqm-license.php'; // is_pro() delegates to it (story 3)
require $base . '/includes/class-pqm-features.php';
require $base . '/includes/class-pqm-cron.php';

/* ─── Helpers ────────────────────────────────────────────────────────── */
function reset_world($settings = [], $is_pro = false) {
    $GLOBALS['tw']['settings'] = $settings;
    $GLOBALS['tw']['is_pro'] = $is_pro;
    $GLOBALS['tw']['db_queries'] = 0;
    $GLOBALS['tw']['webhook_calls'] = 0;
    $GLOBALS['tw']['webhook_headers'] = [];
    $GLOBALS['tw']['db_command'] = null;
    $GLOBALS['tw']['sent_commands'] = [];
    $GLOBALS['tw']['report'] = null;
    $GLOBALS['tw']['user_meta'] = [
        42 => ['postquality_monthly_usage' => ['month' => '2026-10', 'count' => 5]],
        43 => ['postquality_monthly_usage' => ['month' => '2026-09', 'count' => 20]],
    ];
}

/* ─── Row 1: Free command on free site ───────────────────────────────── */
echo "Row 1 — Free command on free site\n";
reset_world(['cron_command' => 'review'], false);
PostQuality_Cron::run_scheduled_review();
check('one DB query', $GLOBALS['tw']['db_queries'] === 1);
check('webhook fired for each batch post', $GLOBALS['tw']['webhook_calls'] === 3);
check('every batch call carries X-PQM-Token = the webhook token (story 35)', $GLOBALS['tw']['webhook_headers']
    === array_fill(0, 3, ['Content-Type' => 'application/json', 'X-PQM-Token' => 'tok-35']));

/* ─── Row 2: Gated command on free site ──────────────────────────────── */
echo "Row 2 — Gated command on free site\n";
reset_world(['cron_command' => 'seo'], false);
PostQuality_Cron::run_scheduled_review();
check('batch skipped before the DB query', $GLOBALS['tw']['db_queries'] === 0);
check('zero webhook calls', $GLOBALS['tw']['webhook_calls'] === 0);
check('plan_allows(seo) is false on free', PostQuality_Features::plan_allows('seo') === false);

/* every paid-tier registry command is skipped on a free site */
foreach (['rewrite', 'sources', 'audit'] as $paid) {
    reset_world(['cron_command' => $paid], false);
    PostQuality_Cron::run_scheduled_review();
    check("$paid skipped too", $GLOBALS['tw']['db_queries'] === 0 && $GLOBALS['tw']['webhook_calls'] === 0);
}

/* ─── Row 3: Gated command on pro site ───────────────────────────────── */
echo "Row 3 — Gated command on pro site\n";
reset_world(['cron_command' => 'seo'], true);
PostQuality_Cron::run_scheduled_review();
check('one DB query', $GLOBALS['tw']['db_queries'] === 1);
check('webhook fired for each batch post', $GLOBALS['tw']['webhook_calls'] === 3);
check('plan_allows(seo) is true on pro', PostQuality_Features::plan_allows('seo') === true);

/* ─── Row 3b (bug 177): a paid command on a licensed site whose stored report says Free ───── */
echo "Row 3b — held for the workflow: the batch is skipped, review still runs\n";
$free_report = ['version' => 12, 'via' => 'test', 'at' => 1, 'variant' => 'free'];
foreach (['seo', 'audit', 'sources', 'rewrite'] as $paid) {
    reset_world(['cron_command' => $paid], true);
    $GLOBALS['tw']['report'] = $free_report;
    PostQuality_Cron::run_scheduled_review();
    check("$paid held: batch skipped before the DB query, no webhook", $GLOBALS['tw']['db_queries'] === 0 && $GLOBALS['tw']['webhook_calls'] === 0);
}
reset_world(['cron_command' => 'review'], true);
$GLOBALS['tw']['report'] = $free_report;
PostQuality_Cron::run_scheduled_review();
check('review still runs on the same site', $GLOBALS['tw']['db_queries'] === 1 && $GLOBALS['tw']['webhook_calls'] === 3);
reset_world(['cron_command' => 'seo'], true);
$GLOBALS['tw']['report'] = ['version' => 12, 'via' => 'test', 'at' => 1];
PostQuality_Cron::run_scheduled_review();
check('a report without a variant (Pro workflow) holds nothing', $GLOBALS['tw']['webhook_calls'] === 3);
reset_world(['cron_command' => 'seo'], true);
PostQuality_Cron::run_scheduled_review();
check('no report (unknown workflow) holds nothing', $GLOBALS['tw']['webhook_calls'] === 3);
$GLOBALS['tw']['cleared'] = [];
PostQuality_Cron::clear_scheduled_events();
check('clear_scheduled_events() leaves the one-time workflow check alone', $GLOBALS['tw']['cleared'] === []);
$GLOBALS['tw']['events']['postquality_check_workflow'] = 123;
$GLOBALS['tw']['settings'] = ['cron_enabled' => true, 'cron_frequency' => 'daily'];
PostQuality_Cron::schedule(); // a Settings save
check('a settings save (schedule()) keeps the scheduled workflow check', ($GLOBALS['tw']['events']['postquality_check_workflow'] ?? null) === 123 && $GLOBALS['tw']['cleared'] === []);
PostQuality_Cron::clear_check_event();
check('deactivation clears the one-time workflow check', $GLOBALS['tw']['cleared'] === ['postquality_check_workflow']);

/* ─── Row 4: score, a free-tier registry entry since story 14 ────────── */
echo "Row 4 — score (free-tier registry entry) on free site\n";
reset_world(['cron_command' => 'score'], false);
PostQuality_Cron::run_scheduled_review();
check('runs (free tier, mirrors why_not)', $GLOBALS['tw']['db_queries'] === 1 && $GLOBALS['tw']['webhook_calls'] === 3);
check('plan_allows(score) is true on free', PostQuality_Features::plan_allows('score') === true);

/* ─── Row 5: Quota neutrality (CAP-4) ────────────────────────────────── */
echo "Row 5 — Quota neutrality\n";
reset_world(['cron_command' => 'review'], false);
$before = serialize($GLOBALS['tw']['user_meta']);
PostQuality_Cron::run_scheduled_review();
check('free batch leaves postquality_monthly_usage byte-identical', serialize($GLOBALS['tw']['user_meta']) === $before);
reset_world(['cron_command' => 'seo'], false);
$before = serialize($GLOBALS['tw']['user_meta']);
PostQuality_Cron::run_scheduled_review();
check('skipped batch leaves postquality_monthly_usage byte-identical', serialize($GLOBALS['tw']['user_meta']) === $before);
reset_world(['cron_command' => 'audit'], true);
$before = serialize($GLOBALS['tw']['user_meta']);
PostQuality_Cron::run_scheduled_review();
check('pro batch leaves postquality_monthly_usage byte-identical', serialize($GLOBALS['tw']['user_meta']) === $before);
$cron = file_get_contents($base . '/includes/class-pqm-cron.php');
check('cron source never touches quota helpers', strpos($cron, 'consume_quota') === false && strpos($cron, 'quota_state') === false && strpos($cron, 'postquality_monthly_usage') === false);

/* ─── Row 6: No webhook URL ──────────────────────────────────────────── */
echo "Row 6 — No webhook URL\n";
reset_world(['cron_command' => 'review', 'n8n_webhook_url' => ''], false);
PostQuality_Cron::run_scheduled_review();
check('early return: no DB query, no webhook call', $GLOBALS['tw']['db_queries'] === 0 && $GLOBALS['tw']['webhook_calls'] === 0);

/* ─── Row 7 (ticket 13): switching cron off clears the event ─────────── */
echo "Row 7 — schedule() with cron_enabled false clears the event
";
reset_world(['cron_enabled' => true, 'cron_frequency' => 'daily'], false);
$GLOBALS['tw']['events'] = [];
PostQuality_Cron::schedule();
check('fixture: cron on schedules postquality_cron_review_posts', wp_next_scheduled('postquality_cron_review_posts') !== false);
$GLOBALS['tw']['settings']['cron_enabled'] = false;
PostQuality_Cron::schedule();
check('cron off: postquality_cron_review_posts cleared, nothing scheduled', $GLOBALS['tw']['events'] === []);

/* ─── Row 7b (PQM-76): a Settings save re-times the schedule only when it changed ── */
echo "Row 7b — schedule_if_changed(): only cron_enabled and cron_frequency re-time\n";
$on_daily = ['cron_enabled' => true, 'cron_frequency' => 'daily', 'cron_batch_size' => 5, 'cron_min_score' => 60, 'cron_max_age_days' => 30, 'n8n_webhook_url' => 'https://a.example/w'];
$fixture = function (array $settings): void {
    reset_world($settings, false);
    $GLOBALS['tw']['events'] = ['postquality_cron_review_posts' => 5000]; // the next run, as WP-Cron holds it
    $GLOBALS['tw']['unscheduled'] = [];
};
$untouched = fn() => ($GLOBALS['tw']['events']['postquality_cron_review_posts'] ?? null) === 5000 && $GLOBALS['tw']['unscheduled'] === [];

$fixture($on_daily);
PostQuality_Cron::schedule_if_changed($on_daily, $on_daily);
check('save with nothing changed: next run and any batch being sent untouched', $untouched());
foreach ([
    'notification URL / webhook URL' => ['n8n_webhook_url' => 'https://b.example/w'],
    'Batch Size'                    => ['cron_batch_size' => 9],
    'Min Score'                     => ['cron_min_score' => 80],
    'Max Result Age'                => ['cron_max_age_days' => 90],
    'an agent text (not a cron key)' => ['brand_voice' => 'Warm'],
    'the command'                   => ['cron_command' => 'audit'],
] as $what => $change) {
    $fixture($change + $on_daily);
    PostQuality_Cron::schedule_if_changed($on_daily, $change + $on_daily);
    check("save changing $what: schedule not re-timed, batch not stopped", $untouched());
}
$fixture($on_daily);
PostQuality_Cron::schedule_if_changed(['cron_enabled' => true, 'cron_frequency' => 'daily'] + $on_daily, ['cron_enabled' => 1, 'cron_frequency' => 'daily'] + $on_daily);
check('true stored as 1: not a change', $untouched());
$fixture($on_daily);
PostQuality_Cron::schedule_if_changed(['cron_enabled' => true] + $on_daily, ['cron_enabled' => true, 'cron_frequency' => 'monthly'] + $on_daily);
check('an unknown frequency reads as daily, as schedule() does: not a change', $untouched());
$fixture(['cron_frequency' => 'weekly'] + $on_daily);
PostQuality_Cron::schedule_if_changed($on_daily, ['cron_frequency' => 'weekly'] + $on_daily);
check('frequency changed daily to weekly: re-timed at once (event re-made, batch dropped)',
    ($GLOBALS['tw']['events']['postquality_cron_review_posts'] ?? 5000) !== 5000 && in_array('postquality_cron_send_next', $GLOBALS['tw']['unscheduled'], true));
$off = ['cron_enabled' => false] + $on_daily;
$fixture($off);
PostQuality_Cron::schedule_if_changed($on_daily, $off);
check('switched off: event cleared and batch dropped', $GLOBALS['tw']['events'] === [] && in_array('postquality_cron_send_next', $GLOBALS['tw']['unscheduled'], true));
reset_world($on_daily, false);
$GLOBALS['tw']['events'] = [];
PostQuality_Cron::schedule_if_changed($off, $on_daily);
check('switched on: event scheduled', wp_next_scheduled('postquality_cron_review_posts') !== false);
reset_world($on_daily, false);
$GLOBALS['tw']['events'] = [];
PostQuality_Cron::schedule_if_changed(null, $on_daily);
check('no earlier settings (first save) with cron on: scheduled', wp_next_scheduled('postquality_cron_review_posts') !== false);
/* An unchanged save mends a schedule that does not match the switch, as every save did before PQM-76. */
$fixture($off);
PostQuality_Cron::schedule_if_changed($off, $off);
check('unchanged save while off, with an event left behind: cleared (its callback does not read the switch)',
    $GLOBALS['tw']['events'] === [] && in_array('postquality_cron_send_next', $GLOBALS['tw']['unscheduled'], true));
reset_world($on_daily, false);
$GLOBALS['tw']['events'] = [];
$GLOBALS['tw']['unscheduled'] = [];
PostQuality_Cron::schedule_if_changed($on_daily, ['n8n_webhook_url' => 'https://b.example/w'] + $on_daily);
check('unchanged schedule while on, with no event (after a deactivation): scheduled again',
    wp_next_scheduled('postquality_cron_review_posts') !== false);
reset_world($off, false);
$GLOBALS['tw']['events'] = [];
$GLOBALS['tw']['unscheduled'] = [];
PostQuality_Cron::schedule_if_changed($off, ['n8n_webhook_url' => 'https://b.example/w'] + $off);
check('unchanged save while off, with no event: nothing scheduled', $GLOBALS['tw']['events'] === []);

/* The Settings save hook and the setup dialog's REST save go through it; the deactivation, Danger Zone reset and uninstall paths keep their own calls. */
$admin_src = file_get_contents($base . '/admin/class-pqm-admin.php');
$rest_src  = file_get_contents($base . '/includes/class-pqm-rest-api.php');
check('on_settings_updated() calls schedule_if_changed($old_value, $value), not schedule()',
    str_contains($admin_src, 'PostQuality_Cron::schedule_if_changed($old_value, $value);') && !str_contains($admin_src, 'PostQuality_Cron::schedule();'));
check('the REST setup save calls schedule_if_changed(), not schedule()',
    str_contains($rest_src, 'PostQuality_Cron::schedule_if_changed( $before, $settings );') && !str_contains($rest_src, 'PostQuality_Cron::schedule();'));

/* ─── Row 8 (ticket 3): the batch selects by the scheduled command ───── */
echo "Row 8 — selection per scheduled command\n";
foreach (['audit', 'seo', 'review'] as $cmd) {
    reset_world(['cron_command' => $cmd], true);
    PostQuality_Cron::run_scheduled_review();
    check("$cmd: get_posts_needing_review() receives '$cmd'", $GLOBALS['tw']['db_command'] === $cmd);
    check("$cmd: each batch post sent as '$cmd'", $GLOBALS['tw']['sent_commands'] === [$cmd, $cmd, $cmd]);
}
reset_world(['cron_command' => null], false);
PostQuality_Cron::run_scheduled_review();
check("cron_command missing: selects and sends 'review'", $GLOBALS['tw']['db_command'] === 'review'
    && $GLOBALS['tw']['sent_commands'] === ['review', 'review', 'review']);
reset_world(['cron_command' => 'audit'], false);
PostQuality_Cron::run_scheduled_review();
check('audit on a lapsed (free) site: skipped before the query', $GLOBALS['tw']['db_command'] === null
    && $GLOBALS['tw']['sent_commands'] === []);

/* ─── why_not() refactor is pure (hidden/locked behavior unchanged) ──── */
echo "Extra — why_not() unchanged after the plan_allows refactor\n";
$GLOBALS['tw']['user_caps'] = ['postquality_run_free_agents' => true, 'postquality_run_paid_agents' => true];
$GLOBALS['tw']['is_pro'] = false;
check("why_not(seo) is 'plan' (capable user, free site)", PostQuality_Features::why_not('seo') === 'plan');
check('why_not(review) is null', PostQuality_Features::why_not('review') === null);
check('why_not(score) is null (free-tier entry)', PostQuality_Features::why_not('score') === null);
$GLOBALS['tw']['is_pro'] = true;
check('why_not(seo) is null on pro', PostQuality_Features::why_not('seo') === null);
$GLOBALS['tw']['user_caps'] = [];
$GLOBALS['tw']['is_pro'] = false;
check("why_not(seo) is 'role' before 'plan'", PostQuality_Features::why_not('seo') === 'role');
check("why_not(review) is 'role' without the free cap", PostQuality_Features::why_not('review') === 'role');

harness_exit();
