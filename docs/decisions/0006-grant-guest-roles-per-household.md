# 0006 – Grant guest roles (toastmaster, witness) per household

- Status: accepted
- Date: 2026-08-23
- Source: commit `2129dd3` (body), README «Features». Reconstructed on 2026-12-31 from git history and project docs.

## Context

Toastmaster and witnesses need to see internal programme points that other guests do not see.

## Decision

People can be marked as toastmaster and/or witness, any number per household. Access to internal programme points is checked per household: the login is the household name, so individual members cannot be distinguished. Internal points are filtered on the server.

## Alternatives considered

- Per-person access – not possible with the household login (see [0003](0003-log-guests-in-with-the-household-name-only.md)).

## Consequences

Everybody in a household with a role sees the internal points. Existing programme points defaulted to visible on deploy so nothing disappeared.
