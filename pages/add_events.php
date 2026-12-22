<?php
require_once __DIR__ . '/../includes/error_reporting.php';
require_once __DIR__ . '/../includes/security_headers.php';
require __DIR__ . '/../includes/auth.php';
requireAuth();

$config = include __DIR__ . '/../config/config.php';
if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

require_once __DIR__ . '/../includes/utils.php';
require_once __DIR__ . '/../includes/version.php';

// Note: POST handling has been moved to api/events.php
// This page now only renders HTML. Data is fetched via API in add_events.js
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dienst anlegen - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <script src="../js/add_events.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <h1>Dienst anlegen</h1>
            <a class="btn" href="view_events.php"><?= icon('calendar') ?>Zum Dienstbuch</a>
        </div>

        <form id="add-event-form" class="card pad form" novalidate>
            <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
            <div class="cols">
                <div class="field">
                    <label for="event_start_date">Beginn</label>
                    <input type="datetime-local" id="event_start_date" name="event_start_date" required>
                </div>
                <div class="field">
                    <label for="event_end_date">Ende</label>
                    <input type="datetime-local" id="event_end_date" name="event_end_date" required>
                </div>
            </div>
            <div class="field" id="type_id" role="radiogroup" aria-labelledby="type-label">
                <span class="label" id="type-label">Typ</span>
                <div class="chips">
                    <label class="chip"><input type="radio" name="type_id" id="type_id_1" value="1" required><span>Dienst</span></label>
                    <label class="chip"><input type="radio" name="type_id" id="type_id_2" value="2"><span>Einsatz</span></label>
                    <label class="chip"><input type="radio" name="type_id" id="type_id_3" value="3"><span>Verwaltung</span></label>
                </div>
            </div>
            <div class="field">
                <label for="notes">Notizen</label>
                <textarea id="notes" name="notes" rows="4" required aria-describedby="notes-hint"></textarea>
                <p class="hint" id="notes-hint">Was habt ihr gemacht? Zum Beispiel Übungsthema oder Einsatzstichwort.</p>
            </div>
            <div class="field" role="group" aria-labelledby="pilots-label">
                <span class="label" id="pilots-label">Teilnehmer</span>
                <p id="loading-pilots" class="sub" style="display: none;">Lade Piloten…</p>
                <!-- Filled by add_events.js -->
                <div class="chips" id="pilots-checkbox-container"></div>
            </div>
            <div id="error-container" class="error-message" role="alert" style="display: none;"></div>
            <div id="success-container" class="success-message" role="status" style="display: none;"></div>
            <button type="submit" class="btn btn-primary btn-big">Dienst anlegen</button>
        </form>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
