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
$dbPath = getDatabasePath();
$db = new SQLite3($dbPath);
$db->busyTimeout(5000);

// Check if user has admin privileges (from session)
$is_admin = isAdmin();

// Get the selected year, default to current year if not set (define before POST handler)
$selected_year = intval($_POST['year'] ?? $_GET['year'] ?? date('Y'));

// Handle flight deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_flight_id'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    
    if (!$is_admin) {
        http_response_code(403);
        die('Dafür musst du als Admin angemeldet sein.');
    }
    
    $flight_id = intval($_POST['delete_flight_id']);
    $stmt = $db->prepare("DELETE FROM flights WHERE id = :flight_id");
    $stmt->bindValue(':flight_id', $flight_id, SQLITE3_INTEGER);
    $stmt->execute();
    header("Location: view_flights.php?year=$selected_year");
    exit();
}
if ($selected_year < 2024) {
    $selected_year = 2024; // Ensure the year is at least 2024
}

[$year_start_utc, $year_end_utc] = getYearRangeUTC($selected_year);

// Fetch all flights, including the drone name and battery_number
$stmt = $db->prepare("
    SELECT 
        f.id AS flight_id,
        p.name AS pilot_name,
        f.flight_date,
        f.flight_end_date,
        f.battery_number,
        l.location_name,
        l.latitude,
        l.longitude,
        l.description,
        d.drone_name AS drone_name
    FROM flights f
    JOIN pilots p ON f.pilot_id = p.id
    JOIN drones d ON f.drone_id = d.id
    LEFT JOIN flight_locations l ON f.flight_location_id = l.id
    WHERE f.flight_date >= :year_start AND f.flight_date < :year_end
    ORDER BY f.flight_date DESC
");
$stmt->bindValue(':year_start', $year_start_utc, SQLITE3_TEXT);
$stmt->bindValue(':year_end', $year_end_utc, SQLITE3_TEXT);
$flights = $stmt->execute();
if (!$flights) {
    error_log("Error in query: " . $db->lastErrorMsg());
    die("Fehler beim Laden der Flüge.");
}

/** Seconds as "21 min" or "1:32 h" (same rule as formatDuration in view_flights.js) */
function formatDuration(int $seconds): string {
    $minutes = intdiv(max(0, $seconds), 60);
    return $minutes < 60 ? "$minutes min" : sprintf('%d:%02d h', intdiv($minutes, 60), $minutes % 60);
}

/** Local date "2026-12-21" as "Montag, 21. Dezember" */
function formatDay(string $date): string {
    $weekdays = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
    $months = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    [$year, $month, $day] = array_map('intval', explode('-', $date));
    return $weekdays[(int)date('w', mktime(12, 0, 0, $month, $day, $year))] . ", $day. " . $months[$month - 1];
}

// Group by local day. Pilots of a shared simulator session (battery number 0) become one entry.
$days = [];
while ($flight = $flights->fetchArray(SQLITE3_ASSOC)) {
    $day = toLocalTime($flight['flight_date'], 'Y-m-d');
    $key = $flight['battery_number'] === 0
        ? implode('|', ['sim', $flight['drone_name'], $flight['flight_date'], $flight['flight_end_date']])
        : 'flight' . $flight['flight_id'];
    $days[$day][$key][] = $flight;
}
$flightSeconds = function (array $flight): int {
    return $flight['flight_end_date'] ? max(0, strtotime($flight['flight_end_date'] . ' UTC') - strtotime($flight['flight_date'] . ' UTC')) : 0;
};
$current_year = (int)date('Y');
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flüge <?= $selected_year ?> - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/view_flights.css?v=<?php echo APP_VERSION; ?>">
    <script>
        window.isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
    </script>
    <script src="../js/view_flights.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <?php require_once __DIR__ . '/../includes/csrf.php'; ?>
    <main>
        <div class="page-title">
            <h1>Flüge <?= $selected_year ?></h1>
            <a class="btn btn-primary" href="add_flight.php"><?= icon('plus') ?>Flug nachtragen</a>
        </div>

        <div class="toolbar">
            <input type="search" class="search" id="flight-search" placeholder="Pilot, Drohne oder Ort suchen" aria-label="Flüge durchsuchen" autocomplete="off">
            <form method="get" action="view_flights.php" class="actions" id="year-form">
                <select name="year" id="year" aria-label="Jahr" autocomplete="off">
                    <?php for ($year = max($current_year, $selected_year); $year >= 2024; $year--): ?>
                        <option value="<?= $year ?>" <?= $year === $selected_year ? 'selected' : '' ?>><?= $year ?></option>
                    <?php endfor; ?>
                </select>
                <noscript><button type="submit" class="btn">Anzeigen</button></noscript>
            </form>
        </div>

        <?php if (empty($days)): ?>
            <p class="card empty"><?= $selected_year ?> sind noch keine Flüge eingetragen.</p>
        <?php endif; ?>
        <p class="card empty" id="no-match" role="status" hidden>Kein Flug passt zu dieser Suche.</p>

        <?php foreach ($days as $day => $entries): ?>
            <?php $daySeconds = 0; foreach ($entries as $entry) { $daySeconds += $flightSeconds($entry[0]); } ?>
            <section class="card list flight-day">
                <h2 class="list-head"><span><?= formatDay($day) ?></span><span class="num day-total"><?= $daySeconds > 0 ? formatDuration($daySeconds) : '' ?></span></h2>
                <?php foreach ($entries as $entry): ?>
                    <?php
                    $flight = $entry[0];
                    $is_sim = $flight['battery_number'] === 0;
                    $pilots = implode(', ', array_column($entry, 'pilot_name'));
                    $end_day = $flight['flight_end_date'] ? toLocalTime($flight['flight_end_date'], 'Y-m-d') : null;
                    $has_map = $flight['latitude'] && $flight['longitude'];
                    $search = implode(' ', [$pilots, $flight['drone_name'], $flight['location_name'] ?? '', $flight['description'] ?? '']);
                    ?>
                    <div class="flight-row<?= $is_admin ? ' with-actions' : '' ?>" data-flight-id="<?= $flight['flight_id'] ?>" data-seconds="<?= $flightSeconds($flight) ?>" data-search="<?= htmlspecialchars($search) ?>">
                        <span class="num flight-time"><?= toLocalTime($flight['flight_date'], 'H:i') ?></span>
                        <strong class="flight-pilot"><?= htmlspecialchars($pilots) ?></strong>
                        <span class="flight-drone"><?= htmlspecialchars($flight['drone_name']) ?><?= $is_sim ? '' : ', ' . ($flight['battery_number'] === null ? 'Akku unbekannt' : 'Akku ' . htmlspecialchars($flight['battery_number'])) ?></span>
                        <div class="flight-place">
                            <?php if ($flight['location_name'] !== null): ?>
                                <div>
                                    <?= htmlspecialchars($flight['location_name']) ?>
                                    <?php if (trim($flight['description'] ?? '') !== ''): ?>
                                        <div class="hint"><?= htmlspecialchars($flight['description']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php elseif (!$is_sim): ?>
                                <span class="sub">Ohne Standort</span>
                            <?php endif; ?>
                            <?php if ($has_map): ?>
                                <a class="map-link" href="https://www.google.com/maps?q=<?= htmlspecialchars($flight['latitude'] . ',' . $flight['longitude']) ?>" target="_blank" rel="noopener noreferrer" title="Position <?= htmlspecialchars($flight['latitude'] . ', ' . $flight['longitude']) ?>" aria-label="Karte: <?= htmlspecialchars($flight['location_name'] ?? '') ?>">Karte</a>
                            <?php endif; ?>
                        </div>
                        <div class="flight-duration">
                            <?php if ($end_day === null): ?>
                                <span class="state state-air">In der Luft</span>
                            <?php else: ?>
                                <span class="num"><?= formatDuration($flightSeconds($flight)) ?></span>
                                <div class="hint">bis <?= toLocalTime($flight['flight_end_date'], $end_day === $day ? 'H:i' : 'd.m., H:i') ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if ($is_admin): ?>
                            <div class="flight-actions<?= count($entry) > 1 ? ' shared' : '' ?>">
                                <?php foreach ($entry as $single): ?>
                                    <?php $name = htmlspecialchars($single['pilot_name']); ?>
                                    <div class="actions">
                                        <?php if (count($entry) > 1): ?><span><?= $name ?></span><?php endif; ?>
                                        <button type="button" class="btn btn-small edit-flight-btn" aria-label="Bearbeiten: <?= $name ?>" data-flight-id="<?= $single['flight_id'] ?>" data-flight-end-date="<?= htmlspecialchars($single['flight_end_date'] ? toLocalTimeForInput($single['flight_end_date']) : '') ?>" data-battery-number="<?= htmlspecialchars($single['battery_number'] ?? '') ?>">Bearbeiten</button>
                                        <form method="post" action="view_flights.php" class="delete-form" onsubmit="return confirm('Flug wirklich löschen?');">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="delete_flight_id" value="<?= $single['flight_id'] ?>">
                                            <input type="hidden" name="year" value="<?= $selected_year ?>">
                                            <button type="submit" class="btn btn-small btn-danger" aria-label="Löschen: <?= $name ?>">Löschen</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </main>

    <!-- Edit dialog (admin only) -->
    <?php if ($is_admin): ?>
    <div id="editFlightModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="edit-flight-title">
        <form class="modal-content" id="editFlightForm" novalidate>
            <button type="button" class="modal-close" data-close-edit aria-label="Schließen">&times;</button>
            <h2 id="edit-flight-title">Flug bearbeiten</h2>
            <?php csrf_field(); ?>
            <input type="hidden" name="edit_flight_id" id="edit_flight_id">
            <div id="edit-error" class="error-message" role="alert" hidden></div>
            <div class="field">
                <label for="edit_flight_end_date">Ende</label>
                <input type="datetime-local" id="edit_flight_end_date" name="flight_end_date" required>
            </div>
            <div class="field" id="edit_battery_group">
                <label for="edit_battery_number">Akku-Nummer</label>
                <input type="number" id="edit_battery_number" name="battery_number" min="1" inputmode="numeric" required>
            </div>
            <button type="submit" class="btn btn-primary btn-big">Änderungen speichern</button>
            <button type="button" class="btn" data-close-edit>Abbrechen</button>
        </form>
    </div>
    <?php endif; ?>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
