<?php
/**
 * CLI harness — PQM-33: the privacy policy names what the webhook call
 * carries, and no text says the workflow reads the post from the site.
 * Runs the real postquality_n8n_payload() (stubs copied from
 * rest-reviews-harness.php) and checks every key it returns against a
 * key-to-phrase map that the policy's "To your n8n instance" bullet must
 * hold. Then refuses any sentence of the policy or readme.txt that puts
 * "read" next to "through the plugin's REST API" (the workflow the
 * plugin provides only writes to the site).
 * Run: php policy-payload-harness.php
 */

define('ABSPATH', __DIR__ . '/');

$GLOBALS['tw'] = ['options' => ['postquality_settings' => []]];

/* ─── Harness-specific WP stubs (the shared world is lib/wp-stubs.php) ── */
function plugin_dir_url($f) { return ''; }
function current_user_can($cap) { return false; }
function apply_filters($tag, $value, ...$a) { return $value; }
function get_locale() { return 'en_US'; }
function switch_to_locale($l) { return false; } // already the site locale
function restore_previous_locale() { return false; }
function is_admin() { return false; }
function rest_url($p = '') { return 'https://example.test/wp-json/' . ltrim($p, '/'); }
class WP_Post {
    public function __construct(public $ID = 0, public $post_name = '', public $post_type = 'post') {}
}
function rest_get_route_for_post($post) { return '/wp/v2/posts/' . $post->ID; }
function get_post_field($field, $id) { return '<p>Body text.</p>'; }
function wp_strip_all_tags($s) { return strip_tags((string) $s); }
function has_excerpt($id) { return false; }
function wp_trim_words($s, $n = 55, $more = null) { return (string) $s; }
function get_the_title($id) { return 'A post'; }
function get_permalink($id) { return 'https://example.test/a-post/'; }
function get_post_meta($id, $key, $single) { return ''; }
/* WP core polyfills mb_substr (compat.php) when mbstring is missing, as on this CLI. */
if (!function_exists('mb_substr')) { function mb_substr($s, $start, $length = null, $encoding = null) { return substr($s, $start, $length); } }

require __DIR__ . '/lib/wp-stubs.php'; // runner, WP classes, the common stubs, fs-stub.php
require dirname(__DIR__, 2) . '/postquality/postquality.php';

$root   = dirname(__DIR__, 2);
$policy = (string) file_get_contents($root . '/docs/policies/privacy.md');
$readme = (string) file_get_contents($root . '/postquality/readme.txt');

/* Each payload key => the phrase of the policy's list that names it. */
$map = [
    'callback_url'      => 'the callback',
    'auth_token'        => 'the webhook token',
    'notification_url'  => 'a notification address',
    'command'           => 'the command',
    'post_id'           => "the post's ID",
    'slug'              => 'slug,',
    'post_type'         => 'type,',
    'title'             => 'title,',
    'link'              => 'link,',
    'post_rest_url'     => "its address on your site's REST API",
    'excerpt'           => 'excerpt',
    'content'           => 'content (text',
    'content_html'      => 'and HTML)',
    'seo_score'         => 'SEO score',
    'readability_score' => 'readability score',
    'focus_keyphrase'   => 'focus keyphrase',
    'meta_description'  => 'meta description',
    'seo_title'         => 'SEO title',
    'brand_voice'       => 'Editorial Standards or Brand Voice',
    'website_context'   => 'Website Context',
    'agent_prompts'     => 'per-agent instructions',
    'llm'               => 'the chosen model and its options',
];

/* ─── The policy's "To your n8n instance" bullet ─────────────────────── */
echo "\nThe policy's list of what the webhook call carries\n";
$bullet = '';
if (preg_match('/^- \*\*To your n8n instance:\*\*(.*)$/m', $policy, $m)) { $bullet = $m[1]; }
check('the policy has a "To your n8n instance" bullet', $bullet !== '');
/* The list is the bullet's first sentence, which ends on "SEO title.": a rewrite
   that moves that end fails here instead of widening the check to the whole bullet. */
$end = strpos($bullet, 'SEO title.');
check('the list ends with "SEO title." (update this harness when the list is reworded)', $end !== false);
$list = $end !== false ? substr($bullet, 0, $end + strlen('SEO title.')) : '';

$keys = array_keys(postquality_n8n_payload(new WP_Post(7, 'a-post', 'post'), 'review', postquality_get_settings()));
check('the payload has keys', count($keys) > 0);
foreach ($keys as $key) {
    $phrase = $map[$key] ?? null;
    check("payload key '$key' has a phrase in the map", $phrase !== null);
    if ($phrase !== null) {
        check("the policy's list names '$key' (\"$phrase\")", str_contains($list, $phrase));
    }
}

echo "\nNo stale entry in the map\n";
foreach (array_keys($map) as $key) {
    check("mapped key '$key' is sent", in_array($key, $keys, true));
}

/* ─── No sentence says the workflow reads the post through the REST API ── */
echo "\nNo text says the workflow reads the post through the plugin's REST API\n";
foreach (['docs/policies/privacy.md' => $policy, 'postquality/readme.txt' => $readme] as $file => $text) {
    $bad = [];
    foreach (preg_split('/(?<=[.!?])\s+|\R/', $text) as $sentence) {
        if (stripos($sentence, "through the plugin's REST API") !== false && preg_match('/\bread/i', $sentence)) {
            $bad[] = $sentence;
        }
    }
    foreach ($bad as $sentence) { echo "    $file: $sentence\n"; }
    check("$file holds no such sentence", $bad === []);
}

/* ─── A draft: the policy says no notification goes, and the builder blanks it ── */
echo "\nA draft's payload carries no notification address\n";
$builder = (string) file_get_contents($root . '/postquality/includes/pqm-functions.php');
check("the builder blanks notification_url for a draft's post status",
    (bool) preg_match("/'draft' === \\\$post->post_status \\? '' : \\\$settings\\['notification_url'\\]/", $builder)
    && str_contains($builder, "'notification_url'  => \$notification_url,"));
check('the policy says a draft can be reviewed and no report goes to the notification address',
    str_contains($policy, 'Review on a draft') && str_contains($policy, 'no report about it goes to your notification address'));
check('readme.txt says a draft is sent the same way, with no notification', str_contains($readme, 'A Review on a draft sends that draft the same way, with no notification.'));

harness_exit();
