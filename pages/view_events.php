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
require_once __DIR__ . '/../includes/api_helpers.php';
$dbPath = getDatabasePath();
$db = new SQLite3($dbPath);
$db->busyTimeout(5000);

// Check if user has admin privileges
$is_admin = isAdmin();

// Get the selected year, default to the current year
// (the edit and delete forms send it with POST)
$selected_year = intval($_POST['year'] ?? $_GET['year'] ?? date('Y'));
[$year_start_utc, $year_end_utc] = getYearRangeUTC($selected_year);

// Handle event deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event_id'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    
    if (!$is_admin) {
        http_response_code(403);
        die('Dafür musst du als Admin angemeldet sein.');
    }
    
    $event_id = intval($_POST['delete_event_id']);
    
    // Delete pilot_events associations first
    $stmt = $db->prepare("DELETE FROM pilot_events WHERE event_id = :event_id");
    $stmt->bindValue(':event_id', $event_id, SQLITE3_INTEGER);
    $stmt->execute();
    
    // Delete the event
    $stmt = $db->prepare("DELETE FROM events WHERE id = :event_id");
    $stmt->bindValue(':event_id', $event_id, SQLITE3_INTEGER);
    $stmt->execute();
    
    header("Location: view_events.php?year=$selected_year");
    exit();
}

// Handle event update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_event_id'])) {
    require_once __DIR__ . '/../includes/csrf.php';
    verify_csrf();
    
    if (!$is_admin) {
        http_response_code(403);
        die('Dafür musst du als Admin angemeldet sein.');
    }
    
    $event_id = intval($_POST['edit_event_id']);
    $event_start_date = $_POST['event_start_date'];
    $event_end_date = $_POST['event_end_date'];
    $type_id = intval($_POST['type_id']);
    $notes = trim($_POST['notes']);
    $pilot_ids = isset($_POST['pilot_ids']) ? $_POST['pilot_ids'] : [];
    
    if (empty($event_start_date) || empty($event_end_date) || empty($type_id) || empty($notes)) {
        $error_message = 'Bitte fülle alle Felder aus.';
    } elseif (!in_array($type_id, [1, 2, 3])) {
        $error_message = 'Bitte wähle einen Typ aus.';
    } elseif (strtotime($event_end_date) <= strtotime($event_start_date)) {
        $error_message = 'Das Ende muss nach dem Beginn liegen.';
    } elseif (empty($pilot_ids)) {
        $error_message = 'Bitte wähle mindestens einen Teilnehmer aus.';
    } else {
        // Pilots who are already assigned may stay, even if they were disabled later
        $assigned_ids = [];
        $stmt = $db->prepare('SELECT pilot_id FROM pilot_events WHERE event_id = :event_id');
        $stmt->bindValue(':event_id', $event_id, SQLITE3_INTEGER);
        $assigned_result = $stmt->execute();
        while ($row = $assigned_result->fetchArray(SQLITE3_ASSOC)) {
            $assigned_ids[] = (int)$row['pilot_id'];
        }
        
        $blockedDisabled = false;
        foreach ($pilot_ids as $pilot_id) {
            $pid = intval($pilot_id);
            if ($pid > 0 && !in_array($pid, $assigned_ids, true) && isPilotDisabled($db, $pid)) {
                $blockedDisabled = true;
                break;
            }
        }
        if ($blockedDisabled) {
            $error_message = 'Deaktivierte Piloten kannst du nicht als Teilnehmer eintragen.';
        } else {
            $event_start_date_utc = toUTC($event_start_date);
            $event_end_date_utc = toUTC($event_end_date);
            
            // Update the event
            $stmt = $db->prepare('UPDATE events SET event_start_date = :event_start_date, event_end_date = :event_end_date, type_id = :type_id, notes = :notes WHERE id = :event_id');
            $stmt->bindValue(':event_start_date', $event_start_date_utc, SQLITE3_TEXT);
            $stmt->bindValue(':event_end_date', $event_end_date_utc, SQLITE3_TEXT);
            $stmt->bindValue(':type_id', $type_id, SQLITE3_INTEGER);
            $stmt->bindValue(':notes', $notes, SQLITE3_TEXT);
            $stmt->bindValue(':event_id', $event_id, SQLITE3_INTEGER);
            $stmt->execute();
            
            // Delete existing pilot_events associations
            $stmt = $db->prepare('DELETE FROM pilot_events WHERE event_id = :event_id');
            $stmt->bindValue(':event_id', $event_id, SQLITE3_INTEGER);
            $stmt->execute();
            
            // Insert new pilot_events associations
            foreach ($pilot_ids as $pilot_id) {
                $stmt = $db->prepare('INSERT INTO pilot_events (event_id, pilot_id) VALUES (:event_id, :pilot_id)');
                $stmt->bindValue(':event_id', $event_id, SQLITE3_INTEGER);
                $stmt->bindValue(':pilot_id', intval($pilot_id), SQLITE3_INTEGER);
                $stmt->execute();
            }
            
            header("Location: view_events.php?year=$selected_year");
            exit();
        }
    }
}

// Fetch events with their related data
$query = "
    SELECT 
        e.id,
        e.event_start_date,
        e.event_end_date,
        e.type_id,
        e.notes,
        GROUP_CONCAT(p.id, ',') AS attendee_ids
    FROM events e
    LEFT JOIN pilot_events ea ON e.id = ea.event_id
    LEFT JOIN pilots p ON ea.pilot_id = p.id
    WHERE e.event_start_date >= :year_start AND e.event_start_date < :year_end
    GROUP BY e.id
    ORDER BY e.event_start_date DESC
";
$stmt = $db->prepare($query);
$stmt->bindValue(':year_start', $year_start_utc, SQLITE3_TEXT);
$stmt->bindValue(':year_end', $year_end_utc, SQLITE3_TEXT);
$events_result = $stmt->execute();

// Store events in array so we can iterate multiple times
$events_array = [];
while ($event = $events_result->fetchArray(SQLITE3_ASSOC)) {
    $events_array[] = $event;
}

// Fetch all pilots for the edit form
$pilots_stmt = $db->prepare('SELECT * FROM pilots ORDER BY name');
$all_pilots = $pilots_stmt->execute();
$pilots_array = [];
while ($pilot = $all_pilots->fetchArray(SQLITE3_ASSOC)) {
    $pilots_array[] = $pilot;
}
$pilot_names = array_column($pilots_array, 'name', 'id');

// Fetch event counts for overview
$overview_query = "
    SELECT 
        type_id,
        COUNT(*) AS event_count
    FROM events
    WHERE event_start_date >= :year_start AND event_start_date < :year_end
    GROUP BY type_id
";
$overview_stmt = $db->prepare($overview_query);
$overview_stmt->bindValue(':year_start', $year_start_utc, SQLITE3_TEXT);
$overview_stmt->bindValue(':year_end', $year_end_utc, SQLITE3_TEXT);
$overview_result = $overview_stmt->execute();

// Fetch total event hours and manpower hours by type_id
$time_query = "
    SELECT 
        e.type_id,
        SUM((JULIANDAY(e.event_end_date) - JULIANDAY(e.event_start_date)) * 24) AS total_event_hours,
        SUM(
            (JULIANDAY(e.event_end_date) - JULIANDAY(e.event_start_date)) * 24 * 
            (SELECT COUNT(*) FROM pilot_events pe WHERE pe.event_id = e.id)
        ) AS total_manpower_hours
    FROM events e
    WHERE e.event_start_date >= :year_start AND e.event_start_date < :year_end
    GROUP BY e.type_id
";
$time_stmt = $db->prepare($time_query);
$time_stmt->bindValue(':year_start', $year_start_utc, SQLITE3_TEXT);
$time_stmt->bindValue(':year_end', $year_end_utc, SQLITE3_TEXT);
$time_result = $time_stmt->execute();

// Build arrays for overview and time data
$overview_data = [];
while ($row = $overview_result->fetchArray(SQLITE3_ASSOC)) {
    $overview_data[$row['type_id']] = $row['event_count'];
}

$time_data = [];
while ($row = $time_result->fetchArray(SQLITE3_ASSOC)) {
    $time_data[$row['type_id']] = [
        'total_event_hours' => round($row['total_event_hours'], 2),
        'total_manpower_hours' => round($row['total_manpower_hours'], 2)
    ];
}

// Duration between two UTC datetime strings: "21 min" or "1:32 h"
function formatDuration(string $start_date_utc, string $end_date_utc): string {
    $minutes = intdiv(strtotime($end_date_utc . ' UTC') - strtotime($start_date_utc . ' UTC'), 60);
    return $minutes < 60 ? $minutes . ' min' : sprintf('%d:%02d h', intdiv($minutes, 60), $minutes % 60);
}

function formatHours(float $hours): string {
    return number_format($hours, 2, ',', '.');
}

// Data for the edit dialog, for use in an HTML attribute
function dialogData(array $data): string {
    return htmlspecialchars(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8');
}

$types = [1 => 'Dienst', 2 => 'Einsatz', 3 => 'Verwaltung'];
$weekdays = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
$months = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

$events_by_month = [];
foreach ($events_array as $event) {
    $events_by_month[(int)toLocalTime($event['event_start_date'], 'n')][] = $event;
}

// Years with events, plus the current and the selected one
$row = $db->query("SELECT MIN(event_start_date) AS min_date, MAX(event_start_date) AS max_date FROM events")->fetchArray(SQLITE3_ASSOC);
$min_year = (int)($row['min_date'] ? toLocalTime($row['min_date'], 'Y') : date('Y'));
$max_year = max((int)date('Y'), (int)($row['max_date'] ? toLocalTime($row['max_date'], 'Y') : 0));
$years = range($max_year, $min_year);
if (!in_array($selected_year, $years, true)) {
    $years[] = $selected_year;
    rsort($years);
}

// After a rejected edit the dialog opens again with the entered values
$rejected_edit = !isset($error_message) ? null : [
    'id' => $event_id,
    'event_start_date' => $event_start_date,
    'event_end_date' => $event_end_date,
    'type_id' => $type_id,
    'notes' => $notes,
    'pilot_ids' => array_map('intval', (array)$pilot_ids),
    'error' => $error_message
];

require_once __DIR__ . '/../includes/csrf.php';
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dienstbuch - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/view_events.css?v=<?php echo APP_VERSION; ?>">
    <script src="../js/view_events.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <h1>Dienstbuch</h1>
            <a class="btn btn-primary" href="add_events.php"><?= icon('plus') ?>Dienst anlegen</a>
        </div>

        <form method="get" action="view_events.php" class="toolbar">
            <label for="year">Jahr</label>
            <select name="year" id="year" autocomplete="off">
                <?php foreach ($years as $year): ?>
                    <option value="<?= $year ?>"<?= $year === $selected_year ? ' selected' : '' ?>><?= $year ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn">Anzeigen</button></noscript>
            <?php if ($events_array): ?>
                <a class="btn" href="annual_report.php?year=<?= $selected_year ?>">Jahresbericht <?= $selected_year ?></a>
            <?php endif; ?>
        </form>

        <section class="card year-summary" aria-label="Jahresübersicht <?= $selected_year ?>">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Typ</th>
                        <th scope="col">Anzahl</th>
                        <th scope="col">Gesamt&shy;stunden</th>
                        <th scope="col">Personen&shy;stunden</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $total_event_sum = 0;
                    $total_manpower_sum = 0;
                    foreach ($types as $id => $label):
                        $event_hours = $time_data[$id]['total_event_hours'] ?? 0;
                        $manpower_hours = $time_data[$id]['total_manpower_hours'] ?? 0;
                        $total_event_sum += $event_hours;
                        $total_manpower_sum += $manpower_hours;
                    ?>
                        <tr>
                            <th scope="row"><?= $label ?></th>
                            <td class="num"><?= $overview_data[$id] ?? 0 ?></td>
                            <td class="num"><?= formatHours($event_hours) ?></td>
                            <td class="num"><?= formatHours($manpower_hours) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row">Summe</th>
                        <td class="num"><?= array_sum($overview_data) ?></td>
                        <td class="num"><?= formatHours($total_event_sum) ?></td>
                        <td class="num"><?= formatHours($total_manpower_sum) ?></td>
                    </tr>
                </tfoot>
            </table>
        </section>

        <section class="card" aria-label="Dienste <?= $selected_year ?>">
            <?php if (!$events_array): ?>
                <p class="empty">Für <?= $selected_year ?> ist noch kein Dienst eingetragen.</p>
            <?php endif; ?>
            <?php foreach ($events_by_month as $month => $month_events): ?>
                <h2 class="list-head"><span><?= $months[$month] ?></span><span class="sub"><?= count($month_events) ?></span></h2>
                <div class="list">
                <?php foreach ($month_events as $event):
                    $day = toLocalTime($event['event_start_date'], 'd.m.Y');
                    $end_day = toLocalTime($event['event_end_date'], 'd.m.Y');
                    $attendee_ids = $event['attendee_ids'] ? array_map('intval', explode(',', $event['attendee_ids'])) : [];
                    $attendees = array_map(function ($id) use ($pilot_names) { return $pilot_names[$id] ?? 'Unbekannt'; }, $attendee_ids);
                    sort($attendees, SORT_NATURAL | SORT_FLAG_CASE);
                    $count = count($attendees);
                ?>
                    <article class="row event-row" data-event-id="<?= $event['id'] ?>">
                        <div>
                            <strong><?= $weekdays[(int)toLocalTime($event['event_start_date'], 'w')] ?> <?= $day ?></strong>
                            <div class="sub"><?= toLocalTime($event['event_start_date'], 'H:i') ?> bis <?= $end_day !== $day ? $end_day . ', ' : '' ?><?= toLocalTime($event['event_end_date'], 'H:i') ?> Uhr</div>
                            <div class="num event-duration"><?= formatDuration($event['event_start_date'], $event['event_end_date']) ?></div>
                        </div>
                        <div class="event-text">
                            <span class="state"><?= $types[$event['type_id']] ?? 'Unbekannt' ?></span>
                            <p class="event-notes"><?= htmlspecialchars($event['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if ($count): ?>
                                <details>
                                    <summary><?= $count ?> Teilnehmer</summary>
                                    <p><?= htmlspecialchars(implode(', ', $attendees), ENT_QUOTES, 'UTF-8') ?></p>
                                </details>
                            <?php else: ?>
                                <p class="sub">Keine Teilnehmer</p>
                            <?php endif; ?>
                        </div>
                        <?php if ($is_admin): ?>
                            <div class="actions">
                                <button type="button" class="btn btn-small" aria-label="Bearbeiten: Dienst vom <?= $day ?>" data-edit-event="<?= dialogData([
                                    'id' => $event['id'],
                                    'event_start_date' => toLocalTimeForInput($event['event_start_date']),
                                    'event_end_date' => toLocalTimeForInput($event['event_end_date']),
                                    'type_id' => $event['type_id'],
                                    'notes' => $event['notes'],
                                    'pilot_ids' => $attendee_ids
                                ]) ?>">Bearbeiten</button>
                                <form method="post" action="view_events.php" class="delete-form" onsubmit="return confirm('Diesen Dienst wirklich löschen? Das lässt sich nicht rückgängig machen.');">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="delete_event_id" value="<?= $event['id'] ?>">
                                    <input type="hidden" name="year" value="<?= $selected_year ?>">
                                    <button type="submit" class="btn btn-small btn-danger" aria-label="Löschen: Dienst vom <?= $day ?>">Löschen</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </section>
    </main>

    <?php if ($is_admin): ?>
    <div id="editEventModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="edit-event-title"<?= $rejected_edit ? ' data-rejected="' . dialogData($rejected_edit) . '"' : '' ?>>
        <form id="editEventForm" class="modal-content" method="post" action="view_events.php" novalidate>
            <button type="button" class="modal-close" data-close-edit aria-label="Schließen">&times;</button>
            <h2 id="edit-event-title">Dienst bearbeiten</h2>
            <?php csrf_field(); ?>
            <input type="hidden" name="edit_event_id" id="edit_event_id">
            <input type="hidden" name="year" value="<?= $selected_year ?>">
            <div class="cols">
                <div class="field">
                    <label for="edit_event_start_date">Beginn</label>
                    <input type="datetime-local" id="edit_event_start_date" name="event_start_date" required>
                </div>
                <div class="field">
                    <label for="edit_event_end_date">Ende</label>
                    <input type="datetime-local" id="edit_event_end_date" name="event_end_date" required>
                </div>
            </div>
            <div class="field">
                <label for="edit_type_id">Typ</label>
                <select name="type_id" id="edit_type_id" required>
                    <option value="">Bitte wählen</option>
                    <?php foreach ($types as $id => $label): ?>
                        <option value="<?= $id ?>"><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="edit_notes">Notizen</label>
                <textarea id="edit_notes" name="notes" rows="4" required></textarea>
            </div>
            <div class="field" role="group" aria-labelledby="edit-pilots-label">
                <span class="label" id="edit-pilots-label">Teilnehmer</span>
                <div class="chips">
                    <?php foreach ($pilots_array as $pilot): ?>
                        <label class="chip"<?= !empty($pilot['disabled']) ? ' data-disabled-pilot' : '' ?>><input type="checkbox" id="edit_pilot_<?= $pilot['id'] ?>" name="pilot_ids[]" value="<?= $pilot['id'] ?>"><span><?= htmlspecialchars($pilot['name'], ENT_QUOTES, 'UTF-8') ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div id="edit-error" class="error-message" role="alert" hidden></div>
            <button type="submit" class="btn btn-primary btn-big">Änderungen speichern</button>
            <button type="button" class="btn" data-close-edit>Abbrechen</button>
        </form>
    </div>
    <?php endif; ?>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
