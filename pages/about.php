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
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Über die App - Flug- und Dienstbuch</title>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../css/about.css?v=<?php echo APP_VERSION; ?>">
    <link rel="manifest" href="../manifest.json">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <main>
        <div class="page-title">
            <div>
                <h1>Über die App</h1>
                <p class="sub">Flug- und Dienstbuch, Version <?php echo htmlspecialchars(APP_VERSION); ?></p>
            </div>
            <a href="changelog.php" class="btn">Changelog ansehen</a>
        </div>

        <section class="card list">
            <h2 class="list-head">Projekt und Kontakt</h2>
            <dl class="contact">
                <div><dt>Autor</dt><dd>Dennis Bögner</dd></div>
                <div><dt>Website</dt><dd><a href="https://open-drone-tools.de/" target="_blank" rel="noopener noreferrer">open-drone-tools.de</a></dd></div>
                <div><dt>E-Mail</dt><dd><a href="mailto:info@open-drone-tools.de">info@open-drone-tools.de</a></dd></div>
                <div><dt>GitHub</dt><dd><a href="https://github.com/denni95112" target="_blank" rel="noopener noreferrer">@denni95112</a></dd></div>
                <div><dt>Spende</dt><dd><?php include __DIR__ . '/../includes/buy_me_a_coffee.php'; ?></dd></div>
            </dl>
        </section>

        <section class="card list">
            <h2 class="list-head">Verwandte Projekte</h2>
            <?php foreach ([
                ['Drohnen-Einsatztagebuch', 'Einsatzdokumentation für BOS-Drohneneinheiten', 'drohnen-einsatztagebuch'],
                ['Drohnen-Flug-und-Dienstbuch', 'Diese App: Drohnenflüge, Dienste und Einsätze für BOS verwalten', 'drohnen-flug-und-dienstbuch'],
                ['Drone Mission Mapper', 'Drohneneinsätze auf OpenStreetMap darstellen, zurzeit als Beta', 'drone-mission-mapper'],
            ] as [$name, $description, $repo]): ?>
                <div class="row">
                    <div>
                        <strong><?php echo $name; ?></strong>
                        <p class="sub"><?php echo $description; ?></p>
                    </div>
                    <a href="https://github.com/denni95112/<?php echo $repo; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-small" aria-label="<?php echo $name; ?> auf GitHub">Auf GitHub</a>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="card pad">
            <details>
                <summary>Lizenz: MIT License</summary>
                <div class="prose" lang="en">
                    <p>Copyright (c) 2025 Dennis Bögner</p>
                    <p>Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the "Software"), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:</p>
                    <p>The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.</p>
                    <p>THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.</p>
                </div>
            </details>
        </section>
    </main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
