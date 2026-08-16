# Buchungskalender

Kleine PHP/MariaDB-Anwendung für tageweise Buchungen eines Ferienhauses.

## Voraussetzungen

- PHP 8.5.x mit PDO-MySQL
- MariaDB 10.11
- Webserver mit Document Root auf `public/`

## Installation

1. Datenbank anlegen:

   ```sh
   mysql -u root -p < sql/01_schema.sql
   ```

2. Konfiguration anlegen:

   ```sh
   cp config.example.php config.php
   ```

   Danach in `config.php` die Datenbank- und Mail-Werte anpassen.

3. Admin-User anlegen:

   ```sh
   php scripts/create-admin.php deine-admin-adresse@example.com
   ```

   Das Passwort wird beim Ausführen abgefragt und nur als Hash gespeichert.

4. Webserver auf `public/` zeigen lassen.

   Für eine lokale Entwicklung kann ein PHP-Server verwendet werden:

   ```sh
   php -S localhost:8000 -t public
   ```

## Konfiguration

Credentials werden nicht im Repository gespeichert.

Für Docker wird lokal eine `.env` verwendet:

```sh
cp .env.example .env
```

Danach in `.env` eigene Werte setzen. Die Datei `.env` ist in `.gitignore` eingetragen und darf nicht committed werden.

Für einen klassischen Webserver gibt es zwei sichere Varianten:

- Umgebungsvariablen im Webserver/Hosting-Panel setzen, zum Beispiel `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.
- Eine lokale `config.php` aus `config.example.php` anlegen und mit echten Werten befüllen. Auch `config.php` ist in `.gitignore` eingetragen.

Die Anwendung liest zuerst `config.php`; falls sie fehlt, wird `config.example.php` verwendet.

## Mail-Logging

Wenn `APP_MAIL_ENABLED=false` gesetzt ist, werden E-Mails in ein Logfile geschrieben.

Docker verwendet standardmässig:

```sh
docker compose exec app cat /tmp/buchungskalender-mail.log
```

## Funktionsumfang

- Benutzer registrieren sich mit E-Mail-Adresse und Passwort.
- Neue Benutzer bleiben zunächst im Status `pending`.
- Administratoren können Kontoanträge freigeben oder ablehnen.
- Angemeldete Benutzer sehen alle Buchungen anonym.
- Benutzer können eigene Buchungen anlegen, ändern und löschen.
- Buchungen sind tageweise und dürfen sich nicht überschneiden.
- Angelegte und geänderte Buchungen werden per E-Mail bestätigt.

## Docker

Die Docker-Umgebung startet PHP/Apache und MariaDB 10.11:

```sh
cp .env.example .env
# .env bearbeiten und sichere lokale Werte setzen
docker compose up --build
```

Danach ist die Anwendung unter `http://localhost:8000` erreichbar.

Die MariaDB ist vom Host aus unter Port `3307` erreichbar:

- Host: `127.0.0.1`
- Port: `3307`
- Datenbank: Wert aus `DB_NAME`
- Benutzer: Wert aus `DB_USER`
- Passwort: Wert aus `DB_PASSWORD`

Admin-User im laufenden Container anlegen:

```sh
docker compose exec app php scripts/create-admin.php deine-admin-adresse@example.com
```

Wenn `DB_USER`, `DB_PASSWORD` oder `MARIADB_ROOT_PASSWORD` nach der ersten Docker-Initialisierung geändert werden, bleibt ein bereits vorhandenes Datenbank-Volume unverändert. Für eine frische lokale Testdatenbank kann das Volume entfernt werden:

```sh
docker compose down -v
docker compose up --build
```

Ein Smoke-Test kann im laufenden App-Container ausgeführt werden:

```sh
docker compose exec app php scripts/smoke-test.php
```
