<?php
/**
 * Joins the release notes of one release (PQM-68):
 *
 *   php bin/join-release-notes.php <version>      e.g. php bin/join-release-notes.php 4.4.0
 *
 * Each change writes its note as one file, docs/release-notes/unreleased/pqm-<nn>-<short-slug>.md
 * (a change without a Jira item: <short-slug>.md), so two pull requests never touch the same
 * file. At release time this script reads that folder and writes docs/release-notes/<version>.md,
 * the file release.yml's package job appends to the GitHub Release. Then it deletes the note
 * files and leaves the folder empty but present: .gitkeep stays, and the join and the harness
 * ignore it. It refuses when <version>.md already exists or a note's name is wrong, and then
 * changes nothing.
 *
 * Order: notes are sorted by file name, in natural order (pqm-9 before pqm-10). A note holds only
 * its paragraph(s). A note that belongs under another section starts with its heading line:
 * `## Upgrading from an earlier version`, `## What changed` or `## Fixed`. A note with no heading
 * goes under `## What's new`. The sections come out in that order, each once, only when it has a
 * note. With no notes at all, the file says there are no upgrade steps.
 *
 * Repository tooling: not in the zip. tests/harness/release-notes-harness.php tests it.
 */

const PQM_NOTES_PLACEHOLDER = '.gitkeep';
const PQM_NOTES_SECTIONS    = ['Upgrading from an earlier version', "What's new", 'What changed', 'Fixed'];

/** Problems with the release-notes tree of a repository root, as a list of sentences (empty = fine). */
function pqm_release_notes_problems(string $root): array {
    $problems = [];
    $dir      = $root . '/docs/release-notes';
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..' || $name === 'unreleased') {
            continue;
        }
        if ($name === 'unreleased.md') {
            $problems[] = 'docs/release-notes/unreleased.md is back: write the note as a file in docs/release-notes/unreleased/ instead.';
        } elseif (!preg_match('/^\d+\.\d+\.\d+\.md$/', $name)) {
            $problems[] = "docs/release-notes/$name is outside the folder: a note is a file in docs/release-notes/unreleased/; only <version>.md files sit here.";
        }
    }
    if (!is_dir($dir . '/unreleased')) {
        return array_merge($problems, ['docs/release-notes/unreleased/ is missing.']);
    }
    foreach (scandir($dir . '/unreleased') as $name) {
        $path = "$dir/unreleased/$name";
        if ($name === '.' || $name === '..' || $name === PQM_NOTES_PLACEHOLDER) {
            continue;
        }
        if (!is_file($path) || is_link($path) || !preg_match('/^(pqm-\d+-)?[a-z0-9]+(-[a-z0-9]+)*\.md$/', $name)) {
            $problems[] = "docs/release-notes/unreleased/$name: a note is a regular file named pqm-<nn>-<short-slug>.md (or <short-slug>.md), lower case.";
        } elseif (trim((string) file_get_contents($path)) === '') {
            $problems[] = "docs/release-notes/unreleased/$name is empty.";
        }
    }
    return $problems;
}

/** The note files of the folder, in natural order of file name. */
function pqm_release_note_files(string $root): array {
    $files = array_filter(
        scandir($root . '/docs/release-notes/unreleased') ?: [],
        static fn($name) => $name !== '.' && $name !== '..' && $name !== PQM_NOTES_PLACEHOLDER
    );
    usort($files, 'strnatcmp');
    return array_values($files);
}

/** The text of <version>.md for the notes of the folder. */
function pqm_join_release_notes(string $root): string {
    $sections = array_fill_keys(PQM_NOTES_SECTIONS, []);
    foreach (pqm_release_note_files($root) as $name) {
        $text    = str_replace("\r\n", "\n", trim((string) file_get_contents($root . '/docs/release-notes/unreleased/' . $name)));
        $section = "What's new";
        if (preg_match('/^## +(.+?) *\n+/', $text . "\n", $m)) {
            $section = $m[1];
            $text    = trim(substr($text, strlen($m[0])));
            if ($text === '') {
                continue;
            }
        }
        $sections[$section][] = $text;
    }
    $out = [];
    foreach ($sections as $heading => $bodies) {
        if ($bodies) {
            $out[] = "## $heading\n\n" . implode("\n\n", $bodies);
        }
    }
    return $out
        ? implode("\n\n", $out) . "\n"
        : "## Upgrading from an earlier version\n\nNothing to do: this release has no upgrade steps.\n";
}

/** Writes <version>.md from the folder and removes the note files. Returns the path written. */
function pqm_release_notes_release(string $root, string $version): string {
    if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) {
        throw new RuntimeException("'$version' is not a version like 4.4.0.");
    }
    $target = "$root/docs/release-notes/$version.md";
    if (file_exists($target)) {
        throw new RuntimeException("docs/release-notes/$version.md already exists: nothing was changed.");
    }
    if ($problems = pqm_release_notes_problems($root)) {
        throw new RuntimeException("Nothing was changed:\n- " . implode("\n- ", $problems));
    }
    $files = pqm_release_note_files($root);
    file_put_contents($target, pqm_join_release_notes($root));
    foreach ($files as $name) {
        unlink($root . '/docs/release-notes/unreleased/' . $name);
    }
    return $target;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    try {
        $path = pqm_release_notes_release(dirname(__DIR__), $argv[1] ?? '');
        echo "Wrote $path and emptied docs/release-notes/unreleased/ (the folder stays). Commit both in one docs: pull request.\n";
    } catch (RuntimeException $e) {
        fwrite(STDERR, $e->getMessage() . "\nUsage: php bin/join-release-notes.php <version>\n");
        exit(1);
    }
}
