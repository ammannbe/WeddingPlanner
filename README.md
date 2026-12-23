# WeddingPlanner

A small, self-hosted wedding website in plain PHP: guest login, RSVP, wishlist, guestbook wall, photo links, menu, and a protected admin area for the couple (guest list, planning, packing list, budget, programme, notifications).

> **Language:** the user interface is currently **German** only (guests are addressed with "ihr"/"du"). Translating it is planned as a separate project. A short German summary is at the end of this file.

## Features

**For guests** (log in with the household name printed on the invitation, no password)
- Login tolerates accents, spelling variants and one small typo in a long word of the household name, as long as only one household fits (rate-limited; rules in `app/NameMatcher.php`)
- RSVP per person: attendance, menu choice, allergens, notes
- Wishlist: each household picks one wish, optionally limited per wish; the choice can be undone
- Guestbook wall, programme and info pages, wedding menu, photo links
- Installable PWA with offline reading and optional web push notifications

**For the couple** (`/brautpaar`, password stored in the database)
- Guest list with households, roles (child, toastmaster, witness) and a checklist for invitation, place card and thank-you card
- RSVP overview and CSV export, wishlist and limit management, wall moderation
- Planning timeline, packing list, budget, internal programme, song list (with copy and CSV export)
- Settings for dates, contacts, bank details (with generated Swiss QR bill), release windows for menu, photos and wall
- Forms save automatically

## Privacy by design

The repository contains no guest lists, couple names, event dates or locations, addresses, payment data, private links or contact details. These values live only in the database (`content_settings`, `guest_groups`, `guests` and related tables). `npm test` scans the repository for e-mail addresses, IBANs, timestamps and secrets, so such data cannot be committed by accident.

Not versioned: `.env`, uploaded menu PDFs, logs, runtime data.

## Requirements

- PHP 8.2 or newer (no Composer dependencies)
- MySQL or MariaDB via PDO
- Node.js, only for the static tests
- Document root: `web/`

## Quick start with DDEV

```bash
cp .env.example .env
npm ci
ddev start
ddev launch                     # first request creates the schema
ddev mysql < database/demo-seed.sql
```

The demo seed (fictional couple and guests) gives you:
- couple area: `/brautpaar`, password `demo-password`
- guest logins: `Familie Muster`, `Anna & Ben Beispiel`, `Tante Erika`

Never use the demo password on a real site.

## Setup without demo data

1. Copy `.env.example` to `.env` and fill in the database credentials and `APP_SECRET`.
2. Point the document root to `web/`. The schema is applied idempotently on the first HTTP request.
3. Insert a password hash for the couple area once:

   ```bash
   php -r "echo password_hash('your-password', PASSWORD_DEFAULT), PHP_EOL;"
   ```

   Store it in `content_settings` under the key `admin_password_hash`. The password can be changed in the couple area afterwards.
4. Fill in the event data under `/brautpaar/einstellungen`. The settings keys are listed in `database/settings.example.sql`.
5. Add guests under `/brautpaar/gaeste`.

## Notifications

- **E-mail:** new RSVPs notify `change_contact` and `toastmaster_email` through `sendmail`; set `MAIL_FROM` in `.env` if needed.
- **Web push:** generate keys with `php bin/generate-vapid-keys.php mailto:<address>` and put the output into `.env`. Without keys push stays off. Then run the scheduler every 10 minutes:

  ```cron
  */10 * * * * php /path/to/project/bin/notify.php >> /path/to/project/storage/logs/notify.log 2>&1
  ```

  Scheduled messages are sent at most once per day and device, between 08:00 and 21:00 local time, and are caught up for 72 hours.

## Security notes

- Guests authenticate with the household name only. That is a convenience trade-off for a private site, so use distinctive names and keep the URL private. Login attempts are rate limited.
- All state-changing routes are protected by CSRF tokens; admin routes require the couple's session.
- Use HTTPS. Session cookies are marked secure when the request is HTTPS.
- Report vulnerabilities privately through the repository's security advisory feature.

## Tests

```bash
npm test
```

Checks PHP syntax, required routes and guards, schema invariants, and scans for secrets and personal data. Further checks run in DDEV:

```bash
ddev exec php tests/integration-check.php
ddev exec php tests/webpush-check.php
ddev exec php tests/notifications-check.php
ddev exec php tests/security-check.php
ddev exec php tests/login-match-check.php
```

GitHub Actions runs `npm test` on every push and pull request.

## Deployment

`.forgejo/workflows/deploy.yml` is an optional example for Forgejo Actions: it runs the tests and then does `git pull --ff-only` on the server over SSH. It needs the secret `SSH_KEY` and the variables `SSH_HOST`, `SSH_FINGERPRINT`, `SSH_USER`, `DEPLOY_PATH` and `PRIMARY_SITE_URL`. Adapt or ignore it for other setups.

`.ddev/providers/production.yaml` pulls the production database and menu files for local work (`ddev pull production`). It needs a git-ignored `.ddev/config.local.yaml`, see `.ddev/config.local.yaml.example`.

Server layout:

```text
/.env
/app
/database
/storage/menu
/templates
/web              <- document root
```

## Fonts and licenses

Fonts are self-hosted (Allura, Cormorant Garamond, Inter, all SIL Open Font License). Their license texts are in `docs/licenses/`. The map popup uses [Leaflet](https://leafletjs.com) (BSD 2-Clause, self-hosted in `web/assets/vendor/leaflet/`) with OpenStreetMap tiles. Leaflet and the tiles load only after a guest clicks a map link, so no map server is contacted before that. The project itself is released under the [MIT License](LICENSE).

## Kurz auf Deutsch

Eine private Hochzeitswebsite in reinem PHP mit Gästelogin über den Haushaltsnamen, Anmeldung, Wunschliste, Pinnwand, Foto-Links, Menü und einem Verwaltungsbereich für das Brautpaar. Mit `ddev mysql < database/demo-seed.sql` lässt sich eine Demo mit erfundenen Daten laden (Brautpaar-Passwort `demo-password`). Die Oberfläche ist deutsch; Personendaten gehören nie ins Repository, nur in die Datenbank.
