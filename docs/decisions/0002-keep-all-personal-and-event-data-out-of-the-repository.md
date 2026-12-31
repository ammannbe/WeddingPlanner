# 0002 – Keep all personal and event data out of the repository, enforced by tests

- Status: accepted
- Date: 2026-08-15
- Source: commit `072811f` ("privacy-safe"), README «Privacy by design», AGENTS.md «Privacy constraints», `tests/check-project.mjs`. Reconstructed on 2026-12-31 from git history and project docs.

## Context

The code is published under the MIT licence (README), but the site carries guest lists, contact and payment details of a real event.

## Decision

The repository never contains guest lists, names of the couple, event dates or locations, addresses, payment data, private links or contact details. These values live only in the database (`content_settings`, `guest_groups`, `guests` and related tables) and are edited in the couple's area. `npm test` scans the repository for e-mail addresses, IBANs, timestamps and secrets and fails the build. Demo data (`database/demo-seed.sql`) is fictional.

## Consequences

Event-specific texts must come from settings, not templates. Notification texts carry at most the household name; e-mails never contain allergens or notes. Import sources with personal notes (e.g. the planning spreadsheet, commit `6c8f195`) stay out of the repository.
