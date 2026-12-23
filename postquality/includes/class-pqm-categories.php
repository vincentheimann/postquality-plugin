<?php
/**
 * The Categories pass (PQM-40): proposals only, Pro build only.
 *
 * A person who may edit categories gives a category the names that point to
 * it (term meta `postquality_names`, one name per line). A pass, run in PHP
 * on the site, reads the published posts in batches and stores, per post, the
 * categories it does not have yet whose names it contains. It calls no AI and
 * no n8n workflow (nothing leaves the site), costs nothing, and changes no
 * post, term or term relationship: its only writes are rows of the plugin's
 * own reviews table.
 *
 * Storage, no schema change (the rows of `postquality_reviews`):
 *  - a proposal row: post_id = the post, command `categories`, status
 *    `proposed`, score 0, reviewed_at = the pass's start (UTC), result_data =
 *    { proposals: [ { term_id, names: [ { name, where: { title, headings,
 *    text } } ], reason } ], rejected: [ term id ] }. The latest row of a post
 *    is the highest id (bug 137). A post read before gets a new row on every
 *    later pass, even with no match, so the list, which shows each post's
 *    latest row, drops a proposal that no longer matches (PQM-63, criterion 7;
 *    `rejected` is carried forward for the same story).
 *  - a marker row: post_id 0, command `categories`, status `pass`, score 0,
 *    reviewed_at = the pass's start, result_data = { kind, read, not_read,
 *    with_proposals }; one per complete pass, none for an interrupted one
 *    (PQM-64, criterion 1). Every reader of the table leaves `categories`
 *    rows out (PostQuality_DB), the marker included.
 *
 * Whole file: listed in the main file's `@fs_premium_only` header; every
 * caller sits in an `is__premium_only()` block (ADR 0014).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PostQuality_Categories {

    /** Term meta: the names that point to a category. The uninstall deletes it for every term. */
    const META_KEY = 'postquality_names';

    /** The command of the rows this pass writes; the registry of PostQuality_Features does not know it, so /trigger-review refuses it. */
    const COMMAND = 'categories';

    /** Posts read per request. */
    const BATCH_SIZE = 25;

    /** Seconds a request may spend reading posts before it hands the rest back to the screen. */
    const TIME_BUDGET = 10;

    /** Most names a category may carry, and the longest one: the regex work stays bounded. */
    const MAX_NAMES       = 50;
    const MAX_NAME_LENGTH = 100;

    /** Seconds in which a pass's start time is still accepted for its marker (24 hours; a literal: the harness worlds do not define DAY_IN_SECONDS). */
    const START_WINDOW = 86400;

    /** Rows scanned per chunk and chunks per request when listing. */
    const LIST_CHUNK  = 100;
    const LIST_CHUNKS = 10;

    const NONCE_ACTION = 'postquality_category_names';
    const NONCE_FIELD  = 'postquality_names_nonce';
    const PAGE_SLUG    = 'postquality-categories';

    /** The built screen's folder inside admin/build/ (listed in the main file's @fs_premium_only header: the Free build holds no trace of it). */
    const BUILD_DIR = 'admin/build/pro/';

    /** Test seam: a callable returning the time in seconds (microtime(true) when null). */
    public static $clock = null;

    private static ?string $page_hook = null;

    /** @var array<string,string> name => pattern, per request. */
    private static array $patterns = [];

    public static function register_hooks(): void {
        add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
        if ( is_admin() ) {
            add_action( 'category_add_form_fields', [ __CLASS__, 'render_add_field' ] );
            add_action( 'category_edit_form_fields', [ __CLASS__, 'render_edit_field' ] );
            add_action( 'created_category', [ __CLASS__, 'save_names' ] );
            add_action( 'edited_category', [ __CLASS__, 'save_names' ] );
            add_action( 'admin_menu', [ __CLASS__, 'register_page' ], 11 );
            add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ], 20 ); // After PostQuality_Admin's, whose Settings assets it takes off this page.
        }
    }

    /* ─── Names of a category ────────────────────────────────────────── */

    /**
     * One name per line in, clean names out: tags stripped, spaces collapsed,
     * empty lines and repeats dropped, at most MAX_NAMES of MAX_NAME_LENGTH
     * characters.
     *
     * @return string[]
     */
    public static function sanitize_names( $raw ): array {
        $lines = preg_split( '/\R/u', (string) wp_check_invalid_utf8( (string) $raw ) ) ?: [];
        $names = [];
        $seen  = [];
        foreach ( $lines as $line ) {
            $name = trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( $line ) ) );
            if ( '' === $name ) {
                continue;
            }
            if ( preg_match( '/^.{1,' . self::MAX_NAME_LENGTH . '}/su', $name, $cut ) ) {
                $name = $cut[0];
            }
            $key = strtolower( $name );
            if ( isset( $seen[ $key ] ) ) {
                continue;
            }
            $seen[ $key ] = true;
            $names[]      = $name;
            if ( count( $names ) >= self::MAX_NAMES ) {
                break;
            }
        }

        return $names;
    }

    public static function render_add_field(): void {
        if ( ! PostQuality_Features::is_pro() ) {
            return; // The field is Pro's, as the pass: a site without a valid license neither sees nor saves it.
        }
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
        ?>
        <div class="form-field term-postquality-names-wrap">
            <label for="postquality-names"><?php esc_html_e( 'PostQuality names', 'postquality' ); ?></label>
            <textarea name="postquality_names" id="postquality-names" rows="5" cols="40"></textarea>
            <p><?php echo esc_html( self::help_text() ); ?></p>
        </div>
        <?php
    }

    /** @param object $term The category being edited. */
    public static function render_edit_field( $term ): void {
        if ( ! PostQuality_Features::is_pro() ) {
            return;
        }
        $value = (string) get_term_meta( (int) $term->term_id, self::META_KEY, true );
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
        ?>
        <tr class="form-field term-postquality-names-wrap">
            <th scope="row"><label for="postquality-names"><?php esc_html_e( 'PostQuality names', 'postquality' ); ?></label></th>
            <td>
                <textarea name="postquality_names" id="postquality-names" rows="5" cols="40"><?php echo esc_textarea( $value ); ?></textarea>
                <p class="description"><?php echo esc_html( self::help_text() ); ?></p>
            </td>
        </tr>
        <?php
    }

    private static function help_text(): string {
        return sprintf(
            /* translators: 1: most names, 2: longest name in characters */
            __( 'One name per line, with the variants written out: a product name with and without a space, singular and plural, "and" and "&". The Categories pass proposes this category for posts that contain one of them. Up to %1$d names of %2$d characters.', 'postquality' ),
            self::MAX_NAMES,
            self::MAX_NAME_LENGTH
        );
    }

    /**
     * Save the field of the add and edit screens. Refused without the nonce
     * of the form or without `manage_categories`; a request that does not
     * carry the field (Quick Edit, the REST API, an import) leaves the names
     * as they are.
     */
    public static function save_names( $term_id ): void {
        $nonce = isset( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';
        if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! isset( $_POST['postquality_names'] ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_categories' ) || ! PostQuality_Features::is_pro() ) {
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_names() sanitizes every line.
        $names = self::sanitize_names( wp_unslash( $_POST['postquality_names'] ) );
        if ( $names ) {
            update_term_meta( (int) $term_id, self::META_KEY, wp_slash( implode( "\n", $names ) ) );
        } else {
            delete_term_meta( (int) $term_id, self::META_KEY );
        }
    }

    /**
     * The categories that have names, as term id => [ 'name' => the category's name, 'names' => string[] ].
     * A category with no names is not in the pass.
     */
    public static function terms_with_names(): array {
        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A few categories carry names.
        $terms = get_terms( [
            'taxonomy'     => 'category',
            'hide_empty'   => false,
            'meta_key'     => self::META_KEY,
            'meta_compare' => 'EXISTS',
        ] );
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
            return [];
        }

        $out = [];
        foreach ( $terms as $term ) {
            $names = self::sanitize_names( (string) get_term_meta( (int) $term->term_id, self::META_KEY, true ) );
            if ( $names ) {
                $out[ (int) $term->term_id ] = [ 'name' => (string) $term->name, 'names' => $names ];
            }
        }

        return $out;
    }

    /* ─── Matching ───────────────────────────────────────────────────── */

    /**
     * The pattern of one name: a whole word (Unicode-aware, no letter,
     * combining mark, digit or underscore touching either end: "cafe" is not
     * found in a decomposed "café"), any case, and a space of the name
     * stands for any run of white space. No stemming: the person writes the
     * variants.
     */
    private static function pattern_for( string $name ): string {
        if ( ! isset( self::$patterns[ $name ] ) ) {
            $pieces = array_map(
                static fn( string $piece ): string => preg_quote( $piece, '/' ),
                preg_split( '/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY ) ?: [ $name ]
            );
            self::$patterns[ $name ] = '/(?<![\p{L}\p{M}\p{N}_])' . implode( '[\s\x{00A0}]+', $pieces ) . '(?![\p{L}\p{M}\p{N}_])/iu';
        }

        return self::$patterns[ $name ];
    }

    /** How many times $name occurs in $haystack (0 when nothing, false when the text cannot be read). */
    private static function count_in( string $name, string $haystack ): int|false {
        if ( '' === $haystack ) {
            return 0;
        }
        $count = preg_match_all( self::pattern_for( $name ), $haystack );

        return false === $count ? false : $count;
    }

    /** HTML to plain text: a block tag is a space ("</h2><p>" must not join two words); an inline tag is not ("Word<b>Press</b>" is one word). */
    private static function plain( string $html ): string {
        $html = (string) preg_replace( '#</?(?:p|div|h[1-6]|li|ul|ol|br|tr|td|th|table|blockquote|figure|figcaption|section|article|pre|hr)\b[^>]*>#i', ' ', $html );

        return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    }

    /**
     * The three places a name is looked for: the title, the headings (h1 to
     * h6 of the content) and the text (the content with shortcodes and HTML
     * removed). Null when a part is not valid UTF-8 and cannot be read.
     *
     * @return array{title:string,headings:string[],text:string}|null
     */
    public static function places( string $title, string $content ): ?array {
        if ( 1 !== preg_match( '//u', $title ) || 1 !== preg_match( '//u', $content ) ) {
            return null;
        }
        $headings = [];
        if ( preg_match_all( '#<h[1-6]\b[^>]*>(.*?)</h[1-6]>#is', $content, $found ) ) {
            foreach ( $found[1] as $inner ) {
                $text = self::plain( $inner );
                if ( '' !== $text ) {
                    $headings[] = $text;
                }
            }
        }

        return [
            'title'    => self::plain( $title ),
            'headings' => $headings,
            'text'     => self::plain( strip_shortcodes( $content ) ),
        ];
    }

    /**
     * The proposals for one post: for every category that has names and that
     * the post does not have, the names found, where and how often, and a
     * reason. Null when the post's text cannot be read.
     *
     * @param array<int,array{name:string,names:string[]}> $terms     Categories with names.
     * @param int[]                                        $have      The post's category ids.
     * @param int[]                                        $rejected  Category ids not to propose again (PQM-63).
     * @return array[]|null
     */
    public static function find_proposals( string $title, string $content, array $terms, array $have, array $rejected = [] ): ?array {
        $places = self::places( $title, $content );
        if ( null === $places ) {
            return null;
        }
        $headings_text = implode( ' | ', $places['headings'] ); // A name never spans two headings: the bar is no white space.

        $proposals = [];
        foreach ( $terms as $term_id => $term ) {
            if ( in_array( $term_id, $have, true ) || in_array( $term_id, $rejected, true ) ) {
                continue;
            }
            $found = [];
            foreach ( $term['names'] as $name ) {
                $where = [
                    'title'    => self::count_in( $name, $places['title'] ),
                    'headings' => self::count_in( $name, $headings_text ),
                    'text'     => self::count_in( $name, $places['text'] ),
                ];
                if ( in_array( false, $where, true ) ) {
                    return null;
                }
                $where = array_filter( $where );
                if ( $where ) {
                    $found[] = [ 'name' => $name, 'where' => $where ];
                }
            }
            if ( $found ) {
                $proposals[] = [
                    'term_id' => (int) $term_id,
                    'names'   => $found,
                    'reason'  => self::reason( $found ),
                ];
            }
        }

        return $proposals;
    }

    /** One line: name X found in the title and twice in the text. */
    private static function reason( array $found ): string {
        $lines = [];
        foreach ( array_slice( $found, 0, 2 ) as $hit ) {
            $parts = [];
            if ( isset( $hit['where']['title'] ) ) {
                $parts[] = __( 'the title', 'postquality' );
            }
            if ( isset( $hit['where']['headings'] ) ) {
                /* translators: %d: how many headings */
                $parts[] = sprintf( _n( '%d heading', '%d headings', $hit['where']['headings'], 'postquality' ), $hit['where']['headings'] );
            }
            if ( isset( $hit['where']['text'] ) ) {
                /* translators: %d: how many times */
                $parts[] = sprintf( _n( '%d time in the text', '%d times in the text', $hit['where']['text'], 'postquality' ), $hit['where']['text'] );
            }
            $last = array_pop( $parts );
            $list = $parts ? implode( ', ', $parts ) . ' ' . __( 'and', 'postquality' ) . ' ' . $last : $last;
            /* translators: 1: a name, 2: where it was found, like "the title and 2 times in the text" */
            $lines[] = sprintf( __( '"%1$s" found in %2$s', 'postquality' ), $hit['name'], $list );
        }
        $reason = implode( '; ', $lines );
        if ( count( $found ) > 2 ) {
            /* translators: %d: how many more names */
            $reason .= sprintf( _n( '; %d more name', '; %d more names', count( $found ) - 2, 'postquality' ), count( $found ) - 2 );
        }

        return $reason;
    }

    /* ─── Permissions ────────────────────────────────────────────────── */

    /** Running a pass: Pro, and the capability of the other Pro actions. */
    public static function check_run_pass(): bool {
        return PostQuality_Features::is_pro() && current_user_can( 'postquality_run_paid_agents' );
    }

    /** Reading the list: Pro, and the capability to view reviews; each row is then cut by `edit_post`. */
    public static function check_view_proposals(): bool {
        return PostQuality_Features::is_pro() && current_user_can( 'postquality_view_reviews' );
    }

    /* ─── Routes ─────────────────────────────────────────────────────── */

    public static function register_routes(): void {
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/categories/pass', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'pass_callback' ],
            'permission_callback' => [ __CLASS__, 'check_run_pass' ],
            'args'                => [
                'after_id'   => [ 'type' => 'integer' ],
                'only'       => [ 'type' => 'array' ],
                'started_at' => [ 'type' => 'string' ],
                'totals'     => [ 'type' => 'object' ],
            ],
        ] );
        register_rest_route( POSTQUALITY_REST_NAMESPACE, '/categories/proposals', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ __CLASS__, 'proposals_callback' ],
            'permission_callback' => [ __CLASS__, 'check_view_proposals' ],
            'args'                => [
                'term_id'   => [ 'type' => 'integer' ],
                'before_id' => [ 'type' => 'integer' ],
                'per_page'  => [ 'type' => 'integer' ],
            ],
        ] );
    }

    private static function now(): float {
        return self::$clock ? (float) call_user_func( self::$clock ) : microtime( true );
    }

    /**
     * A pass's start time as the screen sends it back: a UTC `Y-m-d H:i:s`
     * that lies in the past 24 hours. Null when it does not.
     */
    private static function valid_start( string $started_at ): ?string {
        $date = DateTime::createFromFormat( 'Y-m-d H:i:s', $started_at, new DateTimeZone( 'UTC' ) );
        if ( ! $date || $date->format( 'Y-m-d H:i:s' ) !== $started_at ) {
            return null;
        }
        $age = time() - $date->getTimestamp();

        return ( $age >= 0 && $age <= self::START_WINDOW ) ? $started_at : null;
    }

    /**
     * POST /categories/pass: one batch of a pass. `after_id` 0 starts a pass
     * (the answer gives its `started_at`, which the screen sends back with
     * every next batch); `only` re-reads just those posts ("Run again for the
     * posts not read"), BATCH_SIZE at a time: the ids not reached come back as
     * `rest`, which the screen sends next, and that run is done only when
     * `rest` is empty. The last batch of a pass in which every post was read
     * ends it with the marker row; `totals` are the screen's running counts,
     * kept in the marker as information.
     */
    public static function pass_callback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $after_id = absint( $request->get_param( 'after_id' ) );
        $only_all = array_values( array_unique( array_filter( array_map( 'absint', (array) $request->get_param( 'only' ) ) ) ) );
        sort( $only_all );
        $only     = array_slice( $only_all, 0, self::BATCH_SIZE );
        $given    = sanitize_text_field( (string) $request->get_param( 'started_at' ) );
        $totals   = (array) $request->get_param( 'totals' );
        $before   = [
            'read'           => absint( $totals['read'] ?? 0 ),
            'not_read'       => absint( $totals['not_read'] ?? 0 ),
            'with_proposals' => absint( $totals['with_proposals'] ?? 0 ),
        ];

        if ( '' === $given ) {
            if ( $after_id > 0 || $only ) {
                return new WP_Error( 'pqm_bad_pass_start', __( 'This pass has no start time. Start the pass again.', 'postquality' ), [ 'status' => 400 ] );
            }
            $started_at = gmdate( 'Y-m-d H:i:s' );
        } else {
            $started_at = self::valid_start( $given );
            if ( null === $started_at ) {
                return new WP_Error( 'pqm_bad_pass_start', __( 'This pass started too long ago. Start the pass again.', 'postquality' ), [ 'status' => 400 ] );
            }
        }

        $terms = self::terms_with_names();
        if ( ! $terms ) {
            return new WP_REST_Response( [ 'no_names' => true, 'done' => true, 'started_at' => $started_at, 'read' => 0, 'with_proposals' => 0, 'not_read' => [], 'rest' => [], 'marker' => false, 'next_after_id' => $after_id ] );
        }

        // Published posts of type `post` with no password, by ID: a batch is the next BATCH_SIZE after the last one read.
        if ( $only ) {
            $holders = implode( ',', array_fill( 0, count( $only ), '%d' ) );
            $sql     = "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_password = '' AND ID IN ( $holders ) ORDER BY ID ASC";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The posts table is read directly to page by ID; the placeholders are built above.
            $rows = $wpdb->get_results( $wpdb->prepare( $sql, ...$only ), ARRAY_A ) ?: [];
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The posts table is read directly to page by ID.
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_password = '' AND ID > %d ORDER BY ID ASC LIMIT %d",
                    $after_id,
                    self::BATCH_SIZE
                ),
                ARRAY_A
            ) ?: [];
        }

        $previous       = self::latest_rows( array_map( static fn( $row ) => (int) $row['ID'], $rows ) );
        $began          = self::now();
        $read           = 0;
        $with_proposals = 0;
        $not_read       = [];
        $last_id        = $after_id;
        $handed_back    = false;

        foreach ( $rows as $index => $row ) {
            if ( $index > 0 && self::now() - $began > self::TIME_BUDGET ) {
                $handed_back = true; // The rest of the batch goes back to the screen, which asks again from the last post read.
                break;
            }
            $post_id = (int) $row['ID'];
            $last_id = $post_id;
            $title   = wp_strip_all_tags( (string) $row['post_title'] );

            $have      = array_map( 'intval', (array) wp_get_post_categories( $post_id, [ 'fields' => 'ids' ] ) );
            $earlier   = $previous[ $post_id ] ?? null;
            $rejected  = array_values( array_diff( array_map( 'intval', (array) ( $earlier['rejected'] ?? [] ) ), $have ) ); // Ends when someone adds the category by hand.
            $proposals = self::find_proposals( (string) $row['post_title'], (string) $row['post_content'], $terms, $have, $rejected );

            if ( null === $proposals ) {
                $not_read[] = [ 'post_id' => $post_id, 'title' => $title, 'reason' => __( 'The text has characters that cannot be read.', 'postquality' ) ];
                continue;
            }
            // A post with no match is listed only when an earlier row exists: a new row, empty, so its old proposals leave the list (PQM-63, criterion 7).
            if ( $proposals || null !== $earlier ) {
                $saved = PostQuality_DB::save_review( $post_id, self::COMMAND, 0, 'proposed', [ 'proposals' => $proposals, 'rejected' => $rejected ], $started_at );
                if ( false === $saved ) {
                    $not_read[] = [ 'post_id' => $post_id, 'title' => $title, 'reason' => __( 'The result could not be saved.', 'postquality' ) ];
                    continue;
                }
            }
            ++$read;
            if ( $proposals ) {
                ++$with_proposals;
            }
        }

        // "Run again": the ids this request did not reach go back to the screen, so none is dropped and the marker waits for the last.
        $rest = [];
        if ( $only ) {
            $rest = array_slice( $only_all, self::BATCH_SIZE );
            if ( $handed_back ) {
                $rest = array_merge( array_values( array_filter( $only, static fn( int $id ): bool => $id > $last_id ) ), $rest );
            }
        }
        $done   = ! $handed_back && ( $only ? [] === $rest : count( $rows ) < self::BATCH_SIZE );
        $marker = false;
        if ( $done && 0 === $before['not_read'] + count( $not_read ) ) {
            $marker = false !== PostQuality_DB::save_review( 0, self::COMMAND, 0, 'pass', [
                'kind'           => 'full',
                'read'           => $before['read'] + $read,
                'not_read'       => 0,
                'with_proposals' => $before['with_proposals'] + $with_proposals,
            ], $started_at );
        }

        return new WP_REST_Response( [
            'started_at'     => $started_at,
            'next_after_id'  => $last_id,
            'done'           => $done,
            'read'           => $read,
            'with_proposals' => $with_proposals,
            'not_read'       => $not_read,
            'rest'           => $rest,
            'marker'         => $marker,
            'no_names'       => false,
        ] );
    }

    /**
     * The latest `categories` row of each of these posts (the highest id),
     * as post id => its decoded result_data.
     *
     * @param int[] $post_ids
     */
    private static function latest_rows( array $post_ids ): array {
        global $wpdb;

        if ( ! $post_ids ) {
            return [];
        }
        $table   = PostQuality_DB::table_name();
        $holders = implode( ',', array_fill( 0, count( $post_ids ), '%d' ) );
        $sql     = "SELECT r1.post_id, r1.result_data FROM %i r1 INNER JOIN ( SELECT MAX(id) AS max_id FROM %i WHERE command = 'categories' AND post_id IN ( $holders ) GROUP BY post_id ) r2 ON r1.id = r2.max_id";
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; the placeholders are built above.
        $rows = $wpdb->get_results( $wpdb->prepare( $sql, $table, $table, ...$post_ids ), ARRAY_A ) ?: [];

        $out = [];
        foreach ( $rows as $row ) {
            $data                       = json_decode( (string) $row['result_data'], true );
            $out[ (int) $row['post_id'] ] = is_array( $data ) ? $data : [];
        }

        return $out;
    }

    /**
     * GET /categories/proposals: the latest proposals, newest rows first, in
     * pages by row id (`before_id` is the cursor the last answer gave). Only
     * posts the viewer may edit are listed, and only while they are still
     * published without a password; the page names no author and counts
     * nothing per person.
     */
    public static function proposals_callback( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;

        $term_id  = absint( $request->get_param( 'term_id' ) );
        $cursor   = absint( $request->get_param( 'before_id' ) );
        $per_page = min( 100, max( 1, absint( $request->get_param( 'per_page' ) ?: 20 ) ) );
        $table    = PostQuality_DB::table_name();
        $terms    = self::terms_with_names();
        $items    = [];
        $more     = true; // Rows remain below the cursor.

        for ( $chunk = 0; $chunk < self::LIST_CHUNKS && count( $items ) < $per_page && $more; $chunk++ ) {
            $sql = "SELECT r1.id, r1.post_id, r1.result_data FROM %i r1 INNER JOIN ( SELECT MAX(id) AS max_id FROM %i WHERE command = 'categories' AND post_id > 0 GROUP BY post_id ) r2 ON r1.id = r2.max_id WHERE r1.status = 'proposed' AND ( %d = 0 OR r1.id < %d ) ORDER BY r1.id DESC LIMIT %d";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live state, so a cache would show stale proposals.
            $rows = $wpdb->get_results( $wpdb->prepare( $sql, $table, $table, $cursor, $cursor, self::LIST_CHUNK ), ARRAY_A ) ?: [];
            $more = count( $rows ) >= self::LIST_CHUNK;
            foreach ( $rows as $position => $row ) {
                $cursor = (int) $row['id'];
                array_push( $items, ...self::items_of_row( $row, $term_id ) );
                if ( count( $items ) >= $per_page ) {
                    $more = $more || $position < count( $rows ) - 1; // Rows of this chunk are left.
                    break;
                }
            }
        }
        $next = $more ? $cursor : 0;

        $filter = [];
        foreach ( $terms as $id => $term ) {
            $filter[] = [ 'term_id' => (int) $id, 'name' => $term['name'] ];
        }

        return new WP_REST_Response( [
            'items'      => $items,
            'next'       => $next,
            'categories' => $filter,
            'can_run'    => current_user_can( 'postquality_run_paid_agents' ),
        ] );
    }

    /**
     * The list items of one stored row: nothing unless the post is still
     * published, public and editable by the viewer.
     */
    private static function items_of_row( array $row, int $only_term ): array {
        $data      = json_decode( (string) $row['result_data'], true );
        $proposals = is_array( $data ) ? (array) ( $data['proposals'] ?? [] ) : [];
        $post_id   = (int) $row['post_id'];
        if ( ! $proposals ) {
            return [];
        }
        $post = get_post( $post_id );
        if ( ! $post || 'publish' !== $post->post_status || 'post' !== $post->post_type || '' !== $post->post_password || ! current_user_can( 'edit_post', $post_id ) ) {
            return [];
        }

        $items = [];
        foreach ( $proposals as $proposal ) {
            $id = (int) ( $proposal['term_id'] ?? 0 );
            if ( $only_term && $id !== $only_term ) {
                continue;
            }
            $term = get_term( $id, 'category' );
            if ( ! $term || is_wp_error( $term ) ) {
                continue; // The category is gone.
            }
            $items[] = [
                'row_id'    => (int) $row['id'],
                'post_id'   => $post_id,
                'title'     => wp_strip_all_tags( (string) $post->post_title ),
                'edit_link' => (string) get_edit_post_link( $post_id, 'raw' ),
                'term_id'   => $id,
                'term_name' => (string) $term->name,
                'names'     => (array) ( $proposal['names'] ?? [] ),
                'reason'    => (string) ( $proposal['reason'] ?? '' ),
            ];
        }

        return $items;
    }

    /* ─── The page ───────────────────────────────────────────────────── */

    /** The page exists on a Pro site only; the route gates stay as they are. */
    public static function register_page(): void {
        if ( ! PostQuality_Features::is_pro() ) {
            return;
        }
        self::$page_hook = add_submenu_page(
            'postquality-dashboard',
            __( 'Categories', 'postquality' ),
            __( 'Categories', 'postquality' ),
            'postquality_view_reviews',
            self::PAGE_SLUG,
            [ __CLASS__, 'render_page' ],
            2
        ) ?: null;
    }

    public static function render_page(): void {
        ?>
        <div class="wrap pqm-wrap">
            <h1><?php esc_html_e( 'Categories', 'postquality' ); ?></h1>
            <?php if ( file_exists( POSTQUALITY_PLUGIN_DIR . self::BUILD_DIR . 'categories.asset.php' ) ) : ?>
                <div id="pqm-categories-root"></div>
            <?php else : ?>
                <div class="notice notice-warning"><p><?php esc_html_e( 'This page has not been built yet. Run npm install and then npm run build in the repository root, then reload this page.', 'postquality' ); ?></p></div>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function enqueue_assets( string $hook ): void {
        if ( null === self::$page_hook || $hook !== self::$page_hook ) {
            return;
        }
        $asset_path = POSTQUALITY_PLUGIN_DIR . self::BUILD_DIR . 'categories.asset.php';
        if ( ! file_exists( $asset_path ) ) {
            return;
        }
        $asset   = require $asset_path;
        $version = $asset['version'] ?? POSTQUALITY_VERSION;

        // PostQuality_Admin::enqueue_assets() loads the Settings page's script, its settings data and its styles on every
        // `postquality-` page; this page uses none of them, and an Author may open it.
        wp_dequeue_script( 'postquality-admin' );
        wp_dequeue_style( 'postquality-admin' );
        wp_enqueue_script( 'postquality-categories', POSTQUALITY_PLUGIN_URL . self::BUILD_DIR . 'categories.js', $asset['dependencies'] ?? [], $version, true );
        wp_set_script_translations('postquality-categories', 'postquality');
        PostQuality_Admin::enqueue_app_style( $version ); // wp-components and the kit's rules.
        if ( file_exists( POSTQUALITY_PLUGIN_DIR . self::BUILD_DIR . 'style-categories.css' ) ) {
            wp_enqueue_style( 'postquality-categories', POSTQUALITY_PLUGIN_URL . self::BUILD_DIR . 'style-categories.css', [ 'postquality-app' ], $version );
        }
    }
}
