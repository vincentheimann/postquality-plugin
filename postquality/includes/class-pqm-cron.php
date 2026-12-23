<?php
/**
 * WP-Cron scheduling for automated post reviews.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PostQuality_Cron {

    const HOOK = 'postquality_cron_review_posts';

    /** The single event that checks which workflow answers, once, at the move to Pro (bug 177). */
    const CHECK_HOOK = 'postquality_check_workflow';

    /**
     * PQM-67: the single event that sends the next post of a scheduled
     * batch. Each run sends one post and schedules itself again for the
     * rest, so the starts stay spaced even when WP-Cron runs late.
     */
    const SEND_HOOK = 'postquality_cron_send_next';

    /**
     * PQM-67: seconds between two starts sent in a row, at most six a
     * minute, so a batch never reaches the AI provider as a burst (its
     * rate limits: plan-pqm-67-rate-limit.md, Design Notes). The bulk
     * bar's START_GAP_MS (src/post-reviews/bulk-bar.js) is the same gap.
     */
    const START_GAP = 10;

    /**
     * Add custom cron schedules.
     */
    public static function add_custom_schedules( array $schedules ): array {
        $schedules['postquality_weekly'] = [
            'interval' => WEEK_IN_SECONDS,
            'display'  => __( 'Once Weekly (PostQuality)', 'postquality' ),
        ];
        return $schedules;
    }

    /**
     * Schedule or reschedule the cron event based on current settings.
     */
    public static function schedule(): void {
        $settings = postquality_get_settings();

        // Always clear first.
        self::clear_scheduled_events();

        if ( empty( $settings['cron_enabled'] ) ) {
            return;
        }

        $recurrence = $settings['cron_frequency'] === 'weekly' ? 'postquality_weekly' : 'daily';

        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_event( time(), $recurrence, self::HOOK );
        }
    }

    /**
     * PQM-76: re-make the schedule after a Settings save only when what
     * times it changed: scheduled reviews switched on or off, or the
     * frequency. Any other save (a notification URL, an agent's text, Batch
     * Size, Min Score, Max Result Age, which are read at each run) leaves the
     * next run, and a batch being sent, as they were. schedule() clears and
     * re-makes the event with a first run at once, so calling it on every
     * save started a paid batch each time.
     *
     * An unchanged save still mends a schedule that does not match the
     * setting, as every save did before: switched on with no event (after a
     * deactivation, or a move from the Free build) schedules it, and
     * switched off with an event left behind clears it, since the event's
     * callback does not read the switch and would keep sending paid batches.
     *
     * @param mixed $old_settings The stored settings before the save.
     * @param mixed $new_settings The stored settings after it.
     */
    public static function schedule_if_changed( $old_settings, $new_settings ): void {
        $timing = static function ( $settings ): array {
            $settings = is_array( $settings ) ? $settings : [];
            return [
                ! empty( $settings['cron_enabled'] ),
                ( $settings['cron_frequency'] ?? '' ) === 'weekly' ? 'weekly' : 'daily',
            ];
        };

        $new = $timing( $new_settings );
        if ( $timing( $old_settings ) === $new && $new[0] === ( false !== wp_next_scheduled( self::HOOK ) ) ) {
            return;
        }

        self::schedule();
    }

    /**
     * Clear scheduled events (called on deactivation).
     */
    public static function clear_scheduled_events(): void {
        $timestamp = wp_next_scheduled( self::HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::HOOK );
        }

        // PQM-67: a batch still being sent stops too (scheduled reviews
        // switched off, deactivation); a settings save that keeps them on
        // starts a new batch at once, which picks the unsent posts again.
        wp_unschedule_hook( self::SEND_HOOK );
    }

    /**
     * Deactivation only (bug 177): drop the one workflow check if still
     * waiting. Not part of clear_scheduled_events(), which schedule() runs on
     * every settings save and would cancel the check for good.
     */
    public static function clear_check_event(): void {
        wp_clear_scheduled_hook( self::CHECK_HOOK );
    }

    /**
     * The one-time check at the move to Pro (bug 177): a test ping of the
     * saved URL that calls no AI and no n8n API. Re-checks the conditions
     * the event was scheduled under; a ping that gets no answer changes
     * nothing, a passing answer is recorded as a test records it.
     */
    public static function check_workflow(): void {
        if ( ! PostQuality_Features::is_pro() || null !== postquality_workflow_report() ) {
            return;
        }

        $url = (string) ( postquality_get_settings()['n8n_webhook_url'] ?? '' );
        if ( '' === $url ) {
            return;
        }

        if ( '' !== postquality_webhook_url_warning( $url ) ) {
            return; // A test URL answers only while the n8n editor listens.
        }

        $ping = PostQuality_Admin::check_ping__premium_only( $url );
        if ( ! empty( $ping['ok'] ) ) {
            postquality_record_workflow_version( (int) $ping['version'], 'test', (string) ( $ping['variant'] ?? 'pro' ), $ping['miswired'] ?? null, (int) ( $ping['revision'] ?? 0 ) );
        }
    }

    /**
     * Cron callback: trigger reviews for posts that need one.
     */
    public static function run_scheduled_review(): void {
        $settings = postquality_get_settings();

        if ( empty( $settings['n8n_webhook_url'] ) ) {
            return; // Cannot run without a configured webhook.
        }

        $batch_size   = absint( $settings['cron_batch_size'] ?? 5 );
        $min_score    = absint( $settings['cron_min_score'] ?? 60 );
        $max_age_days = absint( $settings['cron_max_age_days'] ?? 30 );
        $command      = sanitize_key( $settings['cron_command'] ?? 'review' );

        // Skip the whole batch before querying any posts.
        if ( ! self::command_may_run( $command ) ) {
            return;
        }

        $posts = PostQuality_DB::get_posts_needing_review( $min_score, $max_age_days, $batch_size, $command );

        // PQM-67: one batch at a time. A batch still being sent (WP-Cron ran
        // late on a quiet site) is replaced: its unsent posts have no row
        // yet, so this selection holds them again.
        wp_unschedule_hook( self::SEND_HOOK );

        // The first post now, the others one every START_GAP seconds.
        self::send_next( array_column( $posts, 'post_id' ), $command );
    }

    /**
     * PQM-67: send the first post of `$post_ids` and schedule the same
     * event for the rest, START_GAP seconds from now. The URL and the gates
     * are read again before each send: a batch stops when the site lost
     * them in between, and sends nothing more.
     *
     * @param array  $post_ids The posts still to send, in order.
     * @param string $command  The scheduled command.
     */
    public static function send_next( array $post_ids, string $command ): void {
        $post_ids = array_values( array_filter( array_map( 'absint', $post_ids ) ) );
        $command  = sanitize_key( $command );
        $settings = postquality_get_settings();

        if ( ! $post_ids || empty( $settings['n8n_webhook_url'] ) || ! self::command_may_run( $command ) ) {
            return;
        }

        self::trigger_single_review( array_shift( $post_ids ), $command, $settings );

        if ( $post_ids ) {
            wp_schedule_single_event( time() + self::START_GAP, self::SEND_HOOK, [ $post_ids, $command ] );
        }
    }

    /**
     * Whether the site may run `$command` with no user present.
     */
    private static function command_may_run( string $command ): bool {
        // Site-level plan gate: a stored paid-tier command (e.g. left
        // behind after a license lapse) must never fire on a free site.
        // Cron runs with no user, so only the plan half applies.
        if ( ! PostQuality_Features::plan_allows( $command ) ) {
            return false;
        }

        // Bug 177: a paid command is skipped while the stored report says the
        // workflow is still the Free one (it would never be answered).
        return ! ( 'paid' === ( PostQuality_Features::registry()[ $command ]['tier'] ?? '' ) && PostQuality_Features::workflow_is_free__premium_only() );
    }

    /**
     * Send a single post to n8n for review.
     */
    private static function trigger_single_review( int $post_id, string $command, array $settings ): void {
        $post = get_post( $post_id );
        if ( ! $post || $post->post_status !== 'publish' ) {
            return;
        }

        // Shared payload builder — cron batches now carry the same brand
        // voice, website context, and per-agent 'llm' fragments as manual
        // triggers, so scheduled reviews run with the configured models.
        $payload = postquality_n8n_payload( $post, $command, $settings );

        wp_remote_post( $settings['n8n_webhook_url'], [
            'headers'  => postquality_n8n_headers( $settings ),
            'body'     => wp_json_encode( $payload ),
            'timeout'  => 5,
            'blocking' => false, // Fire-and-forget for cron batches.
        ] );
    }
}
