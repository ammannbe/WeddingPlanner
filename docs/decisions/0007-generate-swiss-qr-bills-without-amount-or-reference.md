# 0007 – Generate Swiss QR bills in-house, without amount or reference; refuse QR-IBANs

- Status: accepted
- Date: 2026-08-23
- Source: commits `a46fdbb` (body) and `af3a9f4`, `app/SwissQrBill.php`, `tests/qr-bill-check.php`. Reconstructed on 2026-12-31 from git history and project docs.

## Context

Guests contribute money to wishes and need the bank details as a scannable QR bill.

## Decision

`QrCode` and `SwissQrBill` generate a QR bill without amount and without reference (reference type `NON`). The payload follows the SIX implementation guidelines field by field. QR-IBANs are refused with an explanation, because they require a QR reference on every payment. The stored QR bill is rebuilt when the bank details change.

## Consequences

`NON` belongs in field 28; an earlier draft shifted it to 29 and banks rejected the code. `tests/qr-bill-check.php` guards the field order; the payload was verified byte-identical to the Python `qrbill` library.
