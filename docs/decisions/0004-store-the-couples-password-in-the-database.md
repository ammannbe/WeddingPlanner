# 0004 – Store the couple's password hash in the database instead of `.env`

- Status: accepted
- Date: 2026-08-22
- Source: commit `59e6dcc` (body), AGENTS.md «Setup & commands», README «Setup without demo data». Reconstructed on 2026-12-31 from git history and project docs.

## Context

The couple's password hash was `COUPLE_PASSWORD_HASH` in `.env`, so changing it needed server access.

## Decision

The hash lives in `content_settings.admin_password_hash` and is changed through a form on `/brautpaar/dashboard`. A migration seeded it once from the old environment variable, so the deployment needed no downtime.

## Alternatives considered

- Keeping it in `.env` – replaced in `59e6dcc`.

## Consequences

A fresh install needs one manual insert of a `password_hash()` value. Other admin sessions are logged out right after a password change (commit `b974012`).
