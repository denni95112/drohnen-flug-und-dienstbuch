<?php
// Get base directory and normalize path
$baseDir = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'error_reporting.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'security_headers.php';
require $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
requireAuth();

$config = include $baseDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'utils.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'version.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'csrf.php';

// Calculate base path for assets
$basePath = '../';

// Check admin access
if (!isAdmin()) {
    header('Location: ../pages/dashboard.php');
    exit();
}

// Load updater class
require_once __DIR__ . '/updater.php';

$projectRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
$updater = new Updater($projectRoot);

// Check requirements
$requirements = $updater->checkRequirements();
$requirementsError = null;
if (!$requirements['available']) {
    $requirementsError = 'Auf dem Server fehlt eine PHP-Erweiterung: ' . implode(', ', $requirements['missing']) .
                        '. Installiere sie, bevor du ein Update startest.';
}

// Get current version info
$currentVersion = APP_VERSION;
$updateInfo = null;
$error = null;

// Try to check for updates on page load (non-blocking)
try {
    $updateInfo = $updater->checkForUpdates();
} catch (Exception $e) {
    $error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update-Tool - Flug- und Dienstbuch</title>
    <?php include $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'head.php'; ?>
    <link rel="stylesheet" href="<?php echo $basePath; ?>updater/updater.css?v=<?php echo APP_VERSION; ?>">
    <link rel="manifest" href="<?php echo $basePath; ?>manifest.json">
</head>
<body>
    <?php include $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Update-Tool</h1>
                <p class="sub">Installiert ist Version <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?>.</p>
            </div>
            <button type="button" id="check-updates-btn" class="btn">Auf Updates prüfen</button>
        </div>

        <div id="error-message-container" class="error-message" role="alert" style="display: none;"></div>
        <div id="success-message-container" class="success-message" role="status" style="display: none;"></div>

        <?php if ($requirementsError): ?>
            <?php
            $phpVersion = explode('.', PHP_VERSION)[0] . '.' . explode('.', PHP_VERSION)[1];
            // shell_exec is disabled on many shared hosts
            $zipSoPath = function_exists('shell_exec') ? trim((string)shell_exec('find /usr -name "zip.so" 2>/dev/null | head -1')) : '';
            $zipSoExists = $zipSoPath !== '';
            
            // Check API version
            $wrongVersion = false;
            $foundApiVersion = null;
            if ($zipSoExists && preg_match('/\/(\d{8})\/zip\.so$/', $zipSoPath, $matches)) {
                $foundApiVersion = $matches[1];
                $apiVersions = ['7.4' => '20190902', '8.0' => '20200930', '8.1' => '20210902', '8.2' => '20220829', '8.3' => '20230831', '8.4' => '20240924', '8.5' => '20250925'];
                $expectedApi = $apiVersions[$phpVersion] ?? $foundApiVersion;
                $wrongVersion = ($foundApiVersion !== $expectedApi);
            }
            $restartCommand = 'sudo systemctl restart php' . $phpVersion . '-fpm';
            ?>
            <section class="card pad prose">
                <h2>Updates sind noch nicht möglich</h2>
                <p class="note note-stop"><?php echo htmlspecialchars($requirementsError, ENT_QUOTES, 'UTF-8'); ?></p>
                <p>PHP-Version: <?php echo PHP_VERSION; ?><br>
                    php.ini: <?php echo htmlspecialchars(php_ini_loaded_file() ?: 'nicht gefunden'); ?><br>
                    Verzeichnis der Erweiterungen: <?php echo htmlspecialchars(ini_get('extension_dir') ?: 'Standard'); ?></p>

                <h3>1. Paket installieren</h3>
                <p><code>sudo apt-get install php-zip</code></p>
                <p>Starte danach PHP neu und lade diese Seite neu: <code><?php echo $restartCommand; ?></code> oder <code>sudo systemctl restart php-fpm</code></p>

                <h3>2. Wenn das nicht reicht: von Hand aktivieren</h3>
                <?php if ($wrongVersion): ?>
                    <p class="note note-air">Die gefundene Datei <code><?php echo htmlspecialchars($zipSoPath); ?></code> gehört zu PHP <?php echo array_search($foundApiVersion, $apiVersions, true) ?: 'unbekannt'; ?> (API <?php echo $foundApiVersion; ?>). Du brauchst die Datei für PHP <?php echo $phpVersion; ?> (API <?php echo $expectedApi; ?>).</p>
                    <ol>
                        <li>php-zip neu installieren: <code>sudo apt-get remove php-zip</code> und <code>sudo apt-get install php-zip</code></li>
                        <li>Prüfen, ob es jetzt die richtige Datei gibt: <code>find /usr/lib/php/<?php echo $expectedApi; ?>/zip.so</code></li>
                        <li>Aktivieren: <code>echo 'extension=zip' | sudo tee /etc/php/<?php echo $phpVersion; ?>/fpm/conf.d/20-zip.ini</code></li>
                        <li>Verzeichnis prüfen: <code>php -i | grep extension_dir</code> soll <code>/usr/lib/php/<?php echo $expectedApi; ?></code> zeigen</li>
                        <li>PHP neu starten: <code><?php echo $restartCommand; ?></code></li>
                    </ol>
                <?php else: ?>
                    <?php if ($zipSoExists): ?>
                        <p class="note">Die Erweiterung liegt schon unter <code><?php echo htmlspecialchars($zipSoPath); ?></code>, ist aber nicht aktiviert.</p>
                    <?php endif; ?>
                    <ol>
                        <li>Prüfen, ob es die Datei gibt: <code>find /usr -name 'zip.so' 2>/dev/null</code></li>
                        <li>Ordner prüfen: <code>ls /etc/php/<?php echo $phpVersion; ?>/fpm/conf.d/</code></li>
                        <li>Aktivieren: <code>echo 'extension=zip' | sudo tee /etc/php/<?php echo $phpVersion; ?>/fpm/conf.d/20-zip.ini</code></li>
                        <li>PHP neu starten: <code><?php echo $restartCommand; ?></code></li>
                    </ol>
                <?php endif; ?>

                <h3>3. Ergebnis prüfen</h3>
                <p><code>php -m | grep zip</code> soll „zip“ anzeigen. Wenn nicht, zeigt <code>php --ini</code> alle geladenen ini-Dateien und <code>php -i | grep extension_dir</code> das Verzeichnis, in dem zip.so liegen muss.</p>
            </section>
        <?php endif; ?>

        <section id="update-available-section" class="card pad stack" style="display: none;">
            <div>
                <h2>Version <span id="new-version-badge">?</span> ist verfügbar</h2>
                <p class="sub">Du nutzt Version <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?>.</p>
            </div>
            <div id="release-notes" class="release-notes" tabindex="0" role="region" aria-label="Änderungen in dieser Version" style="display: none;"></div>
            <div class="actions">
                <button type="button" id="update-now-btn" class="btn btn-primary btn-big">Jetzt aktualisieren</button>
                <a id="release-url" href="#" target="_blank" rel="noopener noreferrer" class="btn" style="display: none;">Release auf GitHub ansehen</a>
            </div>
        </section>

        <div id="no-update-section" class="note note-ok" role="status" style="display: none;">Du nutzt die neueste Version.</div>

        <section id="update-progress-section" class="card pad" style="display: none;">
            <h2>Update läuft</h2>
            <p class="sub">Lass diese Seite offen, bis das Update fertig ist.</p>
            <div class="meter"><i id="progress-bar-fill" style="width: 0%;"></i></div>
            <p id="progress-text" role="status">Vorbereitung</p>
        </section>

        <section id="update-complete-section" class="card pad stack" style="display: none;">
            <h2>Update abgeschlossen</h2>
            <div id="update-results" class="prose"></div>
            <div class="actions">
                <button type="button" id="reload-page-btn" class="btn btn-primary">Seite neu laden</button>
            </div>
        </section>

        <section class="card pad">
            <div class="prose">
            <h2>Gut zu wissen</h2>
            <ul>
                <li>Vor jedem Update legt die App ein Backup an.</li>
                <li>Konfiguration, hochgeladene Dateien und Datenbank bleiben unverändert.</li>
                <li>Schlägt das Update fehl, stellt die App den alten Stand wieder her.</li>
                <li>Das Update kann einige Minuten dauern. Prüfe danach, ob ein <a href="<?php echo $basePath; ?>pages/migrations.php">Datenbank-Update</a> aussteht.</li>
            </ul>
            </div>
        </section>
    </main>

    <?php include $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>

    <?php
    // Calculate base path for assets
    $basePath = '../';
    ?>
    <script>
        // Make config available to JavaScript
        window.updaterConfig = {
            currentVersion: <?php echo json_encode($currentVersion); ?>,
            updateInfo: <?php echo json_encode($updateInfo); ?>,
            csrfToken: <?php echo json_encode(getCSRFToken()); ?>,
            basePath: <?php echo json_encode($basePath); ?>
        };
    </script>
    <script src="<?php echo $basePath; ?>updater/updater.js?v=<?php echo urlencode(APP_VERSION); ?>"></script>
</body>
</html>
