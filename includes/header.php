<?php
require_once __DIR__ . '/error_reporting.php';

$configFile = dirname(__DIR__) . '/config/config.php';
// Calculate base path for assets (relative to document root)
// This works whether header.php is included from root, pages/, or updater/ directory
$basePath = '';
if (strpos($_SERVER['PHP_SELF'], '/pages/') !== false || strpos($_SERVER['PHP_SELF'], '/updater/') !== false) {
    $basePath = '../';
}
if (!file_exists($configFile)) {
    header('Location: ' . dirname($_SERVER['PHP_SELF']) . '/setup.php');
    exit;
}

require_once __DIR__ . '/security_headers.php';
require_once __DIR__ . '/version.php';
require_once __DIR__ . '/utils.php';
$config = include $configFile;

if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

require_once __DIR__ . '/auth.php';
$is_admin = isAdmin();

// Check for pending migrations
$hasPendingMigrations = false;
try {
    require_once __DIR__ . '/migration_runner.php';
    $hasPendingMigrations = hasPendingMigrations();
} catch (Exception $e) {
    // Silently fail if database doesn't exist yet
    $hasPendingMigrations = false;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['test_version'])) {
    if ($_GET['test_version'] === '1') {
        $_SESSION['test_version_update'] = true;
    } elseif ($_GET['test_version'] === '0') {
        unset($_SESSION['test_version_update']);
    }
}

$testVersionUpdate = isset($_SESSION['test_version_update']) && $_SESSION['test_version_update'] === true;

if ($testVersionUpdate) {
    $versionCheck = [
        'available' => true,
        'version' => '1.1.0',
        'url' => 'https://github.com/' . GITHUB_REPO_OWNER . '/' . GITHUB_REPO_NAME . '/releases/latest'
    ];
    $hasUpdate = true;
} else {
    $versionCheck = checkGitHubVersion(APP_VERSION, GITHUB_REPO_OWNER, GITHUB_REPO_NAME, !empty($config['beta_updates']));
    $hasUpdate = $versionCheck && $versionCheck['available'];
}

$url = trim($config['external_documentation_url'] ?? '');
if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
    $url = '';
}
$admin_error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_password'])) {
    require_once __DIR__ . '/csrf.php';
    require_once __DIR__ . '/rate_limit.php';
    verify_csrf();
    
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    
    if (checkRateLimit('admin_login', 3, 1800)) {
        $admin_error = 'Zu viele falsche Passwörter. Versuche es später noch einmal.';
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $admin_error]);
            exit();
        }
    } else {
        $admin_password = $_POST['admin_password'] ?? '';
        $verifyResult = verifyPassword($admin_password, $config['admin_hash']);
        
        if ($verifyResult['valid']) {
            // Update hash if needed (legacy SHA256 -> bcrypt migration)
            if ($verifyResult['needs_rehash'] && $verifyResult['new_hash']) {
                updateConfig('admin_hash', $verifyResult['new_hash']);
            }
            
            clearRateLimit('admin_login');
            session_regenerate_id(true);
            setAdminStatus(true);
            
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true, 
                    'message' => 'Du bist als Admin angemeldet.'
                ]);
                exit();
            } else {
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        } else {
            recordFailedAttempt('admin_login');
            $admin_error = 'Das Admin-Passwort ist falsch.';
            sleep(1);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $admin_error]);
                exit();
            }
        }
    }
}
?>
<?php
require_once __DIR__ . '/icons.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$logoPath = $config['logo_path'] ?? '';
$hasLogo = $logoPath !== '' && file_exists(__DIR__ . '/../' . $logoPath);

/**
 * One entry of the navigation
 * @param array $pages Pages on which the entry is marked as current (first one is the target)
 */
$navItem = function (array $pages, string $icon, string $label, bool $dot = false) use ($basePath, $currentPage): string {
    $folder = $pages[0] === 'updater_page.php' ? 'updater/' : 'pages/';
    $current = in_array($currentPage, $pages, true) ? ' aria-current="page"' : '';
    return '<a class="nav-item" href="' . $basePath . $folder . $pages[0] . '"' . $current . '>' . icon($icon)
        . '<span>' . $label . '</span>' . ($dot ? '<i class="dot" title="Update verfügbar"></i>' : '') . '</a>';
};

$navMain = $navItem(['dashboard.php'], 'home', 'Start')
    . $navItem(['view_flights.php', 'add_flight.php'], 'list', 'Flüge')
    . $navItem(['view_events.php', 'add_events.php'], 'calendar', 'Dienste')
    . $navItem(['manage_pilots.php'], 'user', 'Piloten');

ob_start(); ?>
<?= $navItem(['add_sim_hours.php'], 'screen', 'Simulator') ?>
<?= $navItem(['manage_locations.php'], 'pin', 'Standorte') ?>
<?= $navItem(['manage_drones.php'], 'drone', 'Drohnen') ?>
<?= $navItem(['battery_overview.php'], 'battery', 'Akkus') ?>
<?= $navItem(['annual_report.php'], 'calendar', 'Jahresbericht') ?>
<?= $navItem(['documents.php'], 'file', 'Dokumente') ?>
<div class="nav-sep"></div>
<?php if ($is_admin): ?>
    <?= $navItem(['admin.php', 'updater_page.php'], 'settings', 'Verwaltung') ?>
<?php endif; ?>
<?php if ($hasPendingMigrations || $currentPage === 'migrations.php'): ?>
    <?= $navItem(['migrations.php'], 'database', 'Datenbank-Update', $hasPendingMigrations) ?>
<?php endif; ?>
<?php if ($hasUpdate): ?>
    <a class="nav-item" href="<?= $is_admin ? $basePath . 'updater/updater_page.php' : htmlspecialchars($versionCheck['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $is_admin ? '' : ' target="_blank" rel="noopener noreferrer"' ?>><?= icon('bell') ?><span>Version <?= htmlspecialchars($versionCheck['version'], ENT_QUOTES, 'UTF-8') ?> verfügbar</span><i class="dot"></i></a>
<?php endif; ?>
<?php if ($is_admin): ?>
    <button type="button" class="nav-item" data-admin-logout><?= icon('lock') ?><span>Admin beenden</span></button>
<?php else: ?>
    <button type="button" class="nav-item" data-admin-login><?= icon('lock') ?><span>Als Admin anmelden</span></button>
<?php endif; ?>
<button type="button" class="nav-item" data-theme-toggle><?= icon('theme') ?><span>Dunkle Ansicht</span></button>
<a class="nav-item" href="https://github.com/<?= GITHUB_REPO_OWNER . '/' . GITHUB_REPO_NAME ?>/wiki" target="_blank" rel="noopener noreferrer"><?= icon('help') ?><span>Hilfe</span></a>
<?= $navItem(['about.php', 'changelog.php'], 'info', 'Über die App') ?>
<a class="nav-item" href="<?= $basePath ?>pages/logout.php"><?= icon('logout') ?><span>Abmelden</span></a>
<?php if ($url !== ''): ?>
    <div class="nav-sep"></div>
    <a class="nav-item" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"><?= icon('swap') ?><span>Einsatztagebuch</span></a>
<?php endif; ?>
<?php $navMore = ob_get_clean(); ?>
<script>document.body.classList.add('has-nav');</script>
<?= iconSprite() ?>
<nav class="rail" aria-label="Hauptmenü">
    <a class="brand" href="<?= $basePath ?>pages/dashboard.php">
        <?php if ($hasLogo): ?><img src="<?= $basePath . htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>" alt=""><?php endif; ?>
        <span><b>Flug- und Dienstbuch</b><span><?= htmlspecialchars($config['navigation_title'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></span>
    </a>
    <?= $navMain . $navMore ?>
</nav>
<div class="more" id="more-menu"><nav class="more-panel" aria-label="Weitere Seiten"><?= $navMore ?></nav></div>
<nav class="tabs" aria-label="Hauptmenü">
    <?= $navMain ?>
    <button type="button" class="nav-item" data-more-toggle aria-expanded="false"><?= icon('more') ?><span>Mehr</span><?php if ($hasPendingMigrations || $hasUpdate): ?><i class="dot"></i><?php endif; ?></button>
</nav>

<!-- Admin Login Modal -->
<div id="admin-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="admin-modal-title">
    <div class="modal-content">
        <button type="button" class="modal-close" id="admin-modal-close" aria-label="Schließen">&times;</button>
        <h2 id="admin-modal-title">Als Admin anmelden</h2>
        <form id="admin-login-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>">
            <?php require_once __DIR__ . '/csrf.php'; csrf_field(); ?>
            <div id="admin-login-content" class="stack">
                <div class="field">
                    <label for="admin_password">Admin-Passwort</label>
                    <input type="password" id="admin_password" name="admin_password" required autocomplete="current-password">
                </div>
                <div id="admin-message-container"></div>
                <button type="submit" class="btn btn-primary btn-big">Als Admin anmelden</button>
                <button type="button" class="btn" data-close-admin>Abbrechen</button>
            </div>
            <div id="admin-logout-content" class="stack" style="display: none;">
                <p>Du bleibst angemeldet, kannst aber keine Admin-Funktionen mehr nutzen.</p>
                <div id="admin-logout-message-container"></div>
                <button type="button" id="admin-logout-confirm" class="btn btn-primary btn-big">Admin-Modus beenden</button>
                <button type="button" class="btn" data-close-admin>Abbrechen</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Define base path for API calls - works from root or pages/ directory
    window.basePath = '<?php echo $basePath; ?>';
</script>
<script src="<?php echo $basePath; ?>js/header.js?v=<?php echo urlencode(APP_VERSION); ?>"></script>
