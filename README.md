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
