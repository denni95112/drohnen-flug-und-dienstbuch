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
$dbPath = getDatabasePath();
$db = new SQLite3($dbPath);
$db->busyTimeout(5000);

$stmt = $db->prepare("SELECT id, drone_name FROM drones ORDER BY id ASC");
$drone_result = $stmt->execute();

$drones = [];
while ($row = $drone_result->fetchArray(SQLITE3_ASSOC)) {
    $drones[$row['id']] = [
        'id' => $row['id'],
        'name' => $row['drone_name'],
        'batteries' => [],
        'total_flight_time' => 0
    ];
}

$stmt = $db->prepare("
    SELECT 
        f.drone_id,
        f.battery_number,
        COUNT(f.id) AS usage_count
    FROM flights f
    WHERE f.battery_number > 0
    GROUP BY f.drone_id, f.battery_number
");
$battery_result = $stmt->execute();

while ($row = $battery_result->fetchArray(SQLITE3_ASSOC)) {
    if (isset($drones[$row['drone_id']])) {
        $drones[$row['drone_id']]['batteries'][] = [
            'battery_number' => $row['battery_number'],
            'usage_count' => $row['usage_count']
        ];
    }
}

// Shared simulator sessions (battery_number 0) have one row per pilot, count them only once
$stmt = $db->prepare("
    SELECT 
        f.drone_id,
        SUM(
            strftime('%s', f.flight_end_date) - strftime('%s', f.flight_date)
        ) AS total_seconds
    FROM (
        SELECT DISTINCT
            drone_id,
            flight_date,
            flight_end_date,
            CASE WHEN battery_number = 0 THEN 0 ELSE id END AS session_id
        FROM flights
    ) f
    WHERE f.flight_end_date IS NOT NULL
    GROUP BY f.drone_id
");
$time_result = $stmt->execute();

while ($row = $time_result->fetchArray(SQLITE3_ASSOC)) {
    if (isset($drones[$row['drone_id']])) {
        $drones[$row['drone_id']]['total_flight_time'] = (int)$row['total_seconds'];
    }
}

/** Seconds as "21 min" or "1:32 h" */
function formatDuration(int $seconds): string {
    $minutes = intdiv(max(0, $seconds), 60);
    return $minutes < 60 ? "$minutes min" : sprintf('%d:%02d h', intdiv($minutes, 60), $minutes % 60);
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akkus - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/battery_overview.css?v=<?php echo APP_VERSION; ?>">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Akkus</h1>
                <p class="sub">Wie oft jeder Akku geflogen wurde, mit der gesamten Flugzeit je Drohne.</p>
            </div>
        </div>

        <?php if (empty($drones)): ?>
            <p class="card empty">Noch keine Drohnen angelegt. <a href="manage_drones.php">Drohne anlegen</a></p>
        <?php else: ?>
            <div class="grid battery-grid">
                <?php foreach ($drones as $drone): ?>
                    <section class="card list">
                        <h2 class="list-head">
                            <span><?= htmlspecialchars($drone['name']); ?></span>
                            <?php if ($drone['total_flight_time'] > 0): ?>
                                <span class="battery-total"><span class="num"><?= formatDuration($drone['total_flight_time']); ?></span> Flugzeit</span>
                            <?php endif; ?>
                        </h2>
                        <?php if (empty($drone['batteries'])): ?>
                            <p class="empty"><?= $drone['total_flight_time'] > 0 ? 'Ohne Akku.' : 'Noch keine Flüge.'; ?></p>
                        <?php endif; ?>
                        <?php foreach ($drone['batteries'] as $battery): ?>
                            <div class="row">
                                <strong>Akku <?= htmlspecialchars($battery['battery_number']); ?></strong>
                                <span><span class="num"><?= (int)$battery['usage_count']; ?></span> <?= (int)$battery['usage_count'] === 1 ? 'Flug' : 'Flüge'; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
