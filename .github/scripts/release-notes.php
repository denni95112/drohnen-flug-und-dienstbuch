<?php
/**
 * Print the release notes of a version from includes/changelog_data.php as Markdown.
 * Usage: php release-notes.php 1.2.3
 * Exit code 2: no changelog entry for this version
 */
require __DIR__ . '/../../includes/changelog_data.php';

$notice = __DIR__ . '/../release-notice.md';
foreach ($changelog as $entry) {
    // Entries may have a suffix, e.g. "1.1.5 - Hotfix"
    if (strtok($entry['version'], ' ') !== ($argv[1] ?? '')) {
        continue;
    }
    if (is_file($notice)) {
        echo trim(file_get_contents($notice)), "\n\n";
    }
    foreach (['new_features' => 'Neue Funktionen', 'bugfixes' => 'Bugfixes', 'changes' => 'Änderungen'] as $key => $title) {
        if (!empty($entry[$key])) {
            echo "## $title\n\n- ", implode("\n- ", $entry[$key]), "\n\n";
        }
    }
    exit(0);
}
fwrite(STDERR, "No changelog entry for this version\n");
exit(2);
