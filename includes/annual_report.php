<?php
/**
 * Annual report: all numbers of one calendar year (used by pages/annual_report.php)
 * A flight or event belongs to the year in which it starts, in local time, like in
 * view_flights.php and view_events.php. All durations are in seconds.
 */
require_once __DIR__ . '/utils.php';

const REPORT_EVENT_TYPES = [1 => 'Dienst', 2 => 'Einsatz', 3 => 'Verwaltung'];

/**
 * Local years with at least one finished flight or one event
 * @return int[] Newest first
 */
function getReportYears(SQLite3 $db): array {
    $result = $db->query("
        SELECT DISTINCT CAST(strftime('%Y', flight_date) AS INTEGER) AS y FROM flights WHERE flight_end_date > ''
        UNION
        SELECT DISTINCT CAST(strftime('%Y', event_start_date) AS INTEGER) FROM events
    ");
    $candidates = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        // Around New Year the local year differs from the UTC year
        foreach ([$row['y'] - 1, $row['y'], $row['y'] + 1] as $year) {
            $candidates[$year] = true;
        }
    }
    $stmt = $db->prepare("
        SELECT EXISTS (SELECT 1 FROM flights WHERE flight_end_date > '' AND flight_date >= :year_start AND flight_date < :year_end)
            OR EXISTS (SELECT 1 FROM events WHERE event_start_date >= :year_start AND event_start_date < :year_end)
    ");
    $years = [];
    foreach (array_keys($candidates) as $year) {
        if ($year < 1 || $year > 9998) {
            continue;
        }
        if (reportQuery($stmt, $year)->fetchArray(SQLITE3_NUM)[0]) {
            $years[] = $year;
        }
    }
    rsort($years);
    return $years;
}

/**
 * Run a statement with :year_start and :year_end for a local calendar year
 */
function reportQuery(SQLite3Stmt $stmt, int $year): SQLite3Result {
    [$start, $end] = getYearRangeUTC($year);
    $stmt->bindValue(':year_start', $start, SQLITE3_TEXT);
    $stmt->bindValue(':year_end', $end, SQLITE3_TEXT);
    return $stmt->execute();
}

function reportSeconds(string $start_utc, string $end_utc): int {
    return max(0, strtotime($end_utc . ' UTC') - strtotime($start_utc . ' UTC'));
}

/**
 * Calculate the report of one year
 * @return array figures, pilots, drones, purposes, months, events, open_flights, sim
 */
function getAnnualReport(SQLite3 $db, int $year): array {
    $none = ['count' => 0, 'seconds' => 0];
    $flights_total = $none;
    $sim = $none;
    $open_flights = 0;
    $pilots = [];
    $drones = [];
    $purposes = ['mission' => $none, 'training' => $none, 'none' => $none];
    $months = array_fill(1, 12, ['flights' => 0, 'seconds' => 0, 'events' => [1 => 0, 2 => 0, 3 => 0]]);
    $events_total = [1 => $none, 2 => $none, 3 => $none];
    $manpower_seconds = 0;

    $add = function (array &$sum, int $seconds): void {
        $sum['count']++;
        $sum['seconds'] += $seconds;
    };
    $pilot_row = function (int $id, string $name) use (&$pilots, $none): void {
        $pilots[$id] = $pilots[$id] ?? ['name' => $name, 'flights' => $none, 'sim' => $none, 'events' => [1 => $none, 2 => $none, 3 => $none]];
    };

    // Same joins as in view_flights.php. Disabled pilots are included on purpose.
    $stmt = $db->prepare("
        SELECT f.id, f.pilot_id, p.name AS pilot_name, f.drone_id, d.drone_name, f.flight_date, f.flight_end_date,
            f.battery_number, l.id AS location_id, l.training
        FROM flights f
        JOIN pilots p ON f.pilot_id = p.id
        JOIN drones d ON f.drone_id = d.id
        LEFT JOIN flight_locations l ON f.flight_location_id = l.id
        WHERE f.flight_date >= :year_start AND f.flight_date < :year_end
    ");
    $result = reportQuery($stmt, $year);
    $sim_sessions = [];
    while ($flight = $result->fetchArray(SQLITE3_ASSOC)) {
        if (!$flight['flight_end_date']) {
            $open_flights++;
            continue;
        }
        $seconds = reportSeconds($flight['flight_date'], $flight['flight_end_date']);
        $pilot_id = $flight['pilot_id'];
        $pilot_row($pilot_id, $flight['pilot_name']);

        // Before the simulator page existed, its hours were normal flights of the drone "Simulator"
        if ($flight['battery_number'] === 0 || strcasecmp(trim($flight['drone_name']), 'Simulator') === 0) {
            $add($pilots[$pilot_id]['sim'], $seconds);
            // A shared session has one row per pilot, count it only once (as in battery_overview.php)
            $key = $flight['battery_number'] === 0
                ? implode('|', [$flight['drone_id'], $flight['flight_date'], $flight['flight_end_date']])
                : $flight['id'];
            if (!isset($sim_sessions[$key])) {
                $sim_sessions[$key] = true;
                $add($sim, $seconds);
            }
            continue;
        }

        $add($flights_total, $seconds);
        $add($pilots[$pilot_id]['flights'], $seconds);
        $drone_id = $flight['drone_id'];
        $drones[$drone_id] = $drones[$drone_id] ?? ['name' => $flight['drone_name'], 'flights' => $none, 'batteries' => []];
        $add($drones[$drone_id]['flights'], $seconds);
        if ($flight['battery_number'] > 0) {
            $drones[$drone_id]['batteries'][$flight['battery_number']] = true;
        }
        $add($purposes[$flight['location_id'] === null ? 'none' : ($flight['training'] ? 'training' : 'mission')], $seconds);
        $month = (int)toLocalTime($flight['flight_date'], 'n');
        $months[$month]['flights']++;
        $months[$month]['seconds'] += $seconds;
    }

    $stmt = $db->prepare("
        SELECT e.id, e.event_start_date, e.event_end_date, e.type_id, e.notes,
            (SELECT COUNT(*) FROM pilot_events pe WHERE pe.event_id = e.id) AS attendees
        FROM events e
        WHERE e.event_start_date >= :year_start AND e.event_start_date < :year_end
        ORDER BY e.event_start_date, e.id
    ");
    $result = reportQuery($stmt, $year);
    $events = [];
    while ($event = $result->fetchArray(SQLITE3_ASSOC)) {
        $event['seconds'] = reportSeconds($event['event_start_date'], $event['event_end_date']);
        $events[] = $event;
        if (!isset($events_total[$event['type_id']])) {
            continue;
        }
        $add($events_total[$event['type_id']], $event['seconds']);
        $manpower_seconds += $event['seconds'] * $event['attendees'];
        $months[(int)toLocalTime($event['event_start_date'], 'n')]['events'][$event['type_id']]++;
    }

    $stmt = $db->prepare("
        SELECT p.id, p.name, e.type_id, e.event_start_date, e.event_end_date
        FROM events e
        JOIN pilot_events pe ON pe.event_id = e.id
        JOIN pilots p ON pe.pilot_id = p.id
        WHERE e.event_start_date >= :year_start AND e.event_start_date < :year_end AND e.type_id IN (1, 2, 3)
    ");
    $result = reportQuery($stmt, $year);
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $pilot_row($row['id'], $row['name']);
        $add($pilots[$row['id']]['events'][$row['type_id']], reportSeconds($row['event_start_date'], $row['event_end_date']));
    }

    $by_name = function (array $a, array $b): int {
        return strnatcasecmp($a['name'], $b['name']);
    };
    uasort($pilots, $by_name);
    uasort($drones, $by_name);

    return [
        'figures' => [
            'flights' => $flights_total['count'],
            'flight_seconds' => $flights_total['seconds'],
            'active_pilots' => count(array_filter($pilots, function (array $pilot): bool { return $pilot['flights']['count'] > 0; })),
            'missions' => $events_total[2]['count'],
            'mission_seconds' => $events_total[2]['seconds'],
            'duties' => $events_total[1]['count'],
            'duty_seconds' => $events_total[1]['seconds'],
            'admin_seconds' => $events_total[3]['seconds'],
            'manpower_seconds' => $manpower_seconds,
            'sim_seconds' => $sim['seconds'],
        ],
        'pilots' => $pilots,
        'drones' => $drones,
        'purposes' => $purposes,
        'months' => $months,
        'events' => $events,
        'open_flights' => $open_flights,
        'sim' => $sim,
    ];
}

/** Seconds as "21 min" or "1:32 h" (same rule as in view_flights.php), with a no-break space */
function formatReportDuration(int $seconds): string {
    $minutes = intdiv(max(0, $seconds), 60);
    return $minutes < 60 ? "$minutes\u{A0}min" : sprintf("%s:%02d\u{A0}h", number_format(intdiv($minutes, 60), 0, ',', '.'), $minutes % 60);
}

function formatReportNumber(int $number): string {
    return number_format($number, 0, ',', '.');
}
