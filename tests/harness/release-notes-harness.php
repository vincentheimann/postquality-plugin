<?php
/**
 * Release-notes harness (PQM-68): every change writes its release note as one file in
 * docs/release-notes/unreleased/, so two pull requests never touch the same file.
 * Fails, naming the cause, when a note sits outside the folder (any file in
 * docs/release-notes/ that is not <version>.md), when unreleased.md comes back, when a note's
 * name or content is wrong, or when bin/join-release-notes.php stops joining in file-name order
 * into a <version>.md that leaves the folder empty but present. The join runs on a throwaway
 * copy in the system temp folder. No WP install.
 */

require __DIR__ . '/lib/wp-stubs.php'; // the runner (check(), harness_exit())
require dirname(__DIR__, 2) . '/bin/join-release-notes.php';

$repo = dirname(__DIR__, 2);

// The real tree.
check('the repository tree holds no stray note and no unreleased.md', pqm_release_notes_problems($repo) === []);
check('the folder is present with its placeholder', is_file($repo . '/docs/release-notes/unreleased/' . PQM_NOTES_PLACEHOLDER));

/** A throwaway release-notes tree with the given notes (file name => text) and extra files under docs/release-notes/. */
function notes_tree(array $notes, array $extra = []): string {
    $root = sys_get_temp_dir() . '/pqm-notes-' . bin2hex(random_bytes(4));
    mkdir($root . '/docs/release-notes/unreleased', 0777, true);
    touch($root . '/docs/release-notes/unreleased/' . PQM_NOTES_PLACEHOLDER);
    foreach ($notes as $name => $text) {
        file_put_contents($root . '/docs/release-notes/unreleased/' . $name, $text);
    }
    foreach ($extra as $name => $text) {
        file_put_contents($root . '/docs/release-notes/' . $name, $text);
    }
    return $root;
}

/** Removes a tree this harness made (its own random folder in the temp folder). */
function notes_tree_remove(string $root): void {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($root);
}

// The two failures the item names.
$t = notes_tree([], ['unreleased.md' => "## What's new\n\nx\n"]);
check('unreleased.md coming back fails', count(pqm_release_notes_problems($t)) === 1);
notes_tree_remove($t);
$t = notes_tree([], ['pqm-1-stray.md' => "x\n", '4.3.0.md' => "x\n"]);
check('a note outside the folder fails, a <version>.md does not', count(pqm_release_notes_problems($t)) === 1);
notes_tree_remove($t);

// Names and content.
$t = notes_tree(['Bad_Name.md' => "x\n", 'pqm-1-ok.md' => "x\n", 'short-slug.md' => "x\n", 'pqm-2-empty.md' => " \n", 'notes.txt' => "x\n"]);
check('a wrong name, an empty note and a non-.md file fail; the two good names pass', count(pqm_release_notes_problems($t)) === 3);
notes_tree_remove($t);
$t = notes_tree(['pqm-71-workflow-update.md' => "x\n", 'pqm-77-scheduled-reviews-skip-unchanged.md' => "x\n", 'pqm-69-own-posts-scores.md' => "x\n"]);
check('the names in use pass', pqm_release_notes_problems($t) === []);
notes_tree_remove($t);

// Headings: any case and trailing spaces pass; a typo, a second heading or a heading alone fail.
$t = notes_tree([
    'pqm-1-case.md'   => "## fixed  \n\n**Case.** x\n",
    'pqm-2-bom.md'    => "\xEF\xBB\xBF## What Changed\r\n\r\n**Bom.** x",
    'pqm-3-new.md'    => "## What\u{2019}s new\n\n**New.** x\n",
    'pqm-4-typo.md'   => "## Whats new\n\n**Typo.** x\n",
    'pqm-5-two.md'    => "## Fixed\n\n**Two.** x\n\n## What changed\n\ny\n",
    'pqm-6-alone.md'  => "## Fixed\n",
    'pqm-7-level.md'  => "# Fixed\n\n**Level.** x\n",
]);
check('a heading typo, a second heading, a heading alone and a wrong level fail; case, BOM and a curly apostrophe pass', count(pqm_release_notes_problems($t)) === 4);
foreach (['pqm-4-typo.md', 'pqm-5-two.md', 'pqm-6-alone.md', 'pqm-7-level.md'] as $bad) {
    unlink($t . '/docs/release-notes/unreleased/' . $bad);
}
$joined = pqm_join_release_notes($t);
check('case, trailing spaces, a BOM and Windows line endings land under the right heading, each heading once',
    $joined === "## Upgrading from an earlier version\n\nNothing to do: this release has no upgrade steps.\n\n## What's new\n\n**New.** x\n\n## What changed\n\n**Bom.** x\n\n## Fixed\n\n**Case.** x\n");
notes_tree_remove($t);

// The version: anything but a plain version number is refused, and nothing is written or deleted.
foreach (['', '4.4', 'v4.4.0', '../x', '4.4.0/x', '4.4.0\\x', "4.4.0\n", '4.4.0-rc1'] as $bad) {
    $t = notes_tree(['pqm-1-a.md' => "x\n"]);
    $refused = false;
    try { pqm_release_notes_release($t, $bad); } catch (RuntimeException $e) { $refused = true; }
    check('version ' . json_encode($bad) . ' is refused and changes nothing',
        $refused && count(scandir($t . '/docs/release-notes')) === 3 && is_file($t . '/docs/release-notes/unreleased/pqm-1-a.md'));
    notes_tree_remove($t);
}

// The join: order by file name (natural), sections in fixed order, no text lost.
$t = notes_tree([
    'pqm-10-last.md'   => "**Ten.** Ten.\n",
    'pqm-9-first.md'   => "**Nine.** Nine.\n",
    'pqm-3-fix.md'     => "## Fixed\n\n**Fix.** Fixed.\n",
    'pqm-4-up.md'      => "## Upgrading from an earlier version\r\n\r\n**Up.** Do this.\r\n",
    'pqm-5-changed.md' => "## What changed\n\n**Changed.** Changed.\n\nSecond paragraph.\n",
]);
$joined = pqm_join_release_notes($t);
check('the join orders by file name in natural order', strpos($joined, 'Nine.') < strpos($joined, 'Ten.'));
check('the sections come out in the fixed order, each once',
    preg_match_all('/^## /m', $joined) === 4
    && strpos($joined, '## Upgrading') < strpos($joined, "## What's new")
    && strpos($joined, "## What's new") < strpos($joined, '## What changed')
    && strpos($joined, '## What changed') < strpos($joined, '## Fixed'));
check('no text is lost', str_contains($joined, "**Changed.** Changed.\n\nSecond paragraph.") && str_contains($joined, '**Up.** Do this.') && str_contains($joined, '**Fix.** Fixed.'));
$path = pqm_release_notes_release($t, '9.9.9');
check('the join writes <version>.md', $path === $t . '/docs/release-notes/9.9.9.md' && file_get_contents($path) === $joined);
check('the folder is left empty but present', is_file($t . '/docs/release-notes/unreleased/' . PQM_NOTES_PLACEHOLDER) && pqm_release_note_files($t) === []);
check('the release tree is clean after the join', pqm_release_notes_problems($t) === []);
$refused = false;
try { pqm_release_notes_release($t, '9.9.9'); } catch (RuntimeException $e) { $refused = true; }
check('a version already joined is refused', $refused);
$empty = pqm_join_release_notes($t);
check('with no note the file says there are no upgrade steps', str_contains($empty, 'no upgrade steps'));
notes_tree_remove($t);

// A bad tree changes nothing.
$t = notes_tree(['Bad_Name.md' => "x\n"]);
$refused = false;
try { pqm_release_notes_release($t, '9.9.8'); } catch (RuntimeException $e) { $refused = true; }
check('a bad name refuses the join and changes nothing', $refused && !file_exists($t . '/docs/release-notes/9.9.8.md') && is_file($t . '/docs/release-notes/unreleased/Bad_Name.md'));
notes_tree_remove($t);

harness_exit();
