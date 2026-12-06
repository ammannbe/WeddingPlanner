# Wedding website

Eine private Hochzeitswebsite mit Gästelogin, Anmeldung, Wunschliste, Pinnwand, Foto-Links, Menü und einem geschützten Verwaltungsbereich.

## Datenschutzkonzept

Das Repository enthält keine Gästelisten, Namen des Brautpaars, Veranstaltungsdaten, Adressen, Zahlungsdaten, privaten Links oder individuellen Kontaktangaben. Diese Werte liegen ausschliesslich in der Datenbanktabelle `content_settings` beziehungsweise in den Tabellen für Gäste und deren Eingaben.

Nicht versioniert werden ausserdem:

- `.env` mit Datenbank- und Anmeldegeheimnissen;
- hochgeladene Menü-PDFs;
- Logs und Laufzeitdaten.

## Technik

- PHP 8.2 oder neuer
- MySQL oder MariaDB über PDO
- serverseitige Sessions und CSRF-Schutz
- Node.js nur für statische Tests
- öffentliches DocumentRoot: `web/`

## Installation

```bash
cp .env.example .env
npm ci
npm test
```

Anschliessend Datenbank und DocumentRoot konfigurieren. Das Schema wird beim ersten HTTP-Aufruf idempotent angelegt. Veranstaltungswerte werden unter `/brautpaar/einstellungen` gepflegt und in `content_settings` gespeichert; eine Liste der verwendeten Schlüssel steht in `database/settings.example.sql`.

Für die erste Anmeldung im Brautpaar-Bereich einmalig einen Passwort-Hash in `content_settings` unter dem Schlüssel `admin_password_hash` hinterlegen:

```bash
php -r "echo password_hash('sicheres-passwort', PASSWORD_DEFAULT), PHP_EOL;"
```

Danach lässt sich das Passwort direkt im Brautpaar-Bereich ändern.

Gäste und Haushalte werden unter `/brautpaar/gaeste` verwaltet. Personenbezogene Importdateien gehören nicht in das Repository.

## App, Offline und Benachrichtigungen

- **PWA:** `web/sw.js` speichert besuchte Gästeseiten für das Offline-Lesen (Brautpaar-Bereich, Login und Absenden bleiben online). Beim An- und Abmelden wird der Seiten-Cache geleert. Die Startseite enthält die Sektion «Als App speichern». Zusätzliche Manifest-Felder stehen in `src/manifest-extra.json` und werden vom Favicon-Skript eingebunden.
- **Dauerhafte Anmeldung:** Jedes Gerät bekommt ein Merk-Cookie (`hochzeit_remember`, Token in `auth_tokens`). Ein neues Brautpaar-Passwort meldet die anderen Admin-Geräte ab, ein deaktivierter Haushalt ist sofort abgemeldet.
- **E-Mail:** Bei neuen Anmeldungen gehen Mails an `change_contact` und `toastmaster_email` (über `sendmail`). Optional `MAIL_FROM` in der `.env`.
- **Web-Push:** Zeitgesteuerte Meldungen (ein Monat und eine Woche vor der Hochzeit, Anmeldeschluss, Schnappschüsse, Hochzeitsmenü, Pinnwand fürs Brautpaar) und Ereignisse (Anmeldung, Wunsch-Beitrag). Gäste und Brautpaar aktivieren sie pro Gerät, Tafelmajore können neue Anmeldungen zusätzlich abonnieren.
  1. Schlüssel erzeugen und in die `.env` des Servers übernehmen: `php bin/generate-vapid-keys.php mailto:<adresse>` (Ausgabe `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`). Ohne Schlüssel bleibt die Push-Funktion ausgeschaltet.
  2. Cron alle 10 Minuten einrichten: `*/10 * * * * php /pfad/zum/projekt/bin/notify.php >> /pfad/zum/projekt/storage/logs/notify.log 2>&1`
  3. Im Brautpaar-Bereich auf dem Dashboard «Benachrichtigungen aktivieren» und «Testmeldung senden».
  Zeitgesteuerte Meldungen kommen höchstens einmal pro Tag und Gerät, nur zwischen 08:00 und 21:00 Ortszeit und werden bis 72 Stunden nach dem geplanten Zeitpunkt nachgeholt.

## Serverstruktur

```text
/.env
/app
/database
/storage/menu
/templates
/web              <- DocumentRoot
```

## Tests

```bash
npm test
```

Der Test prüft PHP-Syntax, Sicherheitsrouten, Datenbankeinstellungen sowie das Repository auf Geheimnisse und typische personenbezogene beziehungsweise veranstaltungsspezifische Werte.

Weitere Prüfungen mit PHP in DDEV: `ddev exec php tests/integration-check.php`, `ddev exec php tests/webpush-check.php` (Verschlüsselung und VAPID) und `ddev exec php tests/notifications-check.php` (Zeitplan und Regeln der Benachrichtigungen).
