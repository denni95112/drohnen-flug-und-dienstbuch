# Drohnen-Flug-und-Dienstbuch

Eine Progressive Web App (PWA) zur Verwaltung von Drohnen-Flugprotokollen, Pilotinformationen, Batterieverfolgung und Flugstandorten. Entwickelt mit PHP und SQLite, konzipiert für einfache Bereitstellung und Nutzung für BOS und Drohnenbetreiber.

📖 **Ausführliche Anleitung**: [Wiki](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki)

---

## ✨ Funktionen

- ✈️ **Flugprotokoll-Verwaltung** – Flüge erfassen, starten und beenden
- 🎮 **[Simulator Stunden](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Simulator-Stunden)** – Gemeinsame Simulatorzeit für mehrere Piloten eintragen, zählt als Flugzeit
- 👨‍✈️ **Pilot-Verwaltung** – Lizenzverwaltung, Mindestflugzeiten
- 🔋 **Batterie-Verfolgung** – Nutzung pro Drohne überwachen
- 📍 **Standort-Verwaltung** – Flugstandorte mit GPS und optionalen Datei-Uploads
- 📄 **Dokumenten-Verwaltung** – PDF-Dokumente verschlüsselt hochladen und teilen
- 📊 **Startseite** – Wer ist startbereit, wer ist in der Luft, wem fehlt Flugzeit; Flüge starten und landen
- 📅 **Dienstbuch** – Dienste, Einsätze und Verwaltungstermine
- 🔐 **Authentifizierung** – Passwort + Admin-Rechte
- 🛠️ **Admin-Seite** – Datenbank, Einstellungen, Logo, Passwörter; [API-Tokens](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Admin-Seite) für externen API-Zugriff (z. B. Einsatztagebuch)
- 🌗 **Oberfläche** – Für Handy, Tablet und PC, helle und dunkle Ansicht
- 📱 **PWA** – Installierbar als App ([Anleitung](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/PWA-installieren))

---

## 📸 Screenshots

<p>
  <a href="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/dashboard.png"><img src="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/dashboard.png" alt="Startseite mit Pilotenstatus" width="400" /></a>
  <a href="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/fluege.png"><img src="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/fluege.png" alt="Flüge" width="400" /></a>
  <a href="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/dienstbuch.png"><img src="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/dienstbuch.png" alt="Dienstbuch" width="400" /></a>
  <a href="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/piloten.png"><img src="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/piloten.png" alt="Piloten" width="400" /></a>
</p>

<p>
  <a href="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/handy-dashboard.png"><img src="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/handy-dashboard.png" alt="Startseite am Handy" width="190" /></a>
  <a href="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/handy-dashboard-dunkel.png"><img src="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/handy-dashboard-dunkel.png" alt="Startseite am Handy, dunkle Ansicht" width="190" /></a>
  <a href="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/handy-fluege.png"><img src="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/handy-fluege.png" alt="Flüge am Handy" width="190" /></a>
  <a href="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/handy-menue.png"><img src="https://raw.githubusercontent.com/wiki/denni95112/drohnen-flug-und-dienstbuch/images/handy-menue.png" alt="Menü am Handy" width="190" /></a>
</p>

Weitere Bilder stehen bei den jeweiligen Seiten im [Wiki](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki). Alle Daten sind erfunden.

---

## 🚀 Schnellstart

### Anforderungen

- PHP 7.4+
- SQLite3-Erweiterung, für das Update-Tool zusätzlich `zip`
- Für Uploads bis 10 MB in der `php.ini`: `upload_max_filesize = 10M` und `post_max_size = 12M` (Vorgabe von PHP: 2 MB und 8 MB)
- Webserver (Apache, Nginx oder IIS)

### Installation

1. Das [neueste Release](https://github.com/denni95112/drohnen-flug-und-dienstbuch/releases/latest) als ZIP herunterladen und entpacken oder den Branch `release` klonen:
   ```bash
   git clone --branch release https://github.com/denni95112/drohnen-flug-und-dienstbuch.git
   cd drohnen-flug-und-dienstbuch
   ```

2. Webserver auf das Projektverzeichnis zeigen; PHP mit SQLite3 aktivieren.

3. Berechtigungen setzen (Linux/Unix):
   ```bash
   # Benutzer des Webservers, unter Debian/Ubuntu www-data
   sudo chown -R www-data:www-data .
   ```

4. Im Browser `http://ihre-domain/setup.php` aufrufen und die [Einrichtung](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Einrichtung) durchführen.

### Update

Als Admin unter „Verwaltung“ das Update-Tool öffnen. Ablauf und manuelles Update: [Updates](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Updates).

> [!WARNING]
> **Update von Version 1.1.9 oder älter:** Vorher die Datenbank herunterladen und die Datei `updater/updater.php` auf dem Server durch die aus dem [neuen Release](https://github.com/denni95112/drohnen-flug-und-dienstbuch/releases/latest) ersetzen. Der Updater bis 1.1.8 löscht eine Datenbank im Programmordner (z. B. `db/drone-dashboard-database.sqlite`), der von 1.1.9 löscht Programmdateien, wenn das Release nicht vollständig entpackt wurde.

### App nach einem Update nicht mehr erreichbar?

Typisch sind die Meldung „View file not found“, eine leere Seite oder Fehler 500. Dann hat ein älterer Updater Programmdateien gelöscht. So läuft die App wieder:

1. Das Update **nicht** noch einmal starten und auf dem Server nichts löschen.
2. Beim [neuesten Release](https://github.com/denni95112/drohnen-flug-und-dienstbuch/releases/latest) unter „Assets“ „Source code (zip)“ herunterladen und entpacken.
3. Den **Inhalt** des entpackten Ordners per FTP, SSH oder Dateimanager des Hosters in den Programmordner auf dem Server kopieren und vorhandene Dateien überschreiben. Auch die versteckte Datei `.htaccess` mitkopieren.
4. `config/`, `uploads/`, `backups/`, `manifest.json` und die Datenbank auf dem Server behalten. Eigene Daten sind im ZIP nicht enthalten und werden dabei nicht überschrieben.
5. App öffnen und als Admin das [Datenbank-Update](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Datenbank-Update) ausführen, falls das Menü es anbietet.

**Fehlt die Datenbank?** Der Pfad steht in `config/config.php` unter `database_path`. Die Datei (z. B. `db/drone-dashboard-database.sqlite`) aus der eigenen Sicherung oder dem Backup des Hosters dorthin zurückkopieren. Ist die App schon wieder erreichbar, geht das auch unter „Verwaltung“ mit „Datenbank hochladen“.

---

## 📖 Verwendung & Dokumentation

Die ausführliche Bedienungsanleitung mit allen Funktionen und Screenshots findet sich im **[Wiki](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki)**:

| Thema | Wiki-Seite |
|-------|------------|
| Anmeldung | [Anmeldung (Login)](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Anmeldung-Login) |
| Dashboard & Flüge | [Dashboard](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Dashboard), [Alle Flüge](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Alle-Flüge-anzeigen), [Manueller Eintrag](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Manueller-Flugeintrag) |
| Flugstandorte | [Flugstandorte](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Flugstandorte) |
| Piloten & Drohnen | [Piloten verwalten](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Piloten-verwalten), [Drohnen verwalten](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Drohnen-verwalten) |
| Dienste | [Dienst hinzufügen](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Dienst-hinzufügen), [Dienstbuch](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Dienstbuch) |
| Simulator | [Simulator Stunden](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Simulator-Stunden) |
| Dokumente | [Dokumente](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Dokumente) |
| Admin & Benachrichtigungen | [Admin Login](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Admin-Login), [Admin-Seite (Verwaltung & API-Tokens)](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Admin-Seite), [Kopfzeilen-Benachrichtigungen](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Kopfzeilen-Benachrichtigungen) |
| PWA installieren | [PWA – Als App installieren](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/PWA-installieren) |
| Updates | [Updates](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Updates), [Datenbank Update](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Datenbank-Update) |

---

## 🔒 Sicherheit

- SQL-Injection-Schutz (Prepared Statements)
- CSRF-Schutz für alle Formulare
- Sichere Passwort-Hashierung (bcrypt/argon2)
- Rate Limiting bei Anmeldung
- Verschlüsselung von Datei-Uploads
- HTTP-Sicherheitsheader
- Gesperrte Ordner und Dateien (Datenbank, Konfiguration, Logs, Backups) über `.htaccess`

**Wichtig:** Die `.htaccess` wirkt nur unter Apache mit `AllowOverride All`. Prüfen: `http://ihre-domain/db/drone-dashboard-database.sqlite` darf keinen Download starten. Am sichersten liegt die Datenbank außerhalb des Webverzeichnisses.

Nginx (Pfade anpassen, falls die App in einem Unterordner liegt; vor dem PHP-`location`-Block einfügen):

```nginx
location ~ ^/(\.git|backups|config|db|includes|logs|migrations)(/|$) { deny all; }
location ~ \.(sqlite3?|db|enc|log)$ { deny all; }
```

IIS: Diese Ordner unter „Anforderungsfilterung“ → „Ausgeblendete Segmente“ eintragen.

---

## 👨‍💻 Für Entwickler

### API-Endpunkte

| Endpunkt | Funktion |
|----------|----------|
| `/api/flights.php` | Flugoperationen (start, end, create, create_sim, list) |
| `/api/pilots.php` | Pilot-Verwaltung |
| `/api/drones.php` | Drohnen-Verwaltung |
| `/api/locations.php` | Standort-Verwaltung |
| `/api/events.php` | Ereignis/Dienst-Verwaltung |
| `/api/documents.php` | Dokumenten-Verwaltung |
| `/api/admin.php` | Admin-Login/Logout (POST), API-Tokens (list_tokens, create_token, revoke_token) |
| `/api/migrations.php` | Datenbank-Migrationen |

API-Zugriff: **Session** (Browser) oder **Bearer-Token** (Header `Authorization: Bearer <token>`). Token werden in der [Admin-Seite](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Admin-Seite) unter „API-Tokens“ erstellt. Alle API-Requests erfordern Authentifizierung (Session oder Token) bzw. CSRF-Token bei Formularen.

### Datenbank-Migrationen

Migrationen liegen in `migrations/` (Format: `001_beschreibung.php`). Ausführen über die [Datenbank-Update](https://github.com/denni95112/drohnen-flug-und-dienstbuch/wiki/Datenbank-Update)-Seite oder `pages/migrations.php`.

### Releases

| Branch | Wirkung eines Pushs |
|--------|---------------------|
| `staging` | Beta als GitHub-Pre-release, z. B. `1.2.3-beta.1`. Installierte Apps bieten sie nur an, wenn unter „Verwaltung“ → „Updates“ die Beta-Versionen angehakt sind. |
| `release` | Neues Release, z. B. `1.2.3`. Installierte Apps bieten es als Update an. |

Vorher `APP_VERSION` in `includes/version.php` erhöhen und die Version in `includes/changelog_data.php` eintragen. Ist die Version schon veröffentlicht, passiert nichts.

### Projektstruktur

```
├── api/          # REST-API-Endpunkte
├── config/       # Konfiguration
├── includes/     # Auth, CSRF, Utils, etc.
├── migrations/   # DB-Migrationen
├── pages/        # UI-Seiten
├── setup/        # Einrichtungs-Assistent
├── updater/      # Update-System
├── index.php     # Login
├── setup.php     # Ersteinrichtung
├── manifest.json # PWA
└── service-worker.js
```

---

## ℹ️ Weitere Informationen

- **Verwandtes Projekt**: [Drohnen-Einsatztagebuch](https://github.com/denni95112/drohnen-einsatztagebuch)
- **Lizenz**: MIT – siehe [LICENSE](LICENSE)
- **Autor**: [Dennis Bögner](https://github.com/denni95112) (@denni95112)
