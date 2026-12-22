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

// Note: This page only renders HTML. Data is sent to api/flights.php?action=create_sim in add_sim_hours.js
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulator Stunden</title>
    <link rel="stylesheet" href="../css/add_events.css?v=<?php echo APP_VERSION; ?>">
    <link rel="stylesheet" href="../css/styles.css?v=<?php echo APP_VERSION; ?>">
    <script src="../js/add_sim_hours.js"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <h1>Simulator Stunden</h1>

        <form id="add-sim-form">
            <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
            <div class="form-group">
                <label for="sim_start_date">Sim Startzeit</label>
                <input type="datetime-local" id="sim_start_date" name="sim_start_date" required>
            </div>
            <div class="form-group">
                <label for="duration_minutes">Sim Dauer (in Minuten)</label>
                <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="1440" step="1" required>
            </div>
            <div class="form-group">
                <label class="section-label">Piloten (gemeinsame Simzeit)</label>
                <div id="loading-pilots" style="display: none;">Lade Piloten...</div>
                <div class="checkbox-container" id="pilots-checkbox-container">
                    <!-- Will be populated by JavaScript -->
                </div>
            </div>
            <!-- Message containers -->
            <div id="error-container" class="error-message" style="display: none;"></div>
            <div id="success-container" class="success-message" style="display: none;"></div>
            <button type="submit" class="btn-submit">Speichern</button>
        </form>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
