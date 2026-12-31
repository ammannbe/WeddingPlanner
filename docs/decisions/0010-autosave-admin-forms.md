# 0010 – Autosave the couple's forms instead of save buttons

- Status: accepted
- Date: 2026-12-14
- Source: commit `5b7bc3e` (merge `96094c7`), earlier steps `a921742`, `f6aa611`, README «Features» ("Forms save automatically"). Reconstructed on 2026-12-31 from git history and project docs.

## Context

Programme, packing list, planning and budget already saved per row via AJAX (from August 2026); the other admin forms still had save buttons.

## Decision

All admin forms of the couple's area save automatically; manual save buttons were removed.

## Alternatives considered

- Manual save buttons – replaced; reason not recorded.

## Consequences

Every admin form needs an autosave endpoint with CSRF and validation feedback in place.
