<?php
/**
 * Shared part of <head>: design system and light/dark choice.
 * Include it in every page inside <head>, before page-specific styles.
 */
require_once __DIR__ . '/version.php';
// Pages in the app folder itself (index.php, setup.php) or one folder below
$assetBase = realpath(dirname($_SERVER['SCRIPT_FILENAME'])) === dirname(__DIR__) ? '' : '../';
?>
<script>
    // Before the first paint, so that the page does not flash in the wrong theme
    try { const theme = localStorage.getItem('theme'); if (theme) document.documentElement.dataset.theme = theme; } catch (e) { /* follow the device */ }
</script>
<meta name="theme-color" media="(prefers-color-scheme: light)" content="#FFFFFF">
<meta name="theme-color" media="(prefers-color-scheme: dark)" content="#17222A">
<link rel="stylesheet" href="<?= $assetBase ?>css/ui.css?v=<?= urlencode(APP_VERSION) ?>">
<script src="<?= $assetBase ?>js/ui.js?v=<?= urlencode(APP_VERSION) ?>" defer></script>
