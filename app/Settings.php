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
            'change_contact' => ['label' => 'Kontakt für Änderungen', 'group' => 'general', 'type' => 'text', 'max' => 190, 'hint' => 'E-Mail-Adresse, die bei Infos und Anmeldung verlinkt wird.'],

            'wedding_at' => ['label' => 'Hochzeitstermin', 'group' => 'dates', 'type' => 'datetime'],
            'rsvp_closes_at' => ['label' => 'Anmeldeschluss', 'group' => 'dates', 'type' => 'datetime'],
            'menu_release_at' => ['label' => 'Freigabe Menü', 'group' => 'dates', 'type' => 'datetime'],
            'photos_release_at' => ['label' => 'Freigabe Schnappschüsse', 'group' => 'dates', 'type' => 'datetime'],
            'wall_release_at' => ['label' => 'Freigabe Pinnwand', 'group' => 'dates', 'type' => 'datetime'],

            'photos_json' => ['label' => 'Fotolinks', 'group' => 'photos', 'type' => 'photos'],
            'locations_json' => ['label' => 'Programm und Orte', 'group' => 'locations', 'type' => 'locations'],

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
            'dates' => 'Termine und Freigaben',
            'locations' => 'Programm und Orte',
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
        return ['time', 'title', 'name', 'address', 'map_url'];
    }

    /** @return array<string, array{label:string, type:string, hint?:string}> */
    public static function photoFields(): array
    {
        return [
            'upload_url' => ['label' => 'Upload-Link', 'type' => 'url'],
            'upload_expires' => ['label' => 'Upload verfügbar bis', 'type' => 'text', 'hint' => 'Freier Text, erscheint als Hinweis im Satz „Der Upload ist bis … geöffnet.“'],
            'download_url' => ['label' => 'Download-Link', 'type' => 'url'],
            'download_expires' => ['label' => 'Download verfügbar bis', 'type' => 'text', 'hint' => 'Freier Text, erscheint als Hinweis im Satz „Der Download ist bis … verfügbar.“'],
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

                case 'locations':
                    $values[$key] = self::encodeLocations($input['locations'] ?? [], $errors);
                    break;

                case 'photos':
                    $values[$key] = self::encodePhotos($input['photos'] ?? [], $errors);
                    break;
            }
        }

        return ['values' => $values, 'errors' => $errors];
    }

    /** @param array<int, string> $errors */
    private static function encodeLocations(mixed $rows, array &$errors): string
    {
        if (!is_array($rows)) {
            return '[]';
        }

        $locations = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $entry = [];
            foreach (self::locationFields() as $field) {
                $entry[$field] = trim((string) ($row[$field] ?? ''));
            }
            if (implode('', $entry) === '') {
                continue;
            }
            foreach ($entry as $field => $value) {
                if (text_length($value) > 300) {
                    $errors[] = 'Ein Programmpunkt enthält einen zu langen Wert (maximal 300 Zeichen).';
                    return '[]';
                }
                if ($field === 'map_url' && $value !== '' && !self::isSafeUrl($value)) {
                    $errors[] = 'Ein Kartenlink ist ungültig. Erlaubt sind nur https-Adressen.';
                    return '[]';
                }
            }
            $locations[] = $entry;
        }

        return json_encode($locations, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]';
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

    private static function isSafeUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && str_starts_with(strtolower($value), 'https://');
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
