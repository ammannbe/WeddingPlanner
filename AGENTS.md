# AGENTS.md

Guidance for coding agents working in this repository.

## Decisions

- Decision log: `docs/decisions/` (index in its `README.md`). Read the index before changing behaviour that looks deliberate.
- A new non-obvious decision gets a new file there; this file keeps only the one-line rule plus `(see docs/decisions/NNNN)`.
- Never put guest, couple or event data into decision entries (see «Privacy constraints»).

## Project

Private wedding website in plain PHP (no framework, no Composer dependencies).
DocumentRoot is `web/`; app code lives in `app/`, HTML templates in `templates/`,
routing in `web/index.php`. Database schema is applied idempotently on first
HTTP request via `Database::migrate()` — there is no separate migration step.

## Setup & commands

- Local dev: DDEV (`ddev start`, `ddev launch`). Config in `.ddev/`.
- Install: `cp .env.example .env && npm ci`
- Tests: `npm test` (runs `tests/check-project.mjs`, a Node script that checks
  PHP syntax, required routes/guards, schema invariants, and scans the repo
  for secrets or personal/event-specific data). Run this after any change.
- The couple's password lives in the DB (`content_settings.admin_password_hash`),
  not in `.env`. It is changed via the form on `/brautpaar/dashboard`. To seed a
  fresh install, insert a hash generated with
  `php -r "echo password_hash('yourpassword', PASSWORD_DEFAULT), PHP_EOL;"`
  (or `ddev exec php -r "..."` if PHP isn't installed on the host).

## App, login, notifications

- Login persistence: `Auth::rememberLogin()` / `bootRememberedLogin()` (cookie `hochzeit_remember`, table `auth_tokens`); CSRF tokens derive from that cookie when present (`app/Csrf.php`), so forms survive a lost PHP session.
- PWA: `web/sw.js` (versioned via `asset_version()` and `/sw.js?v=`), offline page `/offline`, manifest extras in `src/manifest-extra.json` (merged by `src/scripts/favicon.mjs`).
- Notifications live in `app/Notifications.php` (e-mail through `app/Mailer.php`, push through `app/WebPush.php`, no Composer). Scheduled events come from `content_settings` dates; `bin/notify.php` runs via cron every 10 minutes. Keep notification texts free of personal data beyond the household name; e-mails never contain allergens or notes.
- Guest login: exact `normalized_login` match first; otherwise `app/NameMatcher.php` accepts accent/spelling variants (ä/ae/a, NFD accents, invisible characters, ph/f, y/i, c/k/z, double letters, und/&/+) plus at most one typo in the whole name, only in a word whose spelling key has 6+ letters, never on the first or last letter (swapping the last two is allowed), and only if exactly one household is close. Such a near miss keeps its rate-limit attempt and can trigger the block (`Security::keepAttempt()`). Never change `Security::normalizeLogin()` output (stored logins and signed login links depend on it).
- Extra checks: `tests/webpush-check.php`, `tests/notifications-check.php`, `tests/security-check.php`, `tests/music-check.php`, `tests/location-check.php`, `tests/login-match-check.php` (run with `ddev exec php ...`).

## Privacy constraints (important, enforced by tests)

Never commit: guest lists, names of the couple, event dates/locations,
addresses, payment data, private links, or individual contact details. All
such values belong only in the `content_settings` DB table or the
`guest_groups`/`guests` tables — never in code, fixtures, or docs. `tests/check-project.mjs`
fails the build if it finds these patterns, so treat its assertions as
requirements, not suggestions.

Also never commit: `.env`, uploaded menu PDFs (`storage/menu/*.pdf`), logs,
or `.ddev/config.local.yaml` (holds production SSH access for `ddev pull`).

## Code conventions

- PHP 8.2+, `declare(strict_types=1)` in every file, no framework/Composer deps.
- Auth/session/CSRF/rate-limiting logic lives in `app/Auth.php`, `app/Csrf.php`,
  `app/Security.php` — reuse these rather than adding new ad-hoc checks.
- New routes are added to `web/index.php`; guest-only routes must call
  `Auth::requireGuest()`, admin-only routes must call `Auth::requireAdmin()`,
  and state-changing POST routes must call `Csrf::verify()`.
- Editable content settings are declared once in `app/Settings.php`; that
  registry drives both the form in `templates/admin_settings.php` and the
  validation, so add new keys there rather than in the template.
- Keep German user-facing strings consistent with the existing tone in `templates/`.

## Deployment

`.forgejo/workflows/deploy.yml` runs tests, then `git pull --ff-only` on the
production server over SSH — there is no build step or artifact upload.
`.ddev/providers/production.yaml` pulls the production DB and `storage/menu/`
files for local use via `ddev pull production` (requires `ddev auth ssh` and
`.ddev/config.local.yaml`, see `.ddev/config.local.yaml.example`).
