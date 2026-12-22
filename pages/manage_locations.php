<?php
require_once __DIR__ . '/../includes/error_reporting.php';
require_once __DIR__ . '/../includes/security_headers.php';
require __DIR__ . '/../includes/auth.php';
requireAuth();

$config = include __DIR__ . '/../config/config.php';

// Set timezone from config
if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

require_once __DIR__ . '/../includes/utils.php';
require_once __DIR__ . '/../includes/version.php';
require_once __DIR__ . '/../includes/auth.php';
$is_admin = isAdmin();
$dbPath = getDatabasePath();
$db = new SQLite3($dbPath);
$db->busyTimeout(5000);

// Note: POST handling for location creation and file upload has been moved to api/locations.php
// File downloads still handled here (decryption requires session key)

// Handle download request
if (isset($_GET['download_file']) && isset($_GET['location_id'])) {
    $location_id = intval($_GET['location_id']);
    $stmt = $db->prepare('SELECT file_path FROM flight_locations WHERE id = :id');
    $stmt->bindValue(':id', $location_id, SQLITE3_INTEGER);
    $result = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if ($result && $result['file_path']) {
        $filePath = dirname(__DIR__) . '/' . $result['file_path'];

        if (file_exists($filePath)) {
            // Read the encrypted file content
            $encryptedFileContent = file_get_contents($filePath);
            
            // Extract IV and encrypted content (format: IV:encrypted_content)
            $parts = explode(':', $encryptedFileContent, 2);
            if (count($parts) !== 2) {
                die('<p>Fehler: Ungültiges Dateiformat.</p>');
            }
            
            $ivHex = $parts[0];
            $encryptedContent = $parts[1];
            $iv = hex2bin($ivHex);
            
            // Get encryption key from config
            try {
                $encryptionKey = getEncryptionKey();
                $encryptionMethod = $config['encryption']['method'] ?? 'aes-256-cbc';
            } catch (Exception $e) {
                die('<p>Fehler beim Laden des Verschlüsselungsschlüssels: ' . htmlspecialchars($e->getMessage()) . '</p>');
            }

            // Decrypt the file content
            $decryptedContent = openssl_decrypt($encryptedContent, $encryptionMethod, $encryptionKey, 0, $iv);

            if ($decryptedContent === false) {
                die('<p>Fehler beim Entschlüsseln der Datei.</p>');
            } else {
                // Extract original filename from encrypted filename
                $fileName = basename($result['file_path']);
                // Remove unique ID and .enc extension
                $fileName = preg_replace('/^[a-f0-9]+_/', '', $fileName);
                $fileName = preg_replace('/\.enc$/', '', $fileName);
                
                // Set headers for the decrypted file download
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . htmlspecialchars($fileName) . '"');
                header('Content-Length: ' . strlen($decryptedContent));

                // Output the decrypted content directly for download
                echo $decryptedContent;

                exit; // Ensure the script stops here after sending the file
            }
        } else {
            die('<p>Die Datei wurde nicht gefunden.</p>');
        }
    } else {
        die('<p>Keine Datei gefunden.</p>');
    }

    exit; // Stop further execution
}

// Note: Location listing is now handled via API in manage_locations.js
// Use centralized toLocalTime function from utils.php

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Standorte - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/manage.css?v=<?php echo APP_VERSION; ?>">
    <script>
        window.isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
    </script>
    <script src="../js/manage.js?v=<?php echo APP_VERSION; ?>"></script>
    <script src="../js/manage_locations.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Standorte</h1>
                <p class="sub" id="location-summary" aria-live="polite">Lade Daten…</p>
            </div>
            <button type="button" class="btn btn-primary" data-open-dialog="addLocationModal"><?= icon('plus') ?>Standort anlegen</button>
        </div>

        <div id="message-container" role="status"></div>
        <div id="error-container" role="alert"></div>

        <div class="toolbar">
            <label class="chip"><input type="checkbox" id="filter_training" name="filter_training"><span>Nur Einsätze</span></label>
        </div>

        <!-- Filled by manage_locations.js -->
        <div id="locations-list" class="card list" hidden></div>

        <div id="addLocationModal" class="modal" data-dialog role="dialog" aria-modal="true" aria-labelledby="addLocationModal-title">
            <div class="modal-content">
                <button type="button" class="modal-close" data-close-dialog aria-label="Schließen">&times;</button>
                <h2 id="addLocationModal-title">Standort anlegen</h2>
                <div class="error-message" role="alert" hidden></div>
                <form id="add-location-form" class="stack">
                    <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
                    <div class="field">
                        <label for="location_name">Name des Standorts</label>
                        <input type="text" id="location_name" name="location_name" autocomplete="off" required>
                    </div>
                    <div class="stack">
                        <button type="button" class="btn" id="set-location-btn"><?= icon('pin') ?><span id="set-location-text">Meine Position übernehmen</span></button>
                        <p id="set-location-status" class="hint" role="status" hidden></p>
                        <div class="cols">
                            <div class="field">
                                <label for="latitude">Breitengrad</label>
                                <input type="text" id="latitude" name="latitude" placeholder="52.1621" autocomplete="off" required>
                            </div>
                            <div class="field">
                                <label for="longitude">Längengrad</label>
                                <input type="text" id="longitude" name="longitude" placeholder="10.5312" autocomplete="off" required>
                            </div>
                        </div>
                    </div>
                    <div class="field">
                        <label for="description">Beschreibung (optional)</label>
                        <textarea id="description" name="description"></textarea>
                    </div>
                    <div>
                        <label class="check"><input type="checkbox" id="training" name="training" checked> Übungsflug</label>
                        <p class="hint">Ohne Haken zählt der Standort als Einsatz.</p>
                    </div>
                    <button type="submit" class="btn btn-primary btn-big">Standort anlegen</button>
                    <button type="button" class="btn" data-close-dialog>Abbrechen</button>
                </form>
            </div>
        </div>

        <?php if ($is_admin): ?>
        <div id="editLocationModal" class="modal" data-dialog role="dialog" aria-modal="true" aria-labelledby="editLocationModal-title">
            <div class="modal-content">
                <button type="button" class="modal-close" data-close-dialog aria-label="Schließen">&times;</button>
                <h2 id="editLocationModal-title">Standort bearbeiten</h2>
                <div class="error-message" role="alert" hidden></div>
                <form id="editLocationForm" class="stack">
                    <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
                    <input type="hidden" name="edit_location_id" id="edit_location_id">
                    <div class="field">
                        <label for="edit_location_name">Name des Standorts</label>
                        <input type="text" id="edit_location_name" name="location_name" autocomplete="off" required>
                    </div>
                    <div class="field">
                        <label for="edit_location_description">Beschreibung (optional)</label>
                        <textarea id="edit_location_description" name="description"></textarea>
                    </div>
                    <div class="field">
                        <label for="edit_location_created_at">Angelegt am</label>
                        <input type="datetime-local" id="edit_location_created_at" name="created_at" required>
                    </div>
                    <div>
                        <label class="check"><input type="checkbox" id="edit_location_training" name="training"> Übungsflug</label>
                        <p class="hint">Ohne Haken zählt der Standort als Einsatz.</p>
                    </div>
                    <div class="cols">
                        <div class="field">
                            <label for="edit_location_latitude">Breitengrad</label>
                            <input type="text" id="edit_location_latitude" readonly>
                        </div>
                        <div class="field">
                            <label for="edit_location_longitude">Längengrad</label>
                            <input type="text" id="edit_location_longitude" readonly>
                        </div>
                    </div>
                    <p class="hint">Die Position lässt sich nicht ändern. Lege dafür einen neuen Standort an.</p>
                    <button type="submit" class="btn btn-primary btn-big">Änderungen speichern</button>
                    <button type="button" class="btn" data-close-dialog>Abbrechen</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
