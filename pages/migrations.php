<?php
/**
 * Database Migrations Page
 * Visible to all users, but only admins can execute migrations
 */

require_once __DIR__ . '/../includes/error_reporting.php';
require_once __DIR__ . '/../includes/security_headers.php';
require __DIR__ . '/../includes/auth.php';
requireAuth();

require_once __DIR__ . '/../includes/utils.php';
require_once __DIR__ . '/../includes/migration_runner.php';
require_once __DIR__ . '/../includes/version.php';

$dbPath = getDatabasePath();
$db = new SQLite3($dbPath);
$db->busyTimeout(5000);
$db->exec('PRAGMA foreign_keys = ON');

$isAdmin = isAdmin();
$migrationFiles = getMigrationFiles();
$executedMigrations = getExecutedMigrations($db);
$pendingMigrations = getPendingMigrations($db);

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Datenbank-Update - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="manifest" href="../manifest.json">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Datenbank-Update</h1>
                <p class="sub">Passt die Datenbank an die installierte Version der App an. Deine Daten bleiben erhalten.</p>
            </div>
        </div>

        <?php
        $pendingCount = count($pendingMigrations);
        // The list shows the newest first, but they have to run from the oldest on
        $pendingNames = array_column($pendingMigrations, 'name');
        sort($pendingNames);
        $nextMigration = $pendingNames[0] ?? null;
        ?>
        <?php if ($pendingCount > 0): ?>
            <div class="note note-air">
                <?= $pendingCount === 1 ? 'Ein Update steht aus.' : $pendingCount . ' Updates stehen aus. Beginne mit der kleinsten Nummer.'; ?>
                <?= $isAdmin ? '' : 'Ausführen kann sie nur ein Admin.'; ?>
            </div>
        <?php else: ?>
            <div class="note note-ok">Die Datenbank ist auf dem neuesten Stand.</div>
        <?php endif; ?>

        <div id="message-container"></div>

        <div class="card">
            <table class="cards">
                <thead>
                    <tr>
                        <th>Update</th>
                        <th>Status</th>
                        <th>Ausgeführt</th>
                        <?php if ($isAdmin && $pendingCount > 0): ?><th><span class="visually-hidden">Aktion</span></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($migrationFiles as $file): ?>
                        <?php
                        $isExecuted = in_array($file['name'], $executedMigrations);
                        $executionInfo = null;
                        if ($isExecuted) {
                            $stmt = $db->prepare('SELECT executed_at, executed_by, execution_time_ms FROM schema_migrations WHERE migration_name = :name');
                            $stmt->bindValue(':name', $file['name'], SQLITE3_TEXT);
                            $result = $stmt->execute();
                            $executionInfo = $result->fetchArray(SQLITE3_ASSOC);
                        }
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($file['name']); ?></strong></td>
                            <td data-label="Status"><span class="state <?= $isExecuted ? 'state-ok' : 'state-air'; ?>"><?= $isExecuted ? 'Ausgeführt' : 'Ausstehend'; ?></span></td>
                            <td data-label="Ausgeführt">
                                <?php if ($executionInfo): ?>
                                    <span>
                                        <?= htmlspecialchars(toLocalTime($executionInfo['executed_at'], 'd.m.Y, H:i')); ?>
                                        <?php if ($executionInfo['executed_by'] || $executionInfo['execution_time_ms']): ?>
                                            <span class="hint"><?= htmlspecialchars(implode(', ', array_filter([
                                                $executionInfo['executed_by'] ? 'von ' . $executionInfo['executed_by'] : '',
                                                $executionInfo['execution_time_ms'] ? $executionInfo['execution_time_ms'] . ' ms' : '',
                                            ]))); ?></span>
                                        <?php endif; ?>
                                    </span>
                                <?php else: ?>
                                    Noch nicht
                                <?php endif; ?>
                            </td>
                            <?php if ($isAdmin && $pendingCount > 0): ?>
                                <td>
                                    <?php if (!$isExecuted): ?>
                                        <button type="button" class="btn btn-small<?= $file['name'] === $nextMigration ? ' btn-primary' : ''; ?>" data-migration="<?= htmlspecialchars($file['name']); ?>">Update ausführen</button>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <section class="card pad">
            <div class="prose">
            <h2>Was passiert bei einem Datenbank-Update?</h2>
            <p>Neue Funktionen und Fehlerbehebungen brauchen manchmal zusätzliche Felder oder Tabellen in der Datenbank. Das Update legt sie an. Es löscht keine Flüge, Piloten oder anderen Einträge und dauert meist nur wenige Sekunden.</p>
            <p>Alle können diese Seite sehen, aber nur Admins können Updates ausführen. Wenn etwas aussteht und du kein Admin bist, gib eurem Admin Bescheid.</p>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script>
        // Get CSRF token
        const csrfToken = '<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>';
        // Get base path for API calls
        const basePath = window.basePath || '';
        
        function runMigration(btn) {
            if (!confirm('Datenbank-Update jetzt ausführen? Deine Daten bleiben erhalten.')) {
                return;
            }
            
            btn.disabled = true;
            btn.textContent = 'Wird ausgeführt…';
            
            fetch(`${basePath}api/migrations.php?action=run`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    migration_name: btn.dataset.migration,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Datenbank-Update ausgeführt.', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showMessage('Das Update ist fehlgeschlagen: ' + (data.error || 'Unbekannter Fehler'), 'error');
                    btn.disabled = false;
                    btn.textContent = 'Update ausführen';
                }
            })
            .catch(error => {
                showMessage('Das Update ist fehlgeschlagen: ' + error.message, 'error');
                btn.disabled = false;
                btn.textContent = 'Update ausführen';
            });
        }
        
        function showMessage(message, type) {
            const container = document.getElementById('message-container');
            const div = document.createElement('div');
            div.className = type === 'success' ? 'success-message' : 'error-message';
            div.textContent = message;
            div.setAttribute('role', type === 'success' ? 'status' : 'alert');
            container.replaceChildren(div);
        }

        document.querySelectorAll('[data-migration]').forEach(btn => {
            btn.addEventListener('click', () => runMigration(btn));
        });
    </script>
</body>
</html>

