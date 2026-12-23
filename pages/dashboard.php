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
require_once __DIR__ . '/../includes/dashboard_helpers.php';
require_once __DIR__ . '/../includes/version.php';

// Note: POST handling has been moved to api/flights.php
// This page now only renders HTML. Data is fetched via API in dashboard.js

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/dashboard.css?v=<?php echo APP_VERSION; ?>">
    <link rel="manifest" href="../manifest.json">
    <script src="../js/dashboard.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
    <body>
        <?php include __DIR__ . '/../includes/header.php'; ?>
        <main>
            <div class="page-title">
                <div>
                    <h1>Wer fliegt?</h1>
                    <p class="sub" id="pilot-summary" aria-live="polite">Lade Daten…</p>
                </div>
            </div>

            <div id="error-message-container" class="error-message" role="alert" style="display: none;"></div>
            <div id="success-message-container" class="success-message" role="status" style="display: none;"></div>

            <div id="search-container" class="toolbar" style="display: none;">
                <input type="search" class="search" id="pilot-search" placeholder="Pilot suchen" aria-label="Pilot suchen" autocomplete="off">
                <div class="seg" id="pilot-filter" role="group" aria-label="Piloten filtern">
                    <button type="button" data-filter="all" aria-pressed="true">Alle</button>
                    <button type="button" data-filter="air" aria-pressed="false">In der Luft</button>
                    <button type="button" data-filter="ready" aria-pressed="false">Startbereit</button>
                </div>
            </div>

            <!-- Filled by dashboard.js -->
            <div id="pilots-container" class="card list" hidden></div>

            <section id="welcome-section" class="card pad prose" style="display: none;">
                <h2>Willkommen! Drei Schritte bis zum ersten Flug</h2>
                <ol>
                    <li>Lege unter <a href="manage_drones.php">Drohnen</a> eure Drohnen an.</li>
                    <li>Lege unter <a href="manage_pilots.php">Piloten</a> eure Piloten an.</li>
                    <li>Lege vor jedem Flug unter <a href="manage_locations.php">Standorte</a> den Flugstandort an. Beim Start stehen die Standorte der letzten 7 Tage zur Auswahl.</li>
                </ol>
                <p class="hint">Weitere Funktionen gibt es mit dem Admin-Passwort über „Als Admin anmelden“. Die App lässt sich über den Browser auf dem Startbildschirm installieren.</p>
            </section>
        </main>

        <!-- Start dialog -->
        <div id="start-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="start-title">
            <form class="modal-content" id="start-form" novalidate>
                <button type="button" class="modal-close" data-close-start aria-label="Schließen">&times;</button>
                <h2 id="start-title">Flug starten</h2>
                <div id="start-error" class="error-message" role="alert" hidden></div>
                <div class="field">
                    <label for="start-location">Standort</label>
                    <select id="start-location" required></select>
                    <p class="hint" id="start-no-location" hidden>In den letzten 7 Tagen wurde kein Standort angelegt. <a href="manage_locations.php">Standort anlegen</a></p>
                </div>
                <div class="cols">
                    <div class="field">
                        <label for="start-drone">Drohne</label>
                        <select id="start-drone" required></select>
                    </div>
                    <div class="field">
                        <label for="start-battery">Akku-Nummer</label>
                        <input type="number" id="start-battery" min="1" inputmode="numeric" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-big">Jetzt starten</button>
                <button type="button" class="btn" data-close-start>Abbrechen</button>
            </form>
        </div>
        <?php include __DIR__ . '/../includes/footer.php'; ?>
    </body>
</html>