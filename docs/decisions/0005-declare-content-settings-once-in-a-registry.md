# 0005 – Declare editable content settings once in a registry that drives form and validation

- Status: accepted
- Date: 2026-08-22
- Source: commit `59e6dcc` (body), AGENTS.md «Code conventions». Reconstructed on 2026-12-31 from git history and project docs.

## Context

Content settings were maintained by direct SQL. Some of them (locations, photo links) are structured lists stored as JSON.

## Decision

`app/Settings.php` declares every editable key once; the registry drives both the form in `templates/admin_settings.php` and the validation. Structured values are edited as rows and encoded to JSON on the server, so invalid JSON cannot reach the database. Uploaded SVGs (payment QR code) are rejected if they contain scripts, external references or event handlers.

## Consequences

New keys are added to the registry, not to the template.
