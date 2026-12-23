<?php
/**
 * REST API endpoints for the PostQuality Content Review Manager plugin.
 *
 * Endpoints:
 *  GET  /post-quality/v1/post-score      — expose post data + Yoast scores
 *  POST /post-quality/v1/save-review      — n8n posts review results here
 *  POST /post-quality/v1/ping/{id}        — n8n calls the test ping back: the round trip (story 2)
 *  GET  /post-quality/v1/reviews/{id}     — fetch stored reviews for a post
 *  POST /post-quality/v1/trigger-review   — WordPress triggers n8n review
 *  GET  /post-quality/v1/workflow         — site-configured workflow by token: the n8n "Import from URL" link the page offered until story 111, kept for links already copied
 *  GET  /post-quality/v1/posts            — read-only post list with latest scores (Post Reviews app)
 *  GET  /post-quality/v1/dashboard        — average score, 8-week trend, nudge flags, the feedback card's lines (Dashboard app)
 *  POST /post-quality/v1/dashboard/feedback — hide or reopen the feedback card for the current user (story 79)
 *  POST /post-quality/v1/insert-block     — write the latest Takeaways / Sources into the post (story 23)
 *  GET  /post-quality/v1/setup            — setup dialog state: progress, the n8n connection and path (story 36, n8n provisioning entry 6)
 *  POST /post-quality/v1/setup            — tick a configuration step, mark the setup complete (story 36), or store or remove the manual-path choice (n8n provisioning, entry 6; story 106)
 *  POST /post-quality/v1/setup/connect    — save the webhook URL and ping it (story 36)
 *  GET|POST|DELETE /post-quality/v1/n8n/connection — the n8n instance: state, probe + store, forget (n8n provisioning, entry 1)
 *  POST /post-quality/v1/n8n/provision    — set the workflow up on that instance, then ping it (n8n provisioning, entry 4)
 *  POST /post-quality/v1/n8n/token        — rotate the webhook token in n8n and here, then ping (n8n provisioning, entry 10)
 *  POST /post-quality/v1/n8n/workflow     — update the managed workflow to the bundled template in place, then ping (n8n provisioning, entry 9)
 *  DELETE /post-quality/v1/n8n/setup      — start over: forget the setup here and, on request, remove it from n8n (story 71)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PostQuality_REST_API {

    /** User meta: the Dashboard's feedback card hidden by this user (story 79). The uninstall deletes it for every user. */
    const FEEDBACK_META = 'postquality_feedback_dismissed';

    /**
     * User meta: the scheduled-reviews nudge dismissed by this user (bug 144;
     * until then one site-wide option of the same name, now ignored). The
     * uninstall deletes it for every user.
     */
    const CRON_NUDGE_META = 'postquality_cron_nudge_dismissed';

    /* ─── Route Registration ─────────────────────────────────────────── */

    public static function register_routes(): void {

        // GET post data + Yoast scores.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/post-score', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ __CLASS__, 'post_score_callback' ],
            'permission_callback' => [ __CLASS__, 'check_view_reviews' ],
            'args'                => self::post_score_args(),
        ] );

        // n8n POSTs review results.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/save-review', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'save_review_callback' ],
            'permission_callback' => [ __CLASS__, 'check_webhook_token' ],
            'args'                => self::save_review_args(),
        ] );

        // Story 2: the test ping's callback — n8n's POST Result to WordPress calls this back with the site's token.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/ping/(?P<id>[A-Za-z0-9]{20})', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'ping_callback' ],
            'permission_callback' => [ __CLASS__, 'check_ping_token' ],
        ] );

        // Fetch stored reviews for a post the user may read (bug 153).
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/reviews/(?P<post_id>\d+)', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ __CLASS__, 'get_reviews_callback' ],
            'permission_callback' => [ __CLASS__, 'check_read_reviews' ],
        ] );

        // PQM-52: delete every stored result of one post the user may edit. A second
        // registration of the same route: WordPress merges the handlers by method.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/reviews/(?P<post_id>\d+)', [
            'methods'             => WP_REST_Server::DELETABLE,
            'callback'            => [ __CLASS__, 'delete_reviews_callback' ],
            'permission_callback' => [ __CLASS__, 'check_delete_reviews' ],
        ] );

        // Trigger a review via n8n, on a post the user may edit (bug 153).
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/trigger-review', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'trigger_review_callback' ],
            'permission_callback' => [ __CLASS__, 'check_can_trigger_post' ],
            'args'                => self::trigger_review_args(),
        ] );

        // Serve the site-configured workflow for n8n "Import from URL". The page
        // no longer offers that link (story 111); the route stays for links already copied.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/workflow', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ __CLASS__, 'workflow_callback' ],
            'permission_callback' => [ __CLASS__, 'check_workflow_token' ],
            'args'                => [
                'token' => [
                    'required'          => false,
                    'type'              => 'string',
                    'description'       => 'Webhook token authorizing the export.',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ] );

        // New (story 5.1): read-only post list for the React Post Reviews app.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/posts', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ __CLASS__, 'list_posts_callback' ],
            'permission_callback' => [ __CLASS__, 'check_view_reviews' ],
            'args'                => self::list_posts_args(),
        ] );

        // Story 5.6: Dashboard read model — average, trend, nudge flags.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/dashboard', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ __CLASS__, 'dashboard_callback' ],
            'permission_callback' => [ __CLASS__, 'check_view_reviews' ],
        ] );

        // Story 79: the Dashboard's feedback card hides or reopens itself per
        // user — the one request the card makes; the email leaves by mailto:.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/dashboard/feedback', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'dashboard_feedback_callback' ],
            'permission_callback' => [ __CLASS__, 'check_view_reviews' ],
            'args'                => [
                // The schema type alone coerces "true"/"1"/1 to a bool, like the setup route's flags.
                'dismissed' => [ 'required' => true, 'type' => 'boolean' ],
            ],
        ] );

        // Story 23: Insert into Post — plugin-side, no n8n call, no quota.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/insert-block', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'insert_block_callback' ],
            'permission_callback' => [ __CLASS__, 'check_can_insert' ],
            'args'                => [
                'post_id' => [
                    'required' => true,
                    'type'     => 'integer',
                ],
                'command' => [
                    'required' => true,
                    'type'     => 'string',
                    'enum'     => array_keys( PostQuality_Blocks::item_keys() ),
                ],
            ],
        ] );

        // Story 36: the setup dialog's state, progress and connect step.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/setup', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ __CLASS__, 'get_setup_callback' ],
                'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ __CLASS__, 'update_setup_callback' ],
                'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
                'args'                => [
                    'step'     => [ 'required' => false, 'type' => 'string' ],
                    'done'     => [ 'required' => false, 'type' => 'boolean' ],
                    'complete' => [ 'required' => false, 'type' => 'boolean' ],
                    'manual'   => [ 'required' => false, 'type' => 'boolean' ],
                    'review_skipped' => [ 'required' => false, 'type' => 'boolean' ],
                ],
            ],
        ] );

        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/setup/connect', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'setup_connect_callback' ],
            'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
            'args'                => [
                'webhook_url' => [ 'required' => true, 'type' => 'string' ],
            ],
        ] );

        // Story 55: the wizard's configuration steps (profile, standards, schedule).
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/setup/settings', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'setup_settings_callback' ],
            'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
        ] );

        // n8n provisioning, entry 1: the n8n instance connection (base URL + API key).
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/n8n/connection', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ __CLASS__, 'get_n8n_connection_callback' ],
                'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ __CLASS__, 'connect_n8n_callback' ],
                'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
                'args'                => [
                    'base_url' => [ 'required' => false, 'type' => 'string' ],
                    'api_key'  => [ 'required' => false, 'type' => 'string' ],
                ],
            ],
            [
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => [ __CLASS__, 'forget_n8n_callback' ],
                'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
            ],
        ] );

        // n8n provisioning, entry 4: credentials, workflow, activation, webhook URL — server-side.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/n8n/provision', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'provision_n8n_callback' ],
            'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
            'args'                => [
                'anthropic_key' => [ 'required' => true, 'type' => 'string' ],
            ],
        ] );

        // n8n provisioning, entry 8: take over a hand-made workflow — the proposal (GET), the owner's confirm (POST).
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/n8n/adoption', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ __CLASS__, 'get_n8n_adoption_callback' ],
                'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ __CLASS__, 'adopt_n8n_callback' ],
                'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
                'args'                => [
                    'workflow_id' => [ 'required' => true, 'type' => 'string' ],
                ],
            ],
        ] );

        // n8n provisioning, entry 10: rotate the webhook token — n8n's credential first, then the setting, then a ping.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/n8n/token', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'rotate_n8n_token_callback' ],
            'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
        ] );

        // n8n provisioning, entry 9: update the managed workflow to the bundled template in place, then a ping.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/n8n/workflow', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'update_n8n_workflow_callback' ],
            'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
        ] );

        // Story 71: start over — forget the setup here and, when asked, remove the map's objects from n8n.
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/n8n/setup', [
            'methods'             => WP_REST_Server::DELETABLE,
            'callback'            => [ __CLASS__, 'start_over_n8n_callback' ],
            'permission_callback' => [ __CLASS__, 'check_manage_settings' ],
            'args'                => [
                'remove_from_n8n' => [ 'required' => false, 'type' => 'boolean', 'default' => false ],
            ],
        ] );
    }

    /* ─── Permission Callbacks ───────────────────────────────────────── */

    /**
     * Read access to scores and stored reviews (Dashboard / Post Reviews).
     */
    public static function check_view_reviews(): bool {
        return current_user_can( 'postquality_view_reviews' );
    }

    /**
     * GET /reviews/{post_id}: read access to reviews, and the right to
     * read that post's content (bug 153): the stored rows quote it.
     */
    public static function check_read_reviews( WP_REST_Request $request ): bool {
        $post_id = (int) $request->get_param( 'post_id' );

        return self::check_view_reviews() && self::may_see_scores_of( $post_id ) && self::can_read_content( $post_id );
    }

    /**
     * DELETE /reviews/{post_id} (PQM-52): the right to view reviews and the
     * right to edit that post. The check is on the server, before the
     * callback, so a refusal deletes nothing. A request whose REST nonce is
     * missing or wrong reaches this callback as no user (core's cookie
     * check), so `edit_post` fails: 401 for a signed-out request, 403 for a
     * signed-in one.
     */
    public static function check_delete_reviews( WP_REST_Request $request ): bool {
        return self::check_view_reviews() && current_user_can( 'edit_post', (int) $request->get_param( 'post_id' ) );
    }

    /**
     * PQM-69: whether the current user may see scores and reviews of every
     * author's posts: WordPress's own right for other people's posts, never a
     * role name, so a custom role follows the same rule. Without it the
     * viewer sees their own posts only.
     */
    private static function sees_every_author(): bool {
        return current_user_can( 'edit_others_posts' );
    }

    /**
     * PQM-69: may the current user see this post's scores and reviews? A
     * viewer of every author's posts: yes. Any other viewer: a post they
     * wrote, or one they may edit (a co-author a plugin lets edit it: the
     * person who may run an agent on the post and delete its results may read
     * them too). A post that does not exist answers like a post of someone
     * else, so a refusal never confirms that the post is there.
     */
    private static function may_see_scores_of( int $post_id ): bool {
        if ( self::sees_every_author() ) {
            return true;
        }
        $post = get_post( $post_id );
        if ( ! $post ) {
            return false;
        }
        $user_id = get_current_user_id();

        return ( $user_id > 0 && (int) $post->post_author === $user_id ) || current_user_can( 'edit_post', $post_id );
    }

    /**
     * May the current user see this post's content, and the reviews that
     * quote it? The post exists, the user may `read_post` it and, when it
     * has a password, `edit_post` it, the rule core's posts route applies
     * to a protected post's content. Core's own checks alone fall short:
     * `read_post` on a published post maps to `read`, password or not
     * (bug 153; core's behaviour, read on WordPress 7.1.4:
     * memory/freemium-and-roles.md).
     */
    private static function can_read_content( int $post_id ): bool {
        $post = get_post( $post_id );

        return $post
            && current_user_can( 'read_post', $post_id )
            && ( '' === $post->post_password || current_user_can( 'edit_post', $post_id ) );
    }

    /**
     * The setup dialog's routes (story 36): the n8n connection is the
     * Admin's, like the n8n Workflow page that hosts the dialog.
     */
    public static function check_manage_settings(): bool {
        return current_user_can( 'postquality_manage_settings' );
    }

    /**
     * May the current user trigger any agent at all? Any registry
     * capability; GET /posts reports it as `viewer.can_trigger`. The
     * per-command decision (tier and exact capability) is
     * PostQuality_Features::why_not() inside the callback of
     * POST /trigger-review.
     */
    public static function check_can_trigger(): bool {
        $caps = array_unique( array_column( PostQuality_Features::registry(), 'capability' ) );

        foreach ( $caps as $cap ) {
            if ( current_user_can( $cap ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * POST /trigger-review: check_can_trigger(), and the right to edit the
     * post in the request (bug 153). A refusal here comes before the
     * callback, so nothing is sent to n8n, stored or spent.
     */
    public static function check_can_trigger_post( WP_REST_Request $request ): bool {
        return self::check_can_trigger() && current_user_can( 'edit_post', (int) $request->get_param( 'post_id' ) );
    }

    /**
     * Insert into Post edits the post, so the user must be able to edit
     * that post, then run its agent (Takeaways free, Sources Pro) — a
     * refusal carries the same copy as POST /trigger-review.
     */
    public static function check_can_insert( WP_REST_Request $request ): bool|WP_Error {
        if ( ! current_user_can( 'edit_post', (int) $request->get_param( 'post_id' ) ) ) {
            return false;
        }

        $command = (string) $request->get_param( 'command' );
        $refusal = PostQuality_Features::why_not( $command );

        // Inserting a stored result calls no workflow, so a command held for
        // its workflow (bug 177) is still inserted.
        return null === $refusal || 'workflow' === $refusal ? true : self::gate_error( $command, $refusal );
    }

    /**
     * The feature gate's refusal (CAP-1 / CAP-3): role copy for 'role',
     * the n8n workflow copy for 'workflow' (bug 177), the upgrade copy for
     * 'plan'; 403 each.
     */
    private static function gate_error( string $command, string $refusal ): WP_Error {
        $label = PostQuality_Features::label( $command );

        if ( 'role' === $refusal ) {
            $message = sprintf(
                /* translators: %s: agent command label, e.g. "Rewrite" */
                __( '%s is not available for your role. Ask an administrator to extend it.', 'postquality' ),
                $label
            );
        } elseif ( 'workflow' === $refusal ) {
            $message = current_user_can( 'postquality_manage_settings' )
                ? sprintf(
                    /* translators: %s: agent command label, e.g. "Sources" */
                    __( '%s needs the Pro workflow, and your n8n workflow is still the Free one. Update it on the PostQuality → n8n Workflow page, then try again.', 'postquality' ),
                    $label
                )
                : sprintf(
                    /* translators: %s: agent command label, e.g. "Sources" */
                    __( '%s needs the Pro workflow, and the n8n workflow is still the Free one. Ask an administrator to update it, then try again.', 'postquality' ),
                    $label
                );
        } else {
            $message = sprintf(
                /* translators: %s: agent command label, e.g. "Rewrite" */
                __( '%s is a Pro agent. Upgrade to unlock it — Review and Takeaways stay free.', 'postquality' ),
                $label
            );
        }

        return new WP_Error( 'pqm_feature_gated', $message, [ 'status' => 403 ] );
    }

    /**
     * Token auth for n8n's callbacks, POST /save-review and, through
     * check_ping_token(), POST /ping/{id}: the X-PQM-Token header only
     * (ADR 0010). A signed-in user without it is refused (bug 153): no
     * template ever signed in, and the path let any Author store a review
     * row for any post.
     */
    public static function check_webhook_token( WP_REST_Request $request ): bool {
        $settings       = postquality_get_settings();
        $expected_token  = $settings['webhook_token'];
        $provided_token  = $request->get_header( PostQuality_N8n::TOKEN_HEADER ) ?? '';

        if ( empty( $expected_token ) || empty( $provided_token ) ) {
            return false;
        }

        return hash_equals( $expected_token, $provided_token );
    }

    /**
     * check_webhook_token() for the test ping's callback (story 2). A
     * refused call that names the pending ping marks it `refused`, so the
     * waiting test reports a wrong token, not a missing callback. Anything
     * else refused writes nothing.
     */
    public static function check_ping_token( WP_REST_Request $request ): bool {
        if ( self::check_webhook_token( $request ) ) {
            return true;
        }
        $pending = self::pending_ping( (string) $request->get_param( 'id' ) );
        if ( $pending !== null ) {
            update_option( PostQuality_Admin::PING_OPTION, [ 'state' => 'refused' ] + $pending, false );
        }

        return false;
    }

    /**
     * Token-based auth for the workflow export. n8n's "Import from URL"
     * fetches without WP cookies, so the shared secret travels as a query
     * arg instead of a header. Logged-in admins pass too.
     */
    public static function check_workflow_token( WP_REST_Request $request ): bool {
        if ( current_user_can( 'postquality_manage_settings' ) ) {
            return true;
        }

        $expected = postquality_get_settings()['webhook_token'];
        $provided = (string) $request->get_param( 'token' );

        if ( empty( $expected ) || empty( $provided ) ) {
            return false;
        }

        return hash_equals( $expected, $provided );
    }

    /* ─── 1. GET /post-score ────────────────────────────────────────── */

    private static function post_score_args(): array {
        return [
            'slug' => [
                'required'          => true,
                'type'              => 'string',
                'description'       => 'The post slug.',
                'sanitize_callback' => 'sanitize_title',
                'validate_callback' => fn( $v ) => ! empty( $v ),
            ],
            'post_type' => [
                'required'          => false,
                'type'              => 'string',
                'default'           => 'post',
                'description'       => 'Post type to query.',
                'sanitize_callback' => 'sanitize_key',
                'validate_callback' => fn( $v ) => post_type_exists( $v ) && is_post_type_viewable( $v ),
            ],
        ];
    }

    public static function post_score_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $slug      = $request->get_param( 'slug' );
        $post_type = $request->get_param( 'post_type' );

        $query = new WP_Query( [
            'name'           => $slug,
            'post_type'      => $post_type,
            'post_status'    => [ 'publish', 'pending' ],
            'posts_per_page' => 1,
            'no_found_rows'  => true,
        ] );

        // PQM-69: a viewer who may not see other authors' posts gets the same answer for another author's post as for a slug that does not exist.
        if ( ! $query->have_posts() || ! self::may_see_scores_of( (int) $query->posts[0]->ID ) ) {
            return new WP_Error(
                'pqm_not_found',
                sprintf(
                    /* translators: 1: post type, e.g. "post", 2: post slug */
                    __( 'No published or pending %1$s found with the slug "%2$s". Check the slug and post type.', 'postquality' ),
                    $post_type,
                    $slug
                ),
                [ 'status' => 404 ]
            );
        }

        $queried_post = $query->posts[0];
        $id           = $queried_post->ID;

        // Before any content is read: a protected post's content only for its editors (bug 153).
        if ( ! self::can_read_content( $id ) ) {
            return new WP_Error(
                'pqm_forbidden',
                __( 'You do not have permission to read this post.', 'postquality' ),
                [ 'status' => rest_authorization_required_code() ]
            );
        }

        // Setup global post data for shortcodes.
        global $post;
        $original_post = $post;
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride
        $post = $queried_post;
        setup_postdata( $post );

        $content_html  = get_post_field( 'post_content', $id );
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's own the_content filter applied to the post body
        $content_plain = wp_strip_all_tags( apply_filters( 'the_content', $content_html ) );

        $excerpt = has_excerpt( $id )
            ? wp_strip_all_tags( get_the_excerpt( $id ) )
            : wp_trim_words( $content_plain, 55, '...' );

        // Restore.
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride
        $post = $original_post;
        if ( $post ) {
            setup_postdata( $post );
        } else {
            wp_reset_postdata();
        }

        $yoast_active = defined( 'WPSEO_VERSION' );

        $data = [
            'id'                => $id,
            'slug'              => $queried_post->post_name,
            'post_type'         => $queried_post->post_type,
            'title'             => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
            'link'              => get_permalink( $id ),
            'excerpt'           => $excerpt,
            'content_html'      => $content_html,
            'content'           => $content_plain,
            'yoast_active'      => $yoast_active,
            'seo_score'         => $yoast_active ? (int) get_post_meta( $id, '_yoast_wpseo_linkdex', true ) : null,
            'readability_score' => $yoast_active ? (int) get_post_meta( $id, '_yoast_wpseo_content_score', true ) : null,
            'focus_keyphrase'   => $yoast_active ? (string) get_post_meta( $id, '_yoast_wpseo_focuskw', true ) : null,
            'meta_description'  => $yoast_active ? (string) get_post_meta( $id, '_yoast_wpseo_metadesc', true ) : null,
            'seo_title'         => $yoast_active ? (string) get_post_meta( $id, '_yoast_wpseo_title', true ) : null,
        ];

        return new WP_REST_Response( $data, 200 );
    }

    /* ─── 2. POST /save-review (n8n callback) ────────────────────────── */

    private static function save_review_args(): array {
        return [
            'post_id' => [
                'required' => true,
                'type'     => 'integer',
            ],
            'command' => [
                'required' => true,
                'type'     => 'string',
                'enum'     => array_keys( PostQuality_Features::registry() ), // the one command whitelist
            ],
            'overall_score' => [
                'required' => false,
                'type'     => 'integer',
                'default'  => 0,
            ],
            'status' => [
                'required' => false,
                'type'     => 'string',
                'default'  => '',
            ],
            'error_message' => [
                'required' => false,
                'type'     => 'string',
            ],
            'result' => [
                'required' => false,
            ],
            'workflow_version' => [
                'required'    => false,
                'type'        => 'integer',
                'default'     => 0,
                'description' => 'Template version echoed by the n8n workflow, used to flag outdated imports.',
            ],
            'workflow_variant' => [
                'required'    => false,
                'type'        => 'string',
                'enum'        => [ 'free', 'pro' ],
                'default'     => 'pro',
                'description' => 'Template variant (story 54): the Free template sends free; none is the Pro one.',
            ],
            'workflow_revision' => [
                'required'    => false,
                'type'        => 'integer',
                'default'     => 0,
                'description' => 'Template revision echoed by the n8n workflow (PQM-58): an optional fix at the same version; none reads 0.',
            ],
        ];
    }

    public static function save_review_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $post_id = (int) $request->get_param( 'post_id' );

        // Verify the post exists.
        $post = get_post( $post_id );
        if ( ! $post ) {
            return new WP_Error( 'pqm_invalid_post', 'Post not found.', [ 'status' => 404 ] );
        }

        $command = sanitize_key( $request->get_param( 'command' ) );
        $score   = absint( $request->get_param( 'overall_score' ) );
        $status  = sanitize_text_field( $request->get_param( 'status' ) );
        // Bug 141: the provider's own message, not n8n's escaped JSON body.
        $error   = sanitize_text_field( postquality_plain_error( (string) $request->get_param( 'error_message' ) ) );
        $result  = $request->get_param( 'result' );

        // If it's an error, save the error message in the result field.
        if ( $status === 'error' || ! empty( $error ) ) {
            $status = $status ?: 'error';
            $result = [ 'error' => $error ?: 'An unknown error occurred in n8n.' ];
        }

        // Bug 155: save_review() takes an array; refuse anything else before any write.
        if ( ! is_array( $result ) ) {
            return new WP_Error( 'pqm_invalid_result', 'The result must be a JSON object unless the call reports an error.', [ 'status' => 400 ] );
        }

        // PQM-66: a result whose agent read only the start of a long post says
        // so; the result screens turn the flag into one sentence. Judged on the
        // post as it is now: the workflow does not echo what it was sent. Never
        // on a failed run, nor on the pre-v3 template's failure shape (empty
        // status, empty result), which the screens read as failed only while
        // the result stays empty.
        if ( 'error' !== $status && ! ( '' === $status && empty( $result ) ) && postquality_read_is_partial( $post_id, $command ) ) {
            $result['partial_read'] = true;
        }

        // Remember which template version the running workflow was imported
        // from — the n8n Workflow page compares it against POSTQUALITY_WORKFLOW_VERSION.
        // 0 (a v1 import sends none) leaves the last report as it is.
        $wf_version = absint( $request->get_param( 'workflow_version' ) );
        if ( $wf_version > 0 ) {
            postquality_record_workflow_version( $wf_version, 'command', (string) $request->get_param( 'workflow_variant' ), null, postquality_workflow_revision_of( $request->get_param( 'workflow_revision' ) ) );
        }

        $row_id = PostQuality_DB::save_review( $post_id, $command, $score, $status, $result );

        if ( ! $row_id ) {
            return new WP_Error( 'pqm_db_error', 'Failed to save review.', [ 'status' => 500 ] );
        }

        return new WP_REST_Response( [
            'success' => true,
            'id'      => $row_id,
            'message' => sprintf( 'Review saved for post %d (%s).', $post_id, $command ),
        ], 201 );
    }

    /* ─── POST /ping/{id}: the test ping's callback (story 2) ─────────── */

    /**
     * The pending test ping (PostQuality_Admin::sent_ping() wrote it) when it
     * carries this id and is at most PostQuality_Admin::PING_LIVE seconds old; null
     * for an unknown or stale id.
     */
    private static function pending_ping( string $id ): ?array {
        $pending = get_option( PostQuality_Admin::PING_OPTION, null );
        if ( ! is_array( $pending ) || ( $pending['id'] ?? '' ) !== $id || time() - absint( $pending['at'] ?? 0 ) > PostQuality_Admin::PING_LIVE ) {
            return null;
        }

        return $pending;
    }

    /** n8n called the pending ping back with the right token: `received`, which the waiting test reads as the round trip proven. */
    public static function ping_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $pending = self::pending_ping( (string) $request->get_param( 'id' ) );
        if ( $pending === null ) {
            return new WP_Error( 'pqm_ping_unknown', 'No test ping is waiting for this callback.', [ 'status' => 404 ] );
        }
        update_option( PostQuality_Admin::PING_OPTION, [ 'state' => 'received' ] + $pending, false );

        return new WP_REST_Response( [ 'ok' => true ], 200 );
    }

    /* ─── 3. GET /reviews/{post_id} ──────────────────────────────────── */

    /** Rows the detail panel's History tab can show per post (story 5.4). */
    private const REVIEWS_LIMIT = 50;

    /**
     * Stored `reviewed_at` values are GMT (`current_time( 'mysql', true )`),
     * so display conversion goes through get_date_from_gmt() — the site's
     * timezone and date/time format. Blank / zero dates render as ''.
     */
    private static function display_date( string $gmt, bool $with_time = true ): string {
        if ( '' === $gmt || '0000-00-00 00:00:00' === $gmt ) {
            return '';
        }

        $format = get_option( 'date_format' ) . ( $with_time ? ' ' . get_option( 'time_format' ) : '' );

        return get_date_from_gmt( $gmt, $format );
    }

    /**
     * Stored reviews for one post, newest first. Story 5.4 keeps the
     * array shape and adds per row an int `overall_score` and a
     * `reviewed_at_display` in the site's date/time format — the same
     * conversion `/posts` uses, so the panel and the table agree.
     */
    public static function get_reviews_callback( WP_REST_Request $request ): WP_REST_Response {
        $post_id = (int) $request->get_param( 'post_id' );
        $reviews = PostQuality_DB::get_reviews_for_post( $post_id, self::REVIEWS_LIMIT );

        foreach ( $reviews as &$review ) {
            // Decode result_data JSON; on failure it stays the raw string as saved by n8n.
            $decoded = json_decode( $review['result_data'], true );
            if ( json_last_error() === JSON_ERROR_NONE ) {
                $review['result_data'] = $decoded;
            }

            $review['overall_score']       = (int) ( $review['overall_score'] ?? 0 );
            $review['reviewed_at_display'] = self::display_date( (string) ( $review['reviewed_at'] ?? '' ) );

            // Bug 142: a placeholder past the limit reads as a failed run, nothing is written.
            if ( PostQuality_DB::is_expired( $review ) ) {
                $review['status']      = 'error';
                $review['result_data'] = [
                    'error' => __( 'n8n did not call back within 15 minutes. Run the command again.', 'postquality' ),
                ];
            }
        }
        unset( $review );

        return new WP_REST_Response( $reviews, 200 );
    }

    /**
     * DELETE /reviews/{post_id} (PQM-52): removes every stored result row of
     * this one post, whatever the command, and nothing else: the post, the
     * other posts' rows and the quota counter stay. Refused with 409 while a
     * command of the post is in flight, since its result would arrive right
     * after. A site that counts as set up keeps counting as set up once its
     * last Review result is gone: the flag is written first, into the
     * existing setup option. Answers `{ deleted: <rows> }`.
     */
    public static function delete_reviews_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $post_id = (int) $request->get_param( 'post_id' );

        if ( ! empty( PostQuality_DB::get_in_flight_for_posts( [ $post_id ] )[ $post_id ] ) ) {
            return new WP_Error(
                'pqm_reviews_in_flight',
                __( 'A command is still running on this post. Wait for it to finish, then delete the results.', 'postquality' ),
                [ 'status' => 409 ]
            );
        }

        if ( postquality_setup_complete() ) {
            $progress = self::setup_progress();
            if ( empty( $progress['complete'] ) ) {
                $progress['complete'] = true;
                update_option( POSTQUALITY_SETUP_OPTION, $progress, false );
            }
        }

        $deleted = PostQuality_DB::delete_for_post( $post_id );
        if ( false === $deleted ) {
            return new WP_Error(
                'pqm_reviews_delete_failed',
                __( 'The results could not be deleted. Try again.', 'postquality' ),
                [ 'status' => 500 ]
            );
        }

        return new WP_REST_Response( [ 'deleted' => $deleted ], 200 );
    }

    /* ─── 4. POST /trigger-review ────────────────────────────────────── */

    private static function trigger_review_args(): array {
        return [
            'post_id' => [
                'required' => true,
                'type'     => 'integer',
            ],
            'command' => [
                'required' => false,
                'type'     => 'string',
                'default'  => 'review',
                'enum'     => array_keys( PostQuality_Features::registry() ), // the one command whitelist
            ],
        ];
    }

    public static function trigger_review_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $settings = postquality_get_settings();

        // Every failed-start message names a step the clicker can take:
        // only postquality_manage_settings holders can fix the n8n connection.
        $can_manage = current_user_can( 'postquality_manage_settings' );

        // Not connected: admins are sent to the n8n Workflow page.
        if ( empty( $settings['n8n_webhook_url'] ) ) {
            return new WP_Error(
                'pqm_not_configured',
                $can_manage
                    ? __( 'n8n is not connected yet. Set up the workflow on the PostQuality → n8n Workflow page, then try again.', 'postquality' )
                    : __( 'n8n is not connected yet. Ask an administrator to connect the n8n workflow, then try again.', 'postquality' ),
                [ 'status' => 400 ]
            );
        }

        $post_id = (int) $request->get_param( 'post_id' );
        $command = sanitize_key( $request->get_param( 'command' ) );

        // Feature gate (CAP-1 / CAP-3): one check on POST /trigger-review —
        // gated commands are refused here, before any webhook.
        // A role refusal gets role copy, a plan refusal the upgrade copy.
        $refusal = PostQuality_Features::why_not( $command );
        if ( $refusal !== null ) {
            return self::gate_error( $command, $refusal );
        }

        // Author quota (CAP-4): checked after the gate — role/plan refusals
        // keep priority — and before any webhook call. Cron posts to n8n
        // directly and never enters this callback, so it stays quota-free.
        $quota = PostQuality_Features::quota_state();
        if ( $quota !== null && $quota['remaining'] < 1 ) {
            return new WP_Error(
                'pqm_quota_exceeded',
                sprintf(
                    /* translators: 1: AI actions used this month, 2: monthly quota limit, 3: reset date, e.g. "November 1, 2026" */
                    __( 'Monthly limit reached (%1$d of %2$d AI actions used). Your quota resets on %3$s — or ask an administrator to raise it.', 'postquality' ),
                    $quota['used'],
                    $quota['limit'],
                    $quota['resets']
                ),
                [ 'status' => 429 ]
            );
        }

        // Posts only, as the lists, the meta box and the cron (bug 153); a
        // draft too, for Review alone (PQM-46): the writer's own request,
        // the same payload, and nothing is written to the post.
        $post = get_post( $post_id );
        if ( ! $post || 'post' !== $post->post_type || ! in_array( $post->post_status, [ 'publish', 'pending', 'draft' ], true ) ) {
            return new WP_Error(
                'pqm_invalid_post',
                __( 'Post not found. Only drafts and published or pending posts can be run.', 'postquality' ),
                [ 'status' => 404 ]
            );
        }

        if ( 'draft' === $post->post_status ) {
            // Refused before any webhook call; the quota is spent only on n8n's 2xx.
            if ( 'review' !== $command ) {
                return new WP_Error(
                    'pqm_review_only_on_draft',
                    __( 'Only Review runs on a draft. Publish the post, or set it to pending, to run the other commands.', 'postquality' ),
                    [ 'status' => 400 ]
                );
            }
            if ( '' === trim( (string) $post->post_title ) || '' === trim( wp_strip_all_tags( (string) $post->post_content ) ) ) {
                return new WP_Error(
                    'pqm_draft_empty',
                    __( 'Add a title and some text, then run the review.', 'postquality' ),
                    [ 'status' => 400 ]
                );
            }
        }

        // PQM-66: Rewrite writes its answer over the whole post, and it is sent
        // only the first POSTQUALITY_HTML_LIMIT characters of the HTML: a longer
        // post would lose its end. Refused before any webhook call, so nothing
        // is sent and no quota is spent.
        if ( postquality_fs()->is__premium_only() ) {
            if ( 'rewrite' === $command && postquality_longer_than( (string) ( $post->post_content ?? '' ), POSTQUALITY_HTML_LIMIT ) ) {
                return new WP_Error(
                    'pqm_post_too_long',
                    sprintf(
                        /* translators: 1: the most characters Rewrite reads, e.g. "20,000"; 2: this post's characters, e.g. "24,310" */
                        __( 'This post is too long for Rewrite: Rewrite reads up to %1$s characters, formatting included, and this post has %2$s, so its end would be lost. Your post is unchanged: Review and the other agents still run on it.', 'postquality' ),
                        number_format_i18n( POSTQUALITY_HTML_LIMIT ),
                        number_format_i18n( mb_strlen( (string) $post->post_content ) )
                    ),
                    [ 'status' => 400 ]
                );
            }
        }

        // Build payload for n8n (shared with the cron batch).
        $payload = postquality_n8n_payload( $post, $command, $settings );

        // The newest row of this post and command before the call, compared
        // after it below (bug 137).
        $latest_before = PostQuality_DB::latest_id( $post_id, $command );

        // Fire-and-forget request to n8n, authenticated with the token header.
        $response = wp_remote_post( $settings['n8n_webhook_url'], [
            'headers' => postquality_n8n_headers( $settings ),
            'body'    => wp_json_encode( $payload ),
            'timeout' => 5,
        ] );

        if ( is_wp_error( $response ) ) {
            // The notes sit above statements, where Freemius's re-print of the Free build keeps them (bug 125).
            if ( $can_manage ) {
                /* translators: %s: the HTTP error message, e.g. "cURL error 7" */
                $format = __( 'Could not connect to n8n (%s). Check your Webhook URL in Settings.', 'postquality' );
            } else {
                /* translators: %s: the HTTP error message, e.g. "cURL error 7" */
                $format = __( 'Could not connect to n8n (%s). Ask an administrator to check the n8n connection, then try again.', 'postquality' );
            }

            return new WP_Error( 'pqm_n8n_error', sprintf( $format, $response->get_error_message() ), [ 'status' => 502 ] );
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $accepted    = PostQuality_N8n::is_2xx( (int) $status_code );

        // Quota is spent only on success: n8n answered 2xx, so API money
        // is being spent. A failed webhook never costs the user an action.
        if ( $accepted ) {
            PostQuality_Features::consume_quota();
            $quota = PostQuality_Features::quota_state();

            // The `processing` placeholder is written once, here, on the
            // POST /trigger-review route: the Post Reviews polling
            // reads it back as `in_flight` and the n8n callback's result
            // row, the newer id, supersedes it. When WordPress is slow
            // between n8n's 2xx answer and this insert (the quota writes, a
            // slow database), a fast callback's row can be stored first: a
            // row of this post and command stored since the read above is
            // taken as this run's result, which a newer placeholder would
            // bury, so none is written (bug 137; n8n's timing:
            // memory/admin-ui-rebuild.md). A refused or failed trigger
            // writes nothing.
            if ( PostQuality_DB::latest_id( $post_id, $command ) === $latest_before ) {
                PostQuality_DB::save_review(
                    $post_id,
                    $command,
                    0,
                    'processing',
                    [ 'summary' => __( 'Running asynchronously in n8n...', 'postquality' ) ]
                );
            }
        }

        if ( $accepted ) {
            /* translators: 1: agent command label, e.g. "Review", 2: post title */
            $message = sprintf( __( '%1$s started for "%2$s".', 'postquality' ), PostQuality_Features::label( $command ), $post->post_title );
        } else {
            if ( $can_manage ) {
                /* translators: 1: agent command label, e.g. "Review"; 2: HTTP status code n8n answered with */
                $format = __( '%1$s could not start — n8n answered HTTP %2$d. Check that the workflow is active in n8n, then try again.', 'postquality' );
            } else {
                /* translators: 1: agent command label, e.g. "Review"; 2: HTTP status code n8n answered with */
                $format = __( '%1$s could not start — n8n answered HTTP %2$d. Ask an administrator to check the workflow in n8n, then try again.', 'postquality' );
            }
            $message = sprintf( $format, PostQuality_Features::label( $command ), $status_code );
        }

        return new WP_REST_Response( [
            'success'         => $accepted,
            'message'         => $message,
            'n8n_status'      => $status_code,
            // Post-trigger remaining count; null for exempt/unlimited users.
            'quota_remaining' => $quota !== null ? $quota['remaining'] : null,
        ], 200 );
    }

    /* ─── 5. GET /workflow (n8n "Import from URL"; kept for links already copied, story 111) ─── */

    public static function workflow_callback() {
        $json = postquality_workflow_json();

        if ( $json === null ) {
            return new WP_Error(
                'pqm_template_missing',
                __( 'Workflow template not found. Please reinstall the plugin.', 'postquality' ),
                [ 'status' => 500 ]
            );
        }

        // n8n is importing it: the last report no longer says what runs
        // there, so the n8n Workflow page shows "not checked yet" until a ping.
        delete_option( 'postquality_workflow_version_seen' );

        $response = new WP_REST_Response( json_decode( $json ) );
        // Older n8n versions fetch import URLs from the browser, not the server.
        $response->header( 'Access-Control-Allow-Origin', '*' );

        return $response;
    }

    /* ─── 6. GET /posts (read-only list for the Post Reviews app) ────────── */

    private static function list_posts_args(): array {
        return [
            'per_page' => [
                'required'          => false,
                'type'              => 'integer',
                'default'           => 20,
                'sanitize_callback' => 'absint',
            ],
            'page' => [
                'required'          => false,
                'type'              => 'integer',
                'default'           => 1,
                'sanitize_callback' => 'absint',
            ],
            'orderby' => [
                'required'          => false,
                'type'              => 'string',
                'default'           => 'reviewed_at',
                'sanitize_callback' => 'sanitize_key',
            ],
            'order' => [
                'required'          => false,
                'type'              => 'string',
                'default'           => 'desc',
                'sanitize_callback' => 'sanitize_key',
            ],
            'filter' => [
                'required'          => false,
                'type'              => 'string',
                'default'           => 'all',
                'sanitize_callback' => 'sanitize_key',
            ],
            'status' => [
                'required'          => false,
                'type'              => 'string',
                'default'           => '',
                'sanitize_callback' => 'sanitize_key',
            ],
            // No sanitize_callback on the score args: WP passes three arguments and
            // PHP internals (intval…) fatal on that — see score_bound().
            'min_score' => [
                'required'          => false,
                'type'              => 'integer',
            ],
            'max_score' => [
                'required'          => false,
                'type'              => 'integer',
            ],
            // Story 109: one post only (the meta box, the Post Reviews link);
            // type only, absint() in the callback.
            'post_id' => [
                'required'          => false,
                'type'              => 'integer',
            ],
            // Story 171, the first-review picker: type only, sanitized in the callback.
            'search' => [
                'required'          => false,
                'type'              => 'string',
            ],
            'post_status' => [
                'required'          => false,
                'type'              => 'string',
            ],
            'in_flight' => [
                'required'          => false,
                'type'              => 'string',
            ],
            'editable' => [
                'required'          => false,
                'type'              => 'boolean',
            ],
            // PQM-47: the author (a user id) and the update window; type only,
            // read and clamped in updated_window() and the callback.
            'author' => [
                'required'          => false,
                'type'              => 'integer',
            ],
            'updated' => [
                'required'          => false,
                'type'              => 'string',
            ],
            // PQM-30: the current user's own posts. A flag, never a user id:
            // the callback sets `author` from the signed-in user, over any
            // `author` the request sends.
            'mine' => [
                'required'          => false,
                'type'              => 'boolean',
            ],
            // PQM-30: only posts whose latest review succeeded.
            'reviewed' => [
                'required'          => false,
                'type'              => 'boolean',
            ],
        ];
    }

    /**
     * PQM-47: the `updated` argument as a GMT cut-off and a direction.
     * `30d` / `12m` keep posts updated since the cut-off, `older-12m` the
     * ones before it; any other value is ignored (bad values clamp, never error).
     *
     * @return array{0:string,1:string} [ cut-off 'Y-m-d H:i:s' GMT, 'after'|'before' ], or [ '', '' ].
     */
    private static function updated_window( $value ): array {
        $value = sanitize_key( (string) $value );
        $days  = [ '30d' => 30, '12m' => 365, 'older-12m' => 365 ];
        if ( ! isset( $days[ $value ] ) ) {
            return [ '', '' ];
        }

        return [
            gmdate( 'Y-m-d H:i:s', time() - $days[ $value ] * DAY_IN_SECONDS ),
            'older-12m' === $value ? 'before' : 'after',
        ];
    }

    /** Stored review statuses (a failed run's `error` included, bug 141) plus the "never reviewed" sentinel accepted by `status=`. */
    private const LIST_STATUSES = [ 'ship', 'needs_revision', 'major_revision', 'error', PostQuality_DB::STATUS_NONE ];

    /**
     * The score args carry no sanitize_callback on purpose: WP's schema
     * sanitizing casts them to int, and WP calls a sanitize_callback with
     * three arguments — PHP internals such as intval() fatal on that.
     *
     * Clamp a score-band bound to 0–100; absent (null / empty) stays null,
     * which the DB layer reads as unbounded.
     */
    private static function score_bound( $value ): ?int {
        if ( null === $value || '' === $value ) {
            return null;
        }

        return max( 0, min( 100, (int) $value ) );
    }

    /**
     * One Yoast score meta of a post (story 5.10). Yoast stores '' until
     * it has analyzed the post; that reads as null, not 0.
     */
    private static function yoast_score( int $post_id, string $key ): ?int {
        $value = get_post_meta( $post_id, $key, true );

        return '' === $value ? null : (int) $value;
    }

    /** A stored title as written: entities decoded once, no typographic change (story 171; never get_the_title()). */
    private static function decode_title( string $title ): string {
        return html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    }

    /** A title folded for the search: accents removed, lower case. */
    private static function fold_title( string $title ): string {
        $title = remove_accents( $title );

        return function_exists( 'mb_strtolower' ) ? mb_strtolower( $title, 'UTF-8' ) : strtolower( $title );
    }

    /** The author's display name; '' when the user no longer exists. */
    private static function author_name( int $user_id ): string {
        $user = $user_id > 0 ? get_userdata( $user_id ) : false;

        return $user ? (string) $user->display_name : '';
    }

    /**
     * Read-only list of posts with their latest review, for the React
     * Post Reviews table. Wraps PostQuality_DB::get_all_posts_with_scores(); bad
     * params are clamped to the DB method's accepted set, never an error.
     *
     * The additive `viewer` block (story 5.2) reports the current user's
     * trigger eligibility, quota snapshot and gated/hidden command
     * partition — read-only reporting of PostQuality_Features state, no
     * semantics change.
     *
     * Story 5.3 adds server-side filters (`status` incl. `none`,
     * `min_score`/`max_score`), `orderby=status` and the filter-independent
     * `counts` block the status chips display. Story 5.4 adds the per-item
     * `in_flight` command list the detail panel's polling watches. Story
     * 5.6 adds `orderby=priority` (the Dashboard Fix-next queue, fixed
     * direction — see PostQuality_DB::priority_order_sql()).
     *
     * Story 5.10 appends the item fields `wp_post_status` (the "— Pending"
     * marker) and `yoast` ({seo, readability}, each int or null when Yoast
     * has no score; null while Yoast is inactive) plus the top-level
     * `yoast_active` flag that shows the table's Yoast SEO column.
     *
     * Ticket 32 appends `connected` and `can_manage_settings` to `viewer`
     * (the GET /dashboard flags): Post Reviews' not-connected notice.
     *
     * Story 109 adds the optional `post_id` filter (0 or absent = every
     * post): the meta box reads its `viewer` block through it, and Post
     * Reviews' `postquality_post` link narrows the list to that post.
     *
     * Bug 153 appends the item field `can_read` (GET /reviews/{id} answers
     * this viewer); `edit_link` is already null when the viewer cannot edit
     * the post, which POST /trigger-review now requires. The rows and counts
     * stay every listable post's.
     *
     * Story 171 (the first-review picker): `orderby=date` (newest first with
     * `order=desc`), `post_status=publish` (published only), `search` (the
     * decoded title holds the text, case and accents ignored), `in_flight`
     * (a command: only posts whose latest row of it is `processing` and
     * younger than 15 minutes, bug 142) and
     * `editable` (only posts the viewer may edit). A request naming none of
     * `search` / `editable` pages in SQL as before. With either, the rows
     * are read in batches of 100 and kept in PHP until `per_page` fill, then
     * `total` is the count returned and `pages` is 1: rights come from
     * map_meta_cap() and "as written" needs the decoded title, so neither
     * fits SQL. Ceiling: a viewer who may edit few of many matching posts
     * costs one batch per 100 matching rows. Every item gains `published_display`
     * (the site's date format), `author` (display name, '' when gone), and its
     * `title` is the stored title decoded once.
     * Story 176: `orderby=modified` sorts the whole list by the later of the
     * last edit and publication (`p.ID` breaks ties), and every item gains
     * `modified_display` (that date, date only, '' when none).
     * PQM-47: `author` (a user id) and `updated` (`30d`, `12m`, `older-12m`)
     * narrow the list in SQL, like the other filters; the viewer's rights and
     * the `counts` block are unchanged (the filter only shows a subset of
     * the rows the viewer already sees, and never reports on a person).
     * A search made only of `& < > " '` has no SQL prefilter and reads every
     * listable post until the page is full.
     */
    public static function list_posts_callback( WP_REST_Request $request ): WP_REST_Response {
        $per_page = absint( $request->get_param( 'per_page' ) );
        $per_page = $per_page > 0 ? min( $per_page, 100 ) : 20;

        $page = max( 1, absint( $request->get_param( 'page' ) ) );

        $orderby = sanitize_key( (string) $request->get_param( 'orderby' ) );
        if ( ! in_array( $orderby, [ 'score', 'reviewed_at', 'title', 'status', 'priority', 'date', 'modified' ], true ) ) {
            $orderby = 'reviewed_at';
        }

        $order  = strtoupper( (string) $request->get_param( 'order' ) ) === 'ASC' ? 'ASC' : 'DESC';
        $filter = 'needs_review' === $request->get_param( 'filter' ) ? 'needs_review' : 'all';

        $status = sanitize_key( (string) $request->get_param( 'status' ) );
        if ( ! in_array( $status, self::LIST_STATUSES, true ) ) {
            $status = '';
        }

        // Story 171: the picker's args, sanitized here (type only in the schema).
        // Not sanitize_text_field(): it encodes a lone "<" and strips %xx, while titles are compared decoded.
        // The value is only prepare()d and compared in PHP.
        $search = trim( preg_replace( '/\s+/u', ' ', wp_check_invalid_utf8( (string) $request->get_param( 'search' ) ) ) ?? '' );
        $search = function_exists( 'mb_substr' ) ? mb_substr( $search, 0, 200 ) : substr( $search, 0, 200 );
        // The SQL prefilter: the longest run without a character WordPress stores as an entity.
        $prefilter = '';
        foreach ( preg_split( '/[&<>"\']/u', $search ) ?: [] as $run ) {
            if ( strlen( $run ) > strlen( $prefilter ) ) {
                $prefilter = $run;
            }
        }
        $post_status = 'publish' === sanitize_key( (string) $request->get_param( 'post_status' ) ) ? 'publish' : '';
        $in_flight_cmd = sanitize_key( (string) $request->get_param( 'in_flight' ) );
        if ( ! array_key_exists( $in_flight_cmd, PostQuality_Features::registry() ) ) {
            $in_flight_cmd = '';
        }
        $editable = rest_sanitize_boolean( $request->get_param( 'editable' ) );
        // PQM-47: absent, 0 or negative = every author.
        $author_id = max( 0, (int) $request->get_param( 'author' ) );
        list( $updated_cutoff, $updated_mode ) = self::updated_window( $request->get_param( 'updated' ) );
        // PQM-30: `mine` is the signed-in user's own posts, chosen here on the
        // server. It replaces any `author` the request sends, so
        // `mine=1&author=7` lists the viewer's posts, never user 7's.
        $mine = rest_sanitize_boolean( $request->get_param( 'mine' ) );
        // PQM-69: a viewer who may not see other authors' posts gets their own only, whatever
        // `author` or `mine` the request sends: chosen here on the server, in the query.
        $own_only = ! self::sees_every_author();
        if ( $mine || $own_only ) {
            $author_id = get_current_user_id();
        }

        $query = [
            'per_page'    => $per_page,
            'page'        => $page,
            'orderby'     => $orderby,
            'order'       => $order,
            'status'      => $status,
            'min_score'   => self::score_bound( $request->get_param( 'min_score' ) ),
            'max_score'   => self::score_bound( $request->get_param( 'max_score' ) ),
            'filter'      => $filter,
            'post_id'     => absint( $request->get_param( 'post_id' ) ),
            'search'      => $prefilter,
            'post_status' => $post_status,
            'in_flight'   => $in_flight_cmd,
            'author'         => $author_id,
            'updated_cutoff' => $updated_cutoff,
            'updated_mode'   => $updated_mode,
            'reviewed'       => rest_sanitize_boolean( $request->get_param( 'reviewed' ) ),
        ];

        if ( ( $mine || $own_only ) && $author_id <= 0 ) {
            // PQM-30: no signed-in user has no own posts; author 0 would mean every author.
            $result = [ 'items' => [], 'total' => 0, 'pages' => 0 ];
        } elseif ( '' === $search && ! $editable ) {
            $result = PostQuality_DB::get_all_posts_with_scores( $query );
            if ( $result['items'] ) {
                // PQM-56: one query for every row's post (the edit link and the read check each ask for it), not one per row at 100 rows. The batched path below primes its own.
                _prime_post_caches( array_map( 'intval', array_column( $result['items'], 'post_id' ) ), false, false );
            }
        } else {
            // Batches of 100 until per_page rows are kept or the rows end.
            $kept           = [];
            $batch_page     = 1;
            $query['count'] = false; // no COUNT(*) per batch: total is what is kept
            $needle     = '' === $search ? '' : self::fold_title( $search );
            do {
                $batch = PostQuality_DB::get_all_posts_with_scores( [ 'per_page' => 100, 'page' => $batch_page ] + $query );
                $rows  = $batch['items'];
                if ( $rows ) {
                    _prime_post_caches( array_map( 'intval', array_column( $rows, 'post_id' ) ), false, false );
                }
                foreach ( $rows as $row ) {
                    if ( '' !== $needle && ! str_contains( self::fold_title( self::decode_title( (string) $row['title'] ) ), $needle ) ) {
                        continue;
                    }
                    if ( $editable && ! current_user_can( 'edit_post', (int) $row['post_id'] ) ) {
                        continue;
                    }
                    $kept[] = $row;
                    if ( count( $kept ) >= $per_page ) {
                        break 2;
                    }
                }
                ++$batch_page;
            } while ( count( $rows ) === 100 );

            $result = [ 'items' => $kept, 'total' => count( $kept ), 'pages' => 1 ];
        }

        $author_ids = array_values( array_unique( array_filter( array_map( 'intval', array_column( $result['items'], 'post_author' ) ) ) ) );
        if ( $author_ids ) {
            cache_users( $author_ids );
        }

        $post_ids  = array_map( 'intval', array_column( $result['items'], 'post_id' ) );
        $commands  = PostQuality_DB::get_commands_for_posts( $post_ids );
        $in_flight = PostQuality_DB::get_in_flight_for_posts( $post_ids );
        // PQM-30: the next step of each own post, read from its stored review (own posts only),
        // and only where the viewer may read the post today: the step quotes the review, which
        // GET /reviews/{id} gives under that same rule (bug 153).
        $next_steps = $mine
            ? PostQuality_DB::get_next_steps_for_posts( array_values( array_filter( $post_ids, static fn( int $id ): bool => self::can_read_content( $id ) ) ) )
            : [];

        $yoast_active = defined( 'WPSEO_VERSION' );
        if ( $yoast_active && ! empty( $post_ids ) ) {
            update_postmeta_cache( $post_ids ); // one query for every row's Yoast metas
        }

        $items = [];
        foreach ( $result['items'] as $row ) {
            $post_id  = (int) $row['post_id'];
            $reviewed = (string) ( $row['latest_reviewed'] ?? '' );
            $latest   = (string) ( $row['latest_status'] ?? '' );
            // Bug 141: a failed run (`error`, or the old empty-status
            // fallback) stored a score of 0 it never earned: no score.
            $scored   = null !== $row['latest_score'] && ! in_array( $latest, [ 'error', '' ], true );

            $items[] = [
                'post_id'                 => $post_id,
                'title'                   => self::decode_title( (string) $row['title'] ),
                'edit_link'               => get_edit_post_link( $post_id, 'raw' ),
                'latest_score'            => $scored ? (int) $row['latest_score'] : null,
                'latest_status'           => $latest,
                'latest_reviewed'         => $reviewed,
                'latest_reviewed_display' => self::display_date( $reviewed ),
                'commands'                => $commands[ $post_id ] ?? [],
                // Commands whose latest row is still `processing` and younger
                // than 15 minutes (story 5.4, bug 142): the polling and
                // auto-resume signal, server-derived.
                'in_flight'               => $in_flight[ $post_id ] ?? [],
                'wp_post_status'          => (string) ( $row['wp_post_status'] ?? '' ),
                'yoast'                   => $yoast_active ? [
                    'seo'         => self::yoast_score( $post_id, '_yoast_wpseo_linkdex' ),
                    'readability' => self::yoast_score( $post_id, '_yoast_wpseo_content_score' ),
                ] : null,
                // Bug 153: whether GET /reviews/{id} answers this viewer, so
                // the pages offer Details only then (Run follows edit_link).
                'can_read'                => self::can_read_content( $post_id ),
                // Story 171: the picker's second line.
                'published_display'       => self::display_date( (string) ( $row['post_date_gmt'] ?? '' ), false ),
                'author'                  => self::author_name( (int) ( $row['post_author'] ?? 0 ) ),
                // PQM-47: the id the author filter sends; the user id of the name shown above, nothing more.
                'author_id'               => (int) ( $row['post_author'] ?? 0 ),
                // Story 176: the later of last edit and publication, date only.
                'modified_display'        => self::display_date( (string) ( $row['modified_gmt'] ?? '' ), false ),
            ];
            if ( $mine ) {
                // PQM-30: only on `mine` requests, so every other answer keeps its shape.
                $items[ count( $items ) - 1 ]['next_step'] = $next_steps[ $post_id ] ?? '';
            }
        }

        $can_trigger = self::check_can_trigger();
        $settings    = postquality_get_settings();

        // Facet counts over all listable posts, independent of the active
        // filters, so a chip's number equals a Dashboard tile's. PQM-69: for a
        // viewer of their own posts only, the counts are theirs; with no
        // signed-in user they are all 0 (author 0 would count every author's).
        $counts = PostQuality_DB::count_posts_by_status( $own_only ? $author_id : 0 );
        if ( $own_only && $author_id <= 0 ) {
            $counts = array_fill_keys( array_keys( $counts ), 0 );
        }

        return new WP_REST_Response( [
            'items'  => $items,
            'total'  => (int) $result['total'],
            'pages'  => (int) $result['pages'],
            'counts' => $counts,
            'viewer' => [
                'can_trigger'         => $can_trigger,
                // Quota is meaningless for a user who cannot trigger at
                // all; exempt users and limit 0 (unlimited) are already
                // null from quota_state().
                'quota'               => $can_trigger ? PostQuality_Features::quota_state() : null,
                'gated_commands'      => PostQuality_Features::gated_commands(),
                'hidden_commands'     => PostQuality_Features::hidden_commands(),
                // Bug 177: paid commands held for the n8n workflow (Pro build; [] on Free).
                'held_commands'       => PostQuality_Features::held_commands(),
                // Ticket 32: the not-connected notice and disabled Run
                // buttons — the same two flags as GET /dashboard.
                'connected'           => ! empty( $settings['n8n_webhook_url'] ),
                'can_manage_settings' => current_user_can( 'postquality_manage_settings' ),
                // PQM-69: false = the viewer sees their own posts only (no author name or filter on the page).
                'can_see_others'      => ! $own_only,
            ],
            'yoast_active' => $yoast_active,
        ], 200 );
    }

    /* ─── 7. POST /insert-block (Insert into Post, story 23) ─────────── */

    /**
     * Write the latest Takeaways / Sources items into the post
     * (PostQuality_Blocks::insert). Gate and edit rights are the permission
     * callback's; 409 when there is nothing to insert yet.
     */
    public static function insert_block_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $command = (string) $request->get_param( 'command' );
        $result  = PostQuality_Blocks::insert( (int) $request->get_param( 'post_id' ), $command );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return new WP_REST_Response( [
            'success' => true,
            'message' => sprintf(
                /* translators: %s: agent command label, e.g. "Takeaways" */
                __( '%s inserted into the post. The previous version is in Revisions.', 'postquality' ),
                PostQuality_Features::label( $command )
            ),
        ], 200 );
    }

    /* ─── 8. GET /dashboard (Dashboard app, story 5.6) ───────────────── */

    /**
     * The Dashboard's own numbers — everything else (queue, tile counts,
     * viewer) comes from `GET /posts?orderby=priority`. The average is the
     * trend's last point, so the tile and the sparkline's endpoint agree
     * by construction. Nudge flags keep the former PHP Dashboard's rules
     * (removed in story 5.7); the dismiss link itself is still handled by
     * the PHP shell.
     */
    public static function dashboard_callback(): WP_REST_Response {
        $settings  = postquality_get_settings();
        $trend     = PostQuality_DB::get_score_trend();
        $average   = $trend ? $trend[ count( $trend ) - 1 ]['average'] : null;
        $can_admin = current_user_can( 'postquality_manage_settings' );

        $data = [
            'average_score'       => $average,
            'trend'               => array_map(
                static fn( $point ) => [
                    'label'   => self::display_date( $point['end'], false ),
                    'average' => $point['average'],
                ],
                $trend
            ),
            'connected'           => ! empty( $settings['n8n_webhook_url'] ),
            'can_manage_settings' => $can_admin,
            // PQM-30: whether the "Your posts" card may show (two authors or more); a yes or no only.
            'multi_author'        => PostQuality_DB::has_several_authors(),
            // Bug 144: the yellow welcome notice prints above the app for
            // this viewer, so the app's own first-run notice stays away.
            'setup_attention'     => PostQuality_Admin::setup_attention(),
        ];

        // Habit-loop nudge: first result is in, cron still off. Pro build
        // only (ADR 0014), and only on a licensed site — on an unlicensed one
        // the Automated Reviews section is locked. Shown to whoever can see
        // that section (postquality_manage_agents, ticket 16); each one's
        // Dismiss hides it for that person only (bug 144).
        if ( postquality_fs()->is__premium_only() ) {
            $data['cron_nudge'] = null !== $average
                && empty( $settings['cron_enabled'] )
                && ! get_user_meta( get_current_user_id(), self::CRON_NUDGE_META, true )
                && current_user_can( 'postquality_manage_agents' )
                && PostQuality_Features::is_pro();

            if ( $data['cron_nudge'] ) {
                // Raw URL (no &amp;): it travels as JSON into an href.
                $data['cron_nudge_dismiss_url'] = add_query_arg(
                    [
                        'postquality_dismiss_cron_nudge' => '1',
                        '_wpnonce'               => wp_create_nonce( 'postquality_dismiss_cron_nudge' ),
                    ],
                    admin_url( 'admin.php?page=postquality-dashboard' )
                );
            }
        }

        // Story 79: the feedback card — whether this user hid it, and the
        // lines its email ends with.
        $data['feedback'] = [
            'dismissed'   => (bool) get_user_meta( get_current_user_id(), self::FEEDBACK_META, true ),
            'environment' => self::feedback_environment(),
        ];

        return new WP_REST_Response( $data, 200 );
    }

    /**
     * The lines the feedback card appends to its email (story 79): what the
     * support policy asks for in a report, nothing that names the site, the
     * user or a setting. Not translated: they are read by the maintainer.
     * The build word starts as Free and the premium block says Pro, so the
     * Free strip (bin/build-free.php) leaves Free.
     *
     * @return string[]
     */
    private static function feedback_environment(): array {
        $build = 'Free';
        if ( postquality_fs()->is__premium_only() ) {
            $build = 'Pro';
        }
        // The n8n Workflow page's reading of the report: seen when it has a
        // version or a time; version 0 with a time is a v1–v4 workflow that
        // answered without its number (postquality_workflow_report()).
        $report = postquality_workflow_report();
        if ( null === $report || ( $report['version'] <= 0 && $report['at'] <= 0 ) ) {
            $workflow = 'Workflow version: not seen yet';
        } elseif ( $report['version'] > 0 ) {
            $workflow = sprintf( 'Workflow version %d', $report['version'] );
        } else {
            $workflow = 'Workflow version: an older one that does not report its number';
        }

        return [
            sprintf( 'PostQuality Content Review Manager %s (%s)', POSTQUALITY_VERSION, $build ),
            'WordPress ' . get_bloginfo( 'version' ),
            'PHP ' . PHP_VERSION,
            $workflow,
            'Theme: ' . wp_get_theme()->get( 'Name' ),
        ];
    }

    /**
     * POST /dashboard/feedback (story 79): the viewer hides the feedback card
     * or brings it back. One flag in the user's meta, nothing else stored,
     * nothing sent anywhere.
     */
    public static function dashboard_feedback_callback( WP_REST_Request $request ): WP_REST_Response {
        $dismissed = (bool) $request->get_param( 'dismissed' );
        $user_id   = get_current_user_id();
        if ( $dismissed ) {
            update_user_meta( $user_id, self::FEEDBACK_META, 1 );
        } else {
            delete_user_meta( $user_id, self::FEEDBACK_META );
        }

        return new WP_REST_Response( [ 'dismissed' => $dismissed ], 200 );
    }

    /* ─── 9. Setup dialog (story 36) ─────────────────────────────────── */

    /**
     * The setup steps (n8n provisioning, entry 6). The n8n steps are derived
     * from the site, never ticked, and tick only what the plugin did: `n8n`
     * (Connect your n8n) is done while a key is stored with a passing check;
     * `provision` (Set up the workflow) once the plugin set the workflow up
     * (the setup map exists) and its webhook URL is saved; `manual` (Set up
     * by hand, the other path's one step) once a webhook URL is saved. A
     * saved URL ticks `provision` and `manual` only while its last ping
     * through the dialog did not fail (the `connect` record that POST
     * /setup/connect and POST /n8n/provision write; a URL saved without one,
     * in Settings or before the dialog, counts as done). A saved URL never
     * ticks `n8n`. `review` reads the site's completion. The dialog shows
     * `n8n` and `provision` (the key path), or `manual` (the manual path),
     * then `review`; the path is GET /setup's `manual`: with a URL saved, how
     * the workflow was made (by the plugin → the key path, by hand → the
     * manual path, even with a passing key: adoption, entry 6.8, takes it
     * over); without one, postquality_manual_reason() (a stored choice or a failed
     * check, outranked by a passing key). The three configuration steps
     * after it (story 55) are done when saved or skipped, or once set in
     * Settings (postquality_setup_steps_done(), bug 144); they never count
     * toward completion. A stored key of a step not listed here (the manual
     * steps before entry 6) is ignored; `connect` is read only through
     * `provision` and `manual`.
     */
    public const SETUP_STEPS = [ 'n8n', 'provision', 'manual', 'review', 'profile', 'standards', 'schedule' ];

    /** Pings of the webhook right after activation, at most (bug 80, D3): ping_after_activation(). */
    private const PROVISION_PINGS = 3;

    /** Steps the user may tick or untick (POST /setup): the configuration steps. */
    private const SETUP_TICKABLE = [ 'profile', 'standards', 'schedule' ];

    /**
     * Settings the wizard may write (POST /setup/settings): the Blog Profile
     * and Editorial Standards keys of the postquality_manage_settings section, and,
     * in the Pro build only (ADR 0014), `cron_enabled`, the switch of
     * scheduled reviews (postquality_manage_agents + pro, like the Settings form's
     * Automated Reviews section). Any other key is refused.
     */
    private const SETUP_SETTING_KEYS = [ 'blog_profile', 'website_context', 'brand_voice_preset', 'brand_voice' ];

    /**
     * Stored progress, normalized: `['steps' => [step => bool], 'complete' => bool]`,
     * plus `'manual' => true` once the owner chose the manual path (POST
     * /setup `{ manual: true }` writes it, `{ manual: false }` removes it,
     * postquality_manual_reason() reads it), so a step tick keeps it. The same
     * for `'review_skipped' => true` (story 172): the owner skipped the first
     * review; it is never cleared here, GET /setup derives the state.
     */
    private static function setup_progress(): array {
        $stored   = get_option( POSTQUALITY_SETUP_OPTION, [] );
        $progress = [
            'steps'    => is_array( $stored['steps'] ?? null ) ? $stored['steps'] : [],
            'complete' => ! empty( $stored['complete'] ),
        ];
        if ( ! empty( $stored['manual'] ) ) {
            $progress['manual'] = true;
        }
        if ( ! empty( $stored['review_skipped'] ) ) {
            $progress['review_skipped'] = true;
        }

        return $progress;
    }

    /**
     * Everything the dialog shows: per-step progress, completion (derived
     * for sites connected before the dialog, see postquality_setup_complete()), the
     * n8n connection (never its key) and the path the n8n steps take.
     */
    private static function setup_state(): array {
        $settings  = postquality_get_settings();
        $progress  = self::setup_progress();
        $complete  = postquality_setup_complete();
        $n8n       = PostQuality_N8n::public_state();
        $connected = ! empty( $settings['n8n_webhook_url'] );
        $reason    = postquality_manual_reason();
        $key_ok    = $n8n['connected'];
        // What the plugin set up in n8n (entry 6.4); a URL without it was made by hand.
        $provisioned = (bool) get_option( PostQuality_N8n::SETUP_OPTION );
        $leftovers   = get_option( PostQuality_N8n::LEFTOVERS_OPTION, false );
        $left_on     = is_array( $leftovers ) ? (string) ( $leftovers['base_url'] ?? '' ) : '';
        // A failed ping keeps the step open, so the dialog offers the paste-URL body again.
        $url_done  = $connected && false !== ( $progress['steps']['connect'] ?? null );

        // Only what the plugin did ticks a step: a saved URL ticks neither
        // Connect your n8n nor, without the setup map, Set up the workflow.
        // Bug 144: the configuration steps also count from the settings, wherever saved.
        $first_result   = PostQuality_DB::has_result();
        // Story 172: skipped = the stored flag with no scored review anywhere.
        $review_skipped = ! empty( $progress['review_skipped'] ) && ! $first_result;
        $derived        = [
            'n8n'       => $key_ok,
            'provision' => $provisioned && $url_done,
            'manual'    => $url_done,
            'review'    => $complete && ! $review_skipped,
        ] + postquality_setup_steps_done();
        $steps = [];
        foreach ( self::SETUP_STEPS as $step ) {
            $steps[ $step ] = $derived[ $step ] ?? ! empty( $progress['steps'][ $step ] );
        }

        // Preset texts in the site locale, like the payload sends them and
        // the Settings page shows them; labels in the viewer's language.
        $profiles = PostQuality_Admin::blog_profiles();
        $voices   = postquality_voice_presets();
        [ $profile_texts, $voice_texts ] = postquality_in_site_locale( static fn() => [
            array_map( static fn( $p ) => $p['website_context'], PostQuality_Admin::blog_profiles() ),
            array_map( static fn( $p ) => $p['instruction'], postquality_voice_presets() ),
        ] );
        $choices = static fn( array $presets, array $texts ): array => array_map(
            static fn( $key ) => [
                'value' => $key,
                'label' => $presets[ $key ]['label'],
                'text'  => $texts[ $key ] ?? '',
            ],
            array_keys( $presets )
        );
        $voices['custom'] = [ 'label' => __( 'Custom', 'postquality' ) ];

        $state = [
            'steps'         => $steps,
            'complete'      => $complete,
            'connected'     => $connected,
            'first_result'  => $first_result,
            'review_skipped' => $review_skipped,
            'webhook_url'   => (string) $settings['n8n_webhook_url'],
            // Where n8n sends results, for the first review's give-up line.
            'rest_url'      => rest_url(),
            // The Webhook Trigger's per-site path, for the URL field's placeholder.
            'webhook_path'  => postquality_webhook_path(),
            // n8n provisioning, entry 6: the connection (no key), the path
            // the n8n steps take — with a URL saved, how the workflow was
            // made (a hand-made one keeps the manual path, even with a
            // passing key); without one, a stored choice or a failed check,
            // which a passing key outranks (postquality_manual_reason()) — and what
            // provisioning left.
            'n8n'           => $n8n,
            'manual'        => $connected ? ! $provisioned : null !== $reason,
            'manual_reason' => $reason,
            'provisioned'   => $provisioned,
            // Story 71: only a record of the connected instance is removed by the
            // next setup; one of another instance is dropped and its host named.
            'leftovers'     => is_array( $leftovers ) && $left_on === $n8n['base_url'],
            'leftovers_elsewhere' => is_array( $leftovers ) && $left_on !== $n8n['base_url'] ? PostQuality_N8n::host( $left_on ) : '',
            // Story 55: the configuration steps' stored choices and presets.
            'blog_profile'       => (string) $settings['blog_profile'],
            'website_context'    => (string) $settings['website_context'],
            'brand_voice_preset' => (string) $settings['brand_voice_preset'],
            'brand_voice'        => (string) $settings['brand_voice'],
            'profiles'           => $choices( $profiles, $profile_texts ),
            'voice_presets'      => $choices( $voices, $voice_texts ),
        ];
        // The Schedule step's values: Pro build only (ADR 0014).
        if ( postquality_fs()->is__premium_only() ) {
            $state += [
                'cron_enabled'       => ! empty( $settings['cron_enabled'] ),
                'cron_frequency'     => (string) $settings['cron_frequency'],
                'cron_batch_size'    => (int) $settings['cron_batch_size'],
                'cron_min_score'     => (int) $settings['cron_min_score'],
                'cron_max_age_days'  => (int) $settings['cron_max_age_days'],
                'cron_command'       => (string) $settings['cron_command'],
            ];
        }

        if ( postquality_fs()->is__premium_only() ) {
            // Bug 73: whose Application Password Set up the workflow would create — the
            // current user's, by display name; '' where the site offers none (D1).
            $user                               = wp_get_current_user();
            $state['application_password_user'] = wp_is_application_passwords_available_for_user( $user ) ? (string) ( $user->display_name ?? '' ) : '';
        }

        $state += [
            'can_manage_agents'  => current_user_can( 'postquality_manage_agents' ),
            'is_pro'             => PostQuality_Features::is_pro(),
            // Which build runs (story 54): the dialog leaves out the steps
            // the Free template has no node for.
            'build'              => 'free',
        ];
        if ( postquality_fs()->is__premium_only() ) {
            $state['build'] = 'pro';
        }

        return $state;
    }

    public static function get_setup_callback(): WP_REST_Response {
        return new WP_REST_Response( self::setup_state(), 200 );
    }

    /**
     * `{ step, done }` ticks or unticks a configuration step;
     * `{ complete: true }` closes the setup (the dialog's first result);
     * `{ review_skipped: true }` skips the first review (story 172): it needs a
     * saved production URL (else 400), stores the flag and closes the setup;
     * `{ manual: true }` stores the owner's choice to set up n8n by hand
     * ("Set up by hand instead"; a passing key outranks the choice),
     * `{ manual: false }` removes it ("Use the guided setup instead", story
     * 106); any other value is refused. Answers the fresh state. Settings
     * are never touched.
     */
    public static function update_setup_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $progress = self::setup_progress();

        if ( true === $request->get_param( 'complete' ) ) {
            $progress['complete'] = true;
        } elseif ( true === $request->get_param( 'review_skipped' ) ) {
            $settings = postquality_get_settings();
            if ( empty( $settings['n8n_webhook_url'] ) ) {
                return new WP_Error(
                    'pqm_setup_not_connected',
                    __( 'Save the production URL before you skip the first review.', 'postquality' ),
                    [ 'status' => 400 ]
                );
            }
            // A setup already complete (a first result, or an earlier site): nothing to skip, nothing written.
            if ( empty( $progress['complete'] ) ) {
                $progress['complete']       = true;
                $progress['review_skipped'] = true;
            } else {
                return new WP_REST_Response( self::setup_state(), 200 );
            }
        } elseif ( null !== $request->get_param( 'manual' ) ) {
            if ( ! is_bool( $request->get_param( 'manual' ) ) ) {
                return new WP_Error(
                    'pqm_setup_bad_manual',
                    __( 'This choice is not known. Reload the page and try again.', 'postquality' ),
                    [ 'status' => 400 ]
                );
            }
            if ( $request->get_param( 'manual' ) ) {
                $progress['manual'] = true;
            } else {
                unset( $progress['manual'] );
            }
        } else {
            $step = (string) $request->get_param( 'step' );
            if ( ! in_array( $step, self::SETUP_TICKABLE, true ) ) {
                return new WP_Error(
                    'pqm_setup_unknown_step',
                    __( 'This setup step is not known. Reload the page and try again.', 'postquality' ),
                    [ 'status' => 400 ]
                );
            }
            $progress['steps'][ $step ] = (bool) $request->get_param( 'done' );
        }

        update_option( POSTQUALITY_SETUP_OPTION, $progress, false );

        return new WP_REST_Response( self::setup_state(), 200 );
    }

    /**
     * The connect step: save the webhook URL, then ping it — through the
     * same two helpers as the n8n Workflow page's AJAX. A refused URL (empty,
     * n8n test URL) is not stored; a stored URL whose ping fails stays
     * stored, and the dialog shows the cause. A ping that gets through
     * records the replied workflow version (the URL was just saved; a failed
     * ping records the failure, story 67) and answers `outdated` when an
     * older workflow answered: the dialog shows a warning (D2). Every reply
     * carries the page's refreshed `status_html`, the whole body with this
     * reply's message as its first line (story 67: the page's Save and test
     * posts here too). The dialog's steps Set up the workflow and Set up by
     * hand read this ping's record (`steps.connect`, entry 6): a failed one
     * keeps them open.
     */
    public static function setup_connect_callback( WP_REST_Request $request ): WP_REST_Response {
        $url   = (string) $request->get_param( 'webhook_url' );
        $saved = PostQuality_Admin::save_webhook_url( $url );

        if ( is_wp_error( $saved ) ) {
            return self::finish( [ 'saved' => false, 'ping_ok' => false, 'message' => $saved->get_error_message() ], null );
        }

        $ping     = PostQuality_Admin::ping_webhook( esc_url_raw( $url ) );
        $progress = self::setup_progress();
        $progress['steps']['connect'] = $ping['ok'];
        update_option( POSTQUALITY_SETUP_OPTION, $progress, false );

        if ( ! $ping['ok'] ) {
            /* translators: %s: why the test failed and what to check, e.g. "n8n responded with 404. Check the URL…" */
            $message = sprintf( __( 'URL saved, but the test did not pass. %s', 'postquality' ), $ping['message'] );

            return self::finish( [ 'saved' => true, 'ping_ok' => false, 'message' => $message ], $ping );
        }

        return self::finish( [ 'saved' => true, 'ping_ok' => true, 'outdated' => $ping['outdated'], 'message' => $ping['message'] ], $ping );
    }

    /**
     * The configuration steps' save (story 55): a merge-save of the posted
     * keys alone, like save_webhook_url() — sanitize_settings() rebuilds the
     * whole array from a full form post, so it is not called; each key is
     * checked here the way it would sanitize it. Every other postquality_settings key
     * stays as stored. An unknown key or an invalid value refuses the whole
     * request (400, nothing stored); the scheduled-reviews switch needs
     * postquality_manage_agents on a pro site (403), the gate of the Settings form's
     * Automated Reviews section. Answers the fresh setup state.
     */
    public static function setup_settings_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $input = $request->get_json_params();
        $bad   = static fn( string $message ): WP_Error => new WP_Error( 'pqm_setup_bad_setting', $message, [ 'status' => 400 ] );

        if ( ! is_array( $input ) || [] === $input ) {
            return $bad( __( 'Nothing to save. Reload the page and try again.', 'postquality' ) );
        }
        $keys = self::SETUP_SETTING_KEYS;
        if ( postquality_fs()->is__premium_only() ) {
            $keys[] = 'cron_enabled';
        }
        if ( array_diff( array_keys( $input ), $keys ) ) {
            return $bad( __( 'The setup guide cannot change this setting. Reload the page and try again.', 'postquality' ) );
        }
        if ( postquality_fs()->is__premium_only() ) {
            if ( array_key_exists( 'cron_enabled', $input )
                && ! ( current_user_can( 'postquality_manage_agents' ) && PostQuality_Features::is_pro() ) ) {
                return new WP_Error(
                    'pqm_setup_cron_forbidden',
                    __( 'Scheduled reviews need Pro and the right to manage agents. Ask an administrator.', 'postquality' ),
                    [ 'status' => 403 ]
                );
            }
        }

        $clean = [];
        foreach ( $input as $key => $value ) {
            switch ( $key ) {
                case 'blog_profile':
                    $valid = array_keys( PostQuality_Admin::blog_profiles() );
                    break;
                case 'brand_voice_preset':
                    $valid = array_merge( array_keys( postquality_voice_presets() ), [ 'custom' ] );
                    break;
                case 'cron_enabled':
                    $valid = [ true, false ];
                    break;
                default: // website_context, brand_voice: free text.
                    if ( ! is_string( $value ) ) {
                        return $bad( __( 'This text could not be saved. Reload the page and try again.', 'postquality' ) );
                    }
                    $clean[ $key ] = sanitize_textarea_field( $value );
                    continue 2;
            }
            if ( ! in_array( $value, $valid, true ) ) {
                return $bad( __( 'This choice is not known. Reload the page and try again.', 'postquality' ) );
            }
            $clean[ $key ] = $value;
        }

        $settings = get_option( 'postquality_settings', [] );
        $before   = is_array( $settings ) ? $settings : [];
        $settings = array_merge( $before, $clean );
        update_option( 'postquality_settings', $settings );

        // The updated_option hook that reschedules cron is registered for
        // admin requests only; a REST save schedules it itself.
        if ( postquality_fs()->is__premium_only() ) {
            if ( array_key_exists( 'cron_enabled', $clean ) ) {
                PostQuality_Cron::schedule_if_changed( $before, $settings ); // PQM-76
            }
        }

        return new WP_REST_Response( self::setup_state(), 200 );
    }

    /* ─── n8n instance connection (n8n provisioning, entry 1) ───────── */

    /**
     * The stored connection: `{ base_url, key_set, key_hint, probe,
     * connected, … }`, the key itself never (only its last 4 characters).
     * Calls nothing on n8n: the page shows the stored key's last probe,
     * passing or refused (story 74).
     */
    public static function get_n8n_connection_callback(): WP_REST_Response {
        return new WP_REST_Response( PostQuality_N8n::public_state(), 200 );
    }

    /**
     * Probe an instance and store its base URL and key once the probe
     * passes; a failed probe leaves the stored URL and key as they were and,
     * when it offers the manual path, records its cause (PostQuality_N8n::record_failure()).
     * A refusal of the stored key on the stored address (cause `key` or
     * `scoped`) also replaces its probe (story 74, D1: a timeout or a 500
     * keeps the passing one; D2: a new key refused changes nothing stored).
     * Without `api_key`, the stored key re-runs the probe (Check again) —
     * for the stored address only, so a new address never receives it.
     * Answers the stored state with `probe` = this run's result.
     */
    public static function connect_n8n_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $stored = PostQuality_N8n::connection();
        $url    = sanitize_text_field( (string) ( $request->get_param( 'base_url' ) ?? $stored['base_url'] ) );
        $key    = sanitize_text_field( (string) $request->get_param( 'api_key' ) );
        $origin = PostQuality_N8n::origin( $url );

        if ( '' === $key && ! is_wp_error( $origin ) ) {
            if ( '' === $stored['api_key'] || $origin !== $stored['base_url'] ) {
                return new WP_Error(
                    'pqm_n8n_key_required',
                    __( 'Enter an n8n API key for this address. Create one in n8n under Settings → n8n API.', 'postquality' ),
                    [ 'status' => 400 ]
                );
            }
            $key = $stored['api_key'];
        }

        $probe = PostQuality_N8n::probe( $url, $key );
        if ( $probe['ok'] ) {
            PostQuality_N8n::save( $origin, $key, $probe );
        } else {
            // Entry 2: the Set up by hand section states the cause after a reload.
            PostQuality_N8n::record_failure( $probe );
            if ( in_array( $probe['cause'], [ 'key', 'scoped' ], true ) && $key === $stored['api_key'] && $origin === $stored['base_url'] ) {
                PostQuality_N8n::record_refusal( $probe );
            }
        }

        return new WP_REST_Response( [ 'probe' => $probe ] + PostQuality_N8n::public_state(), 200 );
    }

    /** Forget: the key, its probe and a recorded failure go, the base URL stays. Nothing changes on n8n. */
    public static function forget_n8n_callback(): WP_REST_Response {
        PostQuality_N8n::forget();

        return new WP_REST_Response( PostQuality_N8n::public_state(), 200 );
    }

    /**
     * Start over (story 71): PostQuality_N8n::start_over() clears the setup map,
     * the saved webhook URL and the version report, revokes the Pro build's
     * Application Password and, with `remove_from_n8n`, removes the map's
     * objects from n8n by id. Answers the n8n Instance section's state plus
     * `message` (what was removed, and whether n8n kept some of it) and its
     * `tone` ('success', or 'warning' when n8n kept some): the island asks
     * the page to re-read its body, which writes the message as its outcome
     * line (bug 143; a swap from inside the island would unmount it under
     * its own Modal). A refusal answers its error.
     */
    public static function start_over_n8n_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $result = PostQuality_N8n::start_over( (bool) $request->get_param( 'remove_from_n8n' ) );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        $tone = 'success';
        if ( $result['left'] ) {
            $tone    = 'warning';
            $message = __( 'The setup was removed here. Some of it is still in n8n: the next setup removes it first.', 'postquality' );
        } elseif ( $result['removed'] ) {
            $message = __( 'The setup was removed here and in n8n. Set n8n up again when you are ready.', 'postquality' );
        } else {
            $message = __( 'The setup was removed here. Your workflow and credentials stay in n8n.', 'postquality' );
        }
        $message = self::dropped_leftovers_prefix( (string) ( $result['dropped_leftovers'] ?? '' ) ) . $message;

        return new WP_REST_Response( PostQuality_N8n::public_state() + [ 'message' => $message, 'tone' => $tone ], 200 );
    }

    /**
     * Story 71: a leftovers record of another instance was dropped, not
     * removed (provisioning) or replaced by this instance's remainder (Start
     * over) — the owner removes those objects there. The sentence plus a
     * space, to go before a reply's message; '' when no host was dropped.
     */
    private static function dropped_leftovers_prefix( string $host ): string {
        if ( '' === $host ) {
            return '';
        }

        return sprintf(
            /* translators: %s: the n8n instance's host, e.g. "old.example.com" */
            __( 'An earlier setup left a workflow or credentials on %s. The plugin does not touch another instance: remove them there by hand.', 'postquality' ),
            $host
        ) . ' ';
    }

    /**
     * Provision the connected instance (PostQuality_N8n::provision()), then the
     * connect step's flow: save the production webhook URL — the connected
     * origin + /webhook/ + postquality_webhook_path(), as the n8n public API exposes
     * no webhook base — ping it, record the replied version. The Anthropic
     * key is passed on and never echoed. The ping goes through
     * ping_after_activation(): a 404 right after activation is usually n8n
     * still publishing (bug 80), and a late callback is usually the new
     * workflow's slow first run (bug 138), so each is retried before it
     * counts. A failed
     * ping keeps everything: n8n may serve webhooks on another address than
     * its editor (WEBHOOK_URL), so the reply points to pasting the Webhook
     * Trigger's production URL.
     * Answers `{ provisioned, ping_ok, workflow_id, webhook_url, message }`
     * (`webhook_url`: the URL just saved, which the wizard shows), plus the
     * page's refreshed `status_html` when the ping passed (entry 6), and on the
     * Pro build `rewrite_ready` (false when no WordPress credential was
     * created, D1: the Rewrite node then goes without a credential, bug 113).
     */
    public static function provision_n8n_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $setup = PostQuality_N8n::provision( sanitize_text_field( (string) $request->get_param( 'anthropic_key' ) ) );
        if ( is_wp_error( $setup ) ) {
            return $setup;
        }
        // Story 71: the host whose leftovers the run dropped without a call, on the returned map only.
        $dropped = (string) ( $setup['dropped_leftovers'] ?? '' );
        unset( $setup['dropped_leftovers'] );

        $url   = PostQuality_N8n::connection()['base_url'] . '/webhook/' . $setup['path'];
        $saved = PostQuality_Admin::save_webhook_url( $url );
        $ping  = is_wp_error( $saved )
            ? [ 'ok' => false, 'message' => $saved->get_error_message() ]
            : self::ping_after_activation( esc_url_raw( $url ) );
        $progress = self::setup_progress();
        $progress['steps']['connect'] = $ping['ok'];
        update_option( POSTQUALITY_SETUP_OPTION, $progress, false );

        $reply = [
            'provisioned' => true,
            'ping_ok'     => $ping['ok'],
            'workflow_id' => $setup['workflow_id'],
            'webhook_url' => $url,
            'message'     => $ping['ok'] ? $ping['message'] : self::ping_failed_sentence( $ping ),
        ];
        if ( ! $ping['ok'] && 404 === ( $ping['code'] ?? 0 ) ) {
            // The page's "needs attention" says the same as the dialog, not the Test button's 404 line.
            postquality_record_workflow_failure( $reply['message'] );
        }
        if ( postquality_fs()->is__premium_only() ) {
            $reply['rewrite_ready'] = isset( $setup['credentials']['wordpress'] );
            if ( ! $reply['rewrite_ready'] ) {
                $reply['message'] .= ' ' . __( 'Application Passwords are turned off on this site, so no WordPress credential was created. Usually the site does not run on HTTPS; sometimes a security plugin turns them off. Rewrite stays off until Application Passwords are available and a WordPress credential is added in n8n on the Update WP Post (Rewrite) node.', 'postquality' );
            }
        }
        $reply['message'] = self::dropped_leftovers_prefix( $dropped ) . $reply['message'];

        return self::finish( $reply, $ping );
    }

    /**
     * The ping that follows an activation (bug 80, D3): n8n may still be
     * publishing the workflow when the activate reply returns, so a ping sent
     * at once can meet a 404 that is nobody's fault — see
     * memory/n8n-provisioning.md (publication outbox finding, 2026-10-20).
     * An updated webhook can also go on answering from the version it
     * replaced until n8n has switched (bug 99; memory/n8n-provisioning.md,
     * the 2026-11-05 source read). And the first run of a just-published
     * workflow can be slow enough that its callback lands after
     * PostQuality_Admin::PING_WAIT (bug 138: 8.2 s on n8n 2.48.5, later runs
     * 0.1–0.2 s; memory/n8n-provisioning.md). So a 404, a passing answer
     * from an older template (answered_older()) and a late callback
     * (`callback` `none`) are retried, up to PROVISION_PINGS pings 2 s apart
     * (filter `postquality_provision_ping_retry_wait`; the harness sets 0);
     * every other answer, pass or fail, counts the first time — a refused
     * callback too (a wrong token is not slowness). A late callback of an
     * earlier try meets a replaced pending id and is answered 404
     * (ping_callback()). Provisioning and the update (bug 84;
     * memory/n8n-provisioning.md) are the callers that just published
     * something: the Test button, POST /setup/connect and the rotation (a
     * credential only) ping once.
     * Ceiling: at the current version every try waits for its callback
     * (ping_reply()), so a site n8n cannot call back waits about
     * 3 × 8 s + 2 × 2 s ≈ 28 s before the callback sentence.
     */
    private static function ping_after_activation( string $url ): array {
        for ( $attempt = 1; ; $attempt++ ) {
            // The workflow was just created or updated: a 404 here is the window, never a gone workflow (story 71, no read).
            $ping   = PostQuality_Admin::ping_webhook( $url, true, false );
            $window = 404 === ( $ping['code'] ?? 0 ) || 'none' === ( $ping['callback'] ?? '' ) || self::answered_older( $ping );
            if ( ! $window || $attempt >= self::PROVISION_PINGS ) {
                return $ping;
            }
            sleep( max( 0, (int) apply_filters( 'postquality_provision_ping_retry_wait', 2 ) ) );
        }
    }

    /**
     * Whether the ping passed with an answer from an older template than
     * this build's (bug 99): a version below POSTQUALITY_WORKFLOW_VERSION
     * or, on the Pro build, the Free variant; since PQM-58 also this version
     * built from a lower template revision (the update of an optional fix
     * meets the same window). Never the ping's `outdated`, which a
     * mis-wiring sets too (PostQuality_Admin::diagnosed()).
     */
    private static function answered_older( array $ping ): bool {
        if ( ! $ping['ok'] ) {
            return false;
        }
        if ( $ping['version'] < POSTQUALITY_WORKFLOW_VERSION ) {
            return true;
        }
        if ( POSTQUALITY_WORKFLOW_VERSION === $ping['version'] && ( $ping['revision'] ?? 0 ) < POSTQUALITY_WORKFLOW_REVISION ) {
            return true;
        }
        if ( postquality_fs()->is__premium_only() ) {
            if ( 'free' === ( $ping['variant'] ?? '' ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * What the dialog says when the ping after provisioning did not get
     * through. A 404 that outlasted the retries: the workflow is active, its
     * webhook did not answer yet, so Test again first and the editor-address
     * hint second (bug 80). Anything else: the ping's own sentence, then the
     * hint — unless the ping got through and its callback failed (story 2,
     * `callback` refused or none): the address was right, so no hint.
     */
    private static function ping_failed_sentence( array $ping ): string {
        if ( 404 === ( $ping['code'] ?? 0 ) ) {
            return __( 'Your workflow is set up and active in n8n, but its webhook did not answer yet (n8n responded with 404). Give n8n a moment, then press Test again on the n8n Workflow page. If it keeps answering 404, your n8n may serve webhooks on another address than its editor: copy the production URL from the Webhook Trigger in n8n and paste it as the n8n Webhook URL.', 'postquality' );
        }
        if ( isset( $ping['callback'] ) ) {
            /* translators: %s: why the callback failed and what to fix, e.g. "n8n reached this site, but the callback was refused…" */
            return sprintf( __( 'Your workflow is set up and active in n8n, but the test did not pass. %s', 'postquality' ), $ping['message'] );
        }

        return sprintf(
            /* translators: %s: why the ping failed and what to check, e.g. "n8n refused the webhook credential (HTTP 401)…" */
            __( 'Your workflow is set up and active in n8n, but the test did not pass. %s If your n8n serves webhooks on another address than its editor, copy the production URL from the Webhook Trigger in n8n and paste it as the n8n Webhook URL.', 'postquality' ),
            $ping['message']
        );
    }

    /**
     * The tail every pinging reply shares (story 77): the answered version
     * recorded when the ping got through, the page's refreshed body with the
     * message first (entry 6; story 67) in tone(), 200. `$ping` is null when
     * no ping was sent (the URL could not be saved) or its answer is not the
     * result (bug 99: an update n8n is still switching to).
     */
    private static function finish( array $reply, ?array $ping ): WP_REST_Response {
        if ( $ping && $ping['ok'] ) {
            postquality_record_workflow_version( $ping['version'], 'test', $ping['variant'], $ping['miswired'] ?? null, $ping['revision'] ?? 0 );
        }
        $reply['status_html'] = PostQuality_Admin::render_workflow_body( $reply['message'], self::tone( $reply ) );

        return new WP_REST_Response( $reply, 200 );
    }

    /**
     * The outcome line's tone for a reply that pinged (story 67): an error
     * when the ping did not get through, a warning when the workflow answered
     * older, mis-wired or as the Free variant, or without Rewrite; success otherwise.
     */
    private static function tone( array $reply ): string {
        if ( empty( $reply['ping_ok'] ) ) {
            return 'error';
        }

        return ! empty( $reply['outdated'] ) || ( isset( $reply['rewrite_ready'] ) && ! $reply['rewrite_ready'] ) ? 'warning' : 'success';
    }

    /* ─── Adoption of a hand-made workflow (n8n provisioning, entry 8) ─ */

    /**
     * What the plugin would manage (PostQuality_N8n::propose_adoption()): the
     * workflow at the saved webhook URL and its credentials by name. One GET
     * on n8n, nothing stored. On the Pro build `rewrite_ready` says whether
     * the node saving a rewrite carries a credential (D2).
     */
    public static function get_n8n_adoption_callback(): WP_REST_Response|WP_Error {
        $proposal = PostQuality_N8n::propose_adoption();
        if ( is_wp_error( $proposal ) ) {
            return $proposal;
        }
        if ( postquality_fs()->is__premium_only() ) {
            $proposal['rewrite_ready'] = isset( $proposal['credentials']['wordpress'] );
        }

        return new WP_REST_Response( $proposal, 200 );
    }

    /**
     * The owner's confirm: store the setup map of the workflow shown
     * (PostQuality_N8n::adopt(), which reads n8n again and refuses a changed one).
     * Answers the n8n Instance section's state, plus `rewrite_ready` on Pro.
     */
    public static function adopt_n8n_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $setup = PostQuality_N8n::adopt( sanitize_text_field( (string) $request->get_param( 'workflow_id' ) ) );
        if ( is_wp_error( $setup ) ) {
            return $setup;
        }
        $reply = PostQuality_N8n::public_state();
        if ( postquality_fs()->is__premium_only() ) {
            $reply['rewrite_ready'] = isset( $setup['credentials']['wordpress'] );
        }

        return new WP_REST_Response( $reply, 200 );
    }

    /* ─── Webhook token rotation (n8n provisioning, entry 10) ────────── */

    /**
     * Rotate the webhook token: PostQuality_N8n::rotate_token() writes a new one
     * into the setup map's webhook credential in n8n, then the one-key save
     * here, then a ping of the saved URL with it, which proves the pair (no
     * diagnosis read: the PATCH stays the one n8n API call). A refused
     * rotation answers its error, nothing written. The return path needs
     * nothing: the workflow sends back the token of the payload it got.
     * Answers `{ rotated, ping_ok, outdated, message, status_html }`: the
     * page's refreshed body with the message first (story 67; the version
     * recorded when the ping passed, the failure otherwise, as provisioning
     * does). The token itself is in no reply field: the body shows the
     * page's own token row, which the saving page already carries.
     */
    public static function rotate_n8n_token_callback(): WP_REST_Response|WP_Error {
        $token = PostQuality_N8n::rotate_token();
        if ( is_wp_error( $token ) ) {
            return self::with_body( $token );
        }
        PostQuality_Admin::save_webhook_token( $token );

        $ping = PostQuality_Admin::ping_webhook( (string) postquality_get_settings()['n8n_webhook_url'], false );
        if ( $ping['ok'] ) {
            /* translators: %s: the test ping's message, e.g. "Ping OK — this site reaches n8n…" */
            $message = sprintf( __( 'Token rotated. %s', 'postquality' ), $ping['message'] );
        } elseif ( ! empty( $ping['refused'] ) ) {
            // n8n holds the new token in the map's credential: a refusal means the trigger carries another one.
            $message = __( 'The token was rotated in n8n and saved here. n8n still refused the test ping: your Webhook Trigger uses another credential than the one the plugin manages. In n8n, pick that credential on the Webhook Trigger, publish the workflow, then send a test ping.', 'postquality' );
        } else {
            /* translators: %s: why the ping failed and what to check, e.g. "n8n responded with 404. Check the URL…" */
            $message = sprintf( __( 'The token was rotated in n8n and saved here. %s', 'postquality' ), $ping['message'] );
        }

        return self::finish( [ 'rotated' => true, 'ping_ok' => $ping['ok'], 'outdated' => $ping['outdated'], 'message' => $message ], $ping );
    }

    /* ─── One-click workflow update (n8n provisioning, entry 9) ──────── */

    /**
     * Update the managed workflow to the bundled template:
     * PostQuality_N8n::update_workflow() reads it once and PUTs the build's template
     * onto it (credentials and path kept), then the ping of the saved URL
     * (a 404, an answer from the replaced version or a late callback
     * retried, ping_after_activation()), its diagnosis included, proves the new
     * version answers. A passed update forgets the stored report, as a
     * template serve does. When the last ping still answers from an older
     * template, n8n has not switched yet (bug 99): the message says so and
     * nothing is recorded, so the page reads "Saved, not checked yet." with
     * Test the connection. A refused update answers its error, nothing
     * written but, on the Pro build, a WordPress credential the update
     * created before n8n refused the PUT (bug 113: kept in the map for the
     * next try). Answers `{ updated, ping_ok, outdated, message, status_html }`:
     * the page's refreshed body with the message first (story 67; the
     * version recorded when the ping passed, the failure otherwise, as the
     * rotation does) and, on the Pro build, `rewrite_ready` (false when the
     * map still has no WordPress credential, i.e. no Application Passwords
     * for this user: that node goes without a credential, D1).
     */
    public static function update_n8n_workflow_callback(): WP_REST_Response|WP_Error {
        $setup = PostQuality_N8n::update_workflow();
        if ( is_wp_error( $setup ) ) {
            return self::with_body( $setup );
        }
        // n8n holds the new version now: the last report no longer says what
        // runs there, so the page shows "not checked yet" until a ping.
        delete_option( 'postquality_workflow_version_seen' );

        // The PUT just passed: a 404, or the replaced version answering, is the publication window, and a late callback the
        // new version's slow first run (bugs 84, 99 and 138, memory/n8n-provisioning.md), retried like provisioning's, never a
        // gone workflow (story 71, no read).
        $ping      = self::ping_after_activation( (string) postquality_get_settings()['n8n_webhook_url'] );
        $switching = self::answered_older( $ping );
        if ( $switching ) {
            $message = __( 'Workflow updated. n8n is still switching to the new version: press Test the connection in a few seconds.', 'postquality' );
            // Not the update's result, and neither is a 404 an earlier try recorded: the workflow answers.
            delete_option( 'postquality_workflow_version_seen' );
        } else {
            if ( $ping['ok'] ) {
                /* translators: %s: the test ping's message, e.g. "Ping OK — this site reaches n8n…" */
                $format = __( 'Workflow updated. %s', 'postquality' );
            } else {
                /* translators: %s: why the ping failed and what to check, e.g. "n8n responded with 404. Check the URL…" */
                $format = __( 'The workflow was updated in n8n. %s', 'postquality' );
            }
            $message = sprintf( $format, $ping['message'] );
        }

        $reply = [ 'updated' => true, 'ping_ok' => $ping['ok'], 'outdated' => $ping['outdated'], 'message' => $message ];
        if ( postquality_fs()->is__premium_only() ) {
            $reply['rewrite_ready'] = isset( $setup['credentials']['wordpress'] );
            if ( ! $reply['rewrite_ready'] ) {
                $reply['message'] .= ' ' . __( 'Rewrite stays off until a WordPress credential is set in n8n on the Update WP Post (Rewrite) node.', 'postquality' );
            }
        }
        return self::finish( $reply, $switching ? null : $ping );
    }

    /**
     * A refused managed action (Rotate, Update) with the page's body in its
     * data (story 74, D4): the refusal as the outcome line, the state as it
     * is now — a refused key recorded on the way takes Rotate and Update
     * off the page at once. pqm-admin.js swaps it on an error reply too.
     */
    private static function with_body( WP_Error $error ): WP_Error {
        $error->add_data( (array) $error->get_error_data() + [ 'status_html' => PostQuality_Admin::render_workflow_body( $error->get_error_message(), 'error' ) ] );

        return $error;
    }
}
