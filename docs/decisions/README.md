# Decision log

One file per decision: `NNNN-short-kebab-title.md` (4 digits, never reused, never renumbered).
AGENTS.md says **what applies**; this folder says **why** and what was rejected.

## When to write one

- A non-obvious choice between real alternatives (architecture, library, data model, process, security trade-off).
- Something a future reader would "fix" because it looks wrong, but is deliberate.
- Reversing or narrowing an earlier decision (new file; mark the old one `superseded by NNNN`).

Not for: gotchas without a choice, how-to steps (→ AGENTS.md / docs), task status.

## Rules

- Append-only: never rewrite history. Change `Status` and add a short note instead.
- Keep it short (about 10–30 lines). Facts only; write "Not recorded." instead of guessing a rationale.
- Sources must be reachable from the repo for every colleague: commits, PR/issue numbers, files in this repo. Never cite local files, personal notes or paths outside the repo. If a decision was made in conversation, name who and when (e.g. "Decided by Benjamin, 2026-12-30"). Reconstructed entries say so under `Source`.
- AGENTS.md keeps the one-line rule and links the decision (`see decisions/NNNN`).
- Before changing deliberate behaviour: read the index below, open the matching file.

## Template

See `0000-template.md`.

## Index

| ID | Title | Status | Date |
|----|-------|--------|------|
| 0001 | [Build in plain PHP without a framework or Composer dependencies](0001-build-in-plain-php-without-framework-or-composer.md) | accepted | 2026-08-15 |
| 0002 | [Keep all personal and event data out of the repository, enforced by tests](0002-keep-all-personal-and-event-data-out-of-the-repository.md) | accepted | 2026-08-15 |
| 0003 | [Log guests in with the household name only, without a password](0003-log-guests-in-with-the-household-name-only.md) | accepted | 2026-08-15 |
| 0004 | [Store the couple's password hash in the database instead of `.env`](0004-store-the-couples-password-in-the-database.md) | accepted | 2026-08-22 |
| 0005 | [Declare editable content settings once in a registry that drives form and validation](0005-declare-content-settings-once-in-a-registry.md) | accepted | 2026-08-22 |
| 0006 | [Grant guest roles (toastmaster, witness) per household](0006-grant-guest-roles-per-household.md) | accepted | 2026-08-23 |
| 0007 | [Generate Swiss QR bills in-house, without amount or reference; refuse QR-IBANs](0007-generate-swiss-qr-bills-without-amount-or-reference.md) | accepted | 2026-08-23 |
| 0008 | [Implement Web Push in-house (VAPID, aes128gcm) without dependencies](0008-implement-web-push-without-dependencies.md) | accepted | 2026-12-06 |
| 0009 | [Keep guests and the couple logged in with long-lived remember tokens; derive CSRF from them](0009-keep-logins-with-long-lived-remember-tokens.md) | accepted | 2026-12-06 |
| 0010 | [Autosave the couple's forms instead of save buttons](0010-autosave-admin-forms.md) | accepted | 2026-12-14 |
| 0011 | [Allow one wish per household, optionally limited by household count](0011-allow-one-wish-per-household.md) | accepted | 2026-12-14 |
| 0012 | [Show maps with self-hosted Leaflet, loaded only after a click](0012-self-host-leaflet-and-load-the-map-on-click.md) | accepted | 2026-12-19 |
| 0013 | [Tolerate accents and one typo in the guest login only if exactly one household fits](0013-tolerate-spelling-variants-in-the-guest-login.md) | accepted | 2026-12-23 |
