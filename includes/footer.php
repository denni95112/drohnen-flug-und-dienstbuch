<?php
// Calculate base path for assets (relative to document root)
// This works whether footer.php is included from root, pages/, or updater/ directory
$basePath = '';
if (strpos($_SERVER['PHP_SELF'], '/pages/') !== false || strpos($_SERVER['PHP_SELF'], '/updater/') !== false) {
    $basePath = '../';
}
?>
<footer>
    <p>MIT License - Erstellt von <a href="https://github.com/denni95112">Dennis Bögner</a></p>
    <p>Version <?php echo APP_VERSION; ?> - <a href="<?php echo $basePath; ?>pages/changelog.php">Changelog</a></p>
    <p><a href="https://open-drone-tools.de/">open-drone-tools.de</a></p>
    <?php if (function_exists('isAuthenticated') && isAuthenticated()) { include __DIR__ . '/buy_me_a_coffee.php'; } ?>
</footer>
