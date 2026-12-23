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
require_once __DIR__ . '/../includes/annual_report.php';

$current_year = (int)date('Y');
$requested_year = isset($_GET['year']) ? validateInt($_GET['year']) : null;
$selected_year = null;
$years = [];
$report = null;
$previous = null;
$load_error = false;

try {
    $db = getDB();
    $years = getReportYears($db);
    if (in_array($requested_year, $years, true)) {
        $selected_year = $requested_year;
    } elseif ($years) {
        // The latest year that is not in the future: in January usually the last one
        $past_years = array_filter($years, function (int $year) use ($current_year): bool { return $year <= $current_year; });
        $selected_year = $past_years ? max($past_years) : min($years);
    }
    if ($selected_year !== null) {
        $report = getAnnualReport($db, $selected_year);
        if (in_array($selected_year - 1, $years, true)) {
            $previous = getAnnualReport($db, $selected_year - 1)['figures'];
        }
    }
} catch (Exception $e) {
    logError('Annual report error: ' . $e->getMessage());
    $load_error = true;
    $report = null;
}

$unit = trim($config['navigation_title'] ?? '');
$weekdays = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
$months = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

/** Table cell with number and duration of flights or events */
function countAndHours(array $sum): string {
    if ($sum['count'] === 0) {
        return '<span class="sub">0</span>';
    }
    return '<span>' . formatReportNumber($sum['count']) . ' <span class="hours">' . formatReportDuration($sum['seconds']) . '</span></span>';
}

/** Sum of several ['count' =>, 'seconds' =>] entries */
function addUp(array $sums): array {
    return ['count' => array_sum(array_column($sums, 'count')), 'seconds' => array_sum(array_column($sums, 'seconds'))];
}

/** "2025: 98 (+12)" */
function compareFigure(int $value, int $before, int $year, bool $is_duration): string {
    $format = $is_duration ? 'formatReportDuration' : 'formatReportNumber';
    // Compare what is shown: durations are cut to whole minutes
    $difference = $is_duration ? (intdiv($value, 60) - intdiv($before, 60)) * 60 : $value - $before;
    $change = $difference === 0 ? 'gleich' : ($difference > 0 ? '+' : '−') . $format(abs($difference));
    return $year . ': ' . $format($before) . ' (' . $change . ')';
}

$figure_labels = [
    'flights' => 'Flüge',
    'flight_seconds' => 'Flugstunden',
    'active_pilots' => 'Eingesetzte Piloten',
    'sim_seconds' => 'Simulatorzeit',
    'missions' => 'Einsätze',
    'mission_seconds' => 'Einsatzstunden',
    'duties' => 'Dienste',
    'duty_seconds' => 'Dienststunden',
    'admin_seconds' => 'Verwaltungsstunden',
    'manpower_seconds' => 'Personenstunden',
];
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php // Browsers suggest the title as name of the PDF file ?>
    <title>Jahresbericht<?= $selected_year ? ' ' . $selected_year : '' ?> - <?= htmlspecialchars($unit !== '' ? $unit : 'Flug- und Dienstbuch', ENT_QUOTES, 'UTF-8') ?></title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/annual_report.css?v=<?php echo APP_VERSION; ?>">
    <script src="../js/annual_report.js?v=<?php echo APP_VERSION; ?>" defer></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main class="report">
        <div class="report-head">
            <?php if ($hasLogo): ?><img src="<?= $basePath . htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>" alt=""><?php endif; ?>
            <div>
                <?php if ($unit !== ''): ?><p class="report-unit"><?= htmlspecialchars($unit, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <h1>Jahresbericht<?= $selected_year ? ' ' . $selected_year : '' ?></h1>
                <?php if ($report): ?><p class="sub">1. Januar bis 31. Dezember <?= $selected_year ?>, Stand <?= date('d.m.Y') ?></p><?php endif; ?>
            </div>
        </div>

        <?php if ($load_error): ?>
            <p class="error-message" role="alert">Der Jahresbericht konnte nicht geladen werden. Lade die Seite neu. Wenn das nicht hilft, sag deinem Admin Bescheid, die Ursache steht im Fehlerprotokoll.</p>
        <?php elseif (!$report): ?>
            <p class="card empty">Es gibt noch keine abgeschlossenen Flüge und keine Dienste. Sobald etwas eingetragen ist, findest du hier den Bericht.</p>
        <?php else: ?>
        <div class="toolbar report-controls">
            <form method="get" action="annual_report.php" class="actions" id="report-form">
                <label for="year">Jahr</label>
                <select name="year" id="year" autocomplete="off">
                    <?php foreach ($years as $year): ?>
                        <option value="<?= $year ?>"<?= $year === $selected_year ? ' selected' : '' ?>><?= $year ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="btn">Anzeigen</button></noscript>
            </form>
            <?php if ($report['events']): ?>
                <label class="check"><input type="checkbox" id="show-notes" name="notes" value="1" form="report-form" autocomplete="off"<?= !empty($_GET['notes']) ? ' checked' : '' ?>>Notizen der Dienste zeigen und drucken</label>
            <?php endif; ?>
            <button type="button" class="btn btn-primary" id="print-report"><?= icon('file') ?>Drucken oder als PDF speichern</button>
        </div>

        <?php if ($requested_year !== null && $requested_year !== $selected_year): ?>
            <p class="note report-controls" role="status">Für das gewünschte Jahr gibt es keine Daten. Du siehst <?= $selected_year ?>.</p>
        <?php endif; ?>
        <?php if ($report['open_flights'] > 0): ?>
            <p class="note note-air"><?= $report['open_flights'] === 1 ? '1 Flug ohne Ende zählt nicht mit. Er läuft noch oder die Landung' : $report['open_flights'] . ' Flüge ohne Ende zählen nicht mit. Sie laufen noch oder die Landung' ?> wurde nicht eingetragen.
                <a class="report-controls" href="view_flights.php?year=<?= $selected_year ?>">Flüge <?= $selected_year ?> ansehen</a></p>
        <?php endif; ?>

        <section aria-label="Kennzahlen">
            <dl class="figures">
                <?php foreach ($figure_labels as $key => $label): $is_duration = substr($key, -7) === 'seconds'; $value = $report['figures'][$key]; ?>
                    <div class="card">
                        <dt><?= $label ?></dt>
                        <dd class="num"><?= $is_duration ? formatReportDuration($value) : formatReportNumber($value) ?></dd>
                        <?php if ($previous): ?><dd class="hint"><?= compareFigure($value, $previous[$key], $selected_year - 1, $is_duration) ?></dd><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php if ($previous && $selected_year === $current_year): ?>
                <p class="hint"><?= $selected_year ?> läuft noch, verglichen wird mit dem ganzen Jahr <?= $selected_year - 1 ?>.</p>
            <?php endif; ?>
        </section>

        <section class="card" aria-labelledby="months-title">
            <h2 class="list-head" id="months-title">Verlauf im Jahr</h2>
            <?php $most_flights = max(1, max(array_column($report['months'], 'flights'))); ?>
            <table class="months">
                <thead>
                    <tr><th scope="col">Monat</th><th scope="col">Flüge</th><th scope="col">Flugzeit</th><th scope="col">Einsätze</th><th scope="col">Dienste</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($report['months'] as $number => $month): ?>
                        <tr>
                            <th scope="row"><?= preg_replace('/^(.{3})(.+)$/u', '$1<span class="month-rest">$2</span>', $months[$number]) ?></th>
                            <td><span class="bar"><i style="width: <?= round($month['flights'] / $most_flights * 100, 1) ?>%"></i><b class="num"><?= $month['flights'] ?></b></span></td>
                            <td class="num"><?= formatReportDuration($month['seconds']) ?></td>
                            <td class="num"><?= $month['events'][2] ?></td>
                            <td class="num"><?= $month['events'][1] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <div class="grid report-pair">
            <section class="card" aria-labelledby="drones-title">
                <h2 class="list-head" id="drones-title">Drohnen</h2>
                <?php if (!$report['drones']): ?>
                    <p class="empty">Keine abgeschlossenen Flüge in diesem Jahr.</p>
                <?php else: ?>
                    <table class="numbers">
                        <thead>
                            <tr><th scope="col">Drohne</th><th scope="col">Flüge</th><th scope="col">Flugzeit</th><th scope="col">Akkus</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report['drones'] as $drone): ?>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($drone['name'], ENT_QUOTES, 'UTF-8') ?></th>
                                    <td class="num"><?= formatReportNumber($drone['flights']['count']) ?></td>
                                    <td class="num"><?= formatReportDuration($drone['flights']['seconds']) ?></td>
                                    <td class="num"><?= count($drone['batteries']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="card" aria-labelledby="purposes-title">
                <h2 class="list-head" id="purposes-title">Einsatz und Übung</h2>
                <table class="numbers">
                    <thead>
                        <tr><th scope="col">Standort</th><th scope="col">Flüge</th><th scope="col">Flugzeit</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (['mission' => 'Einsatz', 'training' => 'Übung', 'none' => 'Ohne Standort'] as $key => $label): ?>
                            <tr>
                                <th scope="row"><?= $label ?></th>
                                <td class="num"><?= formatReportNumber($report['purposes'][$key]['count']) ?></td>
                                <td class="num"><?= formatReportDuration($report['purposes'][$key]['seconds']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </div>

        <section class="card" aria-labelledby="pilots-title">
            <h2 class="list-head" id="pilots-title">Piloten</h2>
            <?php if (!$report['pilots']): ?>
                <p class="empty">Bei den Diensten dieses Jahres sind keine Teilnehmer eingetragen.</p>
            <?php else: ?>
                <div class="table-wrap">
                <table class="cards numbers pilots">
                    <thead>
                        <tr><th scope="col">Pilot</th><th scope="col">Flüge</th><th scope="col">Simulator</th><th scope="col">Einsätze</th><th scope="col">Dienste</th><th scope="col">Verwaltung</th></tr>
                    </thead>
                    <?php
                    $pilot_columns = function (array $row): string {
                        return '<td class="num" data-label="Flüge">' . countAndHours($row['flights']) . '</td>'
                            . '<td class="num" data-label="Simulator">' . ($row['sim']['count'] ? formatReportDuration($row['sim']['seconds']) : '<span class="sub">0</span>') . '</td>'
                            . '<td class="num" data-label="Einsätze">' . countAndHours($row['events'][2]) . '</td>'
                            . '<td class="num" data-label="Dienste">' . countAndHours($row['events'][1]) . '</td>'
                            . '<td class="num" data-label="Verwaltung">' . countAndHours($row['events'][3]) . '</td>';
                    };
                    $pilot_events = array_column($report['pilots'], 'events');
                    $pilot_sum = [
                        'flights' => addUp(array_column($report['pilots'], 'flights')),
                        'sim' => addUp(array_column($report['pilots'], 'sim')),
                        'events' => [1 => addUp(array_column($pilot_events, 1)), 2 => addUp(array_column($pilot_events, 2)), 3 => addUp(array_column($pilot_events, 3))],
                    ];
                    ?>
                    <tbody>
                        <?php foreach ($report['pilots'] as $pilot): ?>
                            <tr><td><strong><?= htmlspecialchars($pilot['name'], ENT_QUOTES, 'UTF-8') ?></strong></td><?= $pilot_columns($pilot) ?></tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td><strong>Summe</strong></td><?= $pilot_columns($pilot_sum) ?></tr>
                    </tfoot>
                </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="card" aria-labelledby="events-title">
            <h2 class="list-head" id="events-title">Einsätze und Dienste</h2>
            <?php if (!$report['events']): ?>
                <p class="empty">In diesem Jahr ist kein Dienst eingetragen.</p>
            <?php else: ?>
                <table class="cards events">
                    <thead>
                        <tr><th scope="col">Datum</th><th scope="col">Typ</th><th scope="col">Dauer</th><th scope="col">Teilnehmer</th><th scope="col" data-note hidden>Notiz</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['events'] as $event): ?>
                            <tr>
                                <td><strong><?= $weekdays[(int)toLocalTime($event['event_start_date'], 'w')] ?> <?= toLocalTime($event['event_start_date'], 'd.m.Y') ?></strong></td>
                                <td data-label="Typ"><?= REPORT_EVENT_TYPES[$event['type_id']] ?? 'Unbekannt' ?></td>
                                <td class="num" data-label="Dauer"><?= formatReportDuration($event['seconds']) ?></td>
                                <td class="num" data-label="Teilnehmer"><?= $event['attendees'] ?></td>
                                <td class="event-note" data-note hidden><?= htmlspecialchars($event['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <section class="report-hints" aria-labelledby="hints-title">
            <h2 id="hints-title">So wird gezählt</h2>
            <ul class="hint">
                <li>Flüge und Dienste gehören zu dem Jahr, in dem sie beginnen.</li>
                <li>Eingesetzte Piloten haben im Jahr mindestens einen Flug.</li>
                <li>Ob ein Flug zu Einsatz oder Übung zählt, steht beim Standort.</li>
                <li>Bei den Piloten stehen Teilnahmen mit ihren Stunden. Die Stunden bei Einsätzen, Diensten und Verwaltung ergeben zusammen die Personenstunden.</li>
                <?php if ($report['sim']['count'] > 0): ?>
                    <li>Simulatorzeit ist nicht in Flügen und Flugzeit enthalten. Üben mehrere Piloten gemeinsam, zählt die Zeit in der Tabelle bei jedem, in den Kennzahlen nur einmal.</li>
                <?php endif; ?>
                <li>Zeiten stehen in Stunden und Minuten, 3:30 h sind 3,50 Stunden im Dienstbuch. Sekunden fallen weg, deshalb können Summen um wenige Minuten abweichen.</li>
            </ul>
        </section>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
