<?php

declare(strict_types=1);

/**
 * Erzeugt den Nutzdatensatz einer Swiss QR Bill (Version 2.0) ohne Betrag und ohne Referenz.
 * Grundlage sind die Implementation Guidelines von SIX.
 */
final class SwissQrBill
{
    /** Der Schweizer Zahlungsverkehr kennt nur diese beiden Währungen. */
    private const CURRENCY = 'CHF';

    public static function normalizeIban(string $iban): string
    {
        return strtoupper(preg_replace('/\s+/', '', $iban) ?? '');
    }

    /**
     * QR-IBANs (Institutsnummer 30000-31999) verlangen zwingend eine QR-Referenz
     * und lassen sich deshalb nicht für eine Rechnung ohne Referenz verwenden.
     */
    public static function isQrIban(string $iban): bool
    {
        $iban = self::normalizeIban($iban);
        if (preg_match('/^(CH|LI)\d{2}(\d{5})/', $iban, $matches) !== 1) {
            return false;
        }
        $institute = (int) $matches[2];
        return $institute >= 30000 && $institute <= 31999;
    }

    public static function isSupportedIban(string $iban): bool
    {
        // CH und LI verwenden 21 Stellen: Land, zwei Prüfziffern, 17 alphanumerische Zeichen.
        $iban = self::normalizeIban($iban);
        if (preg_match('/^(CH|LI)\d{2}[0-9A-Z]{17}$/', $iban) !== 1) {
            return false;
        }

        // Prüfziffer nach ISO 7064 (Mod 97-10).
        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $digits = '';
        foreach (str_split($rearranged) as $character) {
            $digits .= ctype_alpha($character) ? (string) (ord($character) - 55) : $character;
        }
        $remainder = 0;
        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }
        return $remainder === 1;
    }

    /**
     * Zerlegt eine mehrzeilige Adresse in Strasse, Nummer, PLZ und Ort.
     *
     * @return array{street:string, building:string, postal_code:string, town:string}|null
     */
    public static function parseAddress(string $address): ?array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|,/', $address) ?: [])));
        if (count($lines) < 2) {
            return null;
        }

        $streetLine = $lines[count($lines) - 2];
        $townLine = $lines[count($lines) - 1];

        $street = $streetLine;
        $building = '';
        if (preg_match('/^(.*?)\s+(\d+\s*[a-zA-Z]?)$/u', $streetLine, $matches) === 1) {
            $street = trim($matches[1]);
            $building = trim($matches[2]);
        }

        if (preg_match('/^\s*([A-Z]{0,2}[\s-]?\d{4,5})\s+(.+)$/u', $townLine, $matches) !== 1) {
            return null;
        }

        return [
            'street' => mb_substr($street, 0, 70, 'UTF-8'),
            'building' => mb_substr($building, 0, 16, 'UTF-8'),
            'postal_code' => mb_substr(trim($matches[1]), 0, 16, 'UTF-8'),
            'town' => mb_substr(trim($matches[2]), 0, 35, 'UTF-8'),
        ];
    }

    /**
     * @return array{payload:string}|array{error:string}
     */
    public static function payload(string $iban, string $creditorName, string $address): array
    {
        $iban = self::normalizeIban($iban);
        if (!self::isSupportedIban($iban)) {
            return ['error' => 'Für eine QR-Rechnung braucht es eine gültige Schweizer oder Liechtensteiner IBAN.'];
        }
        if (self::isQrIban($iban)) {
            return ['error' => 'Diese IBAN ist eine QR-IBAN und verlangt eine QR-Referenz je Zahlung. Für die Hochzeitsseite braucht es die normale IBAN eures Kontos.'];
        }

        $creditorName = trim($creditorName);
        if ($creditorName === '') {
            return ['error' => 'Für eine QR-Rechnung braucht es den Namen der Kontoinhaber.'];
        }

        $parsed = self::parseAddress($address);
        if ($parsed === null) {
            return ['error' => 'Die Adresse braucht eine Zeile mit Strasse und eine Zeile mit Postleitzahl und Ort.'];
        }

        // Feldreihenfolge nach den Implementation Guidelines von SIX, Version 2.0.
        $fields = [
            'SPC',                                          // 1  QRType
            '0200',                                         // 2  Version
            '1',                                            // 3  Coding
            $iban,                                          // 4  IBAN
            'S',                                            // 5  Cdtr AdrTp
            mb_substr($creditorName, 0, 70, 'UTF-8'),        // 6  Cdtr Name
            $parsed['street'],                              // 7  Cdtr Street
            $parsed['building'],                            // 8  Cdtr BldgNb
            $parsed['postal_code'],                         // 9  Cdtr PstCd
            $parsed['town'],                                // 10 Cdtr TwnNm
            'CH',                                           // 11 Cdtr Ctry
            '', '', '', '', '', '', '',                     // 12-18 UltmtCdtr, leer
            '',                                             // 19 Amt, ohne Betrag
            self::CURRENCY,                                 // 20 Ccy
            '', '', '', '', '', '', '',                     // 21-27 UltmtDbtr, leer
            'NON',                                          // 28 RmtInf Tp
            '',                                             // 29 RmtInf Ref
            '',                                             // 30 RmtInf Ustrd
            'EPD',                                          // 31 Trailer
        ];

        return ['payload' => implode("\r\n", $fields)];
    }

    /**
     * Baut die QR-Grafik inklusive des vorgeschriebenen Schweizerkreuzes.
     *
     * @return array{svg:string}|array{error:string}
     */
    public static function svg(string $iban, string $creditorName, string $address, int $size = 256): array
    {
        $result = self::payload($iban, $creditorName, $address);
        if (isset($result['error'])) {
            return $result;
        }

        $code = QrCode::svg($result['payload'], $size);
        if (preg_match('/viewBox="0 0 (\d+) /', $code, $matches) !== 1) {
            return ['error' => 'Der QR-Code konnte nicht erzeugt werden.'];
        }
        $cross = self::crossMarkup((int) $matches[1]);

        return ['svg' => str_replace('</svg>', $cross . '</svg>', $code)];
    }

    /**
     * Das Kreuz misst 7 mm bei 46 mm Kantenlänge, also gut 15 Prozent der Breite.
     */
    private static function crossMarkup(int $viewBox): string
    {
        $side = $viewBox * 0.152;
        $offset = ($viewBox - $side) / 2;
        $barLong = $side * 0.62;
        $barShort = $side * 0.20;

        return sprintf(
            '<g><rect x="%1$.2f" y="%2$.2f" width="%3$.2f" height="%3$.2f" fill="#ffffff"/>'
            . '<rect x="%1$.2f" y="%2$.2f" width="%3$.2f" height="%3$.2f" fill="#000000" stroke="#ffffff" stroke-width="%4$.2f"/>'
            . '<rect x="%5$.2f" y="%6$.2f" width="%7$.2f" height="%8$.2f" fill="#ffffff"/>'
            . '<rect x="%9$.2f" y="%10$.2f" width="%8$.2f" height="%7$.2f" fill="#ffffff"/></g>',
            $offset,
            $offset,
            $side,
            $side * 0.06,
            $offset + ($side - $barLong) / 2,
            $offset + ($side - $barShort) / 2,
            $barLong,
            $barShort,
            $offset + ($side - $barShort) / 2,
            $offset + ($side - $barLong) / 2
        );
    }
}
