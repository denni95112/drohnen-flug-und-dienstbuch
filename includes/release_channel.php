<?php
/**
 * Which releases the app offers as an update (identical in both projects).
 *
 * updater/updater.php has its own copy of this logic: on old installations that file is
 * replaced alone, and very old updaters leave the folder updater/ untouched.
 */

/**
 * @param array|mixed $config
 */
function wantsBetaUpdates($config): bool {
    return is_array($config) && !empty($config['beta_updates']);
}

/**
 * Highest version, betas only on request
 *
 * @param array $releases Answer of the GitHub API
 * @return array|null Release with "tag_name" or null
 */
function findLatestRelease(array $releases, bool $beta): ?array {
    $latest = null;
    foreach ($releases as $release) {
        $version = ltrim((string) ($release['tag_name'] ?? ''), 'v');
        $isBeta = !empty($release['prerelease']);
        if (!empty($release['draft']) || ($isBeta && !$beta)
            || !preg_match('/^\d+\.\d+\.\d+' . ($isBeta ? '-beta\.\d+' : '') . '$/', $version)) {
            continue;
        }
        if ($latest === null || version_compare($version, ltrim($latest['tag_name'], 'v'), '>')) {
            $latest = $release;
        }
    }
    return $latest;
}
