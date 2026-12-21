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
     * Clear scheduled events (called on deactivation).
     */
    public static function clear_scheduled_events(): void {
        $timestamp = wp_next_scheduled( self::HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::HOOK );
        }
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
            postquality_record_workflow_version( (int) $ping['version'], 'test', (string) ( $ping['variant'] ?? 'pro' ), $ping['miswired'] ?? null );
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

        // Site-level plan gate: a stored paid-tier command (e.g. left
        // behind after a license lapse) must never fire on a free site.
        // Cron runs with no user, so only the plan half applies; skip the
        // whole batch before querying any posts.
        if ( ! PostQuality_Features::plan_allows( $command ) ) {
            return;
        }

        // Bug 177: a paid command is skipped while the stored report says the
        // workflow is still the Free one (it would never be answered).
        if ( 'paid' === ( PostQuality_Features::registry()[ $command ]['tier'] ?? '' ) && PostQuality_Features::workflow_is_free__premium_only() ) {
            return;
        }

        $posts = PostQuality_DB::get_posts_needing_review( $min_score, $max_age_days, $batch_size, $command );

        foreach ( $posts as $post_data ) {
            self::trigger_single_review( (int) $post_data['post_id'], $command, $settings );
        }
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
