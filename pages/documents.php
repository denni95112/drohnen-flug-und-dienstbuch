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

// Handle download request - requires authentication
if (isset($_GET['download_file']) && isset($_GET['document_id'])) {
    $document_id = intval($_GET['document_id']);
    $stmt = $db->prepare('SELECT file_path, original_filename FROM documents WHERE id = :id');
    $stmt->bindValue(':id', $document_id, SQLITE3_INTEGER);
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
                // Use original filename
                $fileName = $result['original_filename'];
                
                // Set headers for the decrypted file download
                header('Content-Type: application/pdf');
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

// Handle preview request - requires authentication
if (isset($_GET['preview_file']) && isset($_GET['document_id'])) {
    $document_id = intval($_GET['document_id']);
    $stmt = $db->prepare('SELECT file_path, original_filename FROM documents WHERE id = :id');
    $stmt->bindValue(':id', $document_id, SQLITE3_INTEGER);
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
                // Set headers for PDF preview
                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; filename="' . htmlspecialchars($result['original_filename']) . '"');
                header('Content-Length: ' . strlen($decryptedContent));

                // Output the decrypted content for preview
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

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumente - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/manage.css?v=<?php echo APP_VERSION; ?>">
    <script>
        window.isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
    </script>
    <script src="../js/manage.js?v=<?php echo APP_VERSION; ?>"></script>
    <script src="../js/documents.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Dokumente</h1>
                <p class="sub" id="document-summary" aria-live="polite">Lade Daten…</p>
            </div>
            <?php if ($is_admin): ?>
            <button type="button" class="btn btn-primary" data-open-dialog="uploadDocumentModal"><?= icon('plus') ?>Dokument hochladen</button>
            <?php endif; ?>
        </div>

        <div id="message-container" role="status"></div>
        <div id="error-container" role="alert"></div>

        <div class="toolbar">
            <input type="search" class="search" id="search-documents" placeholder="Dateiname oder Beschreibung suchen" aria-label="Dokumente suchen" autocomplete="off">
        </div>

        <!-- Filled by documents.js -->
        <div id="documents-list" class="card list" hidden></div>

        <?php if ($is_admin): ?>
        <div id="uploadDocumentModal" class="modal" data-dialog role="dialog" aria-modal="true" aria-labelledby="uploadDocumentModal-title">
            <div class="modal-content">
                <button type="button" class="modal-close" data-close-dialog aria-label="Schließen">&times;</button>
                <h2 id="uploadDocumentModal-title">Dokument hochladen</h2>
                <div class="error-message" role="alert" hidden></div>
                <form id="upload-document-form" class="stack" enctype="multipart/form-data">
                    <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
                    <div class="field">
                        <label for="document_file">PDF-Datei, höchstens 10 MB</label>
                        <input type="file" id="document_file" name="document_file" accept=".pdf" required>
                    </div>
                    <div class="field">
                        <label for="document_description">Beschreibung (optional)</label>
                        <textarea id="document_description" name="description"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-big">Dokument hochladen</button>
                    <button type="button" class="btn" data-close-dialog>Abbrechen</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
