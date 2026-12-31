# 0001 – Build in plain PHP without a framework or Composer dependencies

- Status: accepted
- Date: 2026-08-15
- Source: commit `072811f`, AGENTS.md «Project» and «Code conventions», README «Requirements». Reconstructed on 2026-12-31 from git history and project docs.

## Context

A small private wedding website with a guest area and an admin area for the couple, deployed by `git pull` on the server.

## Decision

Plain PHP 8.2+ with `declare(strict_types=1)`, no framework and no Composer dependencies. Routing in `web/index.php`, code in `app/`, templates in `templates/`. The schema is applied idempotently on the first HTTP request by `Database::migrate()`; there is no separate migration step and no build step on deploy. Node.js is used only for the static tests.

## Alternatives considered

- A framework (e.g. Laravel) or Composer packages – not used; reason not recorded.

## Consequences

Features that usually come from packages are written in-house (Web Push, see [0008](0008-implement-web-push-without-dependencies.md); Swiss QR bill, see [0007](0007-generate-swiss-qr-bills-without-amount-or-reference.md)). Every migration must stay idempotent because it runs on requests.
