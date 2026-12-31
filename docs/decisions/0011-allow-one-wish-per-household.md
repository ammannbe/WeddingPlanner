# 0011 – Allow one wish per household, optionally limited by household count

- Status: accepted
- Date: 2026-12-14
- Source: commits `f848184`, `06fe5dc`, `2628673` (merge `ac826ef`), README «Features» (Wishlist). Reconstructed on 2026-12-31 from git history and project docs.

## Context

The wishlist became money contributions (`f848184`), first with unlimited contributions per wish (`06fe5dc`).

## Decision

Each household picks one wish; a wish can be limited to a number of households. The choice can be undone. The payment part is shown only after a wish has been chosen (commit `9a18b37`).

## Alternatives considered

- Unlimited contributions per wish – replaced by `2628673`; reason not recorded.

## Consequences

The limit counts households, not people.
