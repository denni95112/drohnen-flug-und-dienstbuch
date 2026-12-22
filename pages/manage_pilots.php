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

// Note: POST handling has been moved to api/pilots.php
// This page now only renders HTML. Data is fetched via API in manage_pilots.js

/**
 * Fields of a pilot, used by the dialogs for creating and editing
 * @param string $prefix Empty for a new pilot, 'edit_' for an existing one
 */
$pilotFields = function (string $prefix): void {
    $nameId = $prefix ? 'edit_pilot_name' : 'name';
    $minutesId = $prefix ? 'edit_pilot_minutes' : 'minutes_of_flights_needed';
    ?>
    <div class="field">
        <label for="<?= $nameId ?>">Name</label>
        <input type="text" id="<?= $nameId ?>" name="name" autocomplete="off" required>
    </div>
    <div class="field">
        <label for="<?= $minutesId ?>">Benötigte Flugminuten in 3 Monaten</label>
        <input type="number" id="<?= $minutesId ?>" name="minutes_of_flights_needed" min="1" value="45" inputmode="numeric" required>
    </div>
    <?php foreach (['a1_a3' => 'A1/A3', 'a2' => 'A2'] as $license => $label): $id = $prefix . $license . '_license'; ?>
        <div class="stack" role="group" aria-labelledby="<?= $id ?>_title">
            <h3 id="<?= $id ?>_title"><?= $label ?> Fernpilotenschein (optional)</h3>
            <div class="cols">
                <div class="field">
                    <label for="<?= $id ?>_id">Nummer</label>
                    <input type="text" id="<?= $id ?>_id" name="<?= $license ?>_license_id" autocomplete="off">
                </div>
                <div class="field">
                    <label for="<?= $id ?>_valid_until">Gültig bis</label>
                    <input type="date" id="<?= $id ?>_valid_until" name="<?= $license ?>_license_valid_until">
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <div>
        <label class="check">
            <input type="checkbox" id="<?= $prefix ?>lock_on_invalid_license" name="lock_on_invalid_license" value="1">
            Sperren, wenn kein Schein gültig ist
        </label>
        <label class="check">
            <input type="checkbox" id="<?= $prefix ?>disabled" name="disabled" value="1">
            Pilot deaktivieren
        </label>
        <p class="hint">Deaktivierte Piloten fehlen auf der Startseite und in den Auswahllisten. Ihre Flüge bleiben erhalten.</p>
    </div>
    <?php
};
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piloten - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/manage.css?v=<?php echo APP_VERSION; ?>">
    <script src="../js/manage.js?v=<?php echo APP_VERSION; ?>"></script>
    <script src="../js/manage_pilots.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Piloten</h1>
                <p class="sub" id="pilot-summary" aria-live="polite">Lade Daten…</p>
            </div>
            <button type="button" class="btn btn-primary" data-open-dialog="addPilotModal"><?= icon('plus') ?>Pilot anlegen</button>
        </div>

        <div id="message-container" role="status"></div>
        <div id="error-container" role="alert"></div>

        <div class="toolbar">
            <label for="sort-pilots">Sortieren nach</label>
            <select id="sort-pilots">
                <option value="name">Name</option>
                <option value="id">ID</option>
                <option value="a1_a3_expiry">Ablauf A1/A3</option>
                <option value="a2_expiry">Ablauf A2</option>
            </select>
        </div>

        <!-- Filled by manage_pilots.js -->
        <div id="pilots-list" class="card list" hidden></div>

        <div id="addPilotModal" class="modal" data-dialog role="dialog" aria-modal="true" aria-labelledby="addPilotModal-title">
            <div class="modal-content">
                <button type="button" class="modal-close" data-close-dialog aria-label="Schließen">&times;</button>
                <h2 id="addPilotModal-title">Pilot anlegen</h2>
                <div class="error-message" role="alert" hidden></div>
                <form id="add-pilot-form" class="stack">
                    <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
                    <?php $pilotFields(''); ?>
                    <button type="submit" class="btn btn-primary btn-big">Pilot anlegen</button>
                    <button type="button" class="btn" data-close-dialog>Abbrechen</button>
                </form>
            </div>
        </div>

        <div id="editPilotModal" class="modal" data-dialog role="dialog" aria-modal="true" aria-labelledby="editPilotModal-title">
            <div class="modal-content">
                <button type="button" class="modal-close" data-close-dialog aria-label="Schließen">&times;</button>
                <h2 id="editPilotModal-title">Pilot bearbeiten</h2>
                <div class="error-message" role="alert" hidden></div>
                <form id="editPilotForm" class="stack">
                    <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
                    <input type="hidden" name="edit_pilot_id" id="edit_pilot_id">
                    <?php $pilotFields('edit_'); ?>
                    <button type="submit" class="btn btn-primary btn-big">Änderungen speichern</button>
                    <button type="button" class="btn" data-close-dialog>Abbrechen</button>
                </form>
            </div>
        </div>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
