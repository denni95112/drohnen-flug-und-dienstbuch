**⚠️ Vor diesem Update unbedingt lesen:** Ersetze zuerst von Hand die Datei `updater/updater.php`. Der Updater aller älteren Versionen kann Dateien löschen:

- **Bis 1.1.8:** Er löscht Dateien, die nicht zum Release gehören. Liegt die Datenbank im Programmordner (z. B. `db/drone-dashboard-database.sqlite`), **wird sie beim Update gelöscht**.
- **Bis 1.1.9:** Wird das Release auf dem Server nicht vollständig entpackt, löscht er Programmdateien und meldet trotzdem Erfolg. Danach ist die App nicht mehr erreichbar.

So geht es sicher:
1. Datenbank unter „Admin“ herunterladen und aufbewahren.
2. Die Datei `updater/updater.php` auf dem Server durch die Datei aus diesem Release ersetzen (unten unter „Assets“ in „Source code (zip)“).
3. Erst danach das Update starten.

**App nach einem Update nicht mehr erreichbar?** „Source code (zip)“ herunterladen, entpacken und den Inhalt über die vorhandenen Dateien auf dem Server kopieren. Vorher nichts löschen. Datenbank, Konfiguration und hochgeladene Dateien sind im ZIP nicht enthalten und bleiben erhalten.

Ausführliche Anleitung: [Updates im Wiki](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Updates)
