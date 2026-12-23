<?php
/**
 * CLI harness for story 4.1 (release tracer bullet) — no WP install.
 * Guards the release-please annotations in the plugin main file: the header
 * still parses the way WordPress reads it (get_file_data + its
 * _cleanup_header_comment trimming), the start/end block encloses exactly the
 * Version line, and only POSTQUALITY_VERSION carries the inline annotation.
 * Story 4.2 adds row 6: header Version == POSTQUALITY_VERSION == package.json; the
 * release workflow runs this harness before it builds and publishes.
 * Story 4.6 added rows 4-5; story 95 (D2) turned row 4 around: translations
 * come from the language packs in WP_LANG_DIR/plugins, so no Domain Path
 * header, no load_plugin_textdomain() outside vendor/, no path argument on the
 * admin app's script translations and no languages/ folder. Row 5: the
 * tests/i18n/ fixtures still parse and still name live strings.
 * Row 7 (2026-10-13): readme.txt (Freemius refuses a zip without it) parses
 * the way the WordPress.org readme parser reads it, release-please's block
 * encloses exactly its Stable tag, and its headers agree with the plugin
 * header the way Plugin Check compares them. Story 95 adds the directory's
 * 10 KB cap (10,240 bytes, read as the file's byte size).
 * Row 8 (story 118, ADR 0018): every php-version in ci.yml's php job is at
 * least the header's Requires PHP, and the header's value is among them, so
 * CI keeps running the checks on the floor when the floor moves.
 * Row 9 (entry 8, the launch PR): ci.yml has no paths-ignore, the
 * release-please config no prerelease key, and release.yml's publish step
 * comes after the Free build check and takes the Free build the package job verified.
 * Bug 136 pins the step's if, its NOTES binding and its whole script, block
 * after block from run: | to the last line: set -euo pipefail, the tag's file
 * (regular, non-empty, no symlink), else main's copy read through the API,
 * else an error and exit 1, an empty copy failing too, then the upload, the
 * body with the notes after one blank line, and the edit that publishes it.
 * No continue-on-error on the step or the package job, and --draft=false
 * appears once in the file.
 * Row 1 (bug 151): Plugin URI and Author URI are both set and differ, since
 * WordPress.org's upload form refuses equal values, and Plugin URI is not a
 * WordPress.org address (the header handbook forbids one there).
 * Row 10 (story 154): the slug is postquality. The Text Domain names the
 * plugin folder and the main file, no file in postquality/ (vendor/ aside) or
 * src/ names the old slug post-quality-manager outside the old GitHub address,
 * the one mention allowed because the 4.0.9 zip's links use it and GitHub
 * redirects it since chore 156, and release.yml checks both builds' roots.
 * Row 11 (story 154, closed by story 163): the short form is PostQuality, one
 * word. "Post Quality" with a space ships nowhere, the n8n workflow's and
 * webhook credential's names included.
 * Row 12 (story 96): release.yml's wporg job; its if (compared whole) needs a
 * green package job, then a release push or a dispatch naming wporg_version;
 * it runs one at a time, in the environment wordpress-org with contents: read
 * and attestations: read; its env bindings and every guard line of the plan
 * script are pinned, story 161's block whole (premium-code tests, then the
 * attestation, 4.0.9 alone passing by its pinned sha256) directly after the
 * unzip and before apt-get and svn ls; it
 * pins every uses: by a 40-hex commit; the file names no secret but
 * FREEMIUS_API_TOKEN and SVN_PASSWORD, the latter only in that job, in the
 * plan step's boolean and the deploy step's live-bound env; the deploy step
 * runs only outside mode plan and as a dry run outside mode live; the plan
 * step stages eight names from assets/ (the icons 128 and 256 square, the
 * banners 772 x 250 and 1544 x 500) into the folder the deploy step reads.
 * Row 13 (story 131, Decisions 1 and 5 as of 2026-12-08): release.yml's jobs are
 * release-please, build, scan, package and wporg, in that order. build keeps
 * today's steps with contents: read, records the Free build's sha256 between the
 * Free check and the Free upload, and exposes five outputs. scan has
 * permissions: {}, no secret, no token and no checkout; it downloads the Free
 * build by artifact ID, checks its digest, runs the scan with the pin and
 * inputs of ci.yml's Free build Plugin Check step (build-dir aside, plus an
 * empty repo-token; ci.yml's two pins equal; with: keys on an allow-list; no
 * multi-line value), then a guard that fails unless the results hold a FILE:
 * or a Success: line. package needs build and scan, has contents: write (and
 * story 161's id-token: write and attestations: write), and checks out the
 * tag, downloads the Free build by ID, checks its digest and attests it
 * (actions/attest pinned by commit) directly before the publish step, whose
 * env reads the build job's outputs.
 * Heads and new steps are compared line by line, so a quoted key or a folded
 * line turns red; no continue-on-error, quoted or not, in the three jobs; every
 * checkout persists no credentials; nothing above jobs: sets env: or defaults:,
 * which would reach the scan job. Row 9 pins the publish step's script.
 */

require __DIR__ . '/lib/wp-stubs.php'; // the runner (check(), harness_exit()); no plugin code is loaded here

$file = dirname(__DIR__, 2) . '/postquality/postquality.php';

/* WordPress get_file_data(): first 8 KB, CR → LF, one regex per header. */
function header_value($data, $name) {
    if (!preg_match('/^[ \t\/*#@]*' . preg_quote($name, '/') . ':(.*)$/mi', $data, $m)) {
        return null;
    }
    return trim(preg_replace('/\s*(?:\*\/|\?>).*/', '', $m[1])); // _cleanup_header_comment()
}
$data = str_replace("\r", "\n", file_get_contents($file, false, null, 0, 8192));

echo "Row 1 — the header parses as WordPress reads it\n";
$version = header_value($data, 'Version');
check("Version is a bare semver (got '$version')", is_string($version) && preg_match('/^\d+\.\d+\.\d+$/', $version) === 1);
check('Plugin Name parses', header_value($data, 'Plugin Name') === 'PostQuality Content Review Manager');
check('Requires at least parses', preg_match('/^\d+\.\d+$/', (string) header_value($data, 'Requires at least')) === 1);
check('Requires PHP parses', preg_match('/^\d+\.\d+$/', (string) header_value($data, 'Requires PHP')) === 1);
$plugin_uri = (string) header_value($data, 'Plugin URI');
$author_uri = (string) header_value($data, 'Author URI');
check("Plugin URI and Author URI differ ('$plugin_uri', '$author_uri')", $plugin_uri !== '' && $author_uri !== '' && $plugin_uri !== $author_uri);
$plugin_host = strtolower((string) parse_url($plugin_uri, PHP_URL_HOST));
check("Plugin URI is not a WordPress.org address (host '$plugin_host')",
    $plugin_host !== '' && $plugin_host !== 'wordpress.org' && !str_ends_with($plugin_host, '.wordpress.org'));

echo "Row 2 — the block annotation encloses exactly the Version line\n";
$lines = explode("\n", str_replace("\r", '', file_get_contents($file)));
$starts = array_keys(array_filter($lines, static fn($l) => str_contains($l, 'x-release-please-start-version')));
$ends   = array_keys(array_filter($lines, static fn($l) => str_contains($l, 'x-release-please-end')));
check('one start marker and one end marker', count($starts) === 1 && count($ends) === 1);
check('exactly one line between them', count($starts) === 1 && count($ends) === 1 && $ends[0] - $starts[0] === 2);
check('that line is the header Version line',
    count($starts) === 1 && preg_match('/^[ \t\/*#@]*Version:/i', $lines[$starts[0] + 1]) === 1);

echo "Row 3 — inline annotation on POSTQUALITY_VERSION only\n";
$define = static fn($name) => array_values(array_filter($lines, static fn($l) => str_contains($l, "define('$name'")))[0] ?? '';
check('POSTQUALITY_VERSION line carries x-release-please-version', str_contains($define('POSTQUALITY_VERSION'), 'x-release-please-version'));
check('POSTQUALITY_WORKFLOW_VERSION line carries no annotation', $define('POSTQUALITY_WORKFLOW_VERSION') !== ''
    && !str_contains($define('POSTQUALITY_WORKFLOW_VERSION'), 'x-release-please'));

echo "Row 4 — translations come from language packs (story 95, D2)\n";
check('no Domain Path header', header_value($data, 'Domain Path') === null);
$plugin_dir = dirname($file);
$loaders = [];
$script_translations = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin_dir, FilesystemIterator::SKIP_DOTS)) as $f) {
    $rel = str_replace('\\', '/', substr((string) $f, strlen($plugin_dir) + 1));
    if (str_starts_with($rel, 'vendor/') || !str_ends_with($rel, '.php')) {
        continue;
    }
    $php_src = (string) file_get_contents((string) $f);
    if (str_contains($php_src, 'load_plugin_textdomain(')) {
        $loaders[] = $rel;
    }
    preg_match_all('/wp_set_script_translations\([^;]*\);/', $php_src, $m);
    $script_translations = array_merge($script_translations, $m[0]);
}
check('no load_plugin_textdomain( in the plugin outside vendor/' . ($loaders ? ' (found in ' . implode(', ', $loaders) . ')' : ''), $loaders === []);
// Story 109: one call per build entry — the app and the post editor's meta box.
sort($script_translations);
check("the build entries' script translations name the handle and the domain, no path (" . count($script_translations) . ' call(s))',
    count($script_translations) === 2
    && preg_match("/^wp_set_script_translations\(\s*'postquality-app'\s*,\s*'postquality'\s*\);$/", $script_translations[0]) === 1
    && preg_match("/^wp_set_script_translations\(\s*'postquality-meta-box'\s*,\s*'postquality'\s*\);$/", $script_translations[1]) === 1);
check('no languages/ folder ships', !file_exists($plugin_dir . '/languages'));

echo "Row 5 — the tests/i18n fixtures parse and name strings the plugin still uses\n";
$root = dirname(__DIR__, 2);
$php = include $root . '/tests/i18n/postquality-de_DE.l10n.php';
check('PHP fixture returns a messages array', is_array($php) && is_array($php['messages'] ?? null) && $php['messages'] !== []);
$adminSrc = file_get_contents($root . '/postquality/admin/class-pqm-admin.php');
foreach (array_keys($php['messages'] ?? []) as $msgid) {
    check("PHP msgid '$msgid' is still a string in class-pqm-admin.php",
        str_contains($adminSrc, "__('" . $msgid . "', 'postquality')"));
}
$json = json_decode((string) file_get_contents($root . '/tests/i18n/postquality-de_DE-pqm-app.json'), true);
$jsMessages = array_diff_key($json['locale_data']['messages'] ?? [], ['' => true]);
check('script fixture is Jed JSON with messages', is_array($json) && $jsMessages !== []);
$jsSrc = implode("\n", array_map('file_get_contents', array_merge(glob($root . '/src/*.js'), glob($root . '/src/*/*.js'))));
foreach (array_keys($jsMessages) as $msgid) {
    check("JS msgid '$msgid' is still a string in src/", str_contains($jsSrc, "__( '" . $msgid . "'"));
}

echo "Row 6 — the three release versions agree\n";
preg_match("/define\('POSTQUALITY_VERSION',\s*'([^']*)'\)/", $define('POSTQUALITY_VERSION'), $m);
$constant = $m[1] ?? null;
$package = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/package.json'), true)['version'] ?? null;
check("header $version == POSTQUALITY_VERSION $constant == package.json $package",
    $version !== null && $version === $constant && $constant === $package);

echo "Row 7 — readme.txt: headers as WordPress.org parses them, in step with the plugin header\n";
$readme_lines = explode("\n", str_replace("\r", '', (string) @file_get_contents(dirname($file) . '/readme.txt')));
check('readme.txt exists beside the main file', count($readme_lines) > 1);
$n = (int) @filesize(dirname($file) . '/readme.txt');
check("readme.txt is under 10 KB ($n bytes)", $n < 10240);
/* The parser's header loop (wordpress.org plugin-directory readme/class-parser.php):
 * after the === name === line, a "key: value" line is a header (unknown keys are
 * dropped while no blank line came before them); the first other line ends it. */
$readme_name = preg_match('/^===\s*(.+?)\s*===$/', trim($readme_lines[0] ?? ''), $m) ? $m[1] : '';
$readme = [];
$short = '';
$after_blank = false;
foreach (array_slice($readme_lines, 1) as $i => $line) {
    $line = trim($line);
    if ($line === '') { $after_blank = true; continue; }
    if (!str_contains($line, ':') || str_starts_with($line, '#') || str_starts_with($line, '=')) { $short = $line; break; }
    [$key, $value] = array_map('trim', explode(':', $line, 2));
    $key = strtolower($key);
    if (in_array($key, ['contributors', 'tags', 'requires at least', 'tested up to', 'requires php', 'stable tag', 'license', 'license uri'], true)) {
        $readme[$key] = $value;
    } elseif ($after_blank) {
        $short = $line; break;
    }
    $after_blank = false;
}
check('name line equals the Plugin Name header', $readme_name !== '' && $readme_name === header_value($data, 'Plugin Name'));
check("Stable tag equals the header Version ('" . ($readme['stable tag'] ?? '') . "')", ($readme['stable tag'] ?? null) === $version);
check('Requires at least and Requires PHP equal the plugin header',
    ($readme['requires at least'] ?? null) === header_value($data, 'Requires at least')
    && ($readme['requires php'] ?? null) === header_value($data, 'Requires PHP'));
check('Tested up to is a major.minor, no patch (Plugin Check: invalid_tested_upto_minor)', preg_match('/^\d+\.\d+$/', $readme['tested up to'] ?? '') === 1);
check('License equals the plugin header License', ($readme['license'] ?? null) === header_value($data, 'License'));
check('Contributors is the wordpress.org account postquality', ($readme['contributors'] ?? null) === 'postquality');
check('at most 5 tags', ($readme['tags'] ?? '') !== '' && count(explode(',', $readme['tags'])) <= 5);
$tagline = preg_match('/^\*\*Tagline \(readme short description\):\*\* (.+)$/m', (string) file_get_contents($root . '/docs/brand.md'), $m) ? trim($m[1]) : null;
check('short description is the docs/brand.md tagline, verbatim, at most 150 characters', $short !== '' && $short === $tagline && preg_match_all('/./us', $short) <= 150);
$r_starts = array_keys(array_filter($readme_lines, static fn($l) => str_contains($l, 'x-release-please-start-version')));
$r_ends   = array_keys(array_filter($readme_lines, static fn($l) => str_contains($l, 'x-release-please-end')));
check('one release-please block, enclosing exactly the Stable tag line', count($r_starts) === 1 && count($r_ends) === 1
    && $r_ends[0] - $r_starts[0] === 2 && str_starts_with(trim($readme_lines[$r_starts[0] + 1]), 'Stable tag:'));
check('the marker lines sit inside the header block (no blank line around them), so the parser drops them',
    count($r_starts) === 1 && count($r_ends) === 1 && trim($readme_lines[$r_starts[0] - 1]) !== '' && trim($readme_lines[$r_ends[0] + 1]) !== '');
$rp = json_decode((string) file_get_contents($root . '/release-please-config.json'), true);
check('release-please-config.json lists readme.txt as a generic extra file', in_array(
    ['type' => 'generic', 'path' => 'postquality/readme.txt'], $rp['packages']['.']['extra-files'] ?? [], true));
/* PQM-59: the Changelog tab of View details names the offered release, once. The entry may be
 * higher than Stable tag (the release's notes PR merges before release-please raises it). */
$cl_at = array_search('== Changelog ==', array_map('trim', $readme_lines), true);
$cl_body = $cl_at === false ? [] : array_slice($readme_lines, $cl_at + 1);
$cl_end = array_search(true, array_map(static fn($l) => str_starts_with(trim($l), '== '), $cl_body), true);
$cl_body = $cl_end === false ? $cl_body : array_slice($cl_body, 0, $cl_end);
$cl_entries = [];
foreach ($cl_body as $l) { if (preg_match('/^= (\S+) =\s*$/', trim($l), $m)) { $cl_entries[] = $m[1]; } }
check('the Changelog holds exactly one "= x.y.z =" entry (the current release; found ' . count($cl_entries) . ')',
    $cl_at !== false && count($cl_entries) === 1 && preg_match('/^\d+\.\d+\.\d+$/', $cl_entries[0]) === 1);
check("the Changelog entry ('" . ($cl_entries[0] ?? '') . "') is equal to or higher than Stable tag ('" . ($readme['stable tag'] ?? '') . "')",
    count($cl_entries) === 1 && isset($readme['stable tag']) && version_compare($cl_entries[0], $readme['stable tag'], '>='));

echo "Row 8 — CI runs the checks on the Requires PHP floor and on nothing below it (story 118, ADR 0018)\n";
$floor = (string) header_value($data, 'Requires PHP');
$ci = str_replace("\r", '', (string) file_get_contents($root . '/.github/workflows/ci.yml'));
$php_job = preg_match('/^  php:\n(.*?)(?=^  \S|\z)/ms', $ci, $j) ? $j[1] : ''; // the php job, up to the next job key
preg_match_all('/^\s*php-version:\s*[\'"]?([\d.]+)[\'"]?\s*$/m', $php_job, $m);
$ci_php = $m[1];
check("ci.yml's php job sets up PHP " . implode(', ', $ci_php) . ": the header's Requires PHP $floor is among them and none is below it",
    in_array($floor, $ci_php, true) && array_filter($ci_php, static fn($v) => version_compare($v, $floor, '<')) === []);

echo "Row 9 — public releases: CI on every PR, no pre-release key, publish after the Free build check (entry 8)\n";
check('ci.yml has no paths-ignore, so every PR reports the four required checks', !str_contains($ci, 'paths-ignore'));
check('release-please-config.json has no "prerelease" key', is_array($rp) && !array_key_exists('prerelease', $rp));
$release = str_replace("\r", '', (string) file_get_contents($root . '/.github/workflows/release.yml'));
$free_check_at = strpos($release, '- name: Check the Free build Freemius generated');
$publish_at = strpos($release, '- name: Attach the Free build, append release notes, publish');
$publish = '';
if ($publish_at !== false) {
    // The step ends at the next step or at the job's end (a line indented two spaces), whichever comes first.
    $publish = preg_match('/\n(?:      - |  \S)/', $release, $m, PREG_OFFSET_CAPTURE, $publish_at) === 1
        ? substr($release, $publish_at, $m[0][1] - $publish_at) : substr($release, $publish_at);
}
check('release.yml: the publish step comes after "Check the Free build Freemius generated"',
    $free_check_at !== false && $publish_at !== false && $publish_at > $free_check_at);
check("release.yml: the publish step's env takes the Free build the package job downloaded and verified (story 131)",
    in_array('FREE_ZIP: ${{ runner.temp }}/free-zip/${{ needs.build.outputs.free }}', array_map('trim', explode("\n", $publish)), true));
// Bug 136: the notes come from the tag, else from main, else the step fails, all before the release is touched.
$publish_lines = array_map('trim', explode("\n", $publish));
$at = static fn(string $line) => array_search($line, $publish_lines, true);
check("publish step: its if and its NOTES binding, exactly",
    $at("if: needs.release-please.outputs.release_created == 'true'") !== false
    && $at('NOTES: docs/release-notes/${{ needs.build.outputs.version }}.md') !== false);
$package_job = preg_match('/^  package:\n(.*?)(?=^  \S|\z)/ms', $release, $j) ? $j[1] : ''; // the job, up to the next two-space line
check('no continue-on-error on the publish step nor on the package job',
    $package_job !== '' && preg_match('/^    continue-on-error:/m', $package_job) !== 1 && !str_contains($publish, 'continue-on-error'));
check('--draft=false appears once in release.yml, in the publish step', substr_count($release, '--draft=false') === 1 && str_contains($publish, '--draft=false'));
// The script, pinned whole: each block is found by its first line and must directly follow the line named before it.
$edit_line = 'gh release edit "$TAG" --notes-file "$BODY" --draft=false --prerelease="$PRE"';
$script_blocks = [
    'set -euo pipefail, the first line of its script' => ['run: |', ['set -euo pipefail']],
    "the tag's file first, only a regular, non-empty file and no symlink, logged" => ['set -euo pipefail', [
        'FILE="$NOTES"',
        'if [ -f "$FILE" ] && [ -s "$FILE" ] && [ ! -L "$FILE" ]; then',
        'echo "Release notes: $NOTES from $TAG"',
    ]],
    "else main's copy, read through the API at refs/heads/main, used only when gh exits 0, logged" => ['echo "Release notes: $NOTES from $TAG"', [
        'elif gh api -H \'Accept: application/vnd.github.raw+json\' "repos/$GITHUB_REPOSITORY/contents/$NOTES?ref=refs/heads/main" > "$RUNNER_TEMP/notes.md"; then',
        'FILE="$RUNNER_TEMP/notes.md"',
        'echo "Release notes: $NOTES from main (merged after the release PR)"',
        'else',
    ]],
    'else an error naming the file and the re-run, then exit 1' => ['else', [
        'echo "::error::$NOTES was found neither in $TAG nor on main, so the release stays a draft: merge it to main, then re-run the failed job"',
        'exit 1',
        'fi',
    ]],
    'an empty copy fails too, right after the fi' => ['fi', [
        '[ -s "$FILE" ] || { echo "::error::$NOTES is empty on main, so the release stays a draft: write the notes into it on main, then re-run the failed job"; exit 1; }',
    ]],
    'then nothing but the upload, the body (the release\'s text, one blank line, the notes, unconditionally) and the edit that publishes it' => [
        '[ -s "$FILE" ] || { echo "::error::$NOTES is empty on main, so the release stays a draft: write the notes into it on main, then re-run the failed job"; exit 1; }', [
        'mkdir -p "$RUNNER_TEMP/release"',
        'cp "$FREE_ZIP" "$RUNNER_TEMP/release/$ZIP"',
        'gh release upload "$TAG" "$RUNNER_TEMP/release/$ZIP" --clobber',
        'BODY="$RUNNER_TEMP/release-body.md"',
        'gh release view "$TAG" --json body --jq .body > "$BODY"',
        'printf \'\n\' >> "$BODY"',
        'cat "$FILE" >> "$BODY"',
        '# release-please flags a release as pre-release only for a',
        '# suffixed or 0.x version (src/manifest.ts), so the config\'s',
        '# "prerelease" key is applied here; without it (public since',
        '# 4.0.0) it reads as false.',
        'PRE=$(jq -r \'.prerelease // false\' release-please-config.json)',
        $edit_line,
    ]],
];
foreach ($script_blocks as $name => [$after, $lines]) {
    $i = $at($lines[0]);
    check("publish step: $name", $i !== false && $i > 0 && $publish_lines[$i - 1] === $after
        && array_slice($publish_lines, $i, count($lines)) === $lines);
}
$edit_at = $at($edit_line);
check("publish step: the edit is the script's last line", $edit_at !== false && array_filter(array_slice($publish_lines, $edit_at + 1)) === []);

echo "Row 10 — the slug is postquality: the Text Domain names the folder, and no old slug ships (story 154)\n";
$text_domain = (string) header_value($data, 'Text Domain');
check("Text Domain is postquality, the plugin folder's and the main file's name ('$text_domain')",
    $text_domain === 'postquality' && basename($plugin_dir) === $text_domain && basename($file, '.php') === $text_domain);
$old_slug = [];
foreach ([$plugin_dir, $root . '/src'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = str_replace('\\', '/', substr((string) $f, strlen($root) + 1));
        if (str_starts_with($rel, 'postquality/vendor/')) {
            continue;
        }
        // The old GitHub address is the one mention allowed: the 4.0.9 zip's links use it, and GitHub redirects it since chore 156.
        $text = str_replace('github.com/vincentheimann/post-quality-manager', '', (string) file_get_contents((string) $f));
        if (str_contains($text, 'post-quality-manager')) {
            $old_slug[] = $rel;
        }
    }
}
check('no file in postquality/ (vendor/ aside) or src/ names post-quality-manager outside the GitHub address'
    . ($old_slug ? ' (found in ' . implode(', ', $old_slug) . ')' : ''), $old_slug === []);
$freemius_at = strpos($release, '- name: Deploy to Freemius (unreleased) and fetch its builds');
check('release.yml checks the Free build\'s single root postquality/ holding postquality.php and, in the Freemius step, the Pro root postquality-premium/postquality.php',
    str_contains($release, 'F="$RUNNER_TEMP/freemius-free/postquality"')
    && str_contains($release, 'if [ "$FREE_ROOTS" != postquality ] || [ ! -f "$F/postquality.php" ]; then')
    && $freemius_at !== false && $free_check_at !== false
    && str_contains(substr($release, $freemius_at, $free_check_at - $freemius_at), "grep -qx 'postquality-premium/postquality.php'"));

echo "Row 11 — the plugin names itself PostQuality: \"Post Quality\" ships nowhere, the n8n names included (stories 154, 163)\n";
$spaced_name = [];
foreach ([$plugin_dir, $root . '/src'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = str_replace('\\', '/', substr((string) $f, strlen($root) + 1));
        if (str_starts_with($rel, 'postquality/vendor/')) {
            continue;
        }
        foreach (explode("\n", (string) file_get_contents((string) $f)) as $i => $line) {
            if (str_contains($line, 'Post Quality')) {
                $spaced_name[] = $rel . ':' . ($i + 1);
            }
        }
    }
}
check('no "Post Quality" in postquality/ (vendor/ aside) or src/'
    . ($spaced_name ? ' (found at ' . implode(', ', $spaced_name) . ')' : ''), $spaced_name === []);

echo "Row 12 — release.yml's wporg job: pinned steps, the password's reach, the modes, the eight directory files (story 96)\n";
$wporg = preg_match('/^  wporg:\n(.*?)(?=^  \S|\z)/ms', $release, $j) ? $j[1] : ''; // the job, up to the next job key
$wporg_steps = preg_split('/^      - /m', $wporg); // [the job's head, step 1, step 2, …]
$plan_step = array_values(array_filter($wporg_steps, static fn($s) => str_starts_with($s, "id: plan\n")))[0] ?? '';
$deploy_step = array_values(array_filter($wporg_steps, static fn($s) => str_contains($s, 'uses: 10up/action-wordpress-plugin-deploy@')))[0] ?? '';
check('release.yml has a wporg job with a plan step and a deploy step', $wporg !== '' && $plan_step !== '' && $deploy_step !== '');
$wporg_head = preg_replace('/\s+/', ' ', $wporg_steps[0]); // the job's keys before its steps, whitespace collapsed
check('the wporg job needs release-please and package', str_contains($wporg_head, ' needs: [release-please, package] '));
$wporg_if = preg_match('/^    if: >-\n((?:      \S.*\n)+)/m', $wporg_steps[0], $m) ? trim(preg_replace('/\s+/', ' ', $m[1])) : '';
check("the wporg job's if, compared whole: not cancelled, a green package job, then a release push or a dispatch naming wporg_version",
    $wporg_if === "!cancelled() && needs.package.result == 'success' && ((github.event_name == 'push' && needs.release-please.outputs.release_created == 'true') || (github.event_name == 'workflow_dispatch' && inputs.wporg_version != ''))");
check('the wporg job runs in the environment wordpress-org with contents: read and attestations: read alone (story 161: no write scope)',
    preg_match('/ environment: wordpress-org /', $wporg_head) === 1 && str_contains($wporg_head, ' permissions: { contents: read, attestations: read } '));
check('the wporg job runs one deploy at a time (concurrency group wordpress-org, a running one never cancelled)',
    str_contains($wporg_head, ' concurrency: { group: wordpress-org, cancel-in-progress: false } '));
check("the wporg job's env binds SLUG to '' or a slug, never an expression", preg_match("/^      SLUG: (''|[a-z0-9-]+)(\s+#.*)?$/m", $wporg_steps[0]) === 1);
preg_match_all('/\bsecrets\b(?:\.[A-Za-z_]\w*)?/', $release, $m);
$secret_refs = $m[0];
sort($secret_refs);
check('the word secrets appears in release.yml only as secrets.FREEMIUS_API_TOKEN once and secrets.SVN_PASSWORD twice: no toJSON(secrets), no secrets[…] (' . implode(', ', $secret_refs) . ')',
    $secret_refs === ['secrets.FREEMIUS_API_TOKEN', 'secrets.SVN_PASSWORD', 'secrets.SVN_PASSWORD']);
$step_lines = static fn(string $step): array => array_map('trim', explode("\n", $step));
foreach ([
    ['V', $plan_step, 'V: ${{ inputs.wporg_version || needs.release-please.outputs.tag_name }}'],
    ['DRY', $plan_step, 'DRY: ${{ github.event_name == \'workflow_dispatch\' && inputs.wporg_dry_run }}'],
    ['EVENT', $plan_step, 'EVENT: ${{ github.event_name }}'],
    ['VERSION', $deploy_step, 'VERSION: ${{ steps.plan.outputs.version }}'],
    ['BUILD_DIR', $deploy_step, 'BUILD_DIR: ${{ steps.plan.outputs.build }}'], // without it the action archives the whole repository into trunk
] as [$name, $step, $line]) {
    check("binding $name: $line", in_array($line, $step_lines($step), true));
}
$plan_lines = $step_lines($plan_step);
$guards = [
    'set -euo pipefail' => 'set -euo pipefail',
    'the version is x.y.z' => 'V=${V#v}; [[ $V =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "::error::\'$V\' is not a version"; exit 1; }',
    'a draft or a pre-release is refused' => '[ "$(gh release view "v$V" --json isDraft,isPrerelease -q \'.isDraft or .isPrerelease\')" = false ] || { echo "::error::v$V is not a published stable release"; exit 1; }',
    'the readme\'s Stable tag is the version' => 'grep -qx "Stable tag: $V" "$RUNNER_TEMP/free/$ROOT/readme.txt" || { echo "::error::readme.txt\'s Stable tag is not $V"; exit 1; }',
    'the mode starts at plan' => 'MODE=plan',
    'the build folder is the slug' => '[ "$ROOT" = "$SLUG" ] || { echo "::error::the build\'s folder $ROOT is not the listing\'s slug $SLUG"; exit 1; }',
    'a version older than the newest tag is refused' => '[ -z "$NEWEST" ] || [ "$(printf \'%s\n\' "$NEWEST" "$V" | sort -V | tail -n 1)" = "$V" ] || { echo "::error::$V is older than $NEWEST in the listing"; exit 1; }',
    'live only with a password and a push, or a dispatch whose box is exactly false' => 'MODE=dry-run; if [ "$HAS_PASSWORD" = true ] && { [ "$EVENT" = push ] || { [ "$EVENT" = workflow_dispatch ] && [ "$DRY" = false ]; }; }; then MODE=live; fi',
];
foreach ($guards as $name => $line) {
    check("guard: $name", in_array($line, $plan_lines, true));
}
$there_at = array_search('if grep -qxF "$V" <<<"$TAGS"; then', $plan_lines, true);
$older_at = array_key_first(array_filter($plan_lines, static fn($l) => str_contains($l, 'is older than $NEWEST in the listing'))); // located by its message, so this check reads the order only
check('guard: a version already in the listing ends green in plan mode, before the older-version guard',
    $there_at !== false && $older_at !== false && $there_at < $older_at
    && ($plan_lines[$there_at + 1] ?? '') === 'echo "v$V is already in the listing: nothing to deploy"' && ($plan_lines[$there_at + 2] ?? '') === 'else');
// Story 161: the zip is a checked Free build, proved in one block, line for line, directly after the unzip and before
// the first SVN command (apt-get, then svn ls), so a version already in the listing passes it first.
$unzip_line = 'unzip -q "$RUNNER_TEMP/postquality-$V.zip" -d "$RUNNER_TEMP/free"; ROOT=$(ls "$RUNNER_TEMP/free")';
$free_proof = [
    '# Story 161: the zip is a checked Free build, proved before any SVN command. First the',
    '# build job\'s premium-code tests (grep\'s own error, exit 2, fails the step), then provenance.',
    'PREMIUM=$(grep -rl --exclude-dir=vendor __premium_only "$RUNNER_TEMP/free" || [ $? = 1 ])',
    '[ -z "$PREMIUM" ] || { echo "::error::premium code in postquality-$V.zip, so it is not a Free build: $(echo $PREMIUM)"; exit 1; }',
    'TEMPLATES=$(ls "$RUNNER_TEMP/free/$ROOT/templates" 2>/dev/null || true)',
    '[ "$TEMPLATES" = n8n-workflow-free.json ] || { echo "::error::premium template in postquality-$V.zip: its templates/ holds $(echo ${TEMPLATES:-nothing}), not n8n-workflow-free.json alone"; exit 1; }',
    'echo "postquality-$V.zip holds no premium code: no __premium_only outside vendor/, n8n-workflow-free.json alone in templates/"',
    'SHA=$(sha256sum "$RUNNER_TEMP/postquality-$V.zip" | cut -d \' \' -f 1)',
    'if [ "$V" = 4.0.9 ] && [ "$SHA" = c757b8f93a73cb595fe9ceec7d6f7f2c0b45af595be1b4c27b1ed60232d4ab76 ]; then',
    'echo "postquality-4.0.9.zip has the sha256 pinned for 4.0.9, the one release from before attestations: no attestation needed"',
    'elif gh attestation verify "$RUNNER_TEMP/postquality-$V.zip" --repo "$GITHUB_REPOSITORY" --signer-workflow "$GITHUB_REPOSITORY/.github/workflows/release.yml" --source-ref refs/heads/main --deny-self-hosted-runners; then',
    'echo "postquality-$V.zip is the Free build its release run checked: attested by release.yml on refs/heads/main"',
    'else',
    'echo "::error::postquality-$V.zip is not the Free build the release run checked: no attestation by release.yml on refs/heads/main for sha256 $SHA"; exit 1',
    'fi',
];
$unzip_at = array_search($unzip_line, $plan_lines, true);
$proof_at = array_search($free_proof[0], $plan_lines, true);
$apt_at = array_key_first(array_filter($plan_lines, static fn($l) => str_contains($l, 'apt-get')));
$svn_at = array_key_first(array_filter($plan_lines, static fn($l) => preg_match('/\bsvn ls\b/', $l) === 1));
check('guard (story 161): the premium-code tests, then the attestation (4.0.9 alone by its pinned sha256), whole, directly after the unzip',
    $unzip_at !== false && $proof_at === $unzip_at + 1 && array_slice($plan_lines, $proof_at, count($free_proof)) === $free_proof);
check('guard (story 161): those checks come before apt-get and svn ls, the first SVN command',
    $proof_at !== false && $apt_at !== null && $svn_at !== null && $proof_at + count($free_proof) <= $apt_at && $apt_at < $svn_at);
preg_match_all('/^\s*(?:-\s+)?uses:\s*(\S+)/m', $wporg, $m);
check('every uses: of the wporg job is pinned by a 40-hex commit (' . implode(', ', $m[1]) . ')',
    count($m[1]) >= 2 && array_filter($m[1], static fn($u) => preg_match('/^[\w.-]+\/[\w.-]+@[0-9a-f]{40}$/', $u) !== 1) === []);
$secret_elsewhere = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/.github', FilesystemIterator::SKIP_DOTS)) as $f) {
    $rel = str_replace('\\', '/', substr((string) $f, strlen($root) + 1));
    $text = str_replace("\r", '', (string) file_get_contents((string) $f));
    if ($rel === '.github/workflows/release.yml' && $wporg !== '') {
        $text = str_replace($wporg, '', $text); // the job's own mentions are pinned below
    }
    if (str_contains($text, 'secrets.SVN_PASSWORD')) {
        $secret_elsewhere[] = $rel;
    }
}
check('secrets.SVN_PASSWORD is named nowhere in .github/ outside the wporg job'
    . ($secret_elsewhere ? ' (found in ' . implode(', ', $secret_elsewhere) . ')' : ''), $secret_elsewhere === []);
check('the wporg job names secrets.SVN_PASSWORD twice: the plan step\'s boolean and the deploy step\'s live-bound env',
    substr_count($wporg, 'secrets.SVN_PASSWORD') === 2
    && preg_match("/^\s+HAS_PASSWORD:\s*\\$\{\{\s*secrets\.SVN_PASSWORD != ''\s*\}\}\s*$/m", $plan_step) === 1
    && preg_match("/^\s+SVN_PASSWORD:\s*\\$\{\{\s*steps\.plan\.outputs\.mode == 'live' && secrets\.SVN_PASSWORD \|\| 'dry-run'\s*\}\}\s*(#.*)?$/m", $deploy_step) === 1);
check("the deploy step runs only outside mode plan (if: steps.plan.outputs.mode != 'plan')",
    preg_match("/^\s+if:\s*steps\.plan\.outputs\.mode != 'plan'\s*$/m", $deploy_step) === 1);
check("the deploy step is a dry run outside mode live (dry-run: steps.plan.outputs.mode != 'live')",
    preg_match("/dry-run:\s*\"\\$\{\{\s*steps\.plan\.outputs\.mode != 'live'\s*\}\}\"/", $deploy_step) === 1);
$staged = preg_match('/cp assets\/\{([^}]*)\} build\/wporg-assets\//', $plan_step, $m) ? explode(',', $m[1]) : [];
check('the plan step stages eight names from assets/ (' . implode(', ', $staged) . ')', count(array_unique($staged)) === 8);
$missing = array_filter($staged, static fn($n) => !is_file($root . '/assets/' . $n));
check('each staged name is a file in assets/' . ($missing ? ' (missing: ' . implode(', ', $missing) . ')' : ''), $staged !== [] && $missing === []);
check('the deploy step reads the staged folder (ASSETS_DIR: build/wporg-assets)', preg_match('/^\s+ASSETS_DIR:\s*build\/wporg-assets\s*$/m', $deploy_step) === 1);
foreach (['icon-128x128.png' => [128, 128], 'icon-256x256.png' => [256, 256], 'banner-772x250.png' => [772, 250], 'banner-1544x500.png' => [1544, 500]] as $name => [$w, $h]) {
    $size = in_array($name, $staged, true) ? @getimagesize($root . '/assets/' . $name) : false;
    check("$name is staged and measures $w x $h" . ($size ? " (got {$size[0]} x {$size[1]})" : ''), $size !== false && $size[0] === $w && $size[1] === $h);
}

echo "Row 13 — release.yml scans the Free build in a job of its own, and publishes only the Free build the build job recorded (story 131)\n";
$jobs_block = (string) strstr($release, "\njobs:\n");
preg_match_all('/^  ([\w-]+):\s*$/m', $jobs_block, $m);
check("release.yml's jobs, in order: release-please, build, scan, package, wporg (" . implode(', ', $m[1]) . ')',
    $m[1] === ['release-please', 'build', 'scan', 'package', 'wporg']);
// A top-level env: or defaults: reaches every job, the scan job included, so the workflow above jobs: holds neither.
$above_jobs = strstr($release, "\njobs:\n", true);
check('no top-level env: or defaults:, quoted or not, above jobs: (they would reach the scan job)',
    $above_jobs !== false && preg_match('/^["\']?(env|defaults)["\']?\s*:/m', $above_jobs) !== 1);
// A job's text runs from its key to the next line indented two spaces (a job or the comment above one).
$job_text = static fn(string $key): string => preg_match('/^  ' . preg_quote($key, '/') . ':\n(.*?)(?=^  \S|\z)/ms', $jobs_block, $j) ? $j[1] : '';
// A job's head: its lines before steps:, indentation kept, blank and comment lines dropped.
$job_head = static function (string $job): array {
    $head = strstr($job, "    steps:\n", true);
    return array_values(array_filter(array_map('rtrim', explode("\n", $head === false ? $job : $head)),
        static fn($l) => trim($l) !== '' && !str_starts_with(ltrim($l), '#')));
};
// A job's steps: each a list of its lines, indentation kept; blank lines and the comment lines at the step
// indent (they introduce the next step) dropped, so an extra key, a quoted key or a folded line stays visible.
$job_steps = static function (string $job): array {
    $body = strstr($job, "    steps:\n");
    $steps = [];
    foreach ($body === false ? [] : preg_split('/^(?=      - )/m', substr($body, strlen("    steps:\n"))) as $part) {
        if (str_starts_with($part, '      - ')) {
            $steps[] = array_values(array_filter(array_map('rtrim', explode("\n", $part)),
                static fn($l) => trim($l) !== '' && preg_match('/^      #/', $l) !== 1));
        }
    }
    return $steps;
};
$step_named = static function (array $steps, string $first): ?int {
    foreach ($steps as $i => $s) {
        if (($s[0] ?? '') === $first) {
            return $i;
        }
    }
    return null;
};
$build_job = $job_text('build');
$scan_job = $job_text('scan');
$publish_job = $job_text('package');
$coe = '/^\s*["\']?continue-on-error["\']?\s*:/m'; // quoted or not
check('no continue-on-error, quoted or not, at any level of the build, scan and package jobs',
    $build_job !== '' && $scan_job !== '' && $publish_job !== ''
    && preg_match($coe, $build_job) !== 1 && preg_match($coe, $scan_job) !== 1 && preg_match($coe, $publish_job) !== 1);

// build: today's steps, the digest between the Free check and the Free upload, the outputs the other jobs read.
check("the build job's head, whole: needs release-please, today's if, contents: read, the five outputs", $job_head($build_job) === [
    '    name: Build, Freemius and the Free build check',
    '    needs: release-please',
    "    if: always() && (github.event_name == 'workflow_dispatch' || needs.release-please.outputs.release_created == 'true')",
    '    runs-on: ubuntu-latest',
    '    permissions:',
    '      contents: read',
    '    outputs:',
    '      version: ${{ steps.zip.outputs.version }}',
    '      file: ${{ steps.zip.outputs.file }}',
    '      free: ${{ steps.freemius.outputs.free }}',
    '      free_artifact_id: ${{ steps.free_upload.outputs.artifact-id }}',
    '      free_sha256: ${{ steps.free_digest.outputs.sha256 }}',
]);
$build_steps = $job_steps($build_job);
check("the build job's checkout takes the tag and persists no credentials", ($build_steps[0] ?? []) === [
    '      - uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1',
    '        with:',
    '          ref: ${{ needs.release-please.outputs.tag_name }}',
    '          persist-credentials: false',
]);
$check_i = $step_named($build_steps, '      - name: Check the Free build Freemius generated');
$digest_i = $step_named($build_steps, "      - name: Record the Free build's digest");
$upload_i = $step_named($build_steps, '      - name: Upload the Freemius Free build');
check("the digest step sits directly between the Free check and the Free upload, and is the last step but one",
    $check_i !== null && $digest_i === $check_i + 1 && $upload_i === $digest_i + 1 && $upload_i === count($build_steps) - 1);
check("the digest step, whole: the Free check's if, the sha256 of the Free build as an output", ($build_steps[$digest_i ?? -1] ?? []) === [
    "      - name: Record the Free build's digest",
    '        id: free_digest',
    "        if: needs.release-please.outputs.release_created == 'true'",
    '        env:',
    '          FREE_ZIP: ${{ steps.freemius.outputs.free }}',
    '        run: |',
    '          set -euo pipefail',
    '          SHA=$(sha256sum "$FREE_ZIP" | cut -d \' \' -f 1)',
    '          echo "Free build $FREE_ZIP: sha256 $SHA"',
    '          echo "sha256=$SHA" >> "$GITHUB_OUTPUT"',
]);
check('the Free upload carries id: free_upload, which the artifact-id output reads',
    ($build_steps[$upload_i ?? -1][1] ?? '') === '        id: free_upload');

// scan: no permission, no secret, no checkout; the Free build by ID, its digest, CI's scan, the guard.
check("the scan job's head, whole: needs release-please and build, the release if, permissions: {}", $job_head($scan_job) === [
    '    name: Plugin Check on the Free build',
    '    needs: [release-please, build]',
    "    if: needs.release-please.outputs.release_created == 'true'",
    '    runs-on: ubuntu-latest',
    '    permissions: {}',
]);
check('the scan job names no secret, no token and no checkout',
    $scan_job !== '' && preg_match('/\bsecrets\b|github\.token|GITHUB_TOKEN|actions\/checkout/', $scan_job) !== 1);
$download = [
    '        uses: actions/download-artifact@9000827ccba6bdab643e8b6fd33ac0654aef8333 # v8.0.2',
    '        with:',
    '          artifact-ids: ${{ needs.build.outputs.free_artifact_id }}',
    '          path: ${{ runner.temp }}/free-zip',
];
$digest_env = [
    '        env:',
    '          FREE: ${{ needs.build.outputs.free }}',
    '          SHA256: ${{ needs.build.outputs.free_sha256 }}',
    '        run: |',
    '          set -euo pipefail',
    '          echo "$SHA256  $RUNNER_TEMP/free-zip/$FREE" | sha256sum -c -',
];
$scan_steps = $job_steps($scan_job);
check('the scan job has four steps: download, digest and unzip, scan, guard (' . count($scan_steps) . ')', count($scan_steps) === 4);
check("the scan job's download, whole: the Free build by its artifact ID, the action pinned by commit",
    ($scan_steps[0] ?? []) === array_merge(['      - name: Download the Free build'], $download));
check("the scan job's digest check, whole, before the unzip into freemius-free/postquality",
    ($scan_steps[1] ?? []) === array_merge(["      - name: Check the Free build's digest and unzip it"], $digest_env, [
        '          unzip -q "$RUNNER_TEMP/free-zip/$FREE" -d "$RUNNER_TEMP/freemius-free"',
        '          [ "$(ls "$RUNNER_TEMP/freemius-free")" = postquality ] || { echo "::error::the Free build\'s root is not postquality/"; exit 1; }',
    ]));
// The scan mirrors ci.yml's Free build Plugin Check step (Decision 1), read from that file.
$ci_jobs = (string) strstr($ci, "\njobs:\n");
$ci_free = preg_match('/^  free-build:\n(.*?)(?=^  \S|\z)/ms', $ci_jobs, $j) ? $j[1] : '';
$ci_check = array_values(array_filter(preg_split('/^(?=      - )/m', $ci_free), static fn($s) => str_contains($s, 'uses: wordpress/plugin-check-action@')))[0] ?? '';
preg_match_all('/^\s*(?:-\s+)?uses:\s*(wordpress\/plugin-check-action@\S+)/mi', $ci, $m);
$pin = 'wordpress/plugin-check-action@10857da14b6c2246d15402b3e69f777edcf8c12e';
check("ci.yml's two Plugin Check steps use the same pin, and it is $pin", array_values(array_unique($m[1])) === [$pin] && count($m[1]) === 2);
$scan = $scan_steps[2] ?? [];
check("the scan step's name, uses: and with: lines: the literal pin, which ci.yml's Free build step uses too",
    array_slice($scan, 0, 3) === ['      - name: Scan the Free build with Plugin Check, as CI does', "        uses: $pin # v1.1.9", '        with:']
    && preg_match('/^        uses:\s*' . preg_quote($pin, '/') . '(\s|$)/m', $ci_check) === 1);
preg_match_all('/^          ([^\s#].*?)\s*$/m', $ci_check, $m); // ci.yml's with: lines, comments aside
$ci_lines = $m[1];
$ci_with = array_values(array_filter($ci_lines, static fn($l) => !str_starts_with($l, 'build-dir:')));
$scan_with = array_map(static fn($l) => preg_replace('/^          /', '', $l, 1, $n) . ($n === 1 ? '' : "\0"), array_slice($scan, 3));
$want = array_merge($ci_with, ["repo-token: ''", 'build-dir: ${{ runner.temp }}/freemius-free/postquality']);
sort($scan_with);
sort($want);
$keys = array_map(static fn($l) => strstr($l, ':', true), $scan_with);
check("the scan's with: is ci.yml's Free build step's, build-dir aside, plus the Free build's folder and an empty repo-token ("
    . implode('; ', $scan_with) . ')',
    count($ci_lines) === count($ci_with) + 1 && $scan_with === $want);
check('the scan\'s with: keys are repo-token, build-dir and exclude-directories only, and no value spans lines',
    array_diff($keys, ['repo-token', 'build-dir', 'exclude-directories']) === [] && count(array_unique($keys)) === count($keys)
    && preg_match('/^          [\w-]+:\s*[|>]/m', $ci_check) !== 1 && preg_match('/^ {11,}\S/m', $ci_check) !== 1);
check('the guard, whole: one line that fails unless the results file holds a FILE: or a Success: line', ($scan_steps[3] ?? []) === [
    '      - name: The scan printed something',
    '        run: |',
    '          grep -qE \'^(FILE: |Success: )\' "$RUNNER_TEMP/plugin-check-results.txt" || { echo "::error::Plugin Check did not report: no result and no Success line (story 131)"; exit 1; }',
]);

// package: after a green build and scan, the tag, the Free build by ID, its digest, the attestation (story 161), then bug 136's publish step.
check("the package job's head, whole: needs release-please, build and scan, the if, contents: write, and story 161's id-token: write and attestations: write", $job_head($publish_job) === [
    '    name: Publish the release',
    '    needs: [release-please, build, scan]',
    '    if: >-',
    "      !cancelled() && needs.build.result == 'success'",
    "      && (github.event_name == 'workflow_dispatch' || needs.scan.result == 'success')",
    '    runs-on: ubuntu-latest',
    '    permissions:',
    '      contents: write',
    '      id-token: write',
    '      attestations: write',
]);
$publish_steps = $job_steps($publish_job);
$release_if = "        if: needs.release-please.outputs.release_created == 'true'";
check('the package job has five steps: checkout, download, digest, attestation, publish (' . count($publish_steps) . ')', count($publish_steps) === 5);
check("the package job's checkout, whole: pinned by commit, the tag, no credentials kept", ($publish_steps[0] ?? []) === [
    '      - uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1',
    $release_if,
    '        with:',
    '          ref: ${{ needs.release-please.outputs.tag_name }}',
    '          persist-credentials: false',
]);
check("the package job's download, whole: the Free build by its artifact ID",
    ($publish_steps[1] ?? []) === array_merge(['      - name: Download the Free build', $release_if], $download));
check("the package job's digest check, whole, directly before the attestation",
    ($publish_steps[2] ?? []) === array_merge(["      - name: Check the Free build's digest", $release_if], $digest_env));
check("the package job's attestation (story 161), whole: the checked Free build, the action pinned by commit, directly before the publish step",
    ($publish_steps[3] ?? []) === [
        '      - name: Attest the checked Free build',
        $release_if,
        '        uses: actions/attest@1e69f48acb82d1966a394da916b4c1698aa569d6 # v4.2.2',
        '        with:',
        '          subject-path: ${{ runner.temp }}/free-zip/${{ needs.build.outputs.free }}',
    ] && ($publish_steps[4][0] ?? '') === '      - name: Attach the Free build, append release notes, publish');
$publish_env = $publish_steps[4] ?? [];
$env_at = array_search('        env:', $publish_env, true);
$run_at = array_search('        run: |', $publish_env, true);
check("the publish step's env, whole: the build job's outputs and the verified download (Row 9 pins its script)",
    $env_at !== false && $run_at !== false && array_slice($publish_env, $env_at, $run_at - $env_at) === [
        '        env:',
        '          GH_TOKEN: ${{ github.token }}',
        '          TAG: ${{ needs.release-please.outputs.tag_name }}',
        '          ZIP: ${{ needs.build.outputs.file }}',
        '          FREE_ZIP: ${{ runner.temp }}/free-zip/${{ needs.build.outputs.free }}',
        '          NOTES: docs/release-notes/${{ needs.build.outputs.version }}.md',
    ]);
$checkouts = [];
foreach (preg_split('/^(?=      - )/m', $jobs_block) as $part) {
    if (str_contains($part, 'actions/checkout@')) {
        $checkouts[] = preg_match('/persist-credentials:\s*false\b/', $part) === 1;
    }
}
check('every actions/checkout in release.yml persists no credentials (' . count($checkouts) . ' checkouts)',
    count($checkouts) === 3 && !in_array(false, $checkouts, true));

harness_exit();
