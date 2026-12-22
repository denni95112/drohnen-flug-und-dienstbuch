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

$is_admin = isset($_GET['admin']) && $_GET['admin'] === 'true';

// Note: POST handling has been moved to api/flights.php
// This page now only renders HTML. Data (pilots, drones, locations) is fetched via API in add_flight.js
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flug nachtragen - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <script src="../js/add_flight.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Flug nachtragen</h1>
                <p class="sub">Für Flüge, die nicht über die Startseite gestartet wurden.</p>
            </div>
            <a class="btn" href="view_flights.php"><?= icon('list') ?>Zu den Flügen</a>
        </div>

        <form id="add-flight-form" class="card pad form" novalidate>
            <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
            <div class="field">
                <label for="pilot_id">Pilot</label>
                <select name="pilot_id" id="pilot_id" required>
                    <option value="">Lade Piloten…</option>
                </select>
            </div>
            <div class="cols">
                <div class="field">
                    <label for="flight_date">Beginn</label>
                    <input type="datetime-local" id="flight_date" name="flight_date" required>
                </div>
                <div class="field">
                    <label for="flight_end_date">Ende</label>
                    <input type="datetime-local" id="flight_end_date" name="flight_end_date" required>
                </div>
            </div>
            <div class="cols">
                <div class="field">
                    <label for="drone_id">Drohne</label>
                    <select name="drone_id" id="drone_id" required>
                        <option value="">Lade Drohnen…</option>
                    </select>
                </div>
                <div class="field">
                    <label for="battery_number">Akku-Nummer</label>
                    <input type="number" id="battery_number" name="battery_number" min="1" inputmode="numeric" required>
                </div>
            </div>
            <div class="field">
                <label for="location_id">Standort (optional)</label>
                <select name="location_id" id="location_id" aria-describedby="location-hint">
                    <option value="">Kein Standort</option>
                </select>
                <p class="hint" id="location-hint">Zur Auswahl stehen Standorte, die am Tag des Flugs angelegt wurden und höchstens 7 Tage alt sind.</p>
            </div>
            <div id="error-container" class="error-message" role="alert" style="display: none;"></div>
            <div id="success-container" class="success-message" role="status" style="display: none;"></div>
            <button type="submit" class="btn btn-primary btn-big">Flug eintragen</button>
        </form>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
