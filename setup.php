<?php
require_once __DIR__ . '/includes/error_reporting.php';
require_once __DIR__ . '/includes/version.php';
// setup.php

// Setup is only available until the app is configured. Otherwise anyone could
// replace the passwords and the encryption key of a running installation.
if (file_exists(__DIR__ . '/config/config.php')) {
    header('Location: index.php');
    exit;
}

// Detect OS
$isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
$projectRoot = __DIR__;

// Generate suggested database paths based on OS
$suggestedPaths = [];
if ($isWindows) {
    // Windows paths
    $suggestedPaths = [
        'C:/data/drone-dashboard-database.sqlite' => 'C:/data/drone-dashboard-database.sqlite - Empfohlen',
        'db/drone-dashboard-database.sqlite' => '(db/drone-dashboard-database.sqlite) - Weniger sicher',
        'D:/apps/drone-dashboard-database.sqlite' => 'D:/apps/drone-dashboard-database.sqlite',
        '../data/drone-dashboard-database.sqlite' => '../data/drone-dashboard-database.sqlite - Relativ',
        'C:/ProgramData/drone-dashboard-database.sqlite' => 'C:/ProgramData/drone-dashboard-database.sqlite',
    ];
} else {
    // Linux/Unix paths
    $user = get_current_user();
    $suggestedPaths = [
        '/var/data/drone-dashboard-database.sqlite' => '/var/data/drone-dashboard-database.sqlite - Empfohlen',
        'db/drone-dashboard-database.sqlite' => '(db/drone-dashboard-database.sqlite) - Weniger sicher',
        '/home/' . $user . '/data/drone-dashboard-database.sqlite' => '/home/' . $user . '/data/drone-dashboard-database.sqlite',
        '../data/drone-dashboard-database.sqlite' => '../data/drone-dashboard-database.sqlite - Relativ',
        '/opt/data/drone-dashboard-database.sqlite' => '/opt/data/drone-dashboard-database.sqlite',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = '';
    $name = trim($_POST['name']);
    $short_name = trim($_POST['short_name']);
    $navigation_title = trim($_POST['navigation_title']);
    $password = $_POST['password'];
    $admin_password = $_POST['admin_password'];
    $external_documentation_url = $_POST['external_documentation_url'];
    
    // Handle database path: use custom path if provided, otherwise use dropdown selection
    $database_path_dropdown = $_POST['database_path_dropdown'] ?? '';
    $database_path_custom = trim($_POST['database_path_custom'] ?? '');
    
    if ($database_path_dropdown === 'custom' && !empty($database_path_custom)) {
        $database_path = $database_path_custom;
    } elseif ($database_path_dropdown === 'custom' && empty($database_path_custom)) {
        $database_path = 'db/drone-dashboard-database.sqlite'; // Default if custom is selected but empty
    } elseif (!empty($database_path_dropdown)) {
        $database_path = $database_path_dropdown;
    } else {
        $database_path = 'db/drone-dashboard-database.sqlite'; // Default
    }
    
    $database_path = trim($database_path);

    if ($name && $short_name && $navigation_title && $password && $admin_password) {
        // Paths
        $manifestPath = __DIR__ . '/manifest.json';
        $configPath = __DIR__ . '/config/config.php';

        // Create config folder if missing
        if (!is_dir(__DIR__ . '/config')) {
            mkdir(__DIR__ . '/config', 0755, true);
        }

        // Handle logo upload (optional)
        $logo_path = '';
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $logoDir = __DIR__ . '/uploads/logos';
            
            // Create uploads directory if it doesn't exist
            if (!is_dir(__DIR__ . '/uploads')) {
                if (!@mkdir(__DIR__ . '/uploads', 0755, true)) {
                    $error = "Fehler: Das Verzeichnis 'uploads' konnte nicht erstellt werden.";
                }
            }
            
            // Create logos subdirectory if it doesn't exist
            if (empty($error) && !is_dir($logoDir)) {
                if (!@mkdir($logoDir, 0755, true)) {
                    $error = "Fehler: Das Verzeichnis 'uploads/logos' konnte nicht erstellt werden.";
                }
            }
            
            if (empty($error)) {
                $file = $_FILES['logo'];
                $maxSize = 2 * 1024 * 1024; // 2MB
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'];
                
                // Validate file size
                if ($file['size'] > $maxSize) {
                    $error = "Das Logo ist zu groß. Erlaubt sind höchstens 2 MB.";
                } else {
                    // Validate file type
                    $mimeType = null;
                    if (extension_loaded('fileinfo')) {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mimeType = finfo_file($finfo, $file['tmp_name']);
                        finfo_close($finfo);
                    } else {
                        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        $extensionMap = [
                            'jpg' => 'image/jpeg',
                            'jpeg' => 'image/jpeg',
                            'png' => 'image/png',
                            'gif' => 'image/gif',
                            'svg' => 'image/svg+xml',
                            'webp' => 'image/webp'
                        ];
                        $mimeType = $extensionMap[$extension] ?? null;
                    }
                    
                    if (!$mimeType || !in_array($mimeType, $allowedTypes)) {
                        $error = "Dieses Dateiformat geht nicht als Logo. Nimm JPEG, PNG, GIF, SVG oder WebP.";
                    } else {
                        // Generate safe filename. The extension comes from the detected type,
                        // never from the uploaded name (e.g. .php)
                        $extension = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/gif' => 'gif',
                            'image/svg+xml' => 'svg',
                            'image/webp' => 'webp'
                        ][$mimeType];
                        $safeName = 'logo_' . time() . '_' . uniqid() . '.' . $extension;
                        $targetPath = $logoDir . '/' . $safeName;
                        
                        if (@move_uploaded_file($file['tmp_name'], $targetPath)) {
                            $logo_path = 'uploads/logos/' . $safeName;
                        } else {
                            $error = "Das Logo konnte nicht gespeichert werden. Prüfe die Schreibrechte für das Verzeichnis 'uploads/logos'.";
                        }
                    }
                }
            }
        } elseif (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Handle other upload errors
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE => "Das Logo ist zu groß für diesen Server (upload_max_filesize in der php.ini).",
                UPLOAD_ERR_FORM_SIZE => "Die Datei überschreitet die MAX_FILE_SIZE Direktive im HTML-Formular.",
                UPLOAD_ERR_PARTIAL => "Die Datei wurde nur teilweise hochgeladen.",
                UPLOAD_ERR_NO_TMP_DIR => "Fehlender temporärer Ordner.",
                UPLOAD_ERR_CANT_WRITE => "Fehler beim Schreiben der Datei auf die Festplatte.",
                UPLOAD_ERR_EXTENSION => "Eine PHP-Erweiterung hat den Upload gestoppt."
            ];
            $errorCode = $_FILES['logo']['error'];
            $error = $uploadErrors[$errorCode] ?? "Unbekannter Fehler beim Hochladen der Datei (Fehlercode: {$errorCode}).";
        }
        
        // Only proceed if there are no errors
        if (empty($error)) {
            // Generate random encryption key (32 bytes = 64 hex chars for AES-256)
            $encryption_key = bin2hex(random_bytes(32));
            // Generate random IV (16 bytes for AES-256-CBC)
            $iv = bin2hex(random_bytes(8)); // 8 bytes = 16 hex chars (16 bytes total when used)

            // Hash passwords using password_hash (bcrypt/argon2)
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $admin_hash = password_hash($admin_password, PASSWORD_DEFAULT);

            // Build token name from navigation_title (safe key)
            $token_name = preg_replace('/[^a-z0-9]+/', '_', strtolower($navigation_title)) . '_token';

            // Handle database path
            // If empty, use default relative path
            if (empty($database_path)) {
                $database_path = 'db/drone-dashboard-database.sqlite';
            }
            // Normalize path separators
            $database_path = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $database_path);

            // Create manifest.json
            $manifest = [
                'name' => $name,
                'short_name' => $short_name,
                'start_url' => 'index.php',
                'display' => 'standalone',
                'background_color' => '#ffffff',
                'theme_color' => '#333333',
                'orientation' => 'portrait',
                'icons' => [
                    [
                        'src' => 'icons/icon-192x192.png',
                        'sizes' => '192x192',
                        'type' => 'image/png'
                    ],
                    [
                        'src' => 'icons/icon-512x512.png',
                        'sizes' => '512x512',
                        'type' => 'image/png'
                    ]
                ]
            ];
            file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            // Create config.php
            // var_export escapes all values, so input cannot end up as PHP code
            $configValues = [
                'navigation_title' => $navigation_title,
                'token_name' => $token_name,
                'external_documentation_url' => $external_documentation_url,
                'debugMode' => false,
                'timezone' => 'Europe/Berlin',
                'database_path' => $database_path,
                'logo_path' => $logo_path,
                'encryption' => [
                    'method' => 'aes-256-cbc',
                    'key' => $encryption_key,
                    'iv' => $iv,
                ],
                'password_hash' => $password_hash,
                'admin_hash' => $admin_hash,
            ];
            $config = "<?php\nreturn " . var_export($configValues, true) . ";\n";
            file_put_contents($configPath, $config);

            // Redirect to setup_database.php
            header('Location: setup/setup_database.php');
            exit;
        }
    } else {
        if (empty($error)) {
            $error = "Fülle alle Felder aus, die nicht als optional markiert sind.";
        }
    }
}
?>
<?php
// Keep the entered text after an error. Passwords and the file have to be entered again.
$old = function (string $field): string {
    return htmlspecialchars((string)($_POST[$field] ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Einrichtung - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/includes/head.php'; ?>
    <link rel="stylesheet" href="css/setup.css?v=<?php echo APP_VERSION; ?>">
    <script src="js/setup.js?v=<?php echo urlencode(APP_VERSION); ?>"></script>
</head>
<body>
    <?php require_once __DIR__ . '/includes/icons.php'; echo iconSprite(); ?>
    <main class="solo">
        <form method="post" enctype="multipart/form-data" class="solo-box">
            <svg class="mark" aria-hidden="true"><use href="#i-drone"/></svg>
            <div>
                <h1>Flug- und Dienstbuch einrichten</h1>
                <p class="sub">Das machst du einmal. Danach meldest du dich mit dem Passwort an.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <section class="card pad stack">
                <h2>Eure Einheit</h2>
                <div class="field">
                    <label for="name">Name der App</label>
                    <input type="text" id="name" name="name" value="<?= $old('name') ?>" placeholder="z. B. Drohnendashboard Feuerwehr Musterstadt" required>
                </div>
                <div class="field">
                    <label for="short_name">Kurzname</label>
                    <input type="text" id="short_name" name="short_name" value="<?= $old('short_name') ?>" placeholder="z. B. DB F Musterstadt" aria-describedby="short-name-hint" required>
                    <p class="hint" id="short-name-hint">Steht unter dem App-Symbol, wenn du die App auf dem Handy installierst.</p>
                </div>
                <div class="field">
                    <label for="navigation_title">Name der Einheit</label>
                    <input type="text" id="navigation_title" name="navigation_title" value="<?= $old('navigation_title') ?>" placeholder="z. B. Drohnengruppe Musterstadt" aria-describedby="navigation-title-hint" required>
                    <p class="hint" id="navigation-title-hint">Steht in der Navigation und bei der Anmeldung.</p>
                </div>
                <div class="field">
                    <label for="logo">Logo (optional)</label>
                    <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/gif,image/svg+xml,image/webp">
                    <p class="hint">JPEG, PNG, GIF, SVG oder WebP, höchstens 2 MB</p>
                </div>
            </section>

            <section class="card pad stack">
                <h2>Passwörter</h2>
                <div class="field">
                    <label for="password">Anmelde-Passwort</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" aria-describedby="password-hint" required>
                    <p class="hint" id="password-hint">Ein gemeinsames Passwort für alle. Es gibt keine Benutzerkonten.</p>
                </div>
                <div class="field">
                    <label for="admin_password">Admin-Passwort</label>
                    <input type="password" id="admin_password" name="admin_password" autocomplete="new-password" aria-describedby="admin-password-hint" required>
                    <p class="hint" id="admin-password-hint">Schaltet nach der Anmeldung die Verwaltung frei.</p>
                </div>
            </section>

            <section class="card pad stack">
                <h2>Datenbank</h2>
                <div class="field">
                    <label for="database_path_dropdown">Speicherort</label>
                    <select name="database_path_dropdown" id="database_path_dropdown" aria-describedby="database-path-hint" required>
                        <?php foreach ($suggestedPaths as $path => $label): ?>
                            <option value="<?= htmlspecialchars($path) ?>"<?= $old('database_path_dropdown') === htmlspecialchars($path, ENT_QUOTES, 'UTF-8') ? ' selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                        <option value="custom"<?= $old('database_path_dropdown') === 'custom' ? ' selected' : '' ?>>Eigener Pfad</option>
                    </select>
                </div>
                <div class="field" id="database_path_custom_field">
                    <label for="database_path_custom">Eigener Pfad</label>
                    <input type="text" name="database_path_custom" id="database_path_custom" value="<?= $old('database_path_custom') ?>" placeholder="<?= $isWindows ? 'C:/data/drone-dashboard-database.sqlite' : '/var/data/drone-dashboard-database.sqlite' ?>">
                </div>
                <div class="hint prose" id="database-path-hint">
                    <p>Am sichersten liegt die Datenbank außerhalb des Web-Verzeichnisses. Pfade ohne <?= $isWindows ? 'Laufwerk' : 'führenden Schrägstrich' ?> gelten ab dem Ordner der App. Erkanntes Betriebssystem: <?= $isWindows ? 'Windows' : 'Linux/Unix' ?>.</p>
                    <p>Merke dir den Pfad, wenn du auch das Einsatztagebuch verwendest.</p>
                </div>
            </section>

            <section class="card pad stack">
                <h2>Einsatztagebuch</h2>
                <div class="field">
                    <label for="external_documentation_url">Adresse (optional)</label>
                    <input type="text" id="external_documentation_url" name="external_documentation_url" value="<?= $old('external_documentation_url') ?>" inputmode="url" placeholder="https://" aria-describedby="external-url-hint">
                    <p class="hint" id="external-url-hint">Wenn du auch das Einsatztagebuch nutzt, erscheint es in der Navigation. Später geht das in der Datei <code>config/config.php</code>.</p>
                </div>
            </section>

            <button type="submit" class="btn btn-primary btn-big">App einrichten</button>
        </form>
    </main>
</body>
</html>
