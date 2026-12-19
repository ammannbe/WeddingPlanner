<?php

declare(strict_types=1);

/**
 * Registry aller im Brautpaar-Bereich pflegbaren Inhaltseinstellungen.
 * Sie steuert Formularaufbau und Validierung, damit beides nicht auseinanderläuft.
 */
final class Settings
{
    public const PASSWORD_KEY = 'admin_password_hash';

    /** @return array<string, array{label:string, group:string, type:string, max?:int, hint?:string}> */
    public static function definitions(): array
    {
        return [
            'site_name' => ['label' => 'Seitenname', 'group' => 'general', 'type' => 'text', 'max' => 190],
            'partner_one' => ['label' => 'Name Partnerin oder Partner 1', 'group' => 'general', 'type' => 'text', 'max' => 190],
            'partner_two' => ['label' => 'Name Partnerin oder Partner 2', 'group' => 'general', 'type' => 'text', 'max' => 190],
            'timezone' => ['label' => 'Zeitzone', 'group' => 'general', 'type' => 'timezone'],

            'change_contact' => ['label' => 'E-Mail für Fragen zur An- und Abmeldung', 'group' => 'contact', 'type' => 'email', 'max' => 190, 'hint' => 'Wird bei Infos und Anmeldung verlinkt.'],
            'toastmaster_names' => ['label' => 'Tafelmajor (Namen)', 'group' => 'contact', 'type' => 'text', 'max' => 190, 'hint' => 'Ansprechpersonen für Programm, Menü und Allergien.'],
            'toastmaster_email' => ['label' => 'E-Mail Tafelmajor', 'group' => 'contact', 'type' => 'email', 'max' => 190],
            'toastmaster_phone' => ['label' => 'Telefon Tafelmajor', 'group' => 'contact', 'type' => 'text', 'max' => 40],

            'wedding_at' => ['label' => 'Hochzeitstermin', 'group' => 'dates', 'type' => 'datetime'],
            'rsvp_closes_at' => ['label' => 'Anmeldeschluss', 'group' => 'dates', 'type' => 'datetime'],
            'menu_release_at' => ['label' => 'Freigabe Menü', 'group' => 'dates', 'type' => 'datetime'],
            'wall_release_at' => ['label' => 'Freigabe Pinnwand', 'group' => 'dates', 'type' => 'datetime'],
            'photos_release_at' => ['label' => 'Freigabe Schnappschüsse Upload', 'group' => 'dates', 'type' => 'datetime'],
            'photos_download_release_at' => ['label' => 'Freigabe Schnappschüsse Download', 'group' => 'dates', 'type' => 'datetime'],
            'photos_release_end_at' => ['label' => 'Freigabe-Ende Schnappschüsse Upload', 'group' => 'dates', 'type' => 'datetime', 'hint' => 'Leer bedeutet: unbegrenzt.'],
            'photos_download_release_end_at' => ['label' => 'Freigabe-Ende Schnappschüsse Download', 'group' => 'dates', 'type' => 'datetime', 'hint' => 'Leer bedeutet: unbegrenzt.'],

            'accommodation_enabled' => ['label' => 'Hinweis zur Übernachtung anzeigen', 'group' => 'accommodation', 'type' => 'boolean', 'hint' => 'Zeigt auf der Anmeldeseite einen Hinweis zur Übernachtung. Gebucht wird direkt beim Hotel.'],
            'accommodation_location' => ['label' => 'Hotel / Ort der Übernachtung', 'group' => 'accommodation', 'type' => 'text', 'max' => 190],
            'accommodation_closes_at' => ['label' => 'Anmeldeschluss Übernachtung', 'group' => 'accommodation', 'type' => 'datetime'],
            'accommodation_url' => ['label' => 'Link zum Hotel', 'group' => 'accommodation', 'type' => 'url', 'max' => 500, 'hint' => 'Optional, beginnt mit https://'],
            'accommodation_prices' => ['label' => 'Zimmerpreise', 'group' => 'accommodation', 'type' => 'textarea', 'max' => 2000, 'rows' => 5, 'hint' => 'Eine Zeile pro Zimmerart: Bezeichnung | Preis. Erscheint im Popup «Preise anzeigen».'],
            'accommodation_prices_note' => ['label' => 'Hinweis zu den Preisen', 'group' => 'accommodation', 'type' => 'textarea', 'max' => 1000, 'rows' => 3],

            'photos_json' => ['label' => 'Fotolinks', 'group' => 'photos', 'type' => 'photos'],

            'bank_iban' => ['label' => 'IBAN', 'group' => 'bank', 'type' => 'text', 'max' => 60],
            'bank_account_holders' => ['label' => 'Kontoinhaber', 'group' => 'bank', 'type' => 'text', 'max' => 190],
            'bank_address' => ['label' => 'Adresse', 'group' => 'bank', 'type' => 'textarea', 'max' => 500],
        ];
    }

    /** @return array<string, string> */
    public static function groups(): array
    {
        return [
            'general' => 'Allgemein',
            'contact' => 'Kontakt',
            'dates' => 'Termine und Freigaben',
            'accommodation' => 'Übernachtung',
            'photos' => 'Schnappschüsse',
            'bank' => 'Bankverbindung',
        ];
    }

    /** @return array<int, array{key:string, label:string, type:string, max?:int, hint?:string}> */
    public static function definitionsForGroup(string $group): array
    {
        $fields = [];
        foreach (self::definitions() as $key => $definition) {
            if ($definition['group'] === $group) {
                $fields[] = ['key' => $key] + $definition;
            }
        }
        return $fields;
    }

    /** @return array<int, string> */
    public static function locationFields(): array
    {
        return ['time', 'title', 'name', 'address', 'map_url', 'google_maps_url', 'note'];
    }

    /**
     * Alle Programmpunkte, jeweils mit stabiler id fürs Autosave; fehlende ids werden ergänzt und gespeichert.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function locations(): array
    {
        $locations = array_values(setting_json('locations_json'));
        $changed = false;
        foreach ($locations as &$location) {
            if (empty($location['id'])) {
                $location['id'] = bin2hex(random_bytes(6));
                $changed = true;
            }
        }
        unset($location);
        if ($changed) {
            self::saveLocations($locations);
        }
        return $locations;
    }

    /** @param array<int, array<string, mixed>> $locations */
    public static function saveLocations(array $locations): void
    {
        set_content_setting('locations_json', json_encode($locations, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');
    }

    /** @return array<string, array{label:string, type:string, hint?:string}> */
    public static function photoFields(): array
    {
        return [
            'upload_url' => ['label' => 'Upload-Link', 'type' => 'url'],
            'download_url' => ['label' => 'Download-Link', 'type' => 'url'],
        ];
    }

    /**
     * Wandelt die Formulareingaben in speicherbare Werte um.
     *
     * @param array<string, mixed> $input
     * @return array{values: array<string, string>, errors: array<int, string>}
     */
    public static function validate(array $input): array
    {
        $values = [];
        $errors = [];

        foreach (self::definitions() as $key => $definition) {
            switch ($definition['type']) {
                case 'text':
                case 'textarea':
                    $value = trim((string) ($input[$key] ?? ''));
                    $max = $definition['max'] ?? 190;
                    if (text_length($value) > $max) {
                        $errors[] = sprintf('%s ist zu lang (maximal %d Zeichen).', $definition['label'], $max);
                        break;
                    }
                    $values[$key] = $value;
                    break;

                case 'timezone':
                    $value = trim((string) ($input[$key] ?? ''));
                    if ($value === '') {
                        $values[$key] = 'UTC';
                        break;
                    }
                    if (!in_array($value, DateTimeZone::listIdentifiers(), true)) {
                        $errors[] = 'Die Zeitzone ist unbekannt.';
                        break;
                    }
                    $values[$key] = $value;
                    break;

                case 'datetime':
                    $value = trim((string) ($input[$key] ?? ''));
                    if ($value === '') {
                        $values[$key] = '';
                        break;
                    }
                    $parsed = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $value, event_timezone());
                    if ($parsed === false) {
                        $errors[] = sprintf('%s ist kein gültiger Zeitpunkt.', $definition['label']);
                        break;
                    }
                    $values[$key] = $parsed->format('Y-m-d H:i:s');
                    break;

                case 'boolean':
                    $values[$key] = ($input[$key] ?? '') === '1' ? '1' : '0';
                    break;

                case 'email':
                    $value = trim((string) ($input[$key] ?? ''));
                    if ($value !== '' && (text_length($value) > ($definition['max'] ?? 190) || filter_var($value, FILTER_VALIDATE_EMAIL) === false)) {
                        $errors[] = sprintf('%s ist keine gültige E-Mail-Adresse.', $definition['label']);
                        break;
                    }
                    $values[$key] = $value;
                    break;

                case 'url':
                    $value = trim((string) ($input[$key] ?? ''));
                    $max = $definition['max'] ?? 500;
                    if ($value !== '' && (text_length($value) > $max || !preg_match('#^https?://#i', $value) || filter_var($value, FILTER_VALIDATE_URL) === false)) {
                        $errors[] = sprintf('%s ist kein gültiger Link.', $definition['label']);
                        break;
                    }
                    $values[$key] = $value;
                    break;

                case 'photos':
                    $values[$key] = self::encodePhotos($input['photos'] ?? [], $errors);
                    break;
            }
        }

        if (($values['accommodation_enabled'] ?? '0') === '1') {
            if (($values['accommodation_location'] ?? '') === '') {
                $errors[] = 'Bitte gebt den Ort der Übernachtung an.';
            }
        }

        return ['values' => $values, 'errors' => $errors];
    }

    /**
     * Validiert und normalisiert einen einzelnen Programmpunkt fürs Autosave.
     *
     * @return array{time:string, title:string, name:string, address:string, map_url:string, google_maps_url:string, note:string, public:bool}|null
     */
    public static function normalizeLocation(mixed $row, string &$error): ?array
    {
        if (!is_array($row)) {
            $error = 'Der Programmpunkt ist ungültig.';
            return null;
        }

        $entry = [];
        foreach (self::locationFields() as $field) {
            $entry[$field] = trim((string) ($row[$field] ?? ''));
            $max = match ($field) {
                'note' => 2000,
                'google_maps_url' => 1000,
                default => 300,
            };
            if (text_length($entry[$field]) > $max) {
                $error = sprintf('Ein Wert ist zu lang (maximal %d Zeichen).', $max);
                return null;
            }
        }
        if ($entry['map_url'] !== '') {
            $coordinates = self::parseCoordinates($entry['map_url']);
            if ($coordinates !== null) {
                $entry['map_url'] = $coordinates;
            } elseif (!self::isSafeUrl($entry['map_url'])) {
                $error = 'Der Kartenlink ist ungültig. Erlaubt sind nur https-Adressen oder Koordinaten wie "47.3769, 8.5417".';
                return null;
            }
        }
        if ($entry['google_maps_url'] !== '' && self::normalizeGoogleMapsUrl($entry['google_maps_url']) === null) {
            $error = 'Der Google-Maps-Link ist ungültig. Erlaubt sind nur https-Links von Google Maps (google.com/maps, maps.app.goo.gl).';
            return null;
        }
        $entry['public'] = ($row['public'] ?? '') === '1';

        return $entry;
    }

    /** @param array<int, string> $errors */
    private static function encodePhotos(mixed $row, array &$errors): string
    {
        if (!is_array($row)) {
            return '{}';
        }

        $photos = [];
        foreach (array_keys(self::photoFields()) as $field) {
            $value = trim((string) ($row[$field] ?? ''));
            if ($value === '') {
                continue;
            }
            if (text_length($value) > 500) {
                $errors[] = 'Ein Fotolink ist zu lang (maximal 500 Zeichen).';
                return '{}';
            }
            if (str_ends_with($field, '_url') && !self::isSafeUrl($value)) {
                $errors[] = 'Ein Fotolink ist ungültig. Erlaubt sind nur https-Adressen.';
                return '{}';
            }
            $photos[$field] = $value;
        }

        return json_encode($photos, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
    }

    /**
     * Returns the trimmed link when it is empty or an https link to Google Maps, otherwise null.
     * Accepted: google.<tld>/maps…, maps.google.<tld>, maps.app.goo.gl and goo.gl/maps…
     */
    public static function normalizeGoogleMapsUrl(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (strlen($value) > 1000 || preg_match('/\s/', $value) === 1) {
            return null;
        }
        $parts = parse_url($value);
        if ($parts === false || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $google = '(?:google\.[a-z]{2,3}(?:\.[a-z]{2})?)';
        $allowed = preg_match('/^maps\.' . $google . '$/', $host) === 1
            || (preg_match('/^(?:www\.)?' . $google . '$/', $host) === 1 && ($path === '/maps' || str_starts_with($path, '/maps/')))
            || $host === 'maps.app.goo.gl'
            || ($host === 'goo.gl' && str_starts_with($path, '/maps'));

        return $allowed ? $value : null;
    }

    private static function isSafeUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && str_starts_with(strtolower($value), 'https://');
    }

    /**
     * Normalisiert "47.3769, 8.5417" zu "47.3769,8.5417"; null heisst: keine Koordinaten.
     */
    public static function parseCoordinates(string $value): ?string
    {
        $value = str_replace(["\u{00A0}", ';'], [' ', ','], trim($value));
        if (!preg_match('/^(-?\d+(?:\.\d+)?)[,\s]\s*(-?\d+(?:\.\d+)?)$/', $value, $matches)) {
            return null;
        }

        $latitude = (float) $matches[1];
        $longitude = (float) $matches[2];
        if (abs($latitude) > 90 || abs($longitude) > 180) {
            return null;
        }

        return $latitude . ',' . $longitude;
    }

    /**
     * Erlaubt nur statisches SVG: Skripte, externe Referenzen und Eventhandler werden abgewiesen.
     */
    public static function sanitizeQrSvg(string $svg): ?string
    {
        $svg = trim($svg);
        if ($svg === '' || !str_starts_with($svg, '<svg') || !str_contains($svg, '</svg>')) {
            return null;
        }

        $forbidden = ['<script', '<foreignobject', '<iframe', '<embed', '<object', '<use', '<animate', 'xlink:href', 'javascript:', 'data:text/html', '<!entity', '<!doctype'];
        $lowered = strtolower($svg);
        foreach ($forbidden as $needle) {
            if (str_contains($lowered, $needle)) {
                return null;
            }
        }
        if (preg_match('/\son[a-z]+\s*=/i', $svg) === 1) {
            return null;
        }

        return $svg;
    }
}
