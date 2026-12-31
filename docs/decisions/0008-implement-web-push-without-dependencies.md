# 0008 – Implement Web Push in-house (VAPID, aes128gcm) without dependencies

- Status: accepted
- Date: 2026-12-06
- Source: commits `00932bb`, `919c826`, `5fa471a`, AGENTS.md «App, login, notifications», README «Notifications». Reconstructed on 2026-12-31 from git history and project docs.

## Context

The PWA got optional push notifications. Common PHP Web Push libraries come through Composer, which the project does not use (see [0001](0001-build-in-plain-php-without-framework-or-composer.md)).

## Decision

`app/WebPush.php` is a dependency-free implementation of VAPID and aes128gcm, with a key generator (`bin/generate-vapid-keys.php`) and crypto checks (`tests/webpush-check.php`). Without keys push stays off. Scheduled notifications are sent by `bin/notify.php` from cron every 10 minutes, with a file lock against overlapping runs (commit `2790fc5`).

## Consequences

The crypto code is maintained here; keep the checks running after changes. Subscriptions are kept on transient delivery errors and missing VAPID keys (commit `5fa471a`).
