# 0013 – Tolerate accents and one typo in the guest login only if exactly one household fits

- Status: accepted
- Date: 2026-12-23
- Source: commits `d5c37c3`, `e35b478`, `cca9827`, AGENTS.md «App, login, notifications» (Guest login), README «Features», `app/NameMatcher.php`, `tests/login-match-check.php`. Reconstructed on 2026-12-31 from git history and project docs.

## Context

Guests type the household name from the invitation; accents, spelling variants and typos made exact matches fail.

## Decision

Exact `normalized_login` match first. Otherwise `NameMatcher` accepts accent/spelling variants (umlaut folding, NFD accents, invisible characters, ph/f, y/i, c/k/z, double letters, und/&/+) plus at most one typo in the whole name, only in a word whose spelling key has 6+ letters, never on the first or last letter, and only if exactly one household is close.

## Alternatives considered

- A looser first version (`d5c37c3`) – tightened the same day to one typo (`e35b478`).

## Consequences

A fuzzy success keeps its rate-limit attempt and can trigger the block (`Security::keepAttempt()`, commit `cca9827`), so guessing stays limited.
