<?php
require_once __DIR__ . '/../includes/error_reporting.php';
require_once __DIR__ . '/../includes/security_headers.php';
require __DIR__ . '/../includes/auth.php';
requireAuth();

$config = include __DIR__ . '/../config/config.php';
if (isset($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

require_once __DIR__ . '/../includes/version.php';
require_once __DIR__ . '/../includes/changelog_data.php';
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Changelog - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/changelog.css?v=<?php echo APP_VERSION; ?>">
    <link rel="manifest" href="../manifest.json">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Changelog</h1>
                <p class="sub">Alle Änderungen der App. Installiert ist Version <?php echo htmlspecialchars(APP_VERSION); ?>.</p>
            </div>
        </div>

        <?php foreach ($changelog as $entry): ?>
            <section class="card">
                <div class="list-head">
                    <h2>Version <?php echo htmlspecialchars($entry['version']); ?></h2>
                    <span class="sub"><?php echo htmlspecialchars(date('d.m.Y', strtotime($entry['date']))); ?></span>
                </div>
                <?php foreach (['new_features' => 'Neu', 'changes' => 'Geändert', 'bugfixes' => 'Behoben'] as $key => $title): ?>
                    <?php if (!empty($entry[$key])): ?>
                        <div class="pad">
                            <h3><?php echo $title; ?></h3>
                            <ul>
                                <?php foreach ($entry[$key] as $item): ?>
                                    <li><?php echo htmlspecialchars($item); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (empty($entry['new_features']) && empty($entry['changes']) && empty($entry['bugfixes'])): ?>
                    <p class="pad sub">Für diese Version sind keine Änderungen eingetragen.</p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
