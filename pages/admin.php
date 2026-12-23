<?php
/**
 * Admin page – database, logo, and configuration management
 */
require_once __DIR__ . '/../includes/error_reporting.php';
require_once __DIR__ . '/../includes/security_headers.php';
require_once __DIR__ . '/../includes/version.php';
require_once __DIR__ . '/../includes/utils.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth();
if (!isAdmin()) {
    header('Location: ../index.php');
    exit;
}

$configFile = __DIR__ . '/../config/config.php';
$config = include $configFile;
if (!is_array($config)) {
    $config = [];
}

if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

$configPath = $configFile;
$databasePath = getDatabasePath();
$dbFile = $databasePath;

// Resolve DB file for display/operations (may be relative in config)
$configDbPath = $config['database_path'] ?? 'db/drone-dashboard-database.sqlite';
if (strpos($configDbPath, '/') !== 0 && (DIRECTORY_SEPARATOR === '\\' ? !preg_match('/^[A-Za-z]:[\\\\\\/]/', $configDbPath) : true)) {
    $dbFileForCheck = realpath(__DIR__ . '/../' . $configDbPath);
    if ($dbFileForCheck !== false) {
        $dbFile = $dbFileForCheck;
    }
}

// ---- Database download ----
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['download_db'])) {
    if (file_exists($databasePath)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="flug-dienstbuch_backup_' . date('Y-m-d_His') . '.sqlite"');
        readfile($databasePath);
        exit;
    }
}

// ---- Database upload ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['db_upload']) && $_FILES['db_upload']['error'] === UPLOAD_ERR_OK) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    // Check before replacing the current database
    $uploadValid = false;
    if (file_get_contents($_FILES['db_upload']['tmp_name'], false, null, 0, 15) === 'SQLite format 3') {
        try {
            $checkDb = new SQLite3($_FILES['db_upload']['tmp_name'], SQLITE3_OPEN_READONLY);
            $checkDb->enableExceptions(true);
            $uploadValid = $checkDb->querySingle('PRAGMA quick_check') === 'ok'
                && (int)$checkDb->querySingle("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name IN ('pilots', 'flights', 'drones')") === 3;
            $checkDb->close();
        } catch (Exception $e) {
            $uploadValid = false;
        }
    }
    if (!$uploadValid) {
        header('Location: admin.php?error=db_ungueltig');
        exit;
    }
    if (move_uploaded_file($_FILES['db_upload']['tmp_name'], $databasePath)) {
        header('Location: admin.php?success=db_hochgeladen');
        exit;
    }
}

// ---- Database delete ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_db'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    if (file_exists($databasePath)) {
        unlink($databasePath);
        header('Location: admin.php?success=db_geloescht');
        exit;
    }
}

// ---- Create database: redirect to setup_database with from_admin ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_db'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    header('Location: ../setup/setup_database.php?from_admin=1');
    exit;
}

// ---- Update unit name (navigation_title) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_unit'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    $title = trim($_POST['navigation_title'] ?? '');
    if ($title !== '') {
        updateConfig('navigation_title', $title);
        header('Location: admin.php?success=einheit_geaendert');
        exit;
    }
}

// ---- Offer betas as updates ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_beta_updates'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    if (updateConfig('beta_updates', !empty($_POST['beta_updates']))) {
        header('Location: admin.php?success=' . (!empty($_POST['beta_updates']) ? 'beta_an' : 'beta_aus'));
        exit;
    }
}

// ---- Update admin password ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_admin_password'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    $newPassword = $_POST['admin_passwort'] ?? '';
    if (strlen($newPassword) >= 1) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        updateConfig('admin_hash', $hash);
        header('Location: admin.php?success=admin_passwort_geaendert');
        exit;
    }
}

// ---- Update standard user password ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    $newPassword = $_POST['passwort'] ?? '';
    if (strlen($newPassword) >= 1) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        updateConfig('password_hash', $hash);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($configFile, true);
        }
        invalidateOtherLogins();
        header('Location: admin.php?success=passwort_geaendert');
        exit;
    }
}

// ---- Logo upload ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    // Check the file content. Type and name sent by the browser can be forged (e.g. logo.php)
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/svg+xml' => 'svg',
        'image/webp' => 'webp'
    ];
    if (extension_loaded('fileinfo')) {
        $fileType = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['logo']['tmp_name']);
        $ext = $extensions[$fileType] ?? null;
    } else {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $ext = in_array($ext, $extensions, true) ? $ext : null;
    }
    if ($ext !== null) {
        $uploadDir = __DIR__ . '/../uploads/logos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $oldLogo = $config['logo_path'] ?? '';
        if ($oldLogo !== '') {
            $oldPath = __DIR__ . '/../' . $oldLogo;
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
        }
        $fileName = 'logo_' . time() . '_' . uniqid() . '.' . $ext;
        $filePath = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $filePath)) {
            updateConfig('logo_path', 'uploads/logos/' . $fileName);
            header('Location: admin.php?success=logo_geaendert');
            exit;
        }
    }
}

// ---- Logo delete ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_logo'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    $logoPath = $config['logo_path'] ?? '';
    if ($logoPath !== '') {
        $fullPath = __DIR__ . '/../' . $logoPath;
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }
        updateConfig('logo_path', '');
        header('Location: admin.php?success=logo_geloescht');
        exit;
    }
}

$logoFullPath = isset($config['logo_path']) && $config['logo_path'] !== ''
    ? (__DIR__ . '/../' . $config['logo_path'])
    : '';
$hasLogo = $logoFullPath !== '' && file_exists($logoFullPath);
$logoUrl = $hasLogo ? ('../' . $config['logo_path']) : '';
// After deletion, the next database access leaves an empty file behind
$dbExists = file_exists($databasePath) && filesize($databasePath) > 0;
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verwaltung - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/admin.css?v=<?php echo APP_VERSION; ?>">
    <link rel="manifest" href="../manifest.json">
    <?php require_once __DIR__ . '/../includes/csrf.php'; ?>
    <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<main>
<div class="page-title"><h1>Verwaltung</h1></div>

<?php if (isset($_GET['success'])): ?>
<div class="success-message" role="status">
    <?php
    $messages = [
        'db_hochgeladen' => 'Die Datenbank wurde hochgeladen.',
        'db_geloescht' => 'Die Datenbank wurde gelöscht.',
        'db_neu_erstellt' => 'Die Datenbank wurde neu angelegt.',
        'einheit_geaendert' => 'Der Name der Einheit wurde geändert.',
        'beta_an' => 'Beta-Versionen werden jetzt als Update angeboten.',
        'beta_aus' => 'Es werden nur noch fertige Versionen als Update angeboten.',
        'admin_passwort_geaendert' => 'Das Admin-Passwort wurde geändert.',
        'passwort_geaendert' => 'Das Anmelde-Passwort wurde geändert. Alle anderen Geräte müssen sich neu anmelden.',
        'logo_geaendert' => 'Das Logo wurde hochgeladen.',
        'logo_geloescht' => 'Das Logo wurde gelöscht.',
    ];
    echo htmlspecialchars($messages[$_GET['success']] ?? 'Gespeichert.');
    ?>
</div>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'db_ungueltig'): ?>
<div class="error-message" role="alert">Die Datei ist keine gültige Datenbank dieser App. Es wurde nichts geändert.</div>
<?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['admin_password'])): // Every successful action above redirects ?>
<div class="error-message" role="alert">Das hat nicht geklappt, es wurde nichts geändert. Prüfe bei Dateien das Format und die Größe (höchstens <?php echo htmlspecialchars(ini_get('upload_max_filesize')); ?>).</div>
<?php endif; ?>

<div class="admin-sections">
    <!-- Datenbank -->
    <section class="card pad stack">
        <h2>Datenbank</h2>
        <form method="get" action="admin.php" class="stack">
            <input type="hidden" name="download_db" value="1">
            <p class="sub">Lade regelmäßig eine Sicherung herunter und bewahre sie außerhalb des Servers auf.</p>
            <div class="actions">
                <button type="submit" class="btn btn-primary" <?php echo $dbExists ? '' : 'disabled'; ?>><?= icon('download') ?>Datenbank herunterladen</button>
            </div>
        </form>
        <form method="post" action="admin.php" enctype="multipart/form-data" class="stack admin-part">
            <?php csrf_field(); ?>
            <div class="field">
                <label for="db_upload">Sicherung einspielen</label>
                <input type="file" id="db_upload" name="db_upload" accept=".sqlite,.db" required>
                <p class="hint">Ersetzt alle Daten in der App durch den Stand der Datei.</p>
            </div>
            <div class="actions">
                <button type="submit" class="btn"><?= icon('upload') ?>Datenbank hochladen</button>
            </div>
        </form>
        <?php if (!$dbExists): ?>
        <form method="post" action="admin.php" class="stack admin-part">
            <?php csrf_field(); ?>
            <p>Es gibt keine Datenbank. Lege eine neue an oder spiele eine Sicherung ein.</p>
            <div class="actions">
                <button type="submit" name="create_db" value="1" class="btn">Datenbank neu anlegen</button>
            </div>
        </form>
        <?php else: ?>
        <form method="post" action="admin.php" class="stack admin-part" onsubmit="return confirm('Datenbank wirklich löschen? Alle Daten gehen verloren.');">
            <?php csrf_field(); ?>
            <p class="sub">Löscht alle Flüge, Dienste, Piloten und Drohnen. Lade vorher eine Sicherung herunter.</p>
            <div class="actions">
                <button type="submit" name="delete_db" value="1" class="btn btn-danger">Datenbank löschen</button>
            </div>
        </form>
        <?php endif; ?>
    </section>

    <!-- Einstellungen -->
    <section class="card pad stack">
        <h2>Einstellungen</h2>
        <form method="post" action="admin.php" class="field">
            <?php csrf_field(); ?>
            <label for="navigation_title">Name der Einheit</label>
            <div class="admin-line">
                <input type="text" id="navigation_title" name="navigation_title" value="<?php echo htmlspecialchars($config['navigation_title'] ?? ''); ?>" required>
                <button type="submit" name="update_unit" class="btn">Name speichern</button>
            </div>
        </form>
        <form method="post" action="admin.php" class="field admin-part">
            <?php csrf_field(); ?>
            <label for="passwort">Neues Anmelde-Passwort</label>
            <div class="admin-line">
                <input type="password" id="passwort" name="passwort" autocomplete="new-password" aria-describedby="passwort-hint" required>
                <button type="submit" name="update_password" class="btn">Passwort speichern</button>
            </div>
            <p class="hint" id="passwort-hint">Gilt für alle. Danach müssen sich alle anderen Geräte neu anmelden.</p>
        </form>
        <form method="post" action="admin.php" class="field admin-part">
            <?php csrf_field(); ?>
            <label for="admin_passwort">Neues Admin-Passwort</label>
            <div class="admin-line">
                <input type="password" id="admin_passwort" name="admin_passwort" autocomplete="new-password" aria-describedby="admin-passwort-hint" required>
                <button type="submit" name="update_admin_password" class="btn">Admin-Passwort speichern</button>
            </div>
            <p class="hint" id="admin-passwort-hint">Schaltet diese Verwaltung und das Löschen von Einträgen frei.</p>
        </form>
    </section>

    <!-- Logo -->
    <section class="card pad stack">
        <h2>Logo</h2>
        <?php if ($hasLogo): ?>
        <div class="logo-preview">
            <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="Aktuelles Logo">
        </div>
        <?php else: ?>
        <p class="sub">Noch kein Logo vorhanden. Es erscheint in der Navigation und bei der Anmeldung.</p>
        <?php endif; ?>
        <form method="post" action="admin.php" enctype="multipart/form-data" class="stack">
            <?php csrf_field(); ?>
            <div class="field">
                <label for="logo"><?php echo $hasLogo ? 'Neues Logo' : 'Logo wählen'; ?></label>
                <input type="file" id="logo" name="logo" accept="image/jpeg,image/jpg,image/png,image/gif,image/svg+xml,image/webp" required>
                <p class="hint">JPEG, PNG, GIF, SVG oder WebP</p>
            </div>
            <div class="actions">
                <button type="submit" class="btn">Logo hochladen</button>
                <?php if ($hasLogo): ?>
                <button type="submit" name="delete_logo" value="1" formnovalidate class="btn btn-danger" onclick="return confirm('Logo wirklich löschen?');">Logo löschen</button>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- Updates -->
    <section class="card pad stack">
        <h2>Updates</h2>
        <p class="sub">Installiert ist Version <?= htmlspecialchars(APP_VERSION) ?>. Das Update-Tool sucht neue Versionen und installiert sie.</p>
        <form method="post" action="admin.php" class="stack">
            <?php csrf_field(); ?>
            <label class="check">
                <input type="checkbox" name="beta_updates" value="1" aria-describedby="beta-hint"<?= !empty($config['beta_updates']) ? ' checked' : '' ?>>
                Auch Beta-Versionen anbieten
            </label>
            <p class="hint" id="beta-hint">Betas enthalten neue Funktionen früher, können aber Fehler haben. Lade vor jedem Beta-Update die Datenbank herunter. Ohne Haken bekommst du nur fertige Versionen.</p>
            <div><button type="submit" name="save_beta_updates" class="btn">Auswahl speichern</button></div>
        </form>
        <div><a href="../updater/updater_page.php" class="btn">Update-Tool öffnen</a></div>
    </section>

    <!-- Links -->
    <section class="card admin-links">
        <h2>Weitere Verwaltung</h2>
        <a href="migrations.php" class="nav-item"><?= icon('database') ?><span>Datenbank-Update<span class="hint">Datenbank an die installierte Version anpassen</span></span></a>
        <a href="changelog.php" class="nav-item"><?= icon('list') ?><span>Changelog<span class="hint">Änderungen aller Versionen</span></span></a>
        <a href="about.php" class="nav-item"><?= icon('info') ?><span>Über die App<span class="hint">Autor, Kontakt und Lizenz</span></span></a>
    </section>

    <!-- API-Tokens -->
    <section class="card admin-wide">
        <div class="pad stack">
            <div>
                <h2>API-Tokens</h2>
                <p class="sub prose">Mit einem Token greift ein anderes Programm ohne Anmeldung auf die API zu, zum Beispiel das Einsatztagebuch.</p>
            </div>
            <div class="token-create-row">
                <div class="field">
                    <label for="token_name">Name des Tokens</label>
                    <input type="text" id="token_name" name="token_name" placeholder="z. B. Einsatztagebuch" maxlength="100" autocomplete="off">
                </div>
                <div class="field">
                    <label for="token_expires_at">Gültig bis (leer = unbegrenzt)</label>
                    <input type="datetime-local" id="token_expires_at" name="expires_at">
                </div>
                <button type="button" id="create-token-btn" class="btn btn-primary">Token erstellen</button>
            </div>
            <div id="token-create-message" role="status" style="display: none;"></div>
            <div id="token-create-result" class="note note-air" style="display: none;">
                <p>Kopiere den Token jetzt und bewahre ihn sicher auf. Er wird nicht noch einmal angezeigt.</p>
                <div class="token-display-row">
                    <code id="new-token-value"></code>
                    <button type="button" id="copy-token-btn" class="btn">Token kopieren</button>
                </div>
            </div>
        </div>
        <div id="tokens-table-wrapper" class="table-wrap">
            <table class="cards" id="tokens-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Erstellt</th>
                        <th>Zuletzt genutzt</th>
                        <th>Gültig bis</th>
                        <th><span class="visually-hidden">Aktion</span></th>
                    </tr>
                </thead>
                <tbody id="tokens-tbody">
                    <tr><td colspan="6" class="sub">Lade Tokens…</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>window.basePath = '../';</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // API Tokens
    var csrfToken = document.querySelector('meta[name="csrf-token"]') && document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var basePath = window.basePath || '';

    function showTokenMessage(el, text, isError) {
        el.style.display = 'block';
        el.textContent = text;
        el.className = isError ? 'error-message' : 'success-message';
    }

    // "2026-12-21 14:41:00" (already local time) to "21.12.2026, 14:41"
    function formatDate(value) {
        if (!value) return '';
        return new Date(value.replace(' ', 'T')).toLocaleString('de-DE', { dateStyle: 'medium', timeStyle: 'short' });
    }

    function loadTokens() {
        var tbody = document.getElementById('tokens-tbody');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="6" class="sub">Lade Tokens…</td></tr>';
        fetch(basePath + 'api/admin.php?action=list_tokens', { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success || !data.data || !data.data.tokens) {
                    tbody.innerHTML = '<tr><td colspan="6">Die Tokens konnten nicht geladen werden. Lade die Seite neu.</td></tr>';
                    return;
                }
                var tokens = data.data.tokens;
                if (tokens.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="sub">Noch keine Tokens vorhanden.</td></tr>';
                    return;
                }
                tbody.innerHTML = tokens.map(function(t) {
                    var state = t.is_active ? ['ok', 'Aktiv'] : ['stop', 'Widerrufen'];
                    if (t.is_active && t.expires_at && new Date(t.expires_at.replace(' ', 'T')) < new Date()) {
                        state = ['stop', 'Abgelaufen'];
                    }
                    var revokeBtn = t.is_active
                        ? '<button type="button" class="btn btn-small btn-danger btn-revoke" data-id="' + escapeHtml(t.id) + '">Widerrufen</button>'
                        : '';
                    return '<tr><td><strong>' + escapeHtml(t.name) + '</strong></td>' +
                        '<td data-label="Status"><span class="state state-' + state[0] + '">' + state[1] + '</span></td>' +
                        '<td data-label="Erstellt">' + escapeHtml(formatDate(t.created_at)) + '</td>' +
                        '<td data-label="Zuletzt genutzt">' + escapeHtml(formatDate(t.last_used_at) || 'Noch nie') + '</td>' +
                        '<td data-label="Gültig bis">' + escapeHtml(formatDate(t.expires_at) || 'Unbegrenzt') + '</td>' +
                        '<td>' + revokeBtn + '</td></tr>';
                }).join('');
                tbody.querySelectorAll('.btn-revoke').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        if (!confirm('Token wirklich widerrufen? API-Zugriff mit diesem Token ist danach nicht mehr möglich.')) return;
                        var id = parseInt(btn.getAttribute('data-id'), 10);
                        var fd = new FormData();
                        fd.append('action', 'revoke_token');
                        fd.append('csrf_token', csrfToken);
                        fd.append('id', id);
                        fetch(basePath + 'api/admin.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                            .then(function(r) { return r.json(); })
                            .then(function(data) {
                                if (data.success) loadTokens();
                                else showTokenMessage(document.getElementById('token-create-message'), data.error || 'Der Token konnte nicht widerrufen werden.', true);
                            })
                            .catch(function() {
                                showTokenMessage(document.getElementById('token-create-message'), 'Keine Verbindung zum Server. Der Token wurde nicht widerrufen.', true);
                            });
                    });
                });
            })
            .catch(function() {
                tbody.innerHTML = '<tr><td colspan="6">Die Tokens konnten nicht geladen werden. Lade die Seite neu.</td></tr>';
            });
    }

    function escapeHtml(text) {
        if (text == null) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    if (document.getElementById('create-token-btn')) {
        document.getElementById('create-token-btn').addEventListener('click', function() {
            var nameEl = document.getElementById('token_name');
            var expiresEl = document.getElementById('token_expires_at');
            var msgEl = document.getElementById('token-create-message');
            var resultEl = document.getElementById('token-create-result');
            var tokenValEl = document.getElementById('new-token-value');
            var name = (nameEl && nameEl.value) ? nameEl.value.trim() : '';
            if (!name) {
                showTokenMessage(msgEl, 'Gib einen Namen für den Token ein.', true);
                return;
            }
            resultEl.style.display = 'none';
            var fd = new FormData();
            fd.append('action', 'create_token');
            fd.append('csrf_token', csrfToken);
            fd.append('token_name', name);
            if (expiresEl && expiresEl.value) {
                fd.append('expires_at', expiresEl.value.replace('T', ' ') + ':00');
            }
            this.disabled = true;
            fetch(basePath + 'api/admin.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success && data.data && data.data.token) {
                        tokenValEl.textContent = data.data.token;
                        resultEl.style.display = 'block';
                        showTokenMessage(msgEl, 'Token erstellt.', false);
                        nameEl.value = '';
                        if (expiresEl) expiresEl.value = '';
                        loadTokens();
                    } else {
                        showTokenMessage(msgEl, data.error || 'Der Token konnte nicht erstellt werden.', true);
                    }
                })
                .catch(function() {
                    showTokenMessage(msgEl, 'Keine Verbindung zum Server. Versuche es noch einmal.', true);
                })
                .then(function() {
                    document.getElementById('create-token-btn').disabled = false;
                });
        });
    }

    if (document.getElementById('copy-token-btn')) {
        document.getElementById('copy-token-btn').addEventListener('click', function() {
            var code = document.getElementById('new-token-value');
            if (!code || !code.textContent) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code.textContent).then(function() {
                    var msg = document.getElementById('token-create-message');
                    showTokenMessage(msg, 'Token kopiert.', false);
                });
            } else {
                var sel = window.getSelection();
                var range = document.createRange();
                range.selectNodeContents(code);
                sel.removeAllRanges();
                sel.addRange(range);
                document.execCommand('copy');
                sel.removeAllRanges();
                var msg = document.getElementById('token-create-message');
                showTokenMessage(msg, 'Token kopiert.', false);
            }
        });
    }

    loadTokens();
});
</script>
</body>
</html>
