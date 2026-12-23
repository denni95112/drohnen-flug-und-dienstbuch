**⚠️ Vor diesem Update unbedingt lesen:** Der Updater bis einschließlich Version 1.1.8 löscht Dateien, die nicht zum Release gehören. Liegt die Datenbank im Programmordner (z. B. `db/drone-dashboard-database.sqlite`), **wird sie beim Update gelöscht**.

So geht es sicher:
1. Datenbank unter „Admin“ herunterladen und aufbewahren.
2. Die Datei `updater/updater.php` auf dem Server durch die Datei aus diesem Release ersetzen (unten unter „Assets“ in „Source code (zip)“).
3. Erst danach das Update starten.

Schritt 2 ist auch nötig, wenn die Datenbank woanders liegt: Der alte Updater ersetzt sich nicht selbst und würde beim nächsten Update wieder Dateien löschen. Ausführliche Anleitung: [Updates im Wiki](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Updates)
