<?php
/**
 * n8n public API client (epic n8n provisioning, entry 1; ADR 0015).
 *
 * Holds the connection an Administrator set on the n8n Workflow page — the
 * instance's base URL and an n8n API key — in its own option, autoload off,
 * never in postquality_settings (the Settings save rebuilds that array from the
 * posted form). The key never leaves the server: no REST reply or page
 * source carries it, and the plugin never logs the keys itself; only its
 * last four characters are shown, so an owner can tell which key is stored
 * (key_hint). Every call sends the
 * plugin User-Agent (a generic one gets banned by some proxies in front of
 * n8n, spike 56) and never follows a redirect, so the key header cannot
 * travel to another address.
 *
 * probe() tells whether an instance can be provisioned, read-only: it
 * creates, changes and deletes nothing on n8n. provision() (entry 4) sets
 * the whole workflow up through request() and removes again what a failed
 * run created (entry 5); diagnose() (entry 7) reads the workflow behind the
 * saved webhook URL, GET only; propose_adoption() and adopt() (entry 8)
 * take over a hand-made workflow by storing its setup map, GET only;
 * rotate_token() (entry 10) PATCHes the map's webhook credential with a new
 * token, its one call; update_workflow() (entry 9) reads the map's workflow
 * once and PUTs the build's template onto it, credentials and path kept (on
 * Pro, it first creates the WordPress credential a map lacks, bug 113).
 * start_over() (story 71) clears the setup map and what hangs on it, and
 * on request removes the map's objects from n8n by id, in the rollback
 * order; the map remembers the instance it was made on (`base_url`), so the
 * managed actions refuse another instance and workflow_gone() names a
 * workflow deleted in n8n.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PostQuality_N8n {

    /** Own option (autoload off, deleted on uninstall): base_url, api_key, probe, failed. */
    const OPTION = 'postquality_n8n_api';

    /** The n8n public API, below the instance's base URL. */
    const API_PATH = '/api/v1';

    /**
     * The header the webhook token travels in, both directions (ADR 0010):
     * the one the template's Webhook Trigger checks, the webhook credential
     * carries and postquality_n8n_headers() sends. Spelled here only (story 77).
     */
    const TOKEN_HEADER = 'X-PQM-Token';

    /** An id no n8n object can carry (n8n ids are alphanumeric): the route probe finds nothing to act on. */
    const PROBE_ID = 'pqm-probe-unknown-id';

    /**
     * The ten scopes the setup uses, each with the one call that tells whether
     * a key holds it, without changing anything in n8n (story 169;
     * memory/n8n-provisioning.md has what n8n answers to each, measured on
     * 2.42.3 and 2.50.17): [scope, method, path, body]. `body`: '' none,
     * 'empty' a `{}`, 'workflow' / 'credential' wrong types n8n must refuse
     * (400), never a valid create. A key without the scope gets a JSON 403
     * before the id or the body is read. The two probes in ROUTE_CHECKED also
     * serve as the version check (route_exists()); the first one is the key's
     * test and is read apart (probe()). Order = the order the refusal names
     * missing scopes in, and the hint's (src/n8n-connection/index.js).
     */
    const SCOPE_PROBES = [
        [ 'workflow:list', 'GET', '/workflows?limit=1', '' ],
        [ 'workflow:read', 'GET', '/workflows/' . self::PROBE_ID, '' ],
        [ 'workflow:create', 'POST', '/workflows', 'workflow' ],
        [ 'workflow:update', 'PUT', '/workflows/' . self::PROBE_ID, 'empty' ],
        [ 'workflow:activate', 'POST', '/workflows/' . self::PROBE_ID . '/activate', 'empty' ],
        [ 'workflow:deactivate', 'POST', '/workflows/' . self::PROBE_ID . '/deactivate', 'empty' ],
        [ 'workflow:delete', 'DELETE', '/workflows/' . self::PROBE_ID, '' ],
        [ 'credential:create', 'POST', '/credentials', 'credential' ],
        [ 'credential:update', 'PATCH', '/credentials/' . self::PROBE_ID, 'empty' ],
        [ 'credential:delete', 'DELETE', '/credentials/' . self::PROBE_ID, '' ],
    ];

    /** The probes whose answer also proves the endpoint exists on this n8n version (decision D2). */
    const ROUTE_CHECKED = [ 'workflow:activate', 'credential:update' ];

    /** What n8n answers a key that lacks the scope: 403 with exactly this JSON (measured; a WAF's differs, but AWS API Gateway sends the same). */
    const SCOPE_REFUSED_BODY = [ 'message' => 'Forbidden' ];

    /** The n8n version every call was confirmed on (spike 56). */
    const TESTED_VERSION = '2.42.3';

    /** A key shorter than this shows no hint: its last four would give away too large a share. */
    const KEY_HINT_MIN_LENGTH = 16;

    /**
     * Own option (autoload off, deleted on uninstall): the workflow the
     * plugin manages, {workflow_id, credentials: {webhook, anthropic,
     * wordpress?}, path, base_url, wizard_created, at}, plus on Pro the
     * Application Password the plugin created ({uuid, user_id}, bug 73) —
     * what provision() created (wizard_created true) or what adopt() took
     * over (false), on the instance `base_url` names (story 71; a map stored
     * before it has none and counts as the connected instance's, D3). On
     * Pro, Update workflow adds `credentials.wordpress` and that Application
     * Password to a map either made without them (bug 113). Not in OPTION:
     * save() and forget() rewrite that one whole. (Free code: the Pro key
     * and method are not spelled here, bin/build-free.php's survivor check.)
     */
    const SETUP_OPTION = 'postquality_n8n_setup';

    /** The active workflows, one page of 250 (n8n's maximum `limit`): the diagnosis and the adoption read them. */
    const ACTIVE_WORKFLOWS = '/workflows?active=true&limit=250&excludePinnedData=true';

    /**
     * Own option (autoload off, deleted on uninstall): what a failed run's
     * rollback could not remove from n8n, {base_url, workflow_id?,
     * credentials: [id, …], orphan?: {name, credentials: [id, …]}, at}
     * (entry 5, D1). `orphan` is the fingerprint of a workflow whose
     * creation got no answer and that n8n did not list yet (bug 112): the
     * name sent and the run's credential ids. The next provision() removes
     * it first, looking the fingerprint up again.
     */
    const LEFTOVERS_OPTION = 'postquality_n8n_leftovers';

    /**
     * Seconds the workflow creation may take (bug 112); every other n8n call
     * waits 10. On a cold n8n the first POST /workflows loads each node's
     * class from disk and took over 10 s, and n8n creates the workflow even
     * after the client has gone (memory/n8n-provisioning.md).
     */
    const CREATE_TIMEOUT = 30;

    /**
     * DELETE calls of a workflow at most, while n8n answers 409 (bug 114):
     * right after the deactivate, n8n 2.46.6 answers "Workflow is still
     * being unpublished" for about 0.4 s (memory/n8n-provisioning.md).
     */
    const UNPUBLISH_DELETES = 4;

    /**
     * Own option (autoload off, deleted on uninstall): {at} while a
     * provisioning run is on its way (bug 72, D1): claimed before the first
     * outgoing call, released on every exit, so a second run started during
     * the first is refused as a setup already running (bug 143). Not a placeholder setup
     * map, which would turn the page "set up" during the run. See
     * memory/n8n-provisioning.md (publication outbox finding, 2026-10-20).
     */
    const LOCK_OPTION = 'postquality_n8n_provisioning';

    /** A lock older than this (seconds) is a run PHP killed mid-way: the next run takes it over. */
    const LOCK_TTL = 300;

    /**
     * The stored connection. `probe` is the last probe of the stored key
     * ({ok, cause, message, at}), passing or refused (story 74: a refusal of
     * the stored key replaces it, record_refusal()), null when no key is
     * stored; connected() reads it. `failed` is
     * the last failed probe that offers the manual path ({cause, message
     * without the manual-path sentence, at}), null when none (entry 2): the
     * Set up by hand section says why its reader is on the manual path.
     *
     * @return array{base_url: string, api_key: string, probe: ?array, failed: ?array}
     */
    public static function connection(): array {
        $stored = get_option( self::OPTION, [] );

        return array_merge(
            [ 'base_url' => '', 'api_key' => '', 'probe' => null, 'failed' => null ],
            is_array( $stored ) ? $stored : []
        );
    }

    /**
     * What a REST reply may carry: never the key itself. `key_hint` is the
     * stored key's last four characters, computed here and never stored,
     * empty when no key is stored or it is shorter than KEY_HINT_MIN_LENGTH.
     * `setup` is what the setup map says of itself ({wizard_created, at,
     * host, same_instance}: the host of the instance it was made on, '' for
     * a map stored before story 71, and whether that is the connected one),
     * null without one; `adoptable` whether the plugin may take over the
     * site's workflow (entry 8: a passing key, a saved webhook URL, no map);
     * `rotatable` whether it may rotate the webhook token (entry 10: a
     * passing key, a map, the saved URL on the map's path) — the same gate
     * that offers the workflow update (entry 9), managed_blocked().
     * `connected` is connected(), the one predicate every reader of
     * "connected" asks (story 74); `probe` stays for its message and date.
     *
     * @return array{base_url: string, key_set: bool, key_hint: string, probe: ?array, connected: bool, setup: ?array, adoptable: bool, rotatable: bool}
     */
    public static function public_state(): array {
        $connection = self::connection();
        $key        = (string) $connection['api_key'];
        $setup      = get_option( self::SETUP_OPTION, false );

        return [
            'base_url'  => $connection['base_url'],
            'key_set'   => '' !== $key,
            'key_hint'  => strlen( $key ) >= self::KEY_HINT_MIN_LENGTH ? substr( $key, -4 ) : '',
            'probe'     => $connection['probe'],
            'connected' => self::connected(),
            'setup'     => is_array( $setup ) ? [
                'wizard_created' => ! empty( $setup['wizard_created'] ),
                'at'             => (int) ( $setup['at'] ?? 0 ),
                'host'           => self::host( (string) ( $setup['base_url'] ?? '' ) ),
                'same_instance'  => self::same_instance( $setup ),
            ] : null,
            'adoptable' => null === self::adoption_blocked(),
            'rotatable' => null === self::managed_blocked(),
        ];
    }

    /** Store a connection whose probe passed; a recorded failure goes. */
    public static function save( string $base_url, string $api_key, array $probe ): void {
        update_option( self::OPTION, [ 'base_url' => $base_url, 'api_key' => $api_key, 'probe' => $probe ], false );
    }

    /** Forget the key, its probe and a recorded failure; the base URL stays. */
    public static function forget(): void {
        update_option( self::OPTION, [ 'base_url' => self::connection()['base_url'] ], false );
    }

    /**
     * Keep a failed probe's cause for the Set up by hand section (entry 2,
     * D1): only the causes that offer the manual path — the results
     * failure() builds through manual(), the one place that sets `reason` —
     * and only `failed` changes, so the stored URL, key and probe stay as
     * they were. The message is the cause sentence without
     * the manual-path one.
     */
    public static function record_failure( array $probe ): void {
        if ( ! empty( $probe['ok'] ) || ! isset( $probe['reason'] ) ) {
            return;
        }
        $stored = get_option( self::OPTION, [] );
        $stored = is_array( $stored ) ? $stored : [];

        $stored['failed'] = [ 'cause' => $probe['cause'], 'message' => $probe['reason'], 'at' => (int) $probe['at'] ];
        update_option( self::OPTION, $stored, false );
    }

    /**
     * The stored key was refused (story 74): its probe becomes this refusal
     * ({ok: false, cause, message, at}), so connected() and every reader of
     * it say so until a probe passes. Only `probe` changes: the URL, the key
     * and `failed` stay (Forget is the owner's). The callers know the key
     * refused was the stored one: request(), and Check again on the stored
     * address (PostQuality_REST_API::connect_n8n_callback()).
     */
    public static function record_refusal( array $probe ): void {
        $stored = get_option( self::OPTION, [] );
        $stored = is_array( $stored ) ? $stored : [];

        $stored['probe'] = array_intersect_key( $probe, [ 'ok' => 0, 'cause' => 0, 'message' => 0, 'at' => 0 ] );
        update_option( self::OPTION, $stored, false );
    }

    /**
     * Whether an n8n API key is stored and its last probe passed: the one
     * predicate behind every "connected" (story 74) — public_state(), the
     * wizard's Connect your n8n, the page state, the manual reason and the
     * gates of adoption, the managed actions, provisioning and Start over.
     */
    public static function connected(): bool {
        $connection = self::connection();

        return '' !== $connection['api_key'] && ! empty( $connection['probe']['ok'] );
    }

    public static function user_agent(): string {
        return 'PostQuality/' . POSTQUALITY_VERSION . ' (+https://postquality.com)';
    }

    /**
     * The instance's base URL: the origin (scheme, host, port) of what the
     * owner pasted, so an editor path like /home/workflows is dropped. HTTPS,
     * or http on localhost / 127.0.0.1 / ::1 only.
     * Skipped: n8n served under a sub-path (N8N_PATH) — add when an owner needs it.
     *
     * @return string|WP_Error The origin, or why the address is refused ('insecure' or 'invalid_url').
     */
    public static function origin( string $url ): string|WP_Error {
        $origin = self::origin_of( $url );
        if ( '' === $origin ) {
            return new WP_Error( 'invalid_url', __( 'Enter the full n8n address, for example https://n8n.example.com.', 'postquality' ) );
        }
        if ( ! preg_match( '#^http://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$#', $origin ) && ! str_starts_with( $origin, 'https://' ) ) {
            return new WP_Error( 'insecure', __( 'The n8n address must start with https:// (http:// works for localhost only). Nothing was sent.', 'postquality' ) );
        }

        return $origin;
    }

    /**
     * The origin of a URL — scheme://host[:port], lower-cased — or '' when
     * the scheme is not http(s) or the host is missing: the one parse behind
     * origin() and the admin's editor-link fallback (story 77).
     */
    public static function origin_of( string $url ): string {
        $parts  = wp_parse_url( trim( $url ) ) ?: [];
        $scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
        $host   = strtolower( (string) ( $parts['host'] ?? '' ) );
        if ( ! in_array( $scheme, [ 'http', 'https' ], true ) || '' === $host ) {
            return '';
        }

        return $scheme . '://' . $host . ( isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '' );
    }

    /** Whether an HTTP status code is 2xx: the one success test for every n8n and Anthropic reply (story 77). */
    public static function is_2xx( int $code ): bool {
        return $code >= 200 && $code < 300;
    }

    /**
     * One call to the stored instance's public API, e.g.
     * request( 'GET', '/workflows?limit=1' ).
     *
     * @param mixed $body    JSON-encoded when not null.
     * @param int   $timeout Seconds; only the workflow creation waits longer (CREATE_TIMEOUT, bug 112).
     * @return array{code: int, json: ?array}|WP_Error
     */
    public static function request( string $method, string $path, $body = null, int $timeout = 10 ): array|WP_Error {
        $connection = self::connection();
        if ( '' === $connection['api_key'] ) {
            return self::not_connected();
        }

        $response = self::call( $connection['base_url'], $connection['api_key'], $method, self::API_PATH . $path, $body, $timeout );
        // Story 74: every call with the stored key leaves here, so a 401 is the stored key refused.
        if ( ! is_wp_error( $response ) && 401 === $response['code'] ) {
            self::record_refusal( self::result( 'key', self::key_refused_sentence() ) );
        }

        return $response;
    }

    /**
     * Why a call needing a connected key is refused before any call: the
     * stored key's refusal when one is on record (story 74), else no key.
     */
    private static function not_connected(): WP_Error {
        $connection = self::connection();
        $probe      = $connection['probe'];
        $message    = '' !== $connection['api_key'] && is_array( $probe ) && empty( $probe['ok'] ) && '' !== (string) ( $probe['message'] ?? '' )
            ? (string) $probe['message']
            : __( 'No n8n API key is set. Connect your n8n instance on the n8n Workflow page.', 'postquality' );

        return new WP_Error( 'pqm_n8n_not_connected', $message, [ 'status' => 400 ] );
    }

    /** What a refused API key is told, on the probe and on the stored key's refusal (story 74). */
    private static function key_refused_sentence(): string {
        return __( 'n8n refused this API key. Create a new one in n8n under Settings → n8n API, then try again.', 'postquality' );
    }

    /**
     * The one place an HTTP call leaves for n8n. `$key` '' sends no key header.
     * `json` is the decoded body when it is a JSON object or list, else null.
     * `$timeout` is 10 s but for the workflow creation (bug 112, request()).
     *
     * @return array{code: int, json: ?array}|WP_Error
     */
    private static function call( string $origin, string $key, string $method, string $path, $body = null, int $timeout = 10 ): array|WP_Error {
        $headers = [ 'Accept' => 'application/json' ];
        if ( '' !== $key ) {
            $headers['X-N8N-API-KEY'] = $key;
        }
        $args = [
            'method'      => $method,
            'headers'     => $headers,
            'user-agent'  => self::user_agent(),
            'timeout'     => $timeout,
            'redirection' => 0,
        ];
        if ( null !== $body ) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body']                    = wp_json_encode( $body );
        }

        $response = wp_remote_request( $origin . $path, $args );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );

        return [
            'code' => (int) wp_remote_retrieve_response_code( $response ),
            'json' => is_array( $json ) ? $json : null,
        ];
    }

    /**
     * Can this instance be provisioned with this key? In order: the URL rule
     * (no call when refused), then the ten calls of SCOPE_PROBES, one per
     * scope the setup uses, each with an id that cannot exist or a body n8n
     * must refuse (decision D2: nothing in n8n changes). The first call, a
     * one-item workflow list, is the key's test. A JSON 403 on any call is a
     * missing scope; every other answer that is not "present" (400, 404 or
     * 415 with JSON; the list: 2xx with JSON) ends the probe with its cause as
     * before, and all ten calls are made so the refusal names every missing
     * scope (story 169). The list's 403 counts as a scope only when it is
     * n8n's exact body and some later call answers something else (AWS API
     * Gateway sends the same body, on every call). No version is read: n8n
     * 2.42.3 exposes none to an API key (owner probe 2026-10-13), so the
     * endpoint probe is the version check.
     *
     * Cost: ten calls in sequence, usually 1-3 s; at the 10 s timeout the first
     * WP_Error stops the probe. A slow n8n (more than about 3 s a call) could
     * reach PHP's max_execution_time: Requests::request_multiple() is the
     * upgrade path, added when a slow instance is reported.
     *
     * @return array{ok: bool, cause: string, message: string, at: int, reason?: string}
     *         `cause`: '' when ok, else insecure, invalid_url, key, scoped,
     *         api_disabled, proxy, unreachable, missing_endpoint or unexpected. A failure that
     *         offers the manual path also carries `reason`, the message
     *         without the manual-path sentence (record_failure() keeps it).
     */
    public static function probe( string $url, string $key ): array {
        $origin = self::origin( $url );
        if ( is_wp_error( $origin ) ) {
            return self::result( $origin->get_error_code(), $origin->get_error_message() );
        }

        $missing   = [];
        $answered  = false; // a call that was not a scope refusal
        $first_403 = null;
        foreach ( self::SCOPE_PROBES as $index => [ $scope, $method, $path, $kind ] ) {
            $answer = self::call( $origin, $key, $method, self::API_PATH . $path, self::probe_body( $kind ) );
            $is_list = 0 === $index;

            if ( ! is_wp_error( $answer ) && 403 === $answer['code'] && null !== $answer['json'] ) {
                if ( $is_list && self::SCOPE_REFUSED_BODY !== $answer['json'] ) {
                    return self::failure( $answer, false ); // Another JSON 403 on the list: a proxy, as before.
                }
                if ( $is_list ) {
                    $first_403 = $answer;
                }
                $missing[] = $scope;
                continue;
            }

            if ( ! is_wp_error( $answer ) && in_array( $scope, [ 'workflow:create', 'credential:create' ], true ) && self::is_2xx( $answer['code'] ) ) {
                // The refused body was accepted: something may now exist in n8n, and every retry would add another.
                return self::manual( 'unexpected', sprintf(
                    /* translators: %d: HTTP status code n8n answered */
                    __( 'n8n accepted a test request it should refuse (HTTP %d), so the check stopped. Do not check again: set up by hand for now, and remove any empty workflow or credential the test left in n8n.', 'postquality' ),
                    $answer['code']
                ) );
            }

            if ( is_wp_error( $answer ) || ! self::scope_present( $scope, $is_list, $answer ) ) {
                return self::failure( $answer, ! $is_list );
            }
            $answered = true;
        }

        if ( null !== $first_403 && ! $answered ) {
            // Every call refused with n8n's own body: a gateway in front of it, not ten missing scopes.
            return self::failure( $first_403, false );
        }
        if ( $missing ) {
            return self::manual( 'scoped', sprintf(
                /* translators: %s: the missing n8n API key scopes, e.g. "workflow:delete, credential:create" */
                __( 'This API key lacks scopes the setup needs: %s. In n8n under Settings → n8n API, use a key with Custom scopes that include them, then try again.', 'postquality' ),
                implode( ', ', $missing )
            ) );
        }

        return [ 'ok' => true, 'cause' => '', 'message' => __( 'Connected to n8n.', 'postquality' ), 'at' => time() ];
    }

    /** The body a probe sends: none, an empty object (a body-less PATCH gets 415 before the route is known), or the wrong types a create must refuse. */
    private static function probe_body( string $kind ) {
        return match ( $kind ) {
            'empty'      => (object) [],
            'workflow'   => [ 'name' => 0, 'nodes' => 0, 'connections' => 0, 'settings' => 0 ],
            'credential' => [ 'name' => 0, 'type' => 0, 'data' => 0 ],
            default      => null,
        };
    }

    /**
     * Did this call reach a handler that holds the key's scope? The list: a
     * 2xx with JSON. Every other probe: 400, 404 or 415 with JSON, whatever
     * the message (a handler says "Not Found" for an unknown id on DELETE and
     * GET; the router's generic lower-case "not found" is told apart on the
     * two ROUTE_CHECKED probes only).
     */
    private static function scope_present( string $scope, bool $is_list, array $answer ): bool {
        if ( $is_list ) {
            return self::is_2xx( $answer['code'] ) && null !== $answer['json'];
        }
        if ( in_array( $scope, self::ROUTE_CHECKED, true ) ) {
            return self::route_exists( $answer );
        }

        return in_array( $answer['code'], [ 400, 404, 415 ], true ) && null !== $answer['json'];
    }

    /**
     * Decision D2, as n8n 2.42.3 answers (owner probe 2026-10-13): a missing
     * route gets the router's generic `{"message":"not found"}`; an existing
     * one reaches its handler, which refuses the unknown id with its own
     * message ("Credential not found", "You do not have permission to
     * activate this workflow…"), or its validator (400, 415).
     */
    private static function route_exists( array $response ): bool {
        $message = $response['json']['message'] ?? null;

        return in_array( $response['code'], [ 400, 404, 415 ], true ) && is_string( $message ) && 'not found' !== strtolower( trim( $message ) );
    }

    /**
     * The cause of an answer that is not the expected one, each pointing to
     * the manual path. `$on_route`: the answer came from the route probe,
     * where a 405, or a 404 that is the router's generic "not found" (or a
     * JSON 404 without a message), means the endpoint is missing; a non-JSON
     * answer is never read as a missing endpoint. A 401 anywhere is the key
     * refused; a 403 here is a proxy's (n8n's own scope refusal, a JSON 403,
     * is told apart in probe() before it gets here, story 169; a WAF page is
     * not JSON). Each cause sentence is
     * built once: `message` appends the manual-path sentence, `reason`
     * carries it bare for record_failure().
     *
     * @param array|WP_Error $response
     */
    private static function failure( $response, bool $on_route ): array {
        if ( is_wp_error( $response ) ) {
            return self::manual( 'unreachable', sprintf(
                /* translators: %s: connection error message */
                __( 'Could not reach n8n: %s. Check the address and that n8n is running.', 'postquality' ),
                $response->get_error_message()
            ) );
        }

        $code = $response['code'];

        if ( $on_route && ( 405 === $code || ( 404 === $code && null !== $response['json'] ) ) ) {
            return self::manual( 'missing_endpoint', sprintf(
                /* translators: %s: tested n8n version, e.g. "2.42.3" */
                __( 'Your n8n lacks an API endpoint the setup needs. Update n8n to %s or later.', 'postquality' ),
                self::TESTED_VERSION
            ) );
        }
        if ( 401 === $code ) {
            return self::result( 'key', self::key_refused_sentence() );
        }
        if ( ! $on_route && 404 === $code ) {
            return self::manual( 'api_disabled', __( 'n8n answered 404: the public API is turned off on this instance (N8N_PUBLIC_API_DISABLED), or this is not your n8n address. Check the address.', 'postquality' ) );
        }
        if ( 403 === $code || null === $response['json'] ) {
            return self::manual( 'proxy', __( 'n8n did not answer as expected: a proxy or firewall in front of it is the likely cause. Allow calls from this site to the /api/v1/ path of n8n.', 'postquality' ) );
        }

        return self::manual( 'unexpected', sprintf(
            /* translators: %d: HTTP status code */
            __( 'n8n answered HTTP %d. Try again in a moment.', 'postquality' ),
            $code
        ) );
    }

    /** A failed result whose message offers the manual path; `reason` is the bare cause sentence. */
    private static function manual( string $cause, string $sentence ): array {
        $message = $sentence . ' ' . __( 'Or set up the workflow by hand: the steps are under Set up by hand on this page.', 'postquality' );

        return self::result( $cause, $message ) + [ 'reason' => $sentence ];
    }

    private static function result( string $cause, string $message ): array {
        return [ 'ok' => false, 'cause' => $cause, 'message' => $message, 'at' => time() ];
    }

    /* ─── Mis-wiring diagnosis (entry 7) ─────────────────────────────── */

    /**
     * Is the workflow behind the saved webhook URL wired to the right
     * credentials? GET only. The workflow is found by the setup map's id
     * while the URL's path is the map's (entry 8, D3: the status block
     * describes what the site calls) and the map is the connected
     * instance's (story 71: its ids mean nothing elsewhere), else as the active workflow whose
     * Webhook trigger path is the URL's last segment; never by name. Its
     * published nodes are read (n8n 2.x runs `activeVersion`; the editor's
     * save changes only the draft, while the API's PUT republishes —
     * memory/n8n-provisioning.md, seen 2026-10-16 on n8n 2.42.x), disabled
     * ones skipped; miswiring() names the shape.
     *
     * @return string|null The sentence naming the nodes, the credential and
     *                     the fix; '' when the workflow is clean or no key is
     *                     stored; null when the check could not run (n8n
     *                     unreachable or refusing, no matching workflow).
     */
    public static function diagnose( string $webhook_url ): ?string {
        if ( '' === self::connection()['api_key'] ) {
            return '';
        }
        if ( ! self::connected() ) {
            return null; // Story 74: a refused key is not sent again; the refusal on record stays as it was.
        }
        $setup = get_option( self::SETUP_OPTION, false );
        $setup = is_array( $setup ) && '' !== (string) ( $setup['workflow_id'] ?? '' ) && self::same_instance( $setup )
            && self::webhook_segment( $webhook_url ) === (string) ( $setup['path'] ?? '' ) ? $setup : null;

        if ( null !== $setup ) {
            $response = self::request( 'GET', '/workflows/' . rawurlencode( (string) $setup['workflow_id'] ) );
            $nodes    = self::answered( $response ) ? self::published_nodes( $response['json'] ) : null;
        } else {
            $workflow = self::workflow_at( $webhook_url );
            $nodes    = is_array( $workflow ) ? $workflow['nodes'] : null;
        }
        if ( null === $nodes || null === self::trigger( $nodes ) ) {
            return null; // n8n did not answer, no workflow listens there, or not a workflow read (a 2xx `{}`).
        }

        // D1: a site without Application Passwords leaves Update WP Post (Rewrite) without a credential (bug 113).
        return self::miswiring( $nodes, null !== $setup && ! isset( $setup['credentials']['wordpress'] ), false );
    }

    /**
     * The wiring the diagnosis reports among these published nodes (their
     * trigger included), as one sentence; '' when clean. Nodes are told
     * apart by type and parameters, never by their names, which the owner
     * may change. Three shapes count, the first found is reported: Claude
     * nodes carrying the trigger's credential (the 2026-10-13 import), then
     * a Claude node or the trigger carrying a credential of another type
     * than Header Auth (n8n's native Anthropic credential, say: story 67,
     * E7), then nodes that need a credential and have none. Node and
     * credential names are n8n's: the sentence is raw text, escaped where
     * it is shown.
     *
     * @param bool $skip_basic The node saving a rewrite (httpBasicAuth) may go without one.
     * @param bool $adopting   The adoption (entry 8) asks: the sentence ends "then try again", not "then test again".
     */
    private static function miswiring( array $nodes, bool $skip_basic, bool $adopting ): string {
        $trigger = self::trigger( $nodes ) ?? [];
        $hook    = (string) ( $trigger['credentials']['httpHeaderAuth']['id'] ?? '' );
        $shared  = [];
        $other   = [];
        $missing = [];
        foreach ( $nodes as $node ) {
            $parameters  = is_array( $node['parameters'] ?? null ) ? $node['parameters'] : [];
            $credentials = is_array( $node['credentials'] ?? null ) ? $node['credentials'] : [];
            $name        = (string) ( $node['name'] ?? '' );

            if ( '' !== $hook && self::is_claude( $node ) && $hook === (string) ( $credentials['httpHeaderAuth']['id'] ?? '' ) ) {
                $shared[] = $name;
            }
            // The trigger and the Claude nodes take Header Auth: any other linked type is the wrong one.
            if ( ( self::is_claude( $node ) || $node === $trigger ) && self::has_credential( $credentials )
                && ! self::has_credential( array_intersect_key( $credentials, [ 'httpHeaderAuth' => true ] ) ) ) {
                $other[] = $name;
            }
            $auth = (string) ( $parameters['authentication'] ?? '' );
            if ( '' !== $auth && 'none' !== $auth && ! self::has_credential( $credentials )
                && ! ( $skip_basic && 'httpBasicAuth' === ( $parameters['genericAuthType'] ?? '' ) ) ) {
                $missing[] = $name;
            }
        }

        if ( [] !== $shared ) {
            $credential = (string) ( $trigger['credentials']['httpHeaderAuth']['name'] ?? '' );
            // The notes sit above statements, where Freemius's re-print of the Free build keeps them (bug 125).
            if ( '' === $credential ) {
                if ( $adopting ) {
                    /* translators: %s: n8n node names, e.g. "Claude - Review Agent and Claude - SEO Agent" */
                    $format = __( 'In n8n, the webhook credential is set on %s instead of your Anthropic credential: pick the Anthropic one there, publish the workflow, then try again.', 'postquality' );
                } else {
                    /* translators: %s: n8n node names, e.g. "Claude - Review Agent and Claude - SEO Agent" */
                    $format = __( 'In n8n, the webhook credential is set on %s instead of your Anthropic credential: pick the Anthropic one there, publish the workflow, then test again.', 'postquality' );
                }

                return sprintf( $format, wp_sprintf( '%l', $shared ) );
            }

            if ( $adopting ) {
                /* translators: 1: the n8n credential's name, e.g. "Header Auth account"; 2: n8n node names, e.g. "Claude - Review Agent and Claude - SEO Agent" */
                $format = __( 'In n8n, the webhook credential “%1$s” is set on %2$s instead of your Anthropic credential: pick the Anthropic one there, publish the workflow, then try again.', 'postquality' );
            } else {
                /* translators: 1: the n8n credential's name, e.g. "Header Auth account"; 2: n8n node names, e.g. "Claude - Review Agent and Claude - SEO Agent" */
                $format = __( 'In n8n, the webhook credential “%1$s” is set on %2$s instead of your Anthropic credential: pick the Anthropic one there, publish the workflow, then test again.', 'postquality' );
            }

            return sprintf( $format, $credential, wp_sprintf( '%l', $shared ) );
        }
        if ( [] !== $other ) {
            if ( $adopting ) {
                /* translators: %s: n8n node names, e.g. "Claude - Review Agent and Claude - SEO Agent" */
                $format = __( 'In n8n, %s uses a credential of another type than Header Auth: pick the Header Auth credential made for it there (your Anthropic credential in a Claude node, the webhook credential in the Webhook Trigger), publish the workflow, then try again.', 'postquality' );
            } else {
                /* translators: %s: n8n node names, e.g. "Claude - Review Agent and Claude - SEO Agent" */
                $format = __( 'In n8n, %s uses a credential of another type than Header Auth: pick the Header Auth credential made for it there (your Anthropic credential in a Claude node, the webhook credential in the Webhook Trigger), publish the workflow, then test again.', 'postquality' );
            }

            return sprintf( $format, wp_sprintf( '%l', $other ) );
        }
        if ( [] !== $missing ) {
            return self::no_credential( $missing, $adopting );
        }

        return '';
    }

    /** The sentence for nodes that need a credential and have none; `$adopting` as in miswiring(). */
    private static function no_credential( array $names, bool $adopting ): string {
        if ( $adopting ) {
            /* translators: %s: n8n node names, e.g. "Update WP Post (Rewrite)" */
            $format = __( 'In n8n, no credential is set on %s: add one there, publish the workflow, then try again.', 'postquality' );
        } else {
            /* translators: %s: n8n node names, e.g. "Update WP Post (Rewrite)" */
            $format = __( 'In n8n, no credential is set on %s: add one there, publish the workflow, then test again.', 'postquality' );
        }

        return sprintf( $format, wp_sprintf( '%l', $names ) );
    }

    /** Whether a node calls Claude: an HTTP Request to api.anthropic.com. */
    private static function is_claude( array $node ): bool {
        return str_contains( (string) ( $node['parameters']['url'] ?? '' ), 'api.anthropic.com' );
    }

    /** The webhook URL's path after /webhook/, '' when it has none. */
    private static function webhook_segment( string $webhook_url ): string {
        $path = (string) wp_parse_url( $webhook_url, PHP_URL_PATH );
        $at   = strpos( $path, '/webhook/' );

        return false === $at ? '' : trim( substr( $path, $at + strlen( '/webhook/' ) ), '/' );
    }

    /**
     * The active workflow whose Webhook trigger path is the URL's segment
     * after /webhook/: {id, name, path, nodes} (its published nodes), null
     * when none listens there. Ceiling: one page of 250 active workflows
     * (n8n's maximum `limit`); following `nextCursor` is the upgrade path.
     *
     * @return array{id: string, name: string, path: string, nodes: array[]}|WP_Error|null
     *         WP_Error (502 pqm_adoption_failed) when n8n did not answer.
     */
    private static function workflow_at( string $webhook_url ): array|WP_Error|null {
        $path = self::webhook_segment( $webhook_url );
        if ( '' === $path ) {
            return null;
        }

        $response = self::request( 'GET', self::ACTIVE_WORKFLOWS );
        if ( ! self::answered( $response ) ) {
            return new WP_Error( 'pqm_adoption_failed', self::could_not( 'read', $response ), [ 'status' => 502 ] );
        }
        foreach ( (array) ( $response['json']['data'] ?? [] ) as $workflow ) {
            $id      = is_array( $workflow ) && is_scalar( $workflow['id'] ?? null ) ? (string) $workflow['id'] : '';
            $nodes   = '' !== $id ? self::published_nodes( $workflow ) : [];
            $trigger = self::trigger( $nodes );
            if ( null !== $trigger && trim( (string) ( $trigger['parameters']['path'] ?? '' ), '/' ) === $path ) {
                return [ 'id' => $id, 'name' => (string) ( $workflow['name'] ?? '' ), 'path' => $path, 'nodes' => $nodes ];
            }
        }

        return null;
    }

    /**
     * A workflow's published nodes (`activeVersion`, else the draft `nodes`
     * when n8n gives no published version), disabled ones left out.
     *
     * @return array[]
     */
    private static function published_nodes( array $workflow ): array {
        $nodes = $workflow['activeVersion']['nodes'] ?? $workflow['nodes'] ?? [];

        return array_values( array_filter( is_array( $nodes ) ? $nodes : [], static fn( $node ) => is_array( $node ) && empty( $node['disabled'] ) ) );
    }

    /** The Webhook trigger among these nodes, null when there is none. */
    private static function trigger( array $nodes ): ?array {
        foreach ( $nodes as $node ) {
            if ( 'n8n-nodes-base.webhook' === ( $node['type'] ?? '' ) ) {
                return $node;
            }
        }

        return null;
    }

    /** Whether a node's `credentials` link at least one credential by id. */
    private static function has_credential( array $credentials ): bool {
        foreach ( $credentials as $credential ) {
            if ( is_array( $credential ) && '' !== (string) ( $credential['id'] ?? '' ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a request() came back 2xx with a JSON object.
     *
     * @param array|WP_Error $response
     */
    private static function answered( $response ): bool {
        return ! is_wp_error( $response ) && self::is_2xx( $response['code'] ) && is_array( $response['json'] );
    }

    /* ─── Adoption of a hand-made workflow (entry 8) ─────────────────── */

    /**
     * What the plugin would manage: the active workflow listening on the
     * saved webhook URL's path, and the credentials its own nodes carry —
     * the trigger's is the webhook one, the Claude nodes' the Anthropic one,
     * the node saving a rewrite (httpBasicAuth) the WordPress one (D1).
     * One GET, the list read of the diagnosis; credential names are shown,
     * never matched. A wiring the diagnosis would report is refused with its
     * sentence, and so are Claude nodes on different credentials; a node
     * saving a rewrite without one leaves `wordpress` out (D2).
     *
     * @return array|WP_Error {workflow: {id, name, path}, credentials: {webhook: {id, name}, anthropic: {id, name}, wordpress?: {id, name}}}
     */
    public static function propose_adoption(): array|WP_Error {
        $blocked = self::adoption_blocked();
        if ( null !== $blocked ) {
            return $blocked;
        }
        $workflow = self::workflow_at( (string) postquality_get_settings()['n8n_webhook_url'] );
        if ( is_wp_error( $workflow ) ) {
            return $workflow;
        }
        // No Claude node: not a PostQuality workflow, whatever listens there.
        $claude = null === $workflow ? [] : array_values( array_filter( $workflow['nodes'], [ __CLASS__, 'is_claude' ] ) );
        if ( [] === $claude ) {
            return new WP_Error( 'pqm_workflow_not_found', __( 'No published workflow in n8n listens on your n8n Webhook URL. Check the URL, or publish the workflow in n8n, then try again.', 'postquality' ), [ 'status' => 404 ] );
        }

        $sentence = self::miswiring( $workflow['nodes'], true, true );
        if ( '' === $sentence && count( array_unique( array_map( static fn( $node ) => (string) ( $node['credentials']['httpHeaderAuth']['id'] ?? '' ), $claude ) ) ) > 1 ) {
            $sentence = sprintf(
                /* translators: %s: n8n node names, e.g. "Claude - Review Agent and Claude - SEO Agent" */
                __( 'In n8n, %s use different credentials: pick one Anthropic credential on all of them, publish the workflow, then try again.', 'postquality' ),
                wp_sprintf( '%l', array_map( static fn( $node ) => (string) ( $node['name'] ?? '' ), $claude ) )
            );
        }
        $trigger     = self::trigger( $workflow['nodes'] );
        $credentials = [
            'webhook'   => self::credential_of( $trigger, 'httpHeaderAuth' ),
            'anthropic' => self::credential_of( $claude[0], 'httpHeaderAuth' ),
        ];
        // A trigger without authentication, or Claude nodes on another credential type: nothing to map.
        foreach ( [ 'webhook' => [ $trigger ], 'anthropic' => $claude ] as $role => $nodes ) {
            if ( '' === $sentence && null === $credentials[ $role ] ) {
                $sentence = self::no_credential( array_map( static fn( $node ) => (string) ( $node['name'] ?? '' ), $nodes ), true );
            }
        }
        if ( '' !== $sentence ) {
            return new WP_Error( 'pqm_workflow_miswired', $sentence, [ 'status' => 409 ] );
        }

        foreach ( $workflow['nodes'] as $node ) {
            if ( 'httpBasicAuth' === ( $node['parameters']['genericAuthType'] ?? '' ) ) {
                $credentials['wordpress'] = self::credential_of( $node, 'httpBasicAuth' );
                break;
            }
        }

        return [
            'workflow'    => [ 'id' => $workflow['id'], 'name' => $workflow['name'], 'path' => $workflow['path'] ],
            'credentials' => array_filter( $credentials ),
        ];
    }

    /**
     * Store the setup map of the workflow the owner confirmed, in the shape
     * provision() stores, with `wizard_created` false. The proposal is read
     * again first, so the map is what n8n holds now: another workflow at the
     * URL than the one shown refuses (409 pqm_adoption_changed), a failed
     * read answers its own error, and a map stored meanwhile is kept (409
     * pqm_already_provisioned). Nothing else is written; n8n is only read.
     *
     * @return array|WP_Error The stored setup map.
     */
    public static function adopt( string $workflow_id ): array|WP_Error {
        $proposal = self::propose_adoption();
        if ( is_wp_error( $proposal ) ) {
            return $proposal;
        }
        if ( $proposal['workflow']['id'] !== $workflow_id ) {
            return new WP_Error( 'pqm_adoption_changed', __( 'n8n changed since you looked: another workflow listens on your n8n Webhook URL now. Press Let the plugin manage this workflow again to see it.', 'postquality' ), [ 'status' => 409 ] );
        }

        $setup = [
            'workflow_id'    => $workflow_id,
            'credentials'    => array_map( static fn( $credential ) => $credential['id'], $proposal['credentials'] ),
            'path'           => $proposal['workflow']['path'],
            'base_url'       => self::connection()['base_url'],
            'wizard_created' => false,
            'at'             => time(),
        ];
        // add_option(), not update_option(): a map a concurrent run stored during the read is never rewritten.
        if ( ! add_option( self::SETUP_OPTION, $setup, '', false ) ) {
            return self::already_provisioned();
        }

        return $setup;
    }

    /**
     * Why the plugin may not take the site's workflow over, null when it
     * may: a setup map already names one (as provision() refuses), no key
     * with a passing check, no saved webhook URL. Calls nothing.
     */
    private static function adoption_blocked(): ?WP_Error {
        if ( false !== get_option( self::SETUP_OPTION, false ) ) {
            return self::already_provisioned();
        }
        if ( ! self::connected() ) {
            return self::not_connected();
        }
        if ( '' === (string) postquality_get_settings()['n8n_webhook_url'] ) {
            return new WP_Error( 'pqm_webhook_url_missing', __( 'Save your n8n Webhook URL first: the plugin finds your workflow by it.', 'postquality' ), [ 'status' => 400 ] );
        }

        return null;
    }

    /**
     * The credential of this type a node links by id, {id, name}; null when none.
     *
     * @return array{id: string, name: string}|null
     */
    private static function credential_of( array $node, string $type ): ?array {
        $credential = $node['credentials'][ $type ] ?? null;
        $id         = is_array( $credential ) && is_scalar( $credential['id'] ?? null ) ? (string) $credential['id'] : '';

        return '' === $id ? null : [ 'id' => $id, 'name' => (string) ( $credential['name'] ?? '' ) ];
    }

    private static function already_provisioned(): WP_Error {
        return new WP_Error( 'pqm_already_provisioned', __( 'n8n is already set up for this site.', 'postquality' ) . ' ' . self::start_over_clause(), [ 'status' => 409 ] );
    }

    /** The provisioning lock is held: another run is on its way (bug 143), not a site already set up. */
    private static function setup_running(): WP_Error {
        return new WP_Error( 'pqm_setup_running', __( 'A setup of n8n is already running for this site. Wait a moment, then reload this page.', 'postquality' ), [ 'status' => 409 ] );
    }

    /* ─── Provisioning (entry 4) ─────────────────────────────────────── */

    /**
     * Set this site's workflow up on the connected instance, in order: check
     * the Anthropic key with Anthropic itself (n8n cannot test a generic
     * credential, spike 56); on the Pro build, create an Application Password
     * for the current user; create the credentials under the names the
     * template's nodes carry; create the build's workflow with every
     * credentialed node linked by id; activate it; store the setup map.
     * The provider key goes into the validation request and the Anthropic
     * credential only — never an option or a reply, and the plugin never
     * logs the keys itself. A refused step
     * after the first creation stops the run and goes through fail(): what
     * this run created is removed again (entry 5); a workflow creation
     * without an answer is looked up once by its name and this run's
     * credential ids, since n8n may have made it (bug 112, orphan_id()).
     * What an earlier rollback could not remove (LEFTOVERS_OPTION) is
     * removed before anything is created. An existing setup map refuses the run: nothing is adopted or
     * updated. One run at a time (bug 72): the run holds LOCK_OPTION from
     * before its first outgoing call until the map is stored or it failed,
     * and a run that finds the lock held is refused as a setup already
     * running (setup_running(), bug 143).
     *
     * @return array|WP_Error The stored setup map (SETUP_OPTION).
     */
    public static function provision( string $provider_key ): array|WP_Error {
        if ( false !== get_option( self::SETUP_OPTION, false ) ) {
            return self::already_provisioned();
        }
        if ( ! self::connected() ) {
            return self::not_connected();
        }
        if ( ! self::claim() ) {
            return self::setup_running();
        }
        $setup = self::run( $provider_key );
        delete_option( self::LOCK_OPTION );

        return $setup;
    }

    /**
     * Claim the provisioning lock at the database (bug 82). add_option()
     * reads, then writes, and two requests inside that gap both got the lock
     * (the 2026-10-20 walk); here the claim is one `INSERT IGNORE`, which the
     * database serializes: the duplicate key fails the second silently and it
     * affects 0 rows. A lock whose `at` is older than LOCK_TTL was left by a
     * run PHP killed mid-way (no exit of run() leaves it): taken over with a
     * compare-and-set UPDATE that replaces only the exact stale value read, so
     * two takeovers, or a takeover and a release, cannot both win; a value
     * without a fresh `at` (hand-edited, corrupted) is stale too, so the
     * ceiling holds for it. After each
     * raw write the Options API cache is brought in line as core does after
     * its own insert. A `false` from the database is not a claim: no run
     * without a lock. run() still re-reads the setup map under the lock
     * (bug 72: a run that finished between the gate and the claim).
     * Ceiling: a run killed by PHP keeps the lock 5 minutes; story 71's Start over is the way out before that.
     */
    private static function claim(): bool {
        global $wpdb;

        $lock = maybe_serialize( [ 'at' => time() ] );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $rows = $wpdb->query( $wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')",
            self::LOCK_OPTION,
            $lock
        ) );
        if ( false === $rows ) {
            return false;
        }
        if ( 1 === (int) $rows ) {
            self::cache_lock( $lock );
            return true;
        }
        $held = get_option( self::LOCK_OPTION, false );
        if ( false === $held ) {
            return false; // Released between the insert and the read: the next request claims the free row.
        }
        if ( (int) ( $held['at'] ?? 0 ) > time() - self::LOCK_TTL ) {
            return false; // Held fresh. Any other value (a hand-edited or corrupted one included) is stale: taken over below.
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $rows = $wpdb->query( $wpdb->prepare(
            "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
            $lock,
            self::LOCK_OPTION,
            maybe_serialize( $held )
        ) );
        if ( 1 !== (int) $rows ) {
            return false;
        }
        self::cache_lock( $lock );

        return true;
    }

    /**
     * The Options API cache after a raw write of the lock, as core's
     * add_option() does after its INSERT: the serialized value cached, the
     * key no longer in `notoptions`. Autoload is off, so `alloptions` is not touched.
     */
    private static function cache_lock( string $serialized ): void {
        wp_cache_set( self::LOCK_OPTION, $serialized, 'options' );
        $notoptions = wp_cache_get( 'notoptions', 'options' );
        if ( is_array( $notoptions ) && isset( $notoptions[ self::LOCK_OPTION ] ) ) {
            unset( $notoptions[ self::LOCK_OPTION ] );
            wp_cache_set( 'notoptions', $notoptions, 'options' );
        }
    }

    /** provision()'s body, under the lock: every return releases it there. */
    private static function run( string $provider_key ): array|WP_Error {
        // Read again under the lock: a run that finished between the gate and the claim stored a map (bug 72).
        if ( false !== get_option( self::SETUP_OPTION, false ) ) {
            return self::already_provisioned();
        }
        // Objects, not arrays: an empty `{}` in the template must stay one.
        $workflow = json_decode( (string) postquality_workflow_json() );
        if ( ! is_object( $workflow ) ) {
            return new WP_Error( 'pqm_provision_failed', __( 'The workflow template is missing from the plugin. Reinstall the plugin, then try again.', 'postquality' ), [ 'status' => 500, 'step' => 'template' ] );
        }

        $checked = self::check_provider_key( $provider_key );
        if ( is_wp_error( $checked ) ) {
            return $checked;
        }
        $dropped = self::remove_leftovers();
        if ( is_wp_error( $dropped ) ) {
            return $dropped;
        }

        $host        = postquality_site_host();
        $names       = self::credential_names( $host );
        $credentials = [
            'webhook'   => [ 'name' => $names['webhook'], 'type' => 'httpHeaderAuth', 'data' => [ 'name' => self::TOKEN_HEADER, 'value' => (string) postquality_get_settings()['webhook_token'] ] ],
            'anthropic' => [ 'name' => $names['anthropic'], 'type' => 'httpHeaderAuth', 'data' => [ 'name' => 'x-api-key', 'value' => $provider_key ] ],
        ];
        if ( postquality_fs()->is__premium_only() ) {
            $wordpress = self::wordpress_credential__premium_only( $host );
            if ( is_wp_error( $wordpress ) ) {
                return $wordpress;
            }
            $credentials['wordpress'] = $wordpress;
        }

        $ids     = []; // credential name => id; null = its node goes without a credential (D1, bug 113)
        $created = []; // role => id, for the setup map
        foreach ( $credentials as $role => $credential ) {
            if ( null === $credential['data'] ) {
                $ids[ $credential['name'] ] = null;
                continue;
            }
            // Name, type and data only: the Pro build's WordPress credential also carries a uuid for the revoke.
            $response = self::request( 'POST', '/credentials', [ 'name' => $credential['name'], 'type' => $credential['type'], 'data' => $credential['data'] ] );
            $id       = self::created_id( $response );
            if ( null === $id ) {
                // Skipped: a timed-out credential is named in the message, not looked up — add when a site reports a duplicate credential.
                return self::fail( 'credential_' . $role, self::stopped( 'credential_' . $role, $response ), $credentials, $created, null, null, is_wp_error( $response ) );
            }
            $ids[ $credential['name'] ] = $id;
            $created[ $role ]           = $id;
        }

        $body = self::linked_template( $workflow, $ids );
        if ( is_wp_error( $body ) ) {
            return self::fail( 'link', $body->get_error_message(), $credentials, $created );
        }
        $response    = self::request( 'POST', '/workflows', $body, self::CREATE_TIMEOUT );
        $workflow_id = self::created_id( $response );
        if ( null === $workflow_id ) {
            if ( ! is_wp_error( $response ) ) {
                return self::fail( 'workflow', self::stopped( 'workflow', $response ), $credentials, $created );
            }
            // No answer: n8n may have created the workflow all the same (bug 112). Never a retry of
            // the create (an n8n that ignores an Idempotency-Key would make a second one): one lookup.
            $orphan = [ 'name' => (string) $body['name'], 'credentials' => array_values( $created ) ];
            $found  = self::orphan_id( $orphan );
            $found  = is_string( $found ) ? $found : null; // no match or no answer: the fingerprint is recorded either way

            return self::fail( 'workflow', self::stopped( 'workflow', $response ), $credentials, $created, $found, null, false, null === $found ? $orphan : null );
        }

        $response = self::request( 'POST', '/workflows/' . rawurlencode( $workflow_id ) . '/activate', (object) [] );
        if ( is_wp_error( $response ) || $response['code'] < 200 || $response['code'] >= 300 ) {
            // n8n refuses with 409 when another active workflow already listens on this
            // site's webhook path (bug 75): a retry repeats it, so the way out is named instead.
            if ( ! is_wp_error( $response ) && 409 === $response['code'] ) {
                return self::fail(
                    'activate',
                    __( 'The n8n setup stopped while activating the workflow: another active workflow on this n8n instance already listens on this site\'s webhook path.', 'postquality' ),
                    $credentials,
                    $created,
                    $workflow_id,
                    __( 'If that workflow is this site\'s, paste its production URL as the n8n Webhook URL and choose Let the plugin manage this workflow on the n8n Workflow page; otherwise remove it in n8n, then try again.', 'postquality' )
                );
            }

            return self::fail( 'activate', self::stopped( 'activate', $response ), $credentials, $created, $workflow_id );
        }

        $setup = [
            'workflow_id'    => $workflow_id,
            'credentials'    => $created,
            'path'           => postquality_webhook_path(),
            'base_url'       => self::connection()['base_url'],
            'wizard_created' => true,
            'at'             => time(),
        ];
        if ( postquality_fs()->is__premium_only() ) {
            // Bug 73: the map names the Application Password the run created, so a later
            // removal of the setup (uninstall, Start over) revokes it. Never sent anywhere.
            if ( isset( $credentials['wordpress']['uuid'] ) ) {
                $setup['application_password'] = [ 'uuid' => $credentials['wordpress']['uuid'], 'user_id' => $credentials['wordpress']['user_id'] ];
            }
        }
        update_option( self::SETUP_OPTION, $setup, false );
        if ( null !== $dropped ) {
            // Story 71: on the returned map only, never stored — the reply names the host whose leftovers were dropped.
            $setup['dropped_leftovers'] = $dropped;
        }

        return $setup;
    }

    /**
     * The deterministic credential names, by role: what the template's
     * nodes carry once __PQM_SITE_HOST__ is filled, what provision()
     * creates, and what the Set up by hand section shows.
     *
     * @return array{webhook: string, anthropic: string, wordpress: string}
     */
    public static function credential_names( string $host ): array {
        return [ 'webhook' => 'PostQuality webhook - ' . $host, 'anthropic' => 'Anthropic - ' . $host, 'wordpress' => 'WordPress - ' . $host ];
    }

    /**
     * The decoded template (postquality_workflow_json(), objects) rendered for n8n:
     * the four keys a create or an update takes — `name`, `nodes`,
     * `connections`, `settings`, never `active` (the public API sets it
     * through activate only) — with every credentialed node linked by id.
     * Linked by credential name, the one thing the template carries: `$ids`
     * is template credential name => id, null for a credential the setup
     * does not have (D1: no Application Passwords; a map without that role);
     * `$names` is template credential name => the name n8n shows beside
     * that id, the template's own when absent (entry 9: an adopted
     * workflow's credentials carry the owner's names). Both builds'
     * templates carry two httpHeaderAuth credentials, so the type alone
     * would not tell them apart. A template credential `$ids` does not
     * name is the plugin's own fault: WP_Error `pqm_template_link`.
     * Bug 113 (decision 2): nothing is ever sent with a credential that has
     * no id (why: memory/n8n-provisioning.md, the n8n 2.46.6 credential
     * check). A null id drops that entry from its node, and a `credentials`
     * left empty goes too.
     *
     * @return array{name: mixed, nodes: array, connections: object, settings: object}|WP_Error
     */
    private static function linked_template( object $workflow, array $ids, array $names = [] ): array|WP_Error {
        foreach ( $workflow->nodes as $node ) {
            foreach ( (array) ( $node->credentials ?? [] ) as $type => $ref ) {
                $name = (string) ( $ref->name ?? '' );
                if ( ! array_key_exists( $name, $ids ) ) {
                    return new WP_Error( 'pqm_template_link', sprintf(
                        /* translators: %s: credential name from the workflow template */
                        __( 'The workflow template names a credential the setup does not create (%s).', 'postquality' ),
                        $name
                    ), [ 'status' => 500 ] );
                }
                if ( null === $ids[ $name ] ) {
                    unset( $node->credentials->{$type} );
                } else {
                    $node->credentials->{$type} = [ 'id' => $ids[ $name ], 'name' => $names[ $name ] ?? $name ];
                }
            }
            if ( isset( $node->credentials ) && [] === get_object_vars( $node->credentials ) ) {
                unset( $node->credentials );
            }
        }

        return [
            'name'        => $workflow->name,
            'nodes'       => $workflow->nodes,
            'connections' => $workflow->connections,
            'settings'    => $workflow->settings,
        ];
    }

    /**
     * Ask Anthropic whether it accepts the key: the cheapest authenticated
     * call, raw (the plugin ships no SDK). Null when it does. 401/403 is a
     * refused key; a 400 naming an Organization-scoped key is refused with
     * the plugin's own sentence (what Anthropic answers: memory/n8n-provisioning.md);
     * anything else (no answer, 5xx, 429) means the key could not be checked.
     * No error carries the key or Anthropic's text.
     */
    private static function check_provider_key( string $key ): ?WP_Error {
        if ( '' === $key ) {
            return new WP_Error( 'pqm_provider_key_invalid', __( 'Enter your Anthropic API key. Create one in the Claude Console under API keys.', 'postquality' ), [ 'status' => 400 ] );
        }

        // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- The key check sends no prompt; wp_ai_client_prompt() needs WordPress 7.0, above the 6.6 floor.
        $response = wp_remote_get( 'https://api.anthropic.com/v1/models?limit=1', [
            'headers'     => [ 'x-api-key' => $key, 'anthropic-version' => '2023-06-01' ],
            'user-agent'  => self::user_agent(),
            'timeout'     => 10,
            'redirection' => 0,
        ] );
        $code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );

        if ( self::is_2xx( $code ) ) {
            return null;
        }
        if ( 401 === $code || 403 === $code ) {
            return new WP_Error( 'pqm_provider_key_invalid', __( 'Anthropic refused this API key. Copy it again from the Claude Console under API keys. Nothing was created in n8n.', 'postquality' ), [ 'status' => 400 ] );
        }
        if ( 400 === $code ) {
            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if (
                is_array( $body )
                && isset( $body['error']['type'], $body['error']['message'] )
                && 'invalid_request_error' === $body['error']['type']
                && is_string( $body['error']['message'] )
                && str_starts_with( $body['error']['message'], 'This API key is not scoped to a workspace' )
            ) {
                return new WP_Error( 'pqm_provider_key_invalid', __( 'This API key is scoped to the Organization, and the workflow needs a key scoped to one workspace. Create one in the Claude Console under API keys, with Scope set to a workspace. Nothing was created in n8n.', 'postquality' ), [ 'status' => 400 ] );
            }
        }

        return new WP_Error( 'pqm_provider_unreachable', sprintf(
            /* translators: %s: what went wrong, e.g. "HTTP 529" or a connection error */
            __( 'Could not check the Anthropic API key (%s). Try again in a moment. Nothing was created in n8n.', 'postquality' ),
            is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . $code
        ), [ 'status' => 502 ] );
    }

    /**
     * The Pro build's WordPress credential, for the node that saves a
     * rewrite: a new Application Password of the current user (provision(),
     * and Update workflow on a map without one, bug 113). `data` is null
     * when the site offers no Application Passwords (D1): the credential is
     * not created and its node goes without a credential. `uuid` and
     * `user_id` name the created Application Password for its revoke (a
     * failed run or credential, the setup map's removal); they never go to n8n.
     */
    private static function wordpress_credential__premium_only( string $host ): array|WP_Error {
        $credential = [ 'name' => self::credential_names( $host )['wordpress'], 'type' => 'httpBasicAuth', 'data' => null ];
        $user       = wp_get_current_user();
        if ( ! wp_is_application_passwords_available_for_user( $user ) ) {
            return $credential;
        }

        $created = WP_Application_Passwords::create_new_application_password( $user->ID, [ 'name' => 'PostQuality (n8n) ' . gmdate( 'Y-m-d H:i:s' ) ] );
        if ( is_wp_error( $created ) ) {
            return new WP_Error( 'pqm_provision_failed', sprintf(
                /* translators: %s: why WordPress refused, e.g. "Each application name should be unique." */
                __( 'Could not create the Application Password for n8n: %s Nothing was created in n8n.', 'postquality' ),
                $created->get_error_message()
            ), [ 'status' => 500, 'step' => 'application_password' ] );
        }
        $credential['data']    = [ 'user' => $user->user_login, 'password' => $created[0] ];
        $credential['uuid']    = $created[1]['uuid'];
        $credential['user_id'] = (int) $user->ID;

        return $credential;
    }

    /**
     * The one deleter of an Application Password the plugin created (bug 73,
     * D2): a failed run's (fail()), a refused credential's at Update
     * (connect_wordpress__premium_only(), bug 113) or the setup map's
     * (revoke_setup_password__premium_only()). WordPress stores only its
     * hash, so a later provisioning can never reuse it: revoked, never kept.
     */
    private static function revoke_application_password__premium_only( int $user_id, string $uuid ): void {
        WP_Application_Passwords::delete_application_password( $user_id, $uuid );
    }

    /**
     * Revoke the Application Password the setup map names, if it names one:
     * what removes the map calls it first (PostQuality_Activator::uninstall() now;
     * story 71's Start over later). A map without one (set up by an earlier
     * version, adopted or on the Free build and not updated on Pro since,
     * or without Application Passwords) or no map: no call.
     */
    public static function revoke_setup_password__premium_only(): void {
        $setup    = get_option( self::SETUP_OPTION, false );
        $password = is_array( $setup ) ? ( $setup['application_password'] ?? null ) : null;
        if ( is_array( $password ) && isset( $password['uuid'], $password['user_id'] ) ) {
            self::revoke_application_password__premium_only( (int) $password['user_id'], (string) $password['uuid'] );
        }
    }

    /**
     * The id n8n gave a created object, null when the call did not create one.
     *
     * @param array|WP_Error $response
     */
    private static function created_id( $response ): ?string {
        if ( is_wp_error( $response ) || $response['code'] < 200 || $response['code'] >= 300 ) {
            return null;
        }
        $id = $response['json']['id'] ?? null;

        return is_scalar( $id ) && '' !== (string) $id ? (string) $id : null;
    }

    /**
     * Bug 112: the id of the workflow a creation without an answer made all
     * the same; false when n8n listed no match, null when it did not answer
     * (a WP_Error, a refused key, a 5xx: the next setup then keeps the
     * fingerprint, remove_leftovers()). One GET by the
     * name sent; n8n matches `name` as `LIKE %name%` (memory/n8n-provisioning.md,
     * the n8n 2.46.6 findings), so a workflow counts only with exactly that
     * name and a node carrying one of the fingerprint's credential ids — a
     * hand-imported workflow carries the same name, a "… copy" the same
     * ids. Never the name alone, never GET /credentials. n8n keeps a node's
     * credential id after that credential is deleted, so a rolled-back
     * run's workflow is still found by the next setup.
     * Ceiling: one page of 250 (n8n's maximum `limit`); `nextCursor` is the upgrade path.
     *
     * @param array $orphan {name, credentials: [id, …]}, as fail() records it.
     */
    private static function orphan_id( array $orphan ): string|false|null {
        $name     = (string) ( $orphan['name'] ?? '' );
        $ids      = array_map( 'strval', array_filter( (array) ( $orphan['credentials'] ?? [] ), 'is_scalar' ) );
        $response = self::request( 'GET', '/workflows?name=' . rawurlencode( $name ) . '&limit=250&excludePinnedData=true' );
        if ( ! self::answered( $response ) ) {
            return null;
        }
        foreach ( (array) ( $response['json']['data'] ?? [] ) as $workflow ) {
            if ( ! is_array( $workflow ) || $name !== ( $workflow['name'] ?? null ) || ! is_scalar( $workflow['id'] ?? null ) ) {
                continue;
            }
            foreach ( (array) ( $workflow['nodes'] ?? [] ) as $node ) {
                foreach ( (array) ( is_array( $node ) ? ( $node['credentials'] ?? [] ) : [] ) as $credential ) {
                    if ( is_array( $credential ) && is_scalar( $credential['id'] ?? null ) && in_array( (string) $credential['id'], $ids, true ) ) {
                        return (string) $workflow['id'];
                    }
                }
            }
        }

        return false;
    }

    /**
     * A failed run, after its first creation: revoke the Pro build's
     * Application Password, remove from n8n what this run created, keep
     * what could not be removed (D1), and answer `data.step` with a message
     * that says whether anything was left. 502, or 500 for `link` (the
     * template, not n8n). "Nothing was left in n8n." only when every create
     * call of the run got an answer (a timed-out workflow found and passed
     * as `$workflow_id` counts as one) and the rollback removed everything.
     *
     * @param string  $cause      The sentence naming what went wrong.
     * @param array   $created    role => id of the credentials this run created.
     * @param ?string $then       The way out, replacing "Try again in a moment." when a retry would repeat the refusal (bug 75).
     * @param bool    $unanswered A credential's create got no answer (bug 112): n8n may still create it, unrecorded.
     * @param ?array  $orphan     The workflow's fingerprint {name, credentials} when its create got no
     *                            answer and n8n did not list it (bug 112): recorded, so the next run looks again.
     */
    private static function fail( string $step, string $cause, array $credentials, array $created, ?string $workflow_id = null, ?string $then = null, bool $unanswered = false, ?array $orphan = null ): WP_Error {
        // Before n8n's rollback, and whatever it gives: the WordPress credential is useless once the run failed.
        if ( postquality_fs()->is__premium_only() ) {
            if ( isset( $credentials['wordpress']['uuid'] ) ) {
                self::revoke_application_password__premium_only( (int) $credentials['wordpress']['user_id'], (string) $credentials['wordpress']['uuid'] );
            }
        }
        $left = self::roll_back( $workflow_id, array_values( $created ) );
        if ( null !== $orphan ) {
            $left = [ 'credentials' => $left['credentials'] ?? [], 'orphan' => $orphan ];
        }
        if ( null !== $left ) {
            update_option( self::LEFTOVERS_OPTION, [ 'base_url' => self::connection()['base_url'] ] + $left + [ 'at' => time() ], false );
        }

        $sentences = [ $cause ];
        if ( null !== $orphan ) {
            $sentences[] = __( 'n8n did not answer in time and may still create the workflow: the next try removes it first.', 'postquality' );
        } elseif ( null !== $left ) {
            $sentences[] = __( 'Some of what it created is still in n8n: the next try removes it first.', 'postquality' );
        } elseif ( ! $unanswered ) {
            $sentences[] = __( 'Nothing was left in n8n.', 'postquality' );
        }
        if ( $unanswered ) {
            $sentences[] = __( 'n8n did not answer in time and may still create that credential: delete it in n8n if it appears.', 'postquality' );
        }
        $sentences[] = 'link' === $step
            ? __( 'Update the plugin, then try again.', 'postquality' )
            : ( $then ?? __( 'Try again in a moment.', 'postquality' ) );

        return new WP_Error( 'pqm_provision_failed', implode( ' ', $sentences ), [ 'status' => 'link' === $step ? 500 : 502, 'step' => $step ] );
    }

    /**
     * Remove from n8n a workflow and credentials the plugin created, in the
     * forced order (spike 56): deactivate the workflow whatever it answered
     * before, delete it, then the credentials — only once the workflow is
     * gone, since n8n deletes a credential silently under a workflow that
     * uses it. Only the given ids, never a lookup by name. n8n unreachable
     * (a WP_Error) stops the rollback there: every further call would wait
     * the full timeout, so the record is written before a gateway gives up.
     * The workflow DELETE answered 409 is sent again, up to
     * UNPUBLISH_DELETES calls 1 s apart (filter
     * `postquality_unpublish_retry_wait`; the harness sets 0): n8n refuses it
     * while it unpublishes (bug 114, memory/n8n-provisioning.md), as the ping
     * after an activation is retried on 404 (bug 80). Only a 409 is retried.
     * One place for the three callers: fail(), remove_leftovers(), start_over().
     *
     * @param string[] $credentials Credential ids.
     * @return array|null Null when everything is gone, else what remains:
     *                    {workflow_id?, credentials: [id, …]}.
     */
    private static function roll_back( ?string $workflow_id, array $credentials ): ?array {
        $credentials = array_values( $credentials );
        if ( null !== $workflow_id ) {
            $path = '/workflows/' . rawurlencode( $workflow_id );
            // Only reachability matters: deactivating an inactive workflow answers 200, and the delete tells.
            if ( is_wp_error( self::request( 'POST', $path . '/deactivate', (object) [] ) ) ) {
                return [ 'workflow_id' => $workflow_id, 'credentials' => $credentials ];
            }
            // n8n refuses the delete with 409 until it has unpublished the workflow: no credential goes before it.
            for ( $attempt = 1; ; $attempt++ ) {
                $deleted = self::request( 'DELETE', $path );
                if ( is_wp_error( $deleted ) || 409 !== $deleted['code'] || $attempt >= self::UNPUBLISH_DELETES ) {
                    break;
                }
                sleep( max( 0, (int) apply_filters( 'postquality_unpublish_retry_wait', 1 ) ) );
            }
            if ( ! self::removed( $deleted ) ) {
                return [ 'workflow_id' => $workflow_id, 'credentials' => $credentials ];
            }
        }
        $left = [];
        foreach ( $credentials as $i => $id ) {
            $response = self::request( 'DELETE', '/credentials/' . rawurlencode( (string) $id ) );
            if ( is_wp_error( $response ) ) {
                // Unreachable: this id and every untried one stay, without a call each.
                $left = array_merge( $left, array_slice( $credentials, $i ) );
                break;
            }
            if ( ! self::removed( $response ) ) {
                $left[] = $id;
            }
        }

        return [] === $left ? null : [ 'credentials' => $left ];
    }

    /**
     * Whether a DELETE left the object gone: 2xx, or n8n's own 404 (gone()).
     *
     * @param array|WP_Error $response
     */
    private static function removed( $response ): bool {
        return self::gone( $response ) || ( ! is_wp_error( $response ) && self::is_2xx( $response['code'] ) );
    }

    /**
     * Before a run creates anything: remove what an earlier run's rollback
     * left on the connected instance (D1). A record of another instance is
     * dropped without a call, and its host answered so the reply names it
     * (story 71); still refused, the record keeps what remains and the run
     * stops with 502 step `cleanup`. A record's `orphan` (bug 112) is
     * looked up first: found, that workflow is removed with the record's
     * other ids; listed without a match, the fingerprint is dropped; the
     * lookup unanswered, the record stays unchanged and the run stops with
     * the same 502 `cleanup`, nothing created.
     *
     * @return string|WP_Error|null Null when nothing was dropped or all of it
     *                              removed; the host of a dropped record.
     */
    private static function remove_leftovers(): string|WP_Error|null {
        $leftovers = get_option( self::LEFTOVERS_OPTION, false );
        if ( ! is_array( $leftovers ) ) {
            return null;
        }
        $base_url    = self::connection()['base_url'];
        $elsewhere   = (string) ( $leftovers['base_url'] ?? '' ) !== $base_url;
        $found       = $elsewhere || ! is_array( $leftovers['orphan'] ?? null ) ? false : self::orphan_id( $leftovers['orphan'] );
        // Null: the lookup got no answer, so the record stays as it was and nothing is created (bug 112).
        if ( null !== $found ) {
            $left = $elsewhere ? null : self::roll_back( is_string( $found ) ? $found : ( $leftovers['workflow_id'] ?? null ), (array) ( $leftovers['credentials'] ?? [] ) );
            if ( null === $left ) {
                delete_option( self::LEFTOVERS_OPTION );

                return $elsewhere ? self::host( (string) ( $leftovers['base_url'] ?? '' ) ) : null;
            }
            update_option( self::LEFTOVERS_OPTION, [ 'base_url' => $base_url ] + $left + [ 'at' => time() ], false );
        }

        return new WP_Error( 'pqm_provision_failed', __( 'An earlier n8n setup left a workflow or credentials in n8n that could not be removed yet, so nothing was created. Try again in a moment. If this keeps happening, check that your n8n API key is still valid by connecting again on the n8n Workflow page, or remove the PostQuality workflow and credentials in n8n by hand.', 'postquality' ), [ 'status' => 502, 'step' => 'cleanup' ] );
    }

    /**
     * Why a provisioning step stopped the run, in plain words; fail() adds
     * what was rolled back. A single call on a site already set up (a read,
     * a token rotation, a workflow update) says could_not() instead.
     *
     * @param array|WP_Error $response
     */
    private static function stopped( string $step, $response ): string {
        return sprintf(
            /* translators: 1: setup step, e.g. "creating the webhook credential"; 2: what n8n answered, e.g. "n8n answered HTTP 400" */
            __( 'The n8n setup stopped while %1$s (%2$s).', 'postquality' ),
            self::label( $step ),
            self::answer( $step, $response )
        );
    }

    /* ─── Webhook token rotation (entry 10) ──────────────────────────── */

    /**
     * Write a new webhook token into the setup map's webhook credential in
     * n8n: one PATCH, nothing else there is read or changed. The token is
     * wp_generate_uuid4(), as activation makes it. Answered after a passing
     * PATCH and never stored here: the caller saves it (PATCH first, save
     * second, so a refused PATCH leaves both sides as they were). It is in
     * no error, and n8n's reply body is never repeated. While the last test
     * stored a mis-wiring sentence, nothing is sent (story 74, D3): with the
     * Claude nodes on the webhook credential, a new token would stop them;
     * the workflow update stays the repair.
     *
     * @return string|WP_Error The new token; why nothing changed otherwise.
     */
    public static function rotate_token(): string|WP_Error {
        $blocked = self::managed_blocked();
        if ( null !== $blocked ) {
            return $blocked;
        }
        $miswired = ( postquality_workflow_report() ?? [] )['miswired'] ?? '';
        if ( '' !== $miswired ) {
            return new WP_Error( 'pqm_workflow_miswired', sprintf(
                /* translators: %s: the diagnosis sentence naming the nodes and the fix, e.g. "In n8n, the webhook credential … then test again." */
                __( 'The token was not rotated: the last test found the workflow\'s credentials mis-wired, so fix that first. %s', 'postquality' ),
                $miswired
            ), [ 'status' => 409 ] );
        }
        $token    = wp_generate_uuid4();
        $id       = (string) get_option( self::SETUP_OPTION )['credentials']['webhook'];
        $response = self::request( 'PATCH', '/credentials/' . rawurlencode( $id ), [ 'data' => [ 'name' => self::TOKEN_HEADER, 'value' => $token ] ] );
        if ( self::answered( $response ) ) {
            return $token;
        }
        $sentence = self::gone( $response )
            ? __( 'n8n no longer has the webhook credential the plugin manages. Check the Webhook Trigger\'s credential in n8n, then try again.', 'postquality' ) . ' ' . self::start_over_clause()
            : self::could_not( 'credential', $response );

        return new WP_Error( 'pqm_rotation_failed', $sentence, [ 'status' => 502 ] );
    }

    /**
     * Why the plugin may not act on the workflow it manages — rotate the
     * webhook token (entry 10) or update the workflow (entry 9) — null when
     * it may: no key with a passing check, no setup map naming a webhook
     * credential, a saved webhook URL off the map's path (entry 8, D3:
     * the site must call the workflow the action changes), or a map made on
     * another instance than the connected one (story 71: its ids are never
     * sent elsewhere), or a workflow n8n confirmed gone at the last test
     * (bug 143: the stored report's `failed.gone`; nothing is sent to a
     * workflow that is not there). Calls nothing; the status block asks it
     * to choose the update notice's fix.
     */
    public static function managed_blocked(): ?WP_Error {
        if ( ! self::connected() ) {
            return self::not_connected();
        }
        if ( ! empty( postquality_workflow_report()['failed']['gone'] ) ) {
            return new WP_Error( 'pqm_workflow_gone', self::gone_sentence(), [ 'status' => 409 ] );
        }
        $setup   = get_option( self::SETUP_OPTION, false );
        $webhook = is_array( $setup ) ? ( $setup['credentials']['webhook'] ?? null ) : null;
        if ( ! is_scalar( $webhook ) || '' === (string) $webhook || '' === (string) ( $setup['workflow_id'] ?? '' ) ) {
            return self::not_managed();
        }
        // Before the path: on another instance, saving the map's production URL could not pass either.
        if ( ! self::same_instance( $setup ) ) {
            return self::other_instance( $setup );
        }
        $path = self::webhook_segment( (string) postquality_get_settings()['n8n_webhook_url'] );
        if ( '' === $path || (string) ( $setup['path'] ?? '' ) !== $path ) {
            return new WP_Error( 'pqm_webhook_url_changed', __( 'Your n8n Webhook URL no longer points at the workflow the plugin manages, so nothing was changed. Save that workflow\'s production URL as the n8n Webhook URL, then try again.', 'postquality' ), [ 'status' => 409 ] );
        }

        return null;
    }

    /* ─── One-click workflow update (entry 9) ────────────────────────── */

    /**
     * Write the build's template onto the workflow the setup map names, in
     * place: one GET of that workflow — the names its credentials carry (the
     * map holds ids only, and an adopted workflow's names are the owner's)
     * and its own name, both kept (D2); a JSON 404 says it is gone — then
     * one PUT of linked_template(): the map's credential id on every
     * credentialed node, the trigger on the map's path (D1: an adopted
     * workflow keeps its own, never postquality_webhook_path()), the four keys n8n
     * takes and never `active` — n8n republishes a PUT workflow by itself
     * (memory/n8n-provisioning.md: PUT republishes, seen 2026-10-16 on n8n
     * 2.42.x), so the production URL stays. On the Pro build, a map
     * without the WordPress credential (set up on the Free build, adopted
     * with Rewrite unwired) gets it between the GET and the PUT, as
     * provisioning makes it (bug 113; stored in the map before the PUT, so
     * a refused PUT is retried with it). A role the map still lacks drops
     * its node's credential, as provisioning's D1 does (linked_template()).
     * Nothing else in n8n is read or changed; the caller pings and records
     * the version. n8n's reply body is never repeated.
     *
     * @return array|WP_Error The setup map of the updated workflow.
     */
    public static function update_workflow(): array|WP_Error {
        $blocked = self::managed_blocked();
        if ( null !== $blocked ) {
            return $blocked;
        }
        $setup = get_option( self::SETUP_OPTION );
        // Objects, not arrays: an empty `{}` in the template must stay one.
        $workflow = json_decode( (string) postquality_workflow_json( (string) $setup['path'] ) );
        if ( ! is_object( $workflow ) ) {
            return new WP_Error( 'pqm_update_failed', __( 'The workflow template is missing from the plugin. Reinstall the plugin, then try again.', 'postquality' ), [ 'status' => 500 ] );
        }

        $path     = '/workflows/' . rawurlencode( (string) $setup['workflow_id'] );
        $response = self::request( 'GET', $path );
        if ( ! self::answered( $response ) ) {
            $sentence = self::gone( $response )
                ? __( 'The workflow the plugin manages is no longer in n8n. Set the workflow up again, or let the plugin manage the one at your n8n Webhook URL, then try again.', 'postquality' ) . ' ' . self::start_over_clause()
                : self::could_not( 'read', $response );

            return new WP_Error( 'pqm_update_failed', $sentence, [ 'status' => 502 ] );
        }
        if ( postquality_fs()->is__premium_only() ) {
            if ( ! isset( $setup['credentials']['wordpress'] ) ) {
                $setup = self::connect_wordpress__premium_only( $setup );
                if ( is_wp_error( $setup ) ) {
                    return $setup;
                }
            }
        }
        $carried = []; // credential id => the name the read workflow's nodes carry for it
        foreach ( self::published_nodes( $response['json'] ) as $node ) {
            foreach ( (array) ( $node['credentials'] ?? [] ) as $credential ) {
                if ( is_array( $credential ) && is_scalar( $credential['id'] ?? null ) ) {
                    $carried[ (string) $credential['id'] ] = (string) ( $credential['name'] ?? '' );
                }
            }
        }
        $ids   = []; // template credential name => the map's id for that role; null = its node goes without one (D1)
        $names = [];
        foreach ( self::credential_names( postquality_site_host() ) as $role => $name ) {
            $id           = isset( $setup['credentials'][ $role ] ) ? (string) $setup['credentials'][ $role ] : null;
            $ids[ $name ] = $id;
            if ( null !== $id ) {
                $names[ $name ] = $carried[ $id ] ?? '';
            }
        }
        $body = self::linked_template( $workflow, $ids, $names );
        if ( is_wp_error( $body ) ) {
            return $body;
        }
        $body['name'] = (string) ( $response['json']['name'] ?? '' ) ?: $body['name'];

        $response = self::request( 'PUT', $path, $body );
        if ( ! self::answered( $response ) ) {
            return new WP_Error( 'pqm_update_failed', self::could_not( 'update', $response ), [ 'status' => 502 ] );
        }

        return $setup;
    }

    /**
     * Bug 113: the WordPress credential a setup map lacks (set up on the
     * Free build, adopted with Rewrite unwired), made as provision() makes
     * it — an Application Password of the administrator who clicks, then
     * one POST /credentials under the deterministic name — and stored in the
     * map with that Application Password before the PUT, so a refused PUT
     * keeps it for the next try (no second Application Password) and Start
     * over or an uninstall revokes it. Without Application Passwords nothing
     * is created and the map comes back as it was (decision 2: Rewrite goes
     * without a credential). A refused credential revokes the new
     * Application Password and leaves the map as it was. Never a lookup by
     * name in n8n; n8n's reply body is never repeated.
     *
     * @return array|WP_Error The setup map, with `credentials.wordpress` and
     *                        `application_password` once created.
     */
    private static function connect_wordpress__premium_only( array $setup ): array|WP_Error {
        $credential = self::wordpress_credential__premium_only( postquality_site_host() );
        if ( is_wp_error( $credential ) ) {
            return new WP_Error( 'pqm_update_failed', $credential->get_error_message(), [ 'status' => 500 ] );
        }
        if ( null === $credential['data'] ) {
            return $setup;
        }
        // Name, type and data only: the uuid and user id stay here, for the revoke.
        $response = self::request( 'POST', '/credentials', [ 'name' => $credential['name'], 'type' => $credential['type'], 'data' => $credential['data'] ] );
        $id       = self::created_id( $response );
        if ( null === $id ) {
            self::revoke_application_password__premium_only( $credential['user_id'], $credential['uuid'] );

            return new WP_Error( 'pqm_update_failed', self::could_not( 'credential_wordpress', $response ), [ 'status' => 502 ] );
        }
        $setup['credentials']['wordpress'] = $id;
        $setup['application_password']     = [ 'uuid' => $credential['uuid'], 'user_id' => $credential['user_id'] ];
        update_option( self::SETUP_OPTION, $setup, false );

        return $setup;
    }

    /* ─── Start over (story 71) ──────────────────────────────────────── */

    /**
     * Forget the setup on this site and, when asked, remove it from n8n:
     * the map's workflow and credentials by id, in roll_back()'s order,
     * what n8n refuses kept in LEFTOVERS_OPTION for the next provisioning
     * (beyond roll_back()'s own 409 retry of the workflow DELETE, bug 114,
     * never retried from here); the Pro build's Application Password
     * revoked; then the setup map, the saved n8n Webhook URL (a one-key
     * merge, as PostQuality_Admin::save_webhook_token() writes), the version
     * report and the setup guide's progress (bug 144: the Set up by hand
     * choice and the completion with it) gone, whatever the removal gave — the site has started over
     * (D1: the n8n key stays). The removal needs a key that passes and a
     * map made on the connected instance: nothing is ever sent to another
     * instance with this map's ids (D2).
     *
     * @return array{removed: bool, left: bool, dropped_leftovers?: string}|WP_Error
     *         `removed`: the map's objects are all gone from n8n; `left`: some
     *         stayed, on record; `dropped_leftovers`: the host of a record of
     *         another instance that record replaced (the connected instance's
     *         remainder is the actionable one; the reply names the other host).
     */
    public static function start_over( bool $remove ): array|WP_Error {
        $setup = get_option( self::SETUP_OPTION, false );
        if ( ! is_array( $setup ) ) {
            return self::not_managed();
        }
        if ( $remove && ! self::connected() ) {
            return self::not_connected();
        }
        if ( $remove && ! self::same_instance( $setup ) ) {
            return self::other_instance( $setup );
        }

        $left    = null;
        $dropped = '';
        if ( $remove ) {
            $workflow_id = (string) ( $setup['workflow_id'] ?? '' );
            $left        = self::roll_back( '' === $workflow_id ? null : $workflow_id, array_values( array_filter( (array) ( $setup['credentials'] ?? [] ), 'is_scalar' ) ) );
            if ( null !== $left ) {
                $base_url = self::connection()['base_url'];
                $record   = get_option( self::LEFTOVERS_OPTION, false );
                if ( is_array( $record ) && (string) ( $record['base_url'] ?? '' ) !== $base_url ) {
                    $dropped = self::host( (string) ( $record['base_url'] ?? '' ) );
                }
                update_option( self::LEFTOVERS_OPTION, [ 'base_url' => $base_url ] + $left + [ 'at' => time() ], false );
            }
        }
        if ( postquality_fs()->is__premium_only() ) {
            self::revoke_setup_password__premium_only();
        }
        delete_option( self::SETUP_OPTION );
        delete_option( 'postquality_workflow_version_seen' );
        // Bug 144: the setup guide's progress goes too, the Set up by hand
        // choice and the completion included, so the guide, the welcome
        // notice and the n8n Workflow page start from what the key gives.
        delete_option( POSTQUALITY_SETUP_OPTION );
        $settings = get_option( 'postquality_settings', [] );
        $settings = is_array( $settings ) ? $settings : [];

        $settings['n8n_webhook_url'] = '';
        update_option( 'postquality_settings', $settings );

        return [ 'removed' => $remove && null === $left, 'left' => null !== $left ] + ( '' === $dropped ? [] : [ 'dropped_leftovers' => $dropped ] );
    }

    /**
     * Does n8n say the workflow the setup map names is gone? One GET by the
     * map's id, only when a 404 of the saved URL can mean that (D4): a map
     * with a workflow id, made on the connected instance, the URL on the
     * map's path, a key that passes. True only on n8n's own JSON 404
     * (gone()); a 200, a proxy's 404 or no answer is not a gone workflow.
     */
    public static function workflow_gone( string $webhook_url ): bool {
        $setup = get_option( self::SETUP_OPTION, false );
        $path  = self::webhook_segment( $webhook_url );
        if ( ! is_array( $setup ) || '' === (string) ( $setup['workflow_id'] ?? '' ) || ! self::same_instance( $setup )
            || '' === $path || (string) ( $setup['path'] ?? '' ) !== $path || ! self::connected() ) {
            return false;
        }

        return self::gone( self::request( 'GET', '/workflows/' . rawurlencode( (string) $setup['workflow_id'] ) ) );
    }

    /** What a test says when workflow_gone() is true, and what managed_blocked() refuses with after it (bug 143). */
    public static function gone_sentence(): string {
        return __( 'The workflow the plugin set up is no longer in n8n. Choose Start over in the n8n connection section, then set n8n up again.', 'postquality' );
    }

    /* ─── Shared helpers (entry 11) ──────────────────────────────────── */

    /**
     * Whether the setup map was made on the connected instance: its
     * `base_url` against connection()'s, both origin() output. A map without
     * one (stored before story 71) is the connected instance's (D3).
     */
    private static function same_instance( array $setup ): bool {
        return ! isset( $setup['base_url'] ) || (string) $setup['base_url'] === (string) self::connection()['base_url'];
    }

    /** An origin without its scheme, as the n8n Workflow page names an instance: "n8n.example.com:5678"; '' for ''. */
    public static function host( string $origin ): string {
        return (string) preg_replace( '#^https?://#', '', $origin );
    }

    /** The way out the refusals of story 71 end with. */
    private static function start_over_clause(): string {
        return __( 'Choose Start over in the n8n connection section to set it up again.', 'postquality' );
    }

    private static function not_managed(): WP_Error {
        return new WP_Error( 'pqm_workflow_not_managed', __( 'The plugin does not manage your n8n workflow yet. Let it set the workflow up, or manage the one you set up by hand, then try again.', 'postquality' ), [ 'status' => 409 ] );
    }

    /** The map was made on another instance than the connected one: the managed actions stop, nothing is sent (story 71). */
    private static function other_instance( array $setup ): WP_Error {
        $host = self::host( (string) ( $setup['base_url'] ?? '' ) );

        return new WP_Error( 'pqm_other_instance', sprintf(
            /* translators: 1 and 2: the n8n instance's host the setup was made on, e.g. "n8n.example.com" */
            __( 'The plugin set this workflow up on %1$s, not on the n8n you are connected to now. Connect %2$s again, or choose Start over in the n8n connection section.', 'postquality' ),
            $host,
            $host
        ), [ 'status' => 409 ] );
    }

    /**
     * Why a single call on a site already set up — a read, a token
     * rotation, a workflow update — did not go through, with the fix:
     * "The plugin could not finish updating the workflow (n8n answered
     * HTTP 500). Try again in a moment." A 401 is the stored key refused
     * (story 74; request() recorded it): the fix is a new key, not a retry.
     * Provisioning says stopped().
     *
     * @param array|WP_Error $response
     */
    private static function could_not( string $step, $response ): string {
        if ( ! is_wp_error( $response ) && 401 === $response['code'] ) {
            return sprintf(
                /* translators: %s: the action, e.g. "updating the workflow" */
                __( 'The plugin could not finish %s: n8n refused the API key. Create a new one in n8n under Settings → n8n API, connect again, then try again.', 'postquality' ),
                self::label( $step )
            );
        }

        return sprintf(
            /* translators: 1: the action, e.g. "updating the workflow"; 2: what n8n answered, e.g. "n8n answered HTTP 500" */
            __( 'The plugin could not finish %1$s (%2$s). Try again in a moment.', 'postquality' ),
            self::label( $step ),
            self::answer( $step, $response )
        );
    }

    /** What stopped() and could_not() call a step, e.g. "creating the workflow". */
    private static function label( string $step ): string {
        $labels = [
            'credential_webhook'   => __( 'creating the webhook credential', 'postquality' ),
            'credential_anthropic' => __( 'creating the Anthropic credential', 'postquality' ),
            'credential_wordpress' => __( 'creating the WordPress credential', 'postquality' ),
            'workflow'             => __( 'creating the workflow', 'postquality' ),
            'activate'             => __( 'activating the workflow', 'postquality' ),
            'read'                 => __( 'reading your workflows', 'postquality' ), // entry 8
            'credential'           => __( 'updating the webhook credential', 'postquality' ), // entry 10
            'update'               => __( 'updating the workflow', 'postquality' ), // entry 9
        ];

        return $labels[ $step ] ?? $step;
    }

    /**
     * What n8n answered a step, for stopped() and could_not(): unreachable,
     * an HTTP status, or a 2xx without the JSON the step needs. n8n's reply
     * body is not repeated (it may quote the request).
     *
     * @param array|WP_Error $response
     */
    private static function answer( string $step, $response ): string {
        if ( is_wp_error( $response ) ) {
            /* translators: %s: connection error message */
            return sprintf( __( 'n8n could not be reached: %s', 'postquality' ), $response->get_error_message() );
        }
        if ( self::is_2xx( $response['code'] ) ) {
            return match ( $step ) {
                'read'       => __( 'n8n did not answer with your workflows', 'postquality' ),
                'credential' => __( 'n8n did not confirm the change', 'postquality' ),
                'update'     => __( 'n8n did not confirm the update', 'postquality' ),
                default      => __( 'n8n did not return what it created', 'postquality' ),
            };
        }
        if ( 401 === $response['code'] ) {
            return __( 'n8n refused the API key', 'postquality' ); // story 74
        }

        /* translators: %d: HTTP status code */
        return sprintf( __( 'n8n answered HTTP %d', 'postquality' ), $response['code'] );
    }

    /**
     * Whether n8n says the object is gone: a JSON 404 (n8n 2.42.3 answers
     * `404 {"message":"Not Found"}` for an id it does not know; a non-JSON
     * 404 comes from a proxy, so the object may still be there).
     *
     * @param array|WP_Error $response
     */
    private static function gone( $response ): bool {
        return ! is_wp_error( $response ) && 404 === $response['code'] && null !== $response['json'];
    }
}
