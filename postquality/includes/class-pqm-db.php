<?php
/**
 * Database CRUD operations for the postquality_reviews table.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PostQuality_DB {

    /**
     * Seconds a `processing` placeholder counts as a run in flight (bug
     * 142). A literal: the harness worlds do not define MINUTE_IN_SECONDS.
     */
    const RUN_TIMEOUT = 15 * 60;

    /**
     * GMT datetime at or before which a placeholder is expired: exactly
     * RUN_TIMEOUT seconds old counts as expired (bug 142). Compared with
     * `created_at`, which save_review() writes in GMT.
     */
    public static function run_cutoff( ?int $now = null ): string {
        return gmdate( 'Y-m-d H:i:s', ( $now ?? time() ) - self::RUN_TIMEOUT );
    }

    /**
     * Whether a row is a `processing` placeholder older than the limit.
     * Callers pass the post's newest row of the command; an older one is
     * superseded, not expired.
     */
    public static function is_expired( array $row, ?int $now = null ): bool {
        return 'processing' === ( $row['status'] ?? '' )
            && ! empty( $row['created_at'] )
            && (string) $row['created_at'] <= self::run_cutoff( $now );
    }

    /**
     * Get the full table name.
     */
    public static function table_name(): string {
        global $wpdb;
        return $wpdb->prefix . 'postquality_reviews';
    }

    /**
     * Insert a new review result.
     *
     * @return int|false  Inserted row ID or false on failure.
     */
    public static function save_review( int $post_id, string $command, int $score, string $status, array $result, string $reviewed_at = '' ): int|false {
        global $wpdb;

        if ( empty( $reviewed_at ) ) {
            $reviewed_at = current_time( 'mysql', true );
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Write to the plugin's own table, which has no WordPress API.
        $inserted = $wpdb->insert(
            self::table_name(),
            [
                'post_id'      => $post_id,
                'command'      => sanitize_key( $command ),
                'overall_score'=> absint( $score ),
                'status'       => sanitize_text_field( $status ),
                'result_data'  => wp_json_encode( $result ),
                'reviewed_at'  => $reviewed_at,
                'created_at'   => current_time( 'mysql', true ),
            ],
            [ '%d', '%s', '%d', '%s', '%s', '%s', '%s' ]
        );

        return $inserted ? (int) $wpdb->insert_id : false;
    }

    /**
     * Get all reviews for a post, newest first: by id alone, the write
     * order, so the first row per command is the latest row every other
     * reader picks (bug 137). `reviewed_at` counts whole seconds and comes
     * from the web server that wrote the row, so sorting on it first could
     * put a placeholder before its result.
     */
    public static function get_reviews_for_post( int $post_id, int $limit = 20 ): array {
        global $wpdb;
        $table = self::table_name();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM %i WHERE post_id = %d AND ( status <> 'processing' OR id IN ( SELECT MAX(id) FROM %i WHERE post_id = %d GROUP BY command ) ) AND command <> 'categories' ORDER BY id DESC LIMIT %d",
                $table,
                $post_id,
                $table,
                $post_id,
                $limit
            ),
            ARRAY_A
        ) ?: [];
    }

    /**
     * Delete every stored row of one post, all commands (PQM-52). Only the
     * rows of that post_id go: nothing else is touched.
     *
     * @return int|false Rows deleted, false when the query failed.
     */
    public static function delete_for_post( int $post_id ): int|false {
        global $wpdb;

        $deleted = $wpdb->delete( self::table_name(), [ 'post_id' => $post_id ], [ '%d' ] );

        return false === $deleted ? false : (int) $deleted;
    }

    /**
     * Id of a post's newest row of $command, 0 when it has none. The
     * latest row per post and command is the one with the highest id:
     * ids follow write order, and `reviewed_at` only counts seconds
     * (bug 137). The trigger compares it around its webhook call.
     */
    public static function latest_id( int $post_id, string $command ): int {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        return (int) $wpdb->get_var(
            $wpdb->prepare(
                'SELECT MAX(id) FROM %i WHERE post_id = %d AND command = %s',
                self::table_name(),
                $post_id,
                sanitize_key( $command )
            )
        );
    }

    /**
     * Get which commands have been executed for a batch of post IDs.
     *
     * @param  int[] $post_ids
     * @return array  Keyed by post_id → array of command names.
     */
    public static function get_commands_for_posts( array $post_ids ): array {
        if ( empty( $post_ids ) ) {
            return [];
        }

        global $wpdb;
        $table = self::table_name();

        $placeholders = implode( ',', array_fill( 0, count( $post_ids ), '%d' ) );
        $sql          = "SELECT post_id, command FROM {$table} WHERE post_id IN ($placeholders) AND command <> 'categories' GROUP BY post_id, command";
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        $rows         = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL
            $wpdb->prepare( $sql, ...$post_ids ),
            ARRAY_A
        ) ?: [];

        $map = [];
        foreach ( $rows as $row ) {
            $map[ (int) $row['post_id'] ][] = $row['command'];
        }

        return $map;
    }

    /**
     * Which commands are still running for a batch of post IDs — the
     * server truth behind the Post Reviews polling and its auto-resume
     * (story 5.4). A command is in flight when its latest row for that
     * post is the `processing` placeholder and it is younger than
     * RUN_TIMEOUT (bug 142); a newer result row (any status, including
     * the stored error) ends it. One query, joined on
     * MAX(id) per post+command like latest_review_subquery(): the highest
     * id is the latest row, even when a result shares its placeholder's
     * second (bug 137).
     *
     * @param  int[] $post_ids
     * @return array  Keyed by post_id → array of in-flight command names; posts with none are absent.
     */
    public static function get_in_flight_for_posts( array $post_ids ): array {
        if ( empty( $post_ids ) ) {
            return [];
        }

        global $wpdb;
        $table = self::table_name();

        $placeholders = implode( ',', array_fill( 0, count( $post_ids ), '%d' ) );
        $sql          = "
            SELECT r1.post_id, r1.command
            FROM {$table} r1
            INNER JOIN (
                SELECT MAX(id) AS max_id
                FROM {$table}
                WHERE post_id IN ($placeholders)
                GROUP BY post_id, command
            ) r2 ON r1.id = r2.max_id
            WHERE r1.status = 'processing' AND r1.created_at > %s AND r1.command <> 'categories'
        ";
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        $rows         = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL
            $wpdb->prepare( $sql, ...array_merge( $post_ids, [ self::run_cutoff() ] ) ),
            ARRAY_A
        ) ?: [];

        $map = [];
        foreach ( $rows as $row ) {
            $map[ (int) $row['post_id'] ][] = $row['command'];
        }

        return $map;
    }

    /**
     * Whether a Review result has come back from n8n (story 36: the setup
     * counts as complete) — a stored `review` row that is neither the
     * `processing` placeholder, nor a failed run (`error`, or the template's
     * empty-status fallback). Any template version counts; another
     * command's result (a `score`, a Rewrite confirmation) never does
     * (bug 144), as the review lists read only `review` rows.
     */
    public static function has_result(): bool {
        global $wpdb;
        $table = self::table_name();

        // phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        return (bool) $wpdb->get_var( "SELECT 1 FROM {$table} WHERE command = 'review' AND status NOT IN ('', 'processing', 'error') LIMIT 1" );
    }

    /**
     * How many rows the table holds (the Danger Zone's summary, PQM-16).
     */
    public static function count_all(): int {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; a cache would show a stale count.
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::table_name() ) );
    }

    /**
     * Empty the table with one DELETE (PQM-16: not DROP, not TRUNCATE, so the
     * table, its keys and its auto-increment stay as a run in flight finds
     * them: its callback inserts a new row). Idempotent. Separate from the
     * per-post delete of PQM-52, which removes one post's rows.
     *
     * @return int|false Rows removed, false when the database refused.
     */
    public static function delete_all(): int|false {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Write to the plugin's own table, which has no WordPress API.
        return $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', self::table_name() ) );
    }

    /**
     * A page of rows for the JSON download (PQM-16), oldest first, by id so
     * a page never repeats or skips a row while the table grows.
     *
     * @param int $after_id Rows with an id above this one.
     * @param int $limit    Page size.
     */
    public static function export_rows( int $after_id, int $limit ): array {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read of the plugin's own table, in pages.
        $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE id > %d ORDER BY id ASC LIMIT %d', self::table_name(), $after_id, $limit ), ARRAY_A );

        return is_array( $rows ) ? $rows : [];
    }

    /**
     * Status value meaning "never reviewed" in list filters and counts
     * (`lr.status IS NULL`) — the REST `status=none` sentinel.
     */
    public const STATUS_NONE = 'none';

    /**
     * Severity order of the stored review statuses, most urgent first.
     * One SQL source for the Post Reviews status sort (story 5.3) and the
     * Dashboard queue (story 5.6). A failed run ranks first (bug 141).
     */
    private const STATUS_SEVERITY = [ 'error', 'major_revision', 'needs_revision', 'ship', 'processing' ];

    /**
     * Subquery selecting the latest `review` row per post (aliased `lr`
     * by callers). Shared by the list query and the per-status counts so
     * chip counts and rows can never disagree on what "latest" means.
     *
     * The `processing` placeholder is excluded (story 5.4): a post's
     * latest_* is its last *result*, so a running review never changes
     * list membership, ordering or counts — `in_flight` from
     * get_in_flight_for_posts() is the only processing signal.
     *
     * The latest result is the highest id among them, joined on that id
     * alone (bug 137): a row of another command or status stored in the
     * same second never joins, so each post has one `lr` row.
     */
    private static function latest_review_subquery(): string {
        $table = self::table_name();

        return "
            SELECT r1.*
            FROM {$table} r1
            INNER JOIN (
                SELECT MAX(id) AS max_id
                FROM {$table}
                WHERE command = 'review' AND status <> 'processing'
                GROUP BY post_id
            ) r2 ON r1.id = r2.max_id
        ";
    }

    /**
     * ORDER BY expression ranking `lr.status` by severity: 1 = error
     * (bug 141), 2 = major revision … 5 = processing; never reviewed (NULL) and unknown values
     * rank last ascending (FIELD() yields 0 for both → remapped to 99).
     */
    public static function status_order_expression(): string {
        $quoted = "'" . implode( "','", self::STATUS_SEVERITY ) . "'";

        return "IFNULL(NULLIF(FIELD(lr.status, {$quoted}), 0), 99)";
    }

    /**
     * Dashboard Fix-next rank (story 5.6), most urgent first: a failed
     * run (`error`, bug 141) leads, since its cause (a bad API key) often
     * blocks every review. Never
     * reviewed (NULL) and an empty latest status both read as STATUS_NONE,
     * like count_posts_by_status(); anything else — ship included — ranks
     * after them (the client drops ship rows from the queue).
     */
    public const PRIORITY = [ 'error', 'major_revision', 'needs_revision', self::STATUS_NONE ];

    /**
     * Full ORDER BY list for `orderby=priority` — queue priority v1:
     * status rank, then score ascending, then staleness (oldest review
     * first; never-reviewed posts: oldest post first), then post ID.
     * Direction is fixed; the request's `order` does not apply.
     */
    public static function priority_order_sql(): string {
        $quoted = "'" . implode( "','", self::PRIORITY ) . "'";
        $status = "IFNULL(NULLIF(lr.status, ''), '" . self::STATUS_NONE . "')";

        return "IFNULL(NULLIF(FIELD({$status}, {$quoted}), 0), 99) ASC, latest_score ASC, latest_reviewed ASC, p.post_date ASC, p.ID ASC";
    }

    /** PQM-30: the latest-review statuses of a review that gave a result (no failed run, no never-reviewed). */
    private const SUCCESSFUL_STATUSES = [ 'ship', 'needs_revision', 'major_revision' ];

    /** PQM-30: a WHERE fragment keeping posts whose latest review (`lr`) succeeded. */
    private static function successful_status_sql(): string {
        return "lr.status IN ('" . implode( "','", self::SUCCESSFUL_STATUSES ) . "')";
    }

    /**
     * PQM-30: the next step each post's latest successful review suggests, for the
     * Dashboard's "Your posts" card: the first of its `top_edits`. Read from the stored
     * result, no new AI call. Posts without a usable one are absent.
     *
     * @param  int[] $post_ids
     * @return array Keyed by post_id → string.
     */
    public static function get_next_steps_for_posts( array $post_ids ): array {
        $post_ids = array_values( array_filter( array_map( 'intval', $post_ids ) ) );
        if ( empty( $post_ids ) ) {
            return [];
        }

        global $wpdb;

        $placeholders = implode( ',', array_fill( 0, count( $post_ids ), '%d' ) );
        $sql          = 'SELECT lr.post_id, lr.result_data FROM ( ' . self::latest_review_subquery() . " ) lr WHERE lr.post_id IN ($placeholders) AND " . self::successful_status_sql();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        $rows         = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL
            $wpdb->prepare( $sql, ...$post_ids ),
            ARRAY_A
        ) ?: [];

        $steps = [];
        foreach ( $rows as $row ) {
            $data  = json_decode( (string) ( $row['result_data'] ?? '' ), true );
            $edits = is_array( $data ) && isset( $data['top_edits'] ) && is_array( $data['top_edits'] ) ? $data['top_edits'] : [];
            $first = $edits ? reset( $edits ) : '';
            if ( is_string( $first ) && '' !== trim( $first ) ) {
                $steps[ (int) $row['post_id'] ] = trim( $first );
            }
        }

        return $steps;
    }

    /**
     * PQM-30: whether the published and pending posts have at least two authors. Only a
     * yes or no: no author, count or name leaves this function.
     */
    public static function has_several_authors(): bool {
        global $wpdb;

        // phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a constant query on core's posts table; a cached answer would lag a new author's first post.
        $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM ( SELECT DISTINCT post_author FROM {$wpdb->posts} WHERE post_status IN ('publish', 'pending') AND post_type = 'post' LIMIT 2 ) AS authors" );

        return $count >= 2;
    }

    /**
     * Get paginated list of posts with their latest review scores.
     *
     * @param array $args {
     *     @type int      $per_page   Default 20.
     *     @type int      $page       Default 1.
     *     @type string   $orderby    'score', 'reviewed_at', 'title', 'status', 'priority', 'date', 'modified'. Default 'reviewed_at'.
     *     @type string   $order      'ASC' or 'DESC'. Default 'DESC'. Ignored by 'priority'.
     *     @type string   $status     Filter by review status; self::STATUS_NONE for never reviewed.
     *     @type int|null $min_score  Lowest latest score to include (inclusive). Null = unbounded.
     *     @type int|null $max_score  Highest latest score to include (inclusive). Null = unbounded.
     *     @type string   $filter     'needs_review' or 'all'. Kept for the REST contract only (the legacy `filter` arg of GET /posts); the React pages never send it.
     *     @type int      $post_id    One post only (story 109). 0 = every post.
     *     @type string   $search     Story 171: a prefilter on the stored title (`LIKE %term%`, wildcards escaped); '' = none.
     *     @type string   $post_status Story 171: 'publish' keeps published posts only; '' = published and pending.
     *     @type string   $in_flight  Story 171: a command; only posts whose latest row of it is `processing` and younger than 15 minutes (bug 142). '' = none.
     *     @type int      $author     PQM-47: posts by this user id only (a prepared `p.post_author = %d`). 0 = every author. PQM-30's `mine` sets it from the current user on the server.
     *     @type string   $updated_cutoff PQM-47: GMT 'Y-m-d H:i:s' bound on `modified_gmt`; paired with $updated_mode. '' = no date filter.
     *     @type string   $updated_mode   PQM-47: 'after' keeps modified_gmt >= cutoff, 'before' keeps modified_gmt < cutoff.
     *     @type bool     $reviewed   PQM-30: only posts whose latest review succeeded (ship, needs_revision or major_revision); a failed or missing review is left out.
     *     @type bool     $count      Story 171: false skips the COUNT(*) query (total 0, pages 0) for callers that count themselves.
     * Every orderby but 'priority' ends on `p.ID` in the sort's own direction (bug 179; 'date' is story 171, 'modified' story 176: `modified_gmt` = GREATEST(post_modified_gmt, post_date_gmt), the date the items carry), so the order is total and a post sits on one page only.
     * }
     * @return array { items: array, total: int, pages: int }
     */
    public static function get_all_posts_with_scores( array $args = [] ): array {
        global $wpdb;

        $defaults = [
            'per_page'  => 20,
            'page'      => 1,
            'orderby'   => 'reviewed_at',
            'order'     => 'DESC',
            'status'    => '',
            'min_score' => null,
            'max_score' => null,
            'filter'    => 'all',
            'post_id'   => 0,
            'search'    => '',
            'post_status' => '',
            'in_flight' => '',
            'author'    => 0,
            'updated_cutoff' => '',
            'updated_mode'   => '',
            'reviewed'  => false,
            'count'     => true,
        ];
        $args = wp_parse_args( $args, $defaults );

        // Subquery: latest review per post.
        $latest_subquery = self::latest_review_subquery();

        // Get all published and pending posts with optional LEFT JOIN to reviews.
        $where_clauses = [ "p.post_status IN ('publish', 'pending')", "p.post_type = 'post'" ];
        $having_clauses = [];

        if ( $args['filter'] === 'needs_review' ) {
            // Parenthesised: it may be ANDed with a score band below.
            $having_clauses[] = '(latest_score IS NULL OR latest_score < 71)';
        }

        // Score band: comparisons drop NULL scores, so unreviewed posts are excluded.
        if ( null !== $args['min_score'] && null !== $args['max_score'] ) {
            $having_clauses[] = $wpdb->prepare( 'latest_score BETWEEN %d AND %d', (int) $args['min_score'], (int) $args['max_score'] );
        } elseif ( null !== $args['min_score'] ) {
            $having_clauses[] = $wpdb->prepare( 'latest_score >= %d', (int) $args['min_score'] );
        } elseif ( null !== $args['max_score'] ) {
            $having_clauses[] = $wpdb->prepare( 'latest_score <= %d', (int) $args['max_score'] );
        }

        if ( self::STATUS_NONE === $args['status'] ) {
            // Empty = the template's failed-run fallback: "none", like the counts.
            $where_clauses[] = "(lr.status IS NULL OR lr.status = '')";
        } elseif ( ! empty( $args['status'] ) ) {
            $where_clauses[] = $wpdb->prepare( 'lr.status = %s', $args['status'] );
        }

        if ( (int) $args['post_id'] > 0 ) {
            $where_clauses[] = $wpdb->prepare( 'p.ID = %d', (int) $args['post_id'] );
        }

        // PQM-30: only posts whose latest review succeeded, when asked (a status list fixed in code).
        if ( $args['reviewed'] ) {
            $where_clauses[] = self::successful_status_sql();
        }

        // Story 171: the picker's filters, each prepared.
        if ( '' !== (string) $args['search'] ) {
            $where_clauses[] = $wpdb->prepare( 'p.post_title LIKE %s', '%' . $wpdb->esc_like( (string) $args['search'] ) . '%' );
        }
        if ( 'publish' === $args['post_status'] ) {
            $where_clauses[] = "p.post_status = 'publish'";
        }
        // PQM-47: author and update date, each prepared. The date is the Updated column's (modified_gmt).
        if ( (int) $args['author'] > 0 ) {
            $where_clauses[] = $wpdb->prepare( 'p.post_author = %d', (int) $args['author'] );
        }
        if ( '' !== (string) $args['updated_cutoff'] && in_array( $args['updated_mode'], [ 'after', 'before' ], true ) ) {
            $operator        = 'after' === $args['updated_mode'] ? '>=' : '<';
            // phpcs:ignore WordPress.DB.PreparedSQL -- $operator is a code constant.
            $where_clauses[] = $wpdb->prepare( "GREATEST(p.post_modified_gmt, p.post_date_gmt) {$operator} %s", (string) $args['updated_cutoff'] );
        }
        if ( '' !== (string) $args['in_flight'] ) {
            // The latest row per post+command is MAX(id), as get_in_flight_for_posts() reads it (bug 137).
            $reviews_table   = self::table_name();
            $where_clauses[] = $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL
                "p.ID IN ( SELECT r1.post_id FROM {$reviews_table} r1 INNER JOIN ( SELECT MAX(id) AS max_id FROM {$reviews_table} GROUP BY post_id, command ) r2 ON r1.id = r2.max_id WHERE r1.status = 'processing' AND r1.created_at > %s AND r1.command = %s )",
                self::run_cutoff(),
                (string) $args['in_flight']
            );
        }

        $where_sql  = implode( ' AND ', $where_clauses );
        $having_sql = ! empty( $having_clauses ) ? 'HAVING ' . implode( ' AND ', $having_clauses ) : '';

        // Map orderby to SQL columns. 'date' and 'modified' are stories 171 and 176.
        $order_map = [
            'score'       => 'latest_score',
            'reviewed_at' => 'latest_reviewed',
            'title'       => 'p.post_title',
            'status'      => self::status_order_expression(),
            'date'        => 'p.post_date',
            'modified'    => 'modified_gmt',
        ];
        $order_col = $order_map[ $args['orderby'] ] ?? 'latest_reviewed';
        $order_dir = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';
        // Bug 179: the ID breaks ties, so paging lists each post once.
        $order_sql = 'priority' === $args['orderby'] ? self::priority_order_sql() : "{$order_col} {$order_dir}, p.ID {$order_dir}";

        // Count total.
        $count_sql = "
            SELECT COUNT(*) FROM (
                SELECT p.ID,
                    lr.overall_score AS latest_score
                FROM {$wpdb->posts} p
                LEFT JOIN ( {$latest_subquery} ) lr ON p.ID = lr.post_id
                WHERE {$where_sql}
                GROUP BY p.ID
                {$having_sql}
            ) AS counted
        ";
        // phpcs:ignore WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- every fragment is prepare()d or a code constant. The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        $total = $args['count'] ? (int) $wpdb->get_var( $count_sql ) : 0;

        $pages  = (int) ceil( $total / $args['per_page'] );
        $offset = ( $args['page'] - 1 ) * $args['per_page'];

        // Fetch items.
        $items_sql = "
            SELECT p.ID AS post_id,
                   p.post_title AS title,
                   p.post_name AS slug,
                   p.post_author,
                   p.post_date_gmt,
                   GREATEST(p.post_modified_gmt, p.post_date_gmt) AS modified_gmt,
                   p.post_type,
                   p.post_status AS wp_post_status,
                   lr.overall_score AS latest_score,
                   lr.status AS latest_status,
                   lr.reviewed_at AS latest_reviewed,
                   lr.command AS latest_command
            FROM {$wpdb->posts} p
            LEFT JOIN ( {$latest_subquery} ) lr ON p.ID = lr.post_id
            WHERE {$where_sql}
            GROUP BY p.ID
            {$having_sql}
            ORDER BY {$order_sql}
            LIMIT %d OFFSET %d
        ";

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- every fragment is prepare()d or a code constant; ORDER BY comes from $order_map. The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        $items = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL
            $wpdb->prepare( $items_sql, $args['per_page'], $offset ),
            ARRAY_A
        ) ?: [];

        return [
            'items' => $items,
            'total' => $total,
            'pages' => $pages,
        ];
    }

    /**
     * Facet counts of listable posts (publish + pending) by latest review
     * status, independent of any active filter — the numbers behind the
     * Post Reviews chips and the Dashboard tiles.
     *
     * @param int $author PQM-69: count this user's posts only; 0 = every author.
     * @return array { all: int, ship: int, needs_revision: int, major_revision: int, error: int, none: int }
     */
    public static function count_posts_by_status( int $author = 0 ): array {
        global $wpdb;

        $latest_subquery = self::latest_review_subquery();
        // PQM-69: one author's posts only (a prepared clause), for a viewer who may not see the others'. 0 = every author.
        $author_sql = $author > 0 ? $wpdb->prepare( ' AND p.post_author = %d', $author ) : '';

        $sql = "
            SELECT lr.status AS status, COUNT(DISTINCT p.ID) AS cnt
            FROM {$wpdb->posts} p
            LEFT JOIN ( {$latest_subquery} ) lr ON p.ID = lr.post_id
            WHERE p.post_status IN ('publish', 'pending') AND p.post_type = 'post'{$author_sql}
            GROUP BY lr.status
        ";

        // phpcs:ignore WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no input: table names and constants only. The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        $rows = $wpdb->get_results( $sql, ARRAY_A ) ?: [];

        $counts = [
            'all'            => 0,
            'ship'           => 0,
            'needs_revision' => 0,
            'major_revision' => 0,
            'error'          => 0,
            self::STATUS_NONE => 0,
        ];

        foreach ( $rows as $row ) {
            $cnt = (int) $row['cnt'];
            $key = null === $row['status'] || '' === $row['status'] ? self::STATUS_NONE : (string) $row['status'];

            // `all` counts every listable post, including statuses without a chip (processing).
            $counts['all'] += $cnt;
            if ( array_key_exists( $key, $counts ) ) {
                $counts[ $key ] += $cnt;
            }
        }

        return $counts;
    }

    /** Latest-result statuses that count toward the average score (story 5.6). */
    private const SCORED_STATUSES = [ 'ship', 'needs_revision', 'major_revision' ];

    /**
     * Catalog average score as of the end of each of the last $weeks weeks
     * (story 5.6 sparkline), oldest first; the last week ends now, so its
     * average is the Dashboard's Average score. A point averages each
     * listable post's latest `review` result as of that moment —
     * `processing` placeholders never count, and a post whose latest
     * result failed (empty / `error` status) drops out. Null = no scored
     * post at that point.
     *
     * Ceiling: loads every review row of listable posts and walks them in
     * PHP. Fine for a blog's catalog; upgrade to stored weekly snapshots
     * (one row per week, written by cron) if catalogs grow large.
     *
     * @return array<int, array{end: string, average: ?int}>  `end` in GMT 'Y-m-d H:i:s'.
     */
    public static function get_score_trend( int $weeks = 8 ): array {
        global $wpdb;
        $table = self::table_name();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT r.post_id, r.overall_score, r.status, r.reviewed_at
                 FROM %i r
                 INNER JOIN %i p ON p.ID = r.post_id
                 WHERE r.command = 'review' AND r.status <> 'processing'
                   AND p.post_status IN ('publish', 'pending') AND p.post_type = 'post'
                 ORDER BY r.reviewed_at ASC",
                $table,
                $wpdb->posts
            ),
            ARRAY_A
        ) ?: [];

        $now    = time();
        $latest = []; // post_id => latest row as of the current week end
        $next   = 0;  // rows are ascending: each week end only advances the cursor
        $count  = count( $rows );
        $trend  = [];

        for ( $i = $weeks - 1; $i >= 0; $i-- ) {
            $end = gmdate( 'Y-m-d H:i:s', $now - $i * WEEK_IN_SECONDS );

            while ( $next < $count && (string) $rows[ $next ]['reviewed_at'] <= $end ) {
                $latest[ (int) $rows[ $next ]['post_id'] ] = $rows[ $next ];
                $next++;
            }

            $scores = [];
            foreach ( $latest as $row ) {
                if ( in_array( (string) $row['status'], self::SCORED_STATUSES, true ) ) {
                    $scores[] = (int) $row['overall_score'];
                }
            }

            $trend[] = [
                'end'     => $end,
                'average' => $scores ? (int) round( array_sum( $scores ) / count( $scores ) ) : null,
            ];
        }

        return $trend;
    }

    /**
     * Get posts that need a $command run (never run, low score and changed
     * since, or stale), judged by each post's latest result of that command (ticket 3: a
     * scheduled audit moves on instead of re-picking the same posts).
     * The latest row is the highest id, joined on that id alone, so a
     * placeholder and a result of the same second list the post once
     * (bug 137).
     *
     * PQM-77: a low score picks the post again only when it was changed
     * after that result: the later of `post_modified_gmt` and
     * `post_date_gmt` is compared with `reviewed_at`, both in GMT, in one
     * condition of the same query. A post never run, one whose latest
     * result is older than the age, and one whose latest row is a failed
     * run (`error` or empty, stored with score 0, so that a failed Review is
     * run again) or a placeholder that never got its result, are
     * picked as before: nothing was said about those posts yet.
     */
    public static function get_posts_needing_review( int $min_score = 60, int $max_age_days = 30, int $limit = 10, string $command = 'review' ): array {
        global $wpdb;
        $table    = self::table_name();
        $cutoff   = gmdate( 'Y-m-d H:i:s', time() - ( $max_age_days * DAY_IN_SECONDS ) );

        $sql = "
            SELECT p.ID AS post_id, p.post_title AS title, p.post_name AS slug, p.post_type,
                   lr.overall_score, lr.reviewed_at
            FROM {$wpdb->posts} p
            LEFT JOIN (
                SELECT r1.post_id, r1.overall_score, r1.reviewed_at, r1.status
                FROM {$table} r1
                INNER JOIN (
                    SELECT MAX(id) AS max_id
                    FROM {$table}
                    WHERE command = %s
                    GROUP BY post_id
                ) r2 ON r1.id = r2.max_id
            ) lr ON p.ID = lr.post_id
            WHERE p.post_status = 'publish'
              AND p.post_type = 'post'
              AND (
                  lr.post_id IS NULL
                  OR ( lr.overall_score < %d AND ( lr.status IN ('error', '', 'processing') OR GREATEST( p.post_modified_gmt, p.post_date_gmt ) > lr.reviewed_at ) )
                  OR lr.reviewed_at < %s
              )
            ORDER BY lr.reviewed_at ASC, p.post_date DESC
            LIMIT %d
        ";

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.
        return $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL
            $wpdb->prepare( $sql, $command, $min_score, $cutoff, $limit ),
            ARRAY_A
        ) ?: [];
    }
}
