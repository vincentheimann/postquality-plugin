<?php
/**
 * Plugin-wide helpers: settings defaults, the model registry and request
 * parameters, voice and context presets, the n8n template, payload and
 * headers, the workflow version report, and the setup progress. Required by
 * the main file right after the constants. They live here and not in the
 * main file because PHP declares a file's top-level functions at compile
 * time: when both builds are installed (ADR 0014, story 54), the main file
 * of the second one returns before any require, and nothing is redeclared.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ─── Helper: Settings defaults (single source of truth) ─────────────── */
function postquality_default_settings(): array
{
    $defaults = [
        // Unused since story 44 (the Freemius SDK holds the license); kept so
        // the stored settings shape stays unchanged.
        'license_key' => '',
        'n8n_webhook_url' => '',
        'webhook_token' => wp_generate_uuid4(),
        'notification_url' => '',
        'blog_profile' => 'custom',
        'brand_voice_preset' => 'custom',
        'brand_voice' => '',
        'website_context' => '',
        'cron_enabled' => false,
        'cron_frequency' => 'daily',
        'cron_batch_size' => 5,
        'cron_min_score' => 60,
        'cron_max_age_days' => 30,
        'cron_command' => 'review',
        // Monthly manual-trigger limit per quota-subject user; 0 = unlimited (CAP-4).
        'author_quota' => 20,
        'default_model' => 'claude-sonnet-5-5',
        'custom_model' => '',
        // Per-agent: 'model' => '' means "use the default model above".
        'agent_prompts' => [
            'review' => ['instructions' => '', 'temperature' => 0.3, 'model' => '', 'effort' => 'high'],
            // 'pattern': the user pattern (wp_block ID) Insert into Post copies the items into,
            // 0 = plain list (PostQuality_Blocks) — these two agents only.
            'takeaways' => ['instructions' => '', 'temperature' => 0.3, 'model' => '', 'effort' => 'medium', 'pattern' => 0],
        ],
    ];
    // The paid agents (ADR 0014: absent from the Free build).
    if ( postquality_fs()->is__premium_only() ) {
        $defaults['agent_prompts'] += [
            'sources' => ['instructions' => '', 'temperature' => 0.0, 'model' => '', 'effort' => 'medium', 'pattern' => 0],
            'seo' => ['instructions' => '', 'temperature' => 0.0, 'model' => '', 'effort' => 'medium'],
            'audit' => ['instructions' => '', 'temperature' => 0.0, 'model' => '', 'effort' => 'medium'],
            'rewrite' => ['instructions' => '', 'temperature' => 0.3, 'model' => '', 'effort' => 'high'],
        ];
    }

    return $defaults;
}

/* ─── Helper: Claude model registry (single source of truth) ─────────── */
/**
 * Curated Claude models with the request parameters each one accepts.
 * Consumed by the settings UI, the sanitizer, the admin JS (via
 * wp_localize_script) and postquality_llm_params() — supporting a new model
 * means adding one entry here. 'group' sorts the selects: the provider's
 * current models first, the earlier ones a site may have saved below.
 * Prices are per million tokens, input / output; agent requests stay well
 * under 100K tokens because the post text is capped.
 *
 * Capability notes (story 101; the provider's rules per model, prices and
 * temperature included, dated, are in memory/llm-options-architecture.md):
 * - effort levels vary per model; Haiku 4.5 rejects effort entirely.
 * - 'thinking' is the model's thinking rule: 'by_default' = it thinks when
 *   the request omits the thinking key; 'off' = the type that turns it off
 *   (null: it cannot be turned off); 'off_up_to' = the highest effort that
 *   type is accepted at (null: every effort). The agents return one JSON
 *   object, so postquality_llm_params() turns thinking off where the rule
 *   allows it, and gives the output budget POSTQUALITY_THINKING_RESERVE
 *   where it does not.
 * - Fable 5.2 (story 164, read 2026-12-10) thinks always, like Opus 5.5:
 *   no thinking key is sent and the reserve is added.
 * - Opus 5.6 and Sonnet 5.6 (PQM-42, read 2026-12-23) think always too
 *   (`disabled` and `between_tools` are a 400): Opus 5.5's rule.
 */
function postquality_model_registry(): array
{
    return [
        'claude-fable-5-2' => [
            'label'                => __('Claude Fable 5.2 — most capable', 'postquality'),
            'pricing'              => '$8 / $40',
            'group'                => 'current',
            'supports_temperature' => false,
            'effort_levels'        => ['low', 'medium', 'high', 'xhigh', 'max'],
            'thinking'             => ['by_default' => true, 'off' => null, 'off_up_to' => null],
        ],
        'claude-opus-5-6' => [
            'label'                => __('Claude Opus 5.6 — very high quality', 'postquality'),
            'pricing'              => '$4 / $20',
            'group'                => 'current',
            'supports_temperature' => false,
            'effort_levels'        => ['low', 'medium', 'high', 'xhigh', 'max'],
            'thinking'             => ['by_default' => true, 'off' => null, 'off_up_to' => null],
        ],
        'claude-sonnet-5-6' => [
            'label'                => __('Claude Sonnet 5.6 — best quality/cost balance', 'postquality'),
            'pricing'              => '$2 / $10',
            'group'                => 'current',
            'supports_temperature' => false,
            'effort_levels'        => ['low', 'medium', 'high', 'xhigh', 'max'],
            'thinking'             => ['by_default' => true, 'off' => null, 'off_up_to' => null],
        ],
        'claude-haiku-5-5' => [
            'label'                => __('Claude Haiku 5.5 — fastest, lowest cost', 'postquality'),
            'pricing'              => '$0.10 / $0.50',
            'group'                => 'current',
            'supports_temperature' => false,
            'effort_levels'        => ['low', 'medium', 'high', 'xhigh', 'max'],
            'thinking'             => ['by_default' => true, 'off' => 'disabled', 'off_up_to' => 'high'],
        ],
        'claude-opus-5-5' => [
            'label'                => __('Claude Opus 5.5', 'postquality'),
            'pricing'              => '$4 / $20',
            'group'                => 'earlier',
            'supports_temperature' => false,
            'effort_levels'        => ['low', 'medium', 'high', 'xhigh', 'max'],
            'thinking'             => ['by_default' => true, 'off' => null, 'off_up_to' => null],
        ],
        'claude-sonnet-5-5' => [
            'label'                => __('Claude Sonnet 5.5', 'postquality'),
            'pricing'              => '$2 / $10',
            'group'                => 'earlier',
            'supports_temperature' => false,
            'effort_levels'        => ['low', 'medium', 'high', 'xhigh', 'max'],
            'thinking'             => ['by_default' => true, 'off' => 'between_tools', 'off_up_to' => 'high'],
        ],
        'claude-opus-4-8' => [
            'label'                => __('Claude Opus 4.8', 'postquality'),
            'pricing'              => '$5 / $25',
            'group'                => 'earlier',
            'supports_temperature' => false,
            'effort_levels'        => ['low', 'medium', 'high', 'xhigh', 'max'],
            'thinking'             => ['by_default' => false, 'off' => 'disabled', 'off_up_to' => null],
        ],
        'claude-sonnet-5' => [
            'label'                => __('Claude Sonnet 5', 'postquality'),
            'pricing'              => '$2 / $10',
            'group'                => 'earlier',
            'supports_temperature' => false,
            'effort_levels'        => ['low', 'medium', 'high', 'xhigh', 'max'],
            'thinking'             => ['by_default' => true, 'off' => 'disabled', 'off_up_to' => null],
        ],
        'claude-sonnet-4-6' => [
            'label'                => __('Claude Sonnet 4.6', 'postquality'),
            'pricing'              => '$3 / $15',
            'group'                => 'earlier',
            'supports_temperature' => true,
            'effort_levels'        => ['low', 'medium', 'high', 'max'],
            'thinking'             => ['by_default' => false, 'off' => 'disabled', 'off_up_to' => null],
        ],
        'claude-haiku-4-5' => [
            'label'                => __('Claude Haiku 4.5', 'postquality'),
            'pricing'              => '$1 / $5',
            'group'                => 'earlier',
            'supports_temperature' => true,
            'effort_levels'        => [],
            'thinking'             => ['by_default' => false, 'off' => 'disabled', 'off_up_to' => null],
        ],
    ];
}

/**
 * Capabilities for a model ID. Unknown IDs (the Custom escape hatch) get a
 * conservative profile: no sampling, no effort, no thinking parameter —
 * every current Claude model accepts that request shape — and, because most
 * current models think when the thinking key is omitted and thinking counts
 * against max_tokens, the shared thinking reserve on top of the agent's
 * budget (a ceiling: only the tokens used are billed).
 */
function postquality_model_caps(string $model): array
{
    return postquality_model_registry()[$model] ?? [
        'label'                => $model,
        'pricing'              => '',
        'group'                => '',
        'supports_temperature' => false,
        'effort_levels'        => [],
        'thinking'             => ['by_default' => true, 'off' => null, 'off_up_to' => null],
    ];
}

/**
 * Model an agent will actually call: its own override when set, otherwise
 * the global default (resolving the Custom free-text ID).
 */
function postquality_effective_model(string $agent, array $settings): string
{
    $override = $settings['agent_prompts'][$agent]['model'] ?? '';
    if ($override !== '' && isset(postquality_model_registry()[$override])) {
        return $override;
    }

    if ($settings['default_model'] === 'custom') {
        return $settings['custom_model'] !== '' ? $settings['custom_model'] : 'claude-sonnet-5-5';
    }

    return $settings['default_model'];
}

/* ─── Helper: per-agent Claude request parameters ────────────────────── */
/**
 * Output budget per agent (tokens). Fixed pipeline values, not a setting.
 */
function postquality_agent_max_tokens(): array
{
    $tokens = [
        'review'    => 2500,
        'takeaways' => 1000,
    ];
    if ( postquality_fs()->is__premium_only() ) {
        $tokens += [
            'sources'   => 3000,
            'seo'       => 1000,
            'audit'     => 8000,
            'rewrite'   => 12000,
        ];
    }

    return $tokens;
}

/**
 * Output tokens added to an agent's budget when its request may think (a
 * model that cannot turn thinking off, or not at the effort sent): thinking
 * counts against max_tokens. What bounds the request in practice is in
 * memory/llm-options-architecture.md (story 101).
 */
define('POSTQUALITY_THINKING_RESERVE', 12000);

/**
 * Ready-to-merge Claude request fragment for one agent. The n8n workflow
 * spreads this object into the request body as-is, so every LLM option
 * lives here (plugin-side) and never requires a workflow re-import.
 */
function postquality_llm_params(string $agent, array $settings): array
{
    $model = postquality_effective_model($agent, $settings);
    $caps  = postquality_model_caps($model);
    $agent_settings = $settings['agent_prompts'][$agent] ?? [];

    $params = [
        'model'      => $model,
        'max_tokens' => postquality_agent_max_tokens()[$agent] ?? 2000,
    ];

    if ($caps['supports_temperature']) {
        $params['temperature'] = round((float) ($agent_settings['temperature'] ?? 0), 1);
    }

    $effort = null;
    if (!empty($caps['effort_levels'])) {
        $effort = $agent_settings['effort'] ?? 'high';
        if (!in_array($effort, $caps['effort_levels'], true)) {
            $effort = 'high'; // every effort-capable model supports 'high'
        }
        $params['output_config'] = ['effort' => $effort];
    }

    // The thinking rule (postquality_model_registry()): off where the model
    // allows it at the effort sent, otherwise room for the thinking.
    $rule = $caps['thinking'];
    if ($rule['by_default']) {
        $order = ['low', 'medium', 'high', 'xhigh', 'max'];
        $can_turn_off = $rule['off'] !== null && ($rule['off_up_to'] === null
            || array_search($effort, $order, true) <= array_search($rule['off_up_to'], $order, true));
        if ($can_turn_off) {
            $params['thinking'] = ['type' => $rule['off']];
        } else {
            $params['max_tokens'] += POSTQUALITY_THINKING_RESERVE;
        }
    }

    return $params;
}

/**
 * The full agent => request-fragment map shipped in every n8n payload.
 */
function postquality_llm_map(array $settings): array
{
    $map = [];
    foreach (array_keys(postquality_default_settings()['agent_prompts']) as $agent) {
        $map[$agent] = postquality_llm_params($agent, $settings);
    }
    return $map;
}

/* ─── Helper: Brand voice presets (single source of truth) ───────────── */
/**
 * Editorial Standards presets, shared by the settings UI (labels + muted
 * preview) and postquality_resolved_voice() (the text the agents receive).
 * 'custom' is a UI state, not a preset, so it is not listed here.
 */
function postquality_voice_presets(): array
{
    return [
        'professional' => [
            'label'       => __('Professional & Authoritative', 'postquality'),
            'instruction' => __('Professional and authoritative: precise, confident wording; active voice; back claims with evidence; no hype or filler.', 'postquality'),
        ],
        'casual' => [
            'label'       => __('Casual & Conversational', 'postquality'),
            'instruction' => __('Casual and conversational: warm, first-person tone; everyday words; short sentences; reads like advice from a knowledgeable friend.', 'postquality'),
        ],
        'direct' => [
            'label'       => __('Direct & Action-Oriented', 'postquality'),
            'instruction' => __('Direct and action-oriented: lead with the point; concrete next steps; cut anything that does not help the reader act.', 'postquality'),
        ],
    ];
}

/**
 * Runs $fn in the site language (get_locale(), the site setting — not
 * determine_locale(), the viewer's), so a preset resolves to the same text
 * whoever triggers the command, cron included.
 */
function postquality_in_site_locale(callable $fn)
{
    $switched = switch_to_locale(get_locale());
    try {
        return $fn();
    } finally {
        if ($switched) {
            restore_previous_locale();
        }
    }
}

/**
 * The Editorial Standards text the agents receive (ADR 0011, story 26): the
 * radio is the setting. A selected preset sends its instruction from code,
 * in the site language; Custom (or an unknown key) sends the stored text.
 */
function postquality_resolved_voice(array $settings): string
{
    return postquality_in_site_locale(
        static fn() => postquality_voice_presets()[$settings['brand_voice_preset']]['instruction'] ?? $settings['brand_voice']
    );
}

/**
 * The Website Context the agents receive: a selected Blog Profile sends its
 * text from code, in the site language; Custom (or an unknown key) sends the
 * stored text.
 */
function postquality_resolved_context(array $settings): string
{
    return postquality_in_site_locale(static function () use ($settings) {
        $key = $settings['blog_profile'];
        $profiles = PostQuality_Admin::blog_profiles();
        return $key !== 'custom' && isset($profiles[$key])
            ? $profiles[$key]['website_context']
            : $settings['website_context'];
    });
}

/* ─── Helper: n8n workflow JSON with site values injected ────────────── */
/**
 * This site's host as the template's __PQM_SITE_HOST__ placeholder gets it —
 * also the suffix of two credential names the admin copy tells users to use.
 */
function postquality_site_host(): string
{
    return wp_parse_url(home_url(), PHP_URL_HOST) ?: 'my-site';
}

/**
 * The Webhook Trigger's path for this site (__PQM_WEBHOOK_PATH__), so two
 * sites on one n8n instance never collide: `pqm-execute-example-com`. The one
 * derivation of it; plain PHP, no filterable WordPress function, so the
 * download, GET /workflow and provisioning all yield the same path. The
 * `pqm-execute-` prefix marks a plugin path. Known ceiling: two installs on
 * one host (another port or a sub-directory) share the path, as they already
 * share the credential names; add the port and path to the slug when an
 * owner needs it.
 */
function postquality_webhook_path(): string
{
    return 'pqm-execute-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(postquality_site_host())), '-');
}

/**
 * Bundled workflow template with this site's values injected. Shared by the
 * n8n Workflow page download, the REST import-from-URL endpoint and the
 * n8n provisioning (entries 4 and 9). `$path` is the Webhook Trigger's
 * path, this site's own (postquality_webhook_path()) unless the caller names the one
 * a managed workflow already listens on (entry 9, D1: an adopted workflow
 * keeps its path). Returns null when the template file is missing.
 */
function postquality_workflow_json(?string $path = null): ?string
{
    // ADR 0014: the Free build serves the template without the paid branches.
    $template_path = POSTQUALITY_PLUGIN_DIR . 'templates/n8n-workflow-free.json';
    if ( postquality_fs()->is__premium_only() ) {
        $template_path = POSTQUALITY_PLUGIN_DIR . 'templates/n8n-workflow.json';
    }
    if (!file_exists($template_path)) {
        return null;
    }

    // The placeholders sit inside JSON strings: each value goes in as JSON string contents (an adopted path is the trigger's raw string, entry 9).
    return str_replace(
        ['__PQM_SITE_HOST__', '__PQM_WEBHOOK_PATH__'],
        array_map(static fn(string $value): string => substr((string) wp_json_encode($value), 1, -1), [postquality_site_host(), $path ?? postquality_webhook_path()]),
        file_get_contents($template_path)
    );
}

/* ─── Helper: the workflow's version report ──────────────────────────── */
/**
 * What the n8n workflow last reported about itself:
 * ['version' => int, 'via' => 'test'|'command', 'at' => timestamp], plus
 * 'variant' => 'free' when the Free template answered (story 54: a report
 * without it is the Pro template, as every template before the Free one),
 * 'revision' => N when the workflow reported a template revision above 0
 * (PQM-58: absent reads 0, every workflow before the stamp),
 * 'miswired' => the sentence when the last diagnosing test found the
 * workflow mis-wired (n8n provisioning, entry 7; raw text, escape it), and
 * 'failed' => ['message' => why, 'at' => timestamp] when the last test of
 * the saved URL did not get through (story 67: the page tells "the last
 * test failed" from "set up"), plus 'gone' => true when n8n confirmed the
 * workflow the plugin set up is no longer there (bug 143: no version line,
 * no Update or Rotate); a passing test clears it. A failure alone
 * (no version reported yet) reads as version 0 at time 0: readers check
 * `failed` before the version.
 * Version 0 = an older workflow that does not report its number (a v1–v4
 * trigger answering a test ping). Null when nothing was reported since the
 * template was last served or last updated in n8n by Update workflow (bug
 * 99). A pre-v5 plugin stored a bare int from a
 * command's callback: read as that, with no time.
 */
function postquality_workflow_report(): ?array
{
    $report = get_option('postquality_workflow_version_seen', null);
    if (is_numeric($report) && (int) $report > 0) {
        return ['version' => (int) $report, 'via' => 'command', 'at' => 0];
    }
    if (!is_array($report)) {
        return null;
    }

    $failed = $report['failed'] ?? null;

    return [
        'version' => absint($report['version'] ?? 0),
        'via'     => ($report['via'] ?? '') === 'test' ? 'test' : 'command',
        'at'      => absint($report['at'] ?? 0),
    ] + (($report['variant'] ?? '') === 'free' ? ['variant' => 'free'] : [])
      + (postquality_workflow_revision_of($report['revision'] ?? 0) > 0 ? ['revision' => postquality_workflow_revision_of($report['revision'])] : [])
      + (is_string($report['miswired'] ?? null) && $report['miswired'] !== '' ? ['miswired' => $report['miswired']] : [])
      + (is_array($failed) && is_string($failed['message'] ?? null) && $failed['message'] !== ''
          ? ['failed' => ['message' => $failed['message'], 'at' => absint($failed['at'] ?? 0)] + (empty($failed['gone']) ? [] : ['gone' => true])] : []);
}

/**
 * A template revision as a workflow reported it (PQM-58), bounded: a whole
 * number from 0 to 1,000,000. Anything else reads 0 (a negative, a value
 * that is not a number, an array, true), and a larger number is capped, so a
 * forged value can neither fail the request (absint(PHP_INT_MIN) is a float,
 * which an int parameter refuses) nor turn a newer workflow into an older one.
 */
function postquality_workflow_revision_of(mixed $raw): int
{
    if (!is_int($raw) && !is_float($raw) && !(is_string($raw) && is_numeric($raw))) {
        return 0;
    }
    $n = (float) $raw;

    return is_finite($n) && $n >= 1 ? (int) min(floor($n), 1000000) : 0;
}

/**
 * Store the version the workflow just reported, how ('test' = a test ping,
 * 'command' = a command's result callback), when, and its variant when it
 * is the Free template ('pro' is stored as no variant). `$miswired` is a
 * test's diagnosis (PostQuality_N8n::diagnose()): a sentence is stored, '' clears
 * the stored one, null (the check could not run, or a command's report)
 * keeps it — only a test clears it. A stored failure goes: the workflow
 * answered. `$revision` (PQM-58): the template revision it reported, stored
 * only above 0 (a workflow without the stamp reads 0).
 */
function postquality_record_workflow_version(int $version, string $via, string $variant, ?string $miswired = null, int $revision = 0): void
{
    $miswired = $miswired ?? (postquality_workflow_report()['miswired'] ?? '');
    $report   = ['version' => $version, 'via' => $via, 'at' => time()];
    if ($variant === 'free') {
        $report['variant'] = 'free';
    }
    $revision = postquality_workflow_revision_of($revision);
    if ($revision > 0) {
        $report['revision'] = $revision;
    }
    if ($miswired !== '') {
        $report['miswired'] = $miswired;
    }
    update_option('postquality_workflow_version_seen', $report, false);
}

/**
 * Record that a test of the saved webhook URL did not get through (story
 * 67): `failed` = {message, at} on the report option, every other key as
 * stored, so the last passing report stays readable. `$gone`: n8n confirmed
 * the workflow is no longer there (PostQuality_N8n::workflow_gone(), bug
 * 143), stored as `failed.gone`. A passing test
 * (postquality_record_workflow_version()) clears it; a URL change, a template
 * serve or a passed Update workflow (bug 99) deletes the option as before.
 */
function postquality_record_workflow_failure(string $message, bool $gone = false): void
{
    $stored = get_option('postquality_workflow_version_seen', null);
    if (is_numeric($stored) && (int) $stored > 0) {
        $stored = ['version' => (int) $stored, 'via' => 'command', 'at' => 0];
    }
    $stored           = is_array($stored) ? $stored : [];
    $stored['failed'] = ['message' => $message, 'at' => time()] + ($gone ? ['gone' => true] : []);
    update_option('postquality_workflow_version_seen', $stored, false);
}

/* ─── Helper: Get plugin settings with defaults ──────────────────────── */
function postquality_get_settings(): array
{
    $defaults = postquality_default_settings();

    $saved = get_option('postquality_settings', []);

    $merged = wp_parse_args($saved, $defaults);
    if (isset($saved['agent_prompts']) && is_array($saved['agent_prompts'])) {
        $merged['agent_prompts'] = wp_parse_args($saved['agent_prompts'], $defaults['agent_prompts']);
        foreach (array_keys($defaults['agent_prompts']) as $agent) {
            if (isset($saved['agent_prompts'][$agent]) && is_array($saved['agent_prompts'][$agent])) {
                // Also migrates pre-model/effort settings: missing keys fall back to defaults.
                $merged['agent_prompts'][$agent] = wp_parse_args($saved['agent_prompts'][$agent], $defaults['agent_prompts'][$agent]);
            }
        }
    }

    return $merged;
}

/* ─── How much of a post the agents read (PQM-66) ────────────────────── */
/** Characters of the post's plain text the payload carries (`content`). */
define('POSTQUALITY_TEXT_LIMIT', 15000);
/** Characters of the post's HTML the payload carries (`content_html`); Rewrite is refused above it. */
define('POSTQUALITY_HTML_LIMIT', 20000);
/** Characters of `content_html` the template's Build Audit Body puts in its prompt (its own cut). */
define('POSTQUALITY_AUDIT_HTML_LIMIT', 12000);

/**
 * True when $text has more than $limit characters. The byte length is read
 * first: it is never below the character count, so a short text needs no
 * multibyte count (WordPress polyfills mb_strlen() where mbstring is missing).
 */
function postquality_longer_than(string $text, int $limit): bool
{
    return strlen($text) > $limit && mb_strlen($text) > $limit;
}

/**
 * True when $html is over $limit UTF-16 code units, which is how the
 * template's JavaScript cut (`substring`) counts: a character outside the
 * basic plane (an emoji) counts as two (PQM-84). Used for Audit's HTML only;
 * the cuts made in PHP count characters (postquality_longer_than()).
 */
function postquality_longer_than_utf16(string $html, int $limit): bool
{
    return strlen($html) > $limit
        && mb_strlen($html) + (int) preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $html) > $limit;
}

/**
 * The post's HTML and its plain text, whole, as the payload builds them
 * before its cuts: [html, plain].
 */
function postquality_post_texts(int $post_id): array
{
    $html = (string) get_post_field('post_content', $post_id);
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's own the_content filter applied to the post body
    $plain = wp_strip_all_tags(apply_filters('the_content', $html));

    return [$html, $plain];
}

/**
 * PQM-66: true when the agent of $command reads only the start of this
 * post, because the payload (or, for Audit's HTML, the template) cuts what
 * it reads. Score reads no text of the post; Rewrite is refused over the
 * limit, and its callback comes after it replaced the post, so its length
 * says nothing of what it read. The plain text (the_content) is rendered
 * only for the agents that read it.
 */
function postquality_read_is_partial(int $post_id, string $command): bool
{
    // What each agent reads: [the plain text's limit, the HTML's limit, true when the template cuts the HTML], 0 = not read.
    $reads = [
        'review'    => [POSTQUALITY_TEXT_LIMIT, 0],
        'takeaways' => [0, POSTQUALITY_HTML_LIMIT],
    ];
    if ( postquality_fs()->is__premium_only() ) {
        $reads += [
            'sources' => [POSTQUALITY_TEXT_LIMIT, 0],
            'seo'     => [POSTQUALITY_TEXT_LIMIT, 0],
            'audit'   => [POSTQUALITY_TEXT_LIMIT, POSTQUALITY_AUDIT_HTML_LIMIT, true],
        ];
    }
    [$text_limit, $html_limit, $template_cuts] = ($reads[$command] ?? [0, 0]) + [2 => false];

    $html = (string) get_post_field('post_content', $post_id);
    $html_is_longer = $template_cuts ? 'postquality_longer_than_utf16' : 'postquality_longer_than';
    if ($html_limit > 0 && $html_is_longer($html, $html_limit)) {
        return true;
    }

    return $text_limit > 0 && postquality_longer_than(postquality_post_texts($post_id)[1], $text_limit);
}

/* ─── Helper: n8n webhook payload (single source of truth) ───────────── */
/**
 * Payload sent to the n8n webhook for one post + command. Shared by the
 * REST trigger endpoint and the cron batch so both ship identical data —
 * including the per-agent 'llm' request fragments.
 */
function postquality_n8n_payload(WP_Post $post, string $command, array $settings): array
{
    $post_id       = $post->ID;
    [$content_html, $content_plain] = postquality_post_texts($post_id);
    $yoast_active  = defined('WPSEO_VERSION');

    $excerpt = has_excerpt($post_id)
        ? wp_strip_all_tags(get_the_excerpt($post_id))
        : wp_trim_words($content_plain, 55, '...');

    // The post's own REST address (any REST-enabled post type; rest_url()
    // is right for any scheme, port, subdirectory and permalink setting).
    // The rewrite PATCHes it as-is; '' when the post type is not in REST.
    // The PATCH still needs HTTPS (or a 'local' environment): it signs in
    // with an Application Password, which core offers only there.
    $rest_route = rest_get_route_for_post($post);

    // PQM-46: a draft is unannounced work. The template's Send Notification
    // posts the title, link and top edits to this address, so a draft's
    // payload carries none (the empty address takes the "no notification"
    // branch of Has Notification URL?); the review shows in the editor box only.
    $notification_url = 'draft' === $post->post_status ? '' : $settings['notification_url'];

    return [
        'callback_url'      => rest_url(POSTQUALITY_REST_NAMESPACE . '/save-review'),
        'auth_token'        => $settings['webhook_token'],
        'notification_url'  => $notification_url,
        'command'           => $command,
        'post_id'           => $post_id,
        'slug'              => $post->post_name,
        'post_type'         => $post->post_type,
        'title'             => html_entity_decode(get_the_title($post_id), ENT_QUOTES, 'UTF-8'),
        'link'              => get_permalink($post_id),
        'post_rest_url'     => $rest_route !== '' ? rest_url($rest_route) : '',
        'excerpt'           => $excerpt,
        'content'           => mb_substr($content_plain, 0, POSTQUALITY_TEXT_LIMIT),
        'content_html'      => mb_substr($content_html, 0, POSTQUALITY_HTML_LIMIT),
        'seo_score'         => $yoast_active ? (int) get_post_meta($post_id, '_yoast_wpseo_linkdex', true) : null,
        'readability_score' => $yoast_active ? (int) get_post_meta($post_id, '_yoast_wpseo_content_score', true) : null,
        'focus_keyphrase'   => $yoast_active ? (string) get_post_meta($post_id, '_yoast_wpseo_focuskw', true) : '',
        'meta_description'  => $yoast_active ? (string) get_post_meta($post_id, '_yoast_wpseo_metadesc', true) : '',
        'seo_title'         => $yoast_active ? (string) get_post_meta($post_id, '_yoast_wpseo_title', true) : '',
        'brand_voice'       => postquality_resolved_voice($settings),
        'website_context'   => postquality_resolved_context($settings),
        'agent_prompts'     => $settings['agent_prompts'],
        'llm'               => postquality_llm_map($settings),
    ];
}

/* ─── Helper: n8n request headers (single source of truth) ───────────── */
/**
 * Headers for every call from the plugin to n8n (Run, cron, test ping).
 * The webhook token travels as X-PQM-Token, the same header n8n sends back
 * on save-review: the template's Webhook Trigger checks it with n8n Header
 * Auth, so knowing the URL alone starts nothing. Older imports ignore it.
 */
function postquality_n8n_headers(array $settings): array
{
    return [
        'Content-Type' => 'application/json',
        PostQuality_N8n::TOKEN_HEADER => (string) ($settings['webhook_token'] ?? ''),
    ];
}

/* ─── Helper: n8n test-URL warning ───────────────────────────────────── */
/**
 * Warning copy for an n8n test webhook URL, '' for any other URL. A
 * /webhook-test/ URL only listens while the workflow is open in the n8n
 * editor, so it would pass a ping and then miss every real run.
 */
function postquality_webhook_url_warning(string $url): string
{
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    if (strpos($path, '/webhook-test/') === false) {
        return '';
    }

    return __('This is an n8n test URL: it only listens while the workflow is open in the n8n editor. Use the production URL (with /webhook/ instead of /webhook-test/) and activate the workflow.', 'postquality');
}

/* ─── Helper: setup guide progress (story 36) ────────────────────────── */
/**
 * Option holding the setup dialog's progress, once per site (setup is a
 * site task one administrator may finish for another):
 * `['steps' => [step => bool], 'complete' => bool]`, plus `'manual' => true`
 * once the owner chose the manual path (n8n provisioning entry 6.6 writes
 * it, postquality_manual_reason() reads it), and `'review_skipped' => true`
 * once the owner skipped the first review (story 172; GET /setup shows it
 * as skipped until any scored review exists), autoload off, deleted
 * on uninstall (PostQuality_Activator::uninstall() names it literally: the harnesses
 * load that class without this file).
 */
define('POSTQUALITY_SETUP_OPTION', 'postquality_setup_progress');

/**
 * Whether the site is set up: the dialog's first review or a skip of it
 * (story 172) set the flag, or —
 * for sites connected before the dialog existed — n8n is connected and a
 * Review result is stored (PostQuality_DB::has_result(): failed runs and
 * other commands' results do not count, imports older than the version
 * handshake do).
 */
function postquality_setup_complete(): bool
{
    $progress = get_option(POSTQUALITY_SETUP_OPTION, []);
    if (!empty($progress['complete'])) {
        return true;
    }

    return !empty(postquality_get_settings()['n8n_webhook_url']) && PostQuality_DB::has_result();
}

/**
 * The setup guide's configuration steps that are done (bug 144), by step key:
 * ticked in the setup progress (saved or skipped in the guide), or set in
 * the settings wherever they were saved (Settings, a migration). The Blog
 * Profile is set once a preset is chosen or the Custom text holds
 * something, the Editorial Standards likewise; Custom with an empty text
 * is not set. `schedule` only in the Pro build (the Free guide has no such
 * step): set while scheduled reviews are on. The one reader behind the
 * guide (GET /setup) and the n8n Workflow page's "Finish setting up".
 *
 * @return array<string, bool> `profile`, `standards` and, on Pro, `schedule`.
 */
function postquality_setup_steps_done(): array
{
    $settings = postquality_get_settings();
    $ticks    = get_option(POSTQUALITY_SETUP_OPTION, []);
    $ticks    = is_array($ticks) && is_array($ticks['steps'] ?? null) ? $ticks['steps'] : [];
    $set      = static fn(string $preset, string $text): bool => 'custom' !== $preset || '' !== trim($text);

    $done = [
        'profile'   => !empty($ticks['profile']) || $set((string) $settings['blog_profile'], (string) $settings['website_context']),
        'standards' => !empty($ticks['standards']) || $set((string) $settings['brand_voice_preset'], (string) $settings['brand_voice']),
    ];
    if ( postquality_fs()->is__premium_only() ) {
        $done['schedule'] = !empty($ticks['schedule']) || !empty($settings['cron_enabled']);
    }

    return $done;
}

/**
 * Why the owner sets up n8n by hand (n8n provisioning, entry 2; CAP-8): the
 * last failed n8n Instance check that offered the manual path
 * (`['kind' => 'probe', 'message' => cause sentence, 'at' => date in the
 * site's date format]`), else the owner's own choice
 * (`['kind' => 'choice']`, `manual` in the setup progress), else null. A
 * passing check hides both (PostQuality_N8n::connected(), story 74). The one reader
 * for the Set up by hand section and the wizard (entry 6.6).
 */
function postquality_manual_reason(): ?array
{
    if (PostQuality_N8n::connected()) {
        return null;
    }

    $connection = PostQuality_N8n::connection();
    $failed     = $connection['failed'];
    // Story 74: a record older than the stored key's refusal is not why the owner is here now.
    if (is_array($failed) && !empty($failed['message']) && !empty($failed['at'])
        && (int) $failed['at'] >= (int) ($connection['probe']['at'] ?? 0)) {
        return [
            'kind'    => 'probe',
            'message' => (string) $failed['message'],
            'at'      => wp_date(get_option('date_format', 'F j, Y'), (int) $failed['at']),
        ];
    }

    $progress = get_option(POSTQUALITY_SETUP_OPTION, []);

    return !empty($progress['manual']) ? ['kind' => 'choice'] : null;
}

/**
 * A failed run's reason in plain words (bug 141): the provider's own message
 * when the reason holds a JSON error body, in the shape n8n 2.48.5 sends
 * (`401 - "{\"type\":\"error\",\"error\":{\"message\":\"…\"},…}"`, escaped)
 * or unescaped (`400 - {"error":{"message":"…"}}`). The first string among
 * `error.message`, `message` and `error` wins; no HTTP code, no request id.
 * A reason without such a body, or whose JSON carries no message, comes
 * back unchanged. The callback still sanitizes the result.
 */
function postquality_plain_error(string $raw): string
{
    $start = strpos($raw, '{');
    $end   = strrpos($raw, '}');
    if (false === $start || false === $end || $end <= $start) {
        return $raw;
    }

    $slice   = substr($raw, $start, $end - $start + 1);
    $decoded = json_decode($slice, true);
    if (!is_array($decoded)) {
        $decoded = json_decode(stripslashes($slice), true);
    }
    if (!is_array($decoded)) {
        return $raw;
    }

    $candidates = [
        is_array($decoded['error'] ?? null) ? ($decoded['error']['message'] ?? null) : null,
        $decoded['message'] ?? null,
        $decoded['error'] ?? null,
    ];
    foreach ($candidates as $candidate) {
        if (is_string($candidate) && '' !== trim($candidate)) {
            return trim($candidate);
        }
    }

    return $raw;
}
