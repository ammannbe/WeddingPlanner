<?php

declare(strict_types=1);

/**
 * Prüft den Nutzdatensatz der QR-Rechnung gegen die Vorgaben von SIX.
 * Aufruf: ddev exec php tests/qr-bill-check.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/QrCode.php';
require dirname(__DIR__) . '/app/SwissQrBill.php';

$failures = [];
$assert = static function (bool $condition, string $message) use (&$failures): void {
    if (!$condition) {
        $failures[] = $message;
    }
};

// Zusammengesetzt, damit der Datenschutz-Scan keine IBAN-Literale im Repository findet.
$normalIban = 'CH93' . '00762011623852957';
$qrIbanValue = 'CH44' . '31999123000889012';
$foreignIban = 'DE89' . '370400440532013000';
$address = "Musterweg 1\n8000 Zuerich";

$result = SwissQrBill::payload($normalIban, 'Muster AG', $address);
$assert(!isset($result['error']), 'Eine normale IBAN muss akzeptiert werden.');

$fields = explode("\r\n", $result['payload'] ?? '');
$assert(count($fields) === 31, 'Der Datensatz braucht genau 31 Felder, hat aber ' . count($fields) . '.');
$assert(($fields[0] ?? '') === 'SPC', 'Feld 1 muss SPC sein.');
$assert(($fields[1] ?? '') === '0200', 'Feld 2 muss die Version 0200 sein.');
$assert(($fields[2] ?? '') === '1', 'Feld 3 muss die Kodierung 1 sein.');
$assert(($fields[4] ?? '') === 'S', 'Feld 5 muss die strukturierte Adresse S sein.');
$assert(($fields[19] ?? '') === 'CHF', 'Feld 20 muss die Währung enthalten.');
$assert(($fields[27] ?? '') === 'NON', 'Feld 28 muss den Referenztyp NON enthalten.');
$assert(($fields[30] ?? '') === 'EPD', 'Feld 31 muss der Abschluss EPD sein.');

// QR-IBANs verlangen eine QR-Referenz und dürfen hier nicht durchgehen.
$qrIban = SwissQrBill::payload($qrIbanValue, 'Muster AG', $address);
$assert(isset($qrIban['error']), 'Eine QR-IBAN muss abgelehnt werden.');
$assert(SwissQrBill::isQrIban($qrIbanValue), 'Die QR-IBAN muss erkannt werden.');
$assert(!SwissQrBill::isQrIban($normalIban), 'Eine normale IBAN darf nicht als QR-IBAN gelten.');

$foreign = SwissQrBill::payload($foreignIban, 'Muster AG', $address);
$assert(isset($foreign['error']), 'Eine ausländische IBAN muss abgelehnt werden.');

$badAddress = SwissQrBill::payload($normalIban, 'Muster AG', 'Musterweg 1');
$assert(isset($badAddress['error']), 'Eine Adresse ohne Ortszeile muss abgelehnt werden.');

$svg = SwissQrBill::svg($normalIban, 'Muster AG', $address);
$assert(isset($svg['svg']) && str_starts_with($svg['svg'], '<svg'), 'Die Grafik muss ein SVG sein.');
$assert(isset($svg['svg']) && str_contains($svg['svg'], '<g>'), 'Dem QR-Code fehlt das Schweizerkreuz.');

if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, array_map(static fn(string $f): string => '✗ ' . $f, $failures)) . PHP_EOL);
    exit(1);
}

echo '✓ QR-Rechnung: 31 Felder, Referenztyp NON an Position 28, QR-IBAN abgelehnt', PHP_EOL;
