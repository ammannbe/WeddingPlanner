# 0009 – Keep guests and the couple logged in with long-lived remember tokens; derive CSRF from them

- Status: accepted
- Date: 2026-12-06
- Source: commit `fd06419`, AGENTS.md «App, login, notifications» (Login persistence), `app/Auth.php`, `app/Csrf.php`. Reconstructed on 2026-12-31 from git history and project docs.

## Context

The site is used as an installed PWA over weeks; a lost PHP session would log users out and break open forms.

## Decision

`Auth::rememberLogin()` / `bootRememberedLogin()` keep the login on every device (cookie `hochzeit_remember`, table `auth_tokens`). CSRF tokens derive from that cookie when present, so forms survive a lost PHP session.

## Consequences

Logging out removes the device's push subscription and cached guest pages (commit `2721377`). Changes to the CSRF derivation must keep forms working without a session.
