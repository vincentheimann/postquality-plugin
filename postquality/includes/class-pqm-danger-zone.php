<?php
/**
 * The Danger Zone (PQM-16): three actions on Settings → Danger Zone that let
 * an Administrator start over without deleting the plugin.
 *
 * Who: `manage_options` (core's own right, never a plugin capability, so the
 * tab can neither remove itself nor be handed to an Editor by the Roles tab)
 * plus the REST nonce, both checked in check_permission(), the permission
 * callback of every route. Hiding the tab on the screen is not the protection.
 *
 * What each action removes:
 *  - Delete all reviews: every row of the reviews table, by one DELETE.
 *  - Reset settings: `postquality_settings` rewritten with the defaults (the
 *    webhook token and the n8n Webhook URL kept), the setup guide's progress
 *    option deleted, the review schedule set again from the defaults (Pro).
 *  - Delete all plugin data: PostQuality_Activator::uninstall_site() (the one
 *    removal list of uninstall(), pending batch event included; this class
 *    never copies it), then PostQuality_Activator::activate(). On a multisite
 *    network it removes this site's part only (PQM-96): the per-user meta
 *    shared by the network (counters, dismissed notices) stays.
 * Freemius's own options (`fs_*`) and the license are never touched.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PostQuality_Danger_Zone {

    /** The one right that opens the tab and passes the routes (the Roles tab's rule, story 42). */
    const CAPABILITY = 'manage_options';

    /** The admin-post action and nonce action of the JSON download. */
    const EXPORT_ACTION = 'postquality_download_reviews';

    /** Rows per page of the download, so a large table never sits in memory at once. */
    const EXPORT_PAGE = 500;

    public static function register_routes(): void {
        $guard = [ __CLASS__, 'check_permission' ];

        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/danger-zone', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ __CLASS__, 'summary_callback' ],
            'permission_callback' => $guard,
        ] );
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/danger-zone/reviews', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'delete_reviews_callback' ],
            'permission_callback' => $guard,
            'args'                => [ 'confirm' => [ 'required' => false, 'type' => 'string' ] ],
        ] );
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/danger-zone/settings', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'reset_settings_callback' ],
            'permission_callback' => $guard,
        ] );
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/danger-zone/data', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'delete_data_callback' ],
            'permission_callback' => $guard,
            'args'                => [
                'confirm'         => [ 'required' => false, 'type' => 'string' ],
                'remove_from_n8n' => [ 'required' => false, 'type' => 'boolean', 'default' => false ],
            ],
        ] );
    }

    /**
     * The protection: `manage_options` AND the REST nonce (X-WP-Nonce, action
     * `wp_rest`), for every route, whatever the screen shows. The nonce is
     * checked here, not left to core's cookie check, so a request that
     * authenticates another way (an Application Password) cannot delete data
     * either: these actions are taken from the Settings screen only.
     */
    public static function check_permission( WP_REST_Request $request ): bool|WP_Error {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            return new WP_Error( 'rest_forbidden', __( 'Only an Administrator can do this.', 'postquality' ), [ 'status' => 403 ] );
        }
        if ( ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
            return new WP_Error( 'pqm_bad_nonce', __( 'This page has expired. Reload it and try again.', 'postquality' ), [ 'status' => 403 ] );
        }

        return true;
    }

    /** The site's host: what the Administrator types to confirm a deletion. */
    public static function host(): string {
        return (string) wp_parse_url( home_url(), PHP_URL_HOST );
    }

    /** Whether the request typed the site's host (the server checks it too: a script cannot skip the typing). */
    private static function typed_host( WP_REST_Request $request ): bool {
        $host  = strtolower( self::host() );
        $typed = $request->get_param( 'confirm' );

        // Only a string can match: an array or a number is refused, never cast.
        return '' !== $host && is_string( $typed ) && hash_equals( $host, strtolower( trim( $typed ) ) );
    }

    private static function not_confirmed(): WP_Error {
        return new WP_Error( 'pqm_not_confirmed', __( 'Type the site address exactly as shown to confirm. Nothing was deleted.', 'postquality' ), [ 'status' => 400 ] );
    }

    /* ─── What the screen shows before each act ──────────────────────── */

    /**
     * Counts the Modals show, and whether the n8n checkbox is offered: only
     * with a setup map made on the connected instance and a key that passes.
     *
     * @return array{host: string, reviews: int, quota_users: int, multisite: bool, n8n: array{offer: bool, host: string}}
     */
    public static function summary(): array {
        $state = PostQuality_N8n::public_state();
        $setup = $state['setup'];
        $offer = is_array( $setup ) && ! empty( $setup['same_instance'] ) && ! empty( $state['connected'] );

        return [
            'host'        => self::host(),
            'reviews'     => PostQuality_DB::count_all(),
            'quota_users' => self::quota_users(),
            'multisite'   => is_multisite(), // PQM-96: on a network the per-user counters belong to every site: "Delete all plugin data" leaves them
            'n8n'         => [ 'offer' => $offer, 'host' => $offer ? (string) ( '' !== $setup['host'] ? $setup['host'] : PostQuality_N8n::host( (string) $state['base_url'] ) ) : '' ],
        ];
    }

    /** Users holding a monthly quota counter. */
    private static function quota_users(): int {
        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one count for the summary, on demand
        $holders = get_users( [ 'meta_key' => PostQuality_Features::USAGE_META_KEY, 'fields' => 'ids' ] );
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key

        return count( $holders );
    }

    public static function summary_callback(): WP_REST_Response {
        return new WP_REST_Response( self::summary(), 200 );
    }

    /* ─── Delete all reviews ─────────────────────────────────────────── */

    public static function delete_reviews_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        if ( ! self::typed_host( $request ) ) {
            return self::not_confirmed();
        }
        $deleted = PostQuality_DB::delete_all();
        if ( false === $deleted ) {
            return new WP_Error( 'pqm_delete_failed', __( 'The database did not delete the reviews. Nothing else was changed. Try again.', 'postquality' ), [ 'status' => 500 ] );
        }

        return new WP_REST_Response( [
            'deleted' => $deleted,
            'tone'    => 'success',
            'message' => sprintf(
                /* translators: %d: number of review results deleted */
                _n( 'Deleted %d review result. Your settings, the n8n connection and everything else stayed.', 'Deleted %d review results. Your settings, the n8n connection and everything else stayed.', $deleted, 'postquality' ),
                $deleted
            ),
        ], 200 );
    }

    /* ─── Reset settings ─────────────────────────────────────────────── */

    /**
     * Defaults over the settings, the connection kept: the webhook token and
     * the n8n Webhook URL (so the workflow keeps being accepted). Written
     * straight to the option: the Settings API's sanitizer is attached only
     * in WP Admin, and a REST request is not WP Admin. For the same reason
     * the review schedule is set again here, not by the `updated_option`
     * hook (Pro only: the Free build has no schedule).
     */
    public static function reset_settings(): void {
        $stored   = get_option( 'postquality_settings', [] );
        $stored   = is_array( $stored ) ? $stored : [];
        $settings = postquality_default_settings();
        foreach ( [ 'webhook_token', 'n8n_webhook_url' ] as $kept ) {
            if ( isset( $stored[ $kept ] ) && '' !== $stored[ $kept ] ) {
                $settings[ $kept ] = $stored[ $kept ];
            }
        }
        update_option( 'postquality_settings', $settings );
        delete_option( POSTQUALITY_SETUP_OPTION );
        if ( postquality_fs()->is__premium_only() ) {
            PostQuality_Cron::schedule();
        }
    }

    public static function reset_settings_callback(): WP_REST_Response {
        self::reset_settings();

        return new WP_REST_Response( [
            'tone'    => 'success',
            'message' => __( 'Settings are back to their defaults. Your reviews, the webhook token, the n8n Webhook URL and the n8n connection stayed. The setup guide starts again.', 'postquality' ),
        ], 200 );
    }

    /* ─── Delete all plugin data ─────────────────────────────────────── */

    /**
     * In this order: n8n (only when asked; a refusal stops everything before
     * any local deletion), uninstall_site() (the one
     * removal list, pending batch event included), activate() (empty table, default role grants,
     * a new webhook token), then the current user's capabilities reloaded as
     * maybe_upgrade() does (bug 94), so the Administrator is not locked out.
     * Runs in flight: their callbacks carry the old token, which is refused
     * as any wrong token is; the batch event of scheduled reviews is dropped.
     *
     * @return array{reviews: int, quota_users: int, n8n_left: string}|WP_Error
     */
    public static function delete_all_data( bool $remove_from_n8n ): array|WP_Error {
        $reviews = PostQuality_DB::count_all();
        $quota   = is_multisite() ? 0 : self::quota_users(); // On a network the counters stay (uninstall_site()): none is cleared.
        $left    = '';
        if ( $remove_from_n8n ) {
            $removed = PostQuality_N8n::start_over( true );
            if ( is_wp_error( $removed ) ) {
                return $removed; // Nothing was deleted: n8n refused before any local step.
            }
            if ( $removed['left'] ) {
                $left = self::describe_leftovers( get_option( PostQuality_N8n::LEFTOVERS_OPTION, false ) ); // Read now: uninstall() deletes the record.
            }
        }

        PostQuality_Activator::uninstall_site();
        PostQuality_Activator::activate();
        wp_get_current_user()->for_site();

        return [ 'reviews' => $reviews, 'quota_users' => $quota, 'n8n_left' => $left ];
    }

    /** What n8n kept, as a sentence the Administrator can act on; '' when the record says nothing. */
    private static function describe_leftovers( $record ): string {
        if ( ! is_array( $record ) ) {
            return '';
        }
        $ids = array_map( 'strval', array_values( array_filter( (array) ( $record['credentials'] ?? [] ), 'is_scalar' ) ) );
        if ( ! empty( $record['workflow_id'] ) && is_scalar( $record['workflow_id'] ) ) {
            array_unshift( $ids, (string) $record['workflow_id'] );
        }

        return sprintf(
            /* translators: 1: the n8n address, 2: the ids n8n kept, separated by commas */
            __( 'n8n kept some of what the plugin created on %1$s (ids: %2$s). Remove it there by hand.', 'postquality' ),
            PostQuality_N8n::host( (string) ( $record['base_url'] ?? '' ) ),
            implode( ', ', $ids )
        );
    }

    public static function delete_data_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        if ( ! self::typed_host( $request ) ) {
            return self::not_confirmed();
        }
        $result = self::delete_all_data( (bool) $request->get_param( 'remove_from_n8n' ) );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        if ( is_multisite() ) {
            $message = sprintf(
                /* translators: %d: review results deleted */
                __( 'All PostQuality data of this site was deleted (%d review results) and the plugin was set up again. The monthly counters and dismissed notices of users, which every site of the network shares, and the other sites\' data stayed. The setup guide starts again, the role choices are back to the defaults and the webhook token changed: set n8n up again for its workflow to be accepted. Freemius\'s own record and your license stayed.', 'postquality' ),
                $result['reviews']
            );
        } else {
            $message = sprintf(
                /* translators: 1: review results deleted, 2: users whose counter was cleared */
                __( 'All PostQuality data was deleted (%1$d review results, %2$d monthly counters) and the plugin was set up again. The setup guide starts again, the role choices are back to the defaults and the webhook token changed: set n8n up again for its workflow to be accepted. Freemius\'s own record and your license stayed.', 'postquality' ),
                $result['reviews'],
                $result['quota_users']
            );
        }

        return new WP_REST_Response( [
            'tone'    => '' === $result['n8n_left'] ? 'success' : 'warning',
            'message' => trim( $message . ' ' . $result['n8n_left'] ),
        ], 200 );
    }

    /* ─── Download first ─────────────────────────────────────────────── */

    /** The nonced link of the JSON download (admin-post.php, never a REST GET that reads without a nonce). */
    public static function export_url(): string {
        return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::EXPORT_ACTION ), self::EXPORT_ACTION );
    }

    /**
     * Every review as one JSON file, in pages of EXPORT_PAGE rows. The model
     * is download_workflow(): capability, then nonce, then the file. Reads
     * only; `result_data` is decoded so the file is one readable document.
     */
    public static function download_reviews(): void {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'postquality' ), '', [ 'response' => 403 ] );
        }
        check_admin_referer( self::EXPORT_ACTION );

        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="postquality-reviews-' . sanitize_file_name( self::host() ?: 'my-site' ) . '.json"' );

        $head = '{"site":' . wp_json_encode( self::host() ) . ',"exported_at":' . wp_json_encode( gmdate( 'c' ) ) . ',"reviews":[';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file body, not HTML
        echo $head;
        $after = 0;
        $first = true;
        do {
            $rows = PostQuality_DB::export_rows( $after, self::EXPORT_PAGE );
            foreach ( $rows as $row ) {
                $after   = (int) $row['id'];
                $decoded = json_decode( (string) $row['result_data'], true );
                $row     = [
                    'id'            => (int) $row['id'],
                    'post_id'       => (int) $row['post_id'],
                    'command'       => $row['command'],
                    'overall_score' => (int) $row['overall_score'],
                    'status'        => $row['status'],
                    'reviewed_at'   => $row['reviewed_at'],
                    'created_at'    => $row['created_at'],
                    'result'        => null === $decoded ? $row['result_data'] : $decoded,
                ];
                $piece = ( $first ? '' : ',' ) . wp_json_encode( $row );
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file body, not HTML
                echo $piece;
                $first = false;
            }
        } while ( count( $rows ) === self::EXPORT_PAGE );
        echo ']}';
        exit;
    }
}
