<?php
/**
 * Main entry point for the application
 * Handles user authentication and redirects to dashboard if already logged in
 */

try {
    require_once __DIR__ . '/includes/error_reporting.php';
} catch (Throwable $e) {
    die("Error loading error_reporting.php: " . htmlspecialchars($e->getMessage()) . " in " . $e->getFile() . ":" . $e->getLine());
}

if (!file_exists(__DIR__ . '/config/config.php')) {
    header('Location: setup.php');
    exit;
}

try {
    require_once __DIR__ . '/includes/security_headers.php';
} catch (Throwable $e) {
    die("Error loading security_headers.php: " . htmlspecialchars($e->getMessage()) . " in " . $e->getFile() . ":" . $e->getLine());
}

try {
    require_once __DIR__ . '/includes/version.php';
} catch (Throwable $e) {
    die("Error loading version.php: " . htmlspecialchars($e->getMessage()) . " in " . $e->getFile() . ":" . $e->getLine());
}

try {
    $config = include __DIR__ . '/config/config.php';
    if (!is_array($config)) {
        die("Config file did not return an array. Please check config/config.php");
    }
} catch (Throwable $e) {
    die("Error loading config.php: " . htmlspecialchars($e->getMessage()) . " in " . $e->getFile() . ":" . $e->getLine());
}

session_start();

if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}
$error = '';

try {
    include(__DIR__ . '/includes/auth.php');
} catch (Throwable $e) {
    die("Error loading auth.php: " . htmlspecialchars($e->getMessage()) . " in " . $e->getFile() . ":" . $e->getLine());
}

if(isAuthenticated()){
    header('Location: pages/dashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/includes/rate_limit.php';
    require_once __DIR__ . '/includes/utils.php';
    
    if (checkRateLimit('login', 5, 900)) {
        $error = 'Zu viele falsche Passwörter. Versuche es später noch einmal.';
    } else {
        $password = $_POST['password'] ?? '';
        $verifyResult = verifyPassword($password, $config['password_hash']);
        
        if ($verifyResult['valid']) {
            // Update hash if needed (legacy SHA256 -> bcrypt migration)
            if ($verifyResult['needs_rehash'] && $verifyResult['new_hash']) {
                updateConfig('password_hash', $verifyResult['new_hash']);
            }
            
            clearRateLimit('login');
            session_regenerate_id(true);
            $_SESSION['loggedin'] = true;
            $_SESSION['login_time'] = time();
            setLoginCookie(); 
            header('Location: pages/dashboard.php');
            exit();
        } else {
            recordFailedAttempt('login');
            $error = 'Das Passwort ist falsch.';
            sleep(1);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anmelden - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/includes/head.php'; ?>
    <link rel="manifest" href="manifest.json">
    <script src="js/index.js?v=<?php echo urlencode(APP_VERSION); ?>"></script>
</head>
<body>
    <?php require_once __DIR__ . '/includes/icons.php'; echo iconSprite(); ?>
    <main class="solo">
        <form method="post" action="index.php" class="solo-box">
            <?php $logo_path = $config['logo_path'] ?? ''; ?>
            <?php if (!empty($logo_path) && file_exists(__DIR__ . '/' . $logo_path)): ?>
                <img src="<?php echo htmlspecialchars($logo_path, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="logo">
            <?php else: ?>
                <svg class="mark" aria-hidden="true"><use href="#i-drone"/></svg>
            <?php endif; ?>
            <div>
                <h1>Flug- und Dienstbuch</h1>
                <p class="sub"><?php echo htmlspecialchars($config['navigation_title'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php if ($error): ?>
                <p class="error-message" role="alert"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
            <div class="field">
                <label for="password">Passwort</label>
                <input type="password" id="password" name="password" autocomplete="current-password" autofocus required>
            </div>
            <button type="submit" class="btn btn-primary btn-big">Anmelden</button>
            <p class="hint">Du bleibst auf diesem Gerät 30 Tage angemeldet.</p>
        </form>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
