<?php
// Calculate base path for assets (relative to document root)
// This works whether footer.php is included from root, pages/, or updater/ directory
$basePath = '';
if (strpos($_SERVER['PHP_SELF'], '/pages/') !== false || strpos($_SERVER['PHP_SELF'], '/updater/') !== false) {
    $basePath = '../';
}
?>
<footer class="site-footer">
    <span>Version <?php echo APP_VERSION; ?>, <a href="<?php echo $basePath; ?>pages/changelog.php">Changelog</a></span>
    <span>MIT License, erstellt von <a href="https://github.com/denni95112">Dennis Bögner</a></span>
    <a href="https://open-drone-tools.de/">open-drone-tools.de</a>
    <?php if (function_exists('isAuthenticated') && isAuthenticated()) { include __DIR__ . '/buy_me_a_coffee.php'; } ?>
</footer>
