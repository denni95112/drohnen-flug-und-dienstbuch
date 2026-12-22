<?php
require_once __DIR__ . '/../includes/error_reporting.php';
require_once __DIR__ . '/../includes/security_headers.php';
require __DIR__ . '/../includes/auth.php';
requireAuth();

// Set timezone from config
$config = include __DIR__ . '/../config/config.php';
if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

require_once __DIR__ . '/../includes/utils.php';
require_once __DIR__ . '/../includes/version.php';

// Note: POST/GET handling has been moved to api/drones.php
// This page now only renders HTML. Data is fetched via API in manage_drones.js
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drohnen - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/manage.css?v=<?php echo APP_VERSION; ?>">
    <script src="../js/manage.js?v=<?php echo APP_VERSION; ?>"></script>
    <script src="../js/manage_drones.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Drohnen</h1>
                <p class="sub" id="drone-summary" aria-live="polite">Lade Daten…</p>
            </div>
            <button type="button" class="btn btn-primary" data-open-dialog="addDroneModal"><?= icon('plus') ?>Drohne anlegen</button>
        </div>

        <div id="message-container" role="status"></div>
        <div id="error-container" role="alert"></div>

        <!-- Filled by manage_drones.js -->
        <div id="drones-list" class="card list" hidden></div>

        <div id="addDroneModal" class="modal" data-dialog role="dialog" aria-modal="true" aria-labelledby="addDroneModal-title">
            <div class="modal-content">
                <button type="button" class="modal-close" data-close-dialog aria-label="Schließen">&times;</button>
                <h2 id="addDroneModal-title">Drohne anlegen</h2>
                <div class="error-message" role="alert" hidden></div>
                <form id="add-drone-form" class="stack">
                    <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
                    <div class="field">
                        <label for="drone_name">Name der Drohne</label>
                        <input type="text" id="drone_name" name="drone_name" autocomplete="off" required>
                        <p class="hint">Dieser Name steht beim Flugstart zur Auswahl.</p>
                    </div>
                    <button type="submit" class="btn btn-primary btn-big">Drohne anlegen</button>
                    <button type="button" class="btn" data-close-dialog>Abbrechen</button>
                </form>
            </div>
        </div>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
