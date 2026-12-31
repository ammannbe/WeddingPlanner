# 0003 – Log guests in with the household name only, without a password

- Status: accepted
- Date: 2026-08-15
- Source: README «Features» and «Security notes», AGENTS.md «App, login, notifications», commits `072811f`, `1d3336a`. Reconstructed on 2026-12-31 from git history and project docs.

## Context

Guests receive a printed invitation and should get into the site without creating an account.

## Decision

Guests authenticate with the household name printed on the invitation; no password. The couple's area has a password. Login attempts are rate limited (atomic, failures kept on success, IPv6 grouped by /64, commit `1d3336a`).

## Alternatives considered

- Per-guest passwords or accounts – not used; README calls the household-name login a convenience trade-off for a private site.

## Consequences

Use distinctive household names and keep the URL private. Individual members of a household cannot be distinguished (see [0006](0006-grant-guest-roles-per-household.md)). `Security::normalizeLogin()` output must never change: stored logins and signed login links depend on it.
