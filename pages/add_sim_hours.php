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
    <title>Simulator Stunden - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <script src="../js/add_sim_hours.js?v=<?php echo APP_VERSION; ?>"></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Simulator Stunden</h1>
                <p class="sub">Zählt für alle ausgewählten Piloten als Flugzeit.</p>
            </div>
        </div>

        <form id="add-sim-form" class="card pad form" novalidate>
            <?php require_once __DIR__ . '/../includes/csrf.php'; csrf_field(); ?>
            <div class="field">
                <label for="sim_start_date">Beginn</label>
                <input type="datetime-local" id="sim_start_date" name="sim_start_date" required>
            </div>
            <div class="field" role="radiogroup" aria-labelledby="duration-label">
                <span class="label" id="duration-label">Dauer</span>
                <div class="chips" id="duration-chips">
                    <?php foreach ([15, 30, 45, 60, 90] as $minutes): ?>
                        <label class="chip"><input type="radio" name="duration_choice" value="<?= $minutes ?>" <?= $minutes === 30 ? 'checked' : '' ?>><span><?= $minutes ?> min</span></label>
                    <?php endforeach; ?>
                    <label class="chip"><input type="radio" name="duration_choice" value="other"><span>Andere</span></label>
                </div>
            </div>
            <!-- Always holds the value that is saved, the chips only fill it -->
            <div class="field" id="duration-other" hidden>
                <label for="duration_minutes">Dauer in Minuten</label>
                <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="1440" step="1" value="30" inputmode="numeric" required>
            </div>
            <div class="field" role="group" aria-labelledby="pilots-label">
                <span class="label" id="pilots-label">Piloten</span>
                <div id="loading-pilots" class="sub" style="display: none;">Lade Piloten…</div>
                <div class="chips" id="pilots-checkbox-container">
                    <!-- Will be populated by JavaScript -->
                </div>
            </div>
            <div id="error-container" class="error-message" role="alert" style="display: none;"></div>
            <div id="success-container" class="success-message" role="status" style="display: none;"></div>
            <button type="submit" class="btn btn-primary btn-big" disabled>Mindestens einen Piloten wählen</button>
        </form>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
