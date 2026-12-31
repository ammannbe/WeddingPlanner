# 0012 – Show maps with self-hosted Leaflet, loaded only after a click

- Status: accepted
- Date: 2026-12-19
- Source: commits `bef8e12`, `4a488a9`, `1535c9a`, README «Fonts and licenses». Reconstructed on 2026-12-31 from git history and project docs.

## Context

Programme points link to locations. The first version used `geo:` links (on iOS unsupported, commit `1535c9a` opened Apple Maps instead).

## Decision

An on-page OpenStreetMap map with Leaflet, self-hosted in `web/assets/vendor/leaflet/` (BSD 2-Clause, licence in `docs/licenses/`). Leaflet and the tiles load only after a guest clicks a map link, so no map server is contacted before that. The dialog footer offers open-in-maps links.

## Alternatives considered

- `geo:` links – replaced by `bef8e12`.

## Consequences

The CSP allows only `https://tile.openstreetmap.org` as external image source (`Security`, `img-src`).
