<?php

declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return $path === '' ? '/' : '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    if (is_fetch_request()) {
        header('Content-Type: application/json; charset=utf-8');
        if (($_SERVER['HTTP_X_AUTOSAVE'] ?? '') === '1') {
            // Autosave stays on the page: answer with the flash message instead of a redirect and consume it.
            $flashes = pull_flashes();
            $errors = array_values(array_filter($flashes, static fn (array $flash): bool => $flash['type'] === 'error'));
            if ($errors !== []) {
                http_response_code(422);
            }
            $message = ($errors[0] ?? end($flashes) ?: ['message' => ''])['message'];
            echo json_encode(['ok' => $errors === [], 'message' => $message, 'error' => $errors === [] ? null : $message]);
            exit;
        }
        // Der Flash bleibt in der Session erhalten, bis der Browser die Zielseite normal lädt.
        echo json_encode(['redirect' => url($path)]);
        exit;
    }
    header('Location: ' . url($path), true, 303);
    exit;
}

/**
 * Sends the redirect to the client first and only then runs $work (e.g. mails and pushes), so the visitor never
 * waits for slow third parties. Errors in $work are logged and never reach the client.
 */
function redirect_then(string $path, callable $work): never
{
    $body = '';
    if (is_fetch_request()) {
        header('Content-Type: application/json; charset=utf-8');
        $body = (string) json_encode(['redirect' => url($path)]);
    } else {
        header('Location: ' . url($path), true, 303);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    ignore_user_abort(true);

    if (function_exists('fastcgi_finish_request')) {
        echo $body;
        fastcgi_finish_request();
    } else {
        // Fallback without FPM: announce the exact length and close the connection, then flush.
        if (!headers_sent()) {
            header('Content-Length: ' . strlen($body));
            header('Connection: close');
        }
        echo $body;
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }

    try {
        $work();
    } catch (Throwable $exception) {
        error_log('redirect_then: ' . $exception->getMessage());
    }
    exit;
}

/** Erkennt Formularanfragen, die per fetch aus dem Brautpaar-Bereich ohne Seitenwechsel gesendet wurden. */
function is_fetch_request(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function require_post(): void
{
    if (request_method() !== 'POST') {
        http_response_code(405);
        throw new RuntimeException('Diese Aktion ist nicht erlaubt.');
    }
    Csrf::verify($_POST['_csrf'] ?? null);
}

function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int, array{type:string, message:string}> */
function pull_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

function view(string $template, array $data = [], string $title = ''): void
{
    $templatePath = APP_ROOT . '/templates/' . $template . '.php';
    if (!is_file($templatePath)) {
        throw new RuntimeException('Die angeforderte Ansicht fehlt.');
    }

    extract($data, EXTR_SKIP);
    $pageTitle = $title;
    $flashes = pull_flashes();
    ob_start();
    require $templatePath;
    $content = (string) ob_get_clean();
    require APP_ROOT . '/templates/layout.php';
}

function setting(string $key, ?string $default = null): ?string
{
    return content_setting($key, $default);
}

/** @return array<string, mixed> */
function setting_json(string $key): array
{
    $decoded = json_decode((string) setting($key, '{}'), true);
    return is_array($decoded) ? $decoded : [];
}

function event_timezone(): DateTimeZone
{
    try {
        return new DateTimeZone((string) setting('timezone', 'UTC'));
    } catch (Throwable) {
        return new DateTimeZone('UTC');
    }
}

function now_in_event_timezone(): DateTimeImmutable
{
    return new DateTimeImmutable('now', event_timezone());
}

function setting_datetime(string $key): ?DateTimeImmutable
{
    $value = trim((string) setting($key, ''));
    if ($value === '') {
        return null;
    }
    try {
        return new DateTimeImmutable($value, event_timezone());
    } catch (Throwable) {
        return null;
    }
}

function released(string $settingKey): bool
{
    $releaseAt = setting_datetime($settingKey);
    return $releaseAt !== null && now_in_event_timezone() >= $releaseAt;
}

/**
 * Zustand eines Zeitfensters: 'pending' vor der Freigabe, 'open', 'expired' danach.
 */
function release_window(string $startKey, string $endKey): string
{
    $endAt = setting_datetime($endKey);
    if ($endAt !== null && now_in_event_timezone() > $endAt) {
        return 'expired';
    }
    return released($startKey) ? 'open' : 'pending';
}

function format_event_date(?DateTimeImmutable $dateTime, bool $withTime = false): string
{
    if ($dateTime === null) {
        return '';
    }
    $months = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    $formatted = $dateTime->format('j.') . ' ' . $months[(int) $dateTime->format('n')] . ' ' . $dateTime->format('Y');
    return $withTime ? $formatted . ', ' . $dateTime->format('H:i') . ' Uhr' : $formatted;
}

/**
 * Erkennt, ob im Gast-Login der Name des Brautpaars eingegeben wurde (beide Namen, in beliebiger
 * Reihenfolge, oder ein einzelner vollständiger Name). Wer so landet, wird zum Brautpaar-Login geleitet.
 */
function is_couple_login(string $input): bool
{
    $names = [];
    foreach (['partner_one', 'partner_two'] as $key) {
        $name = Security::normalizeLogin((string) setting($key, ''));
        if ($name === '') {
            return false;
        }
        $names[] = $name;
    }

    $canonical = static function (string $value): string {
        $value = Security::normalizeLogin($value);
        $value = preg_replace('/\s*(?:&|\+)\s*|\s+(?:und|and|u\.)\s+/u', ' & ', $value) ?? $value;
        return trim($value);
    };

    $first = static fn (string $name): string => explode(' ', $name, 2)[0];
    $candidates = [$names[0], $names[1]];
    foreach ([[0, 1], [1, 0]] as [$x, $y]) {
        // Full names, first names only, and "first & first surname" (shared surname) and the mixed forms.
        $candidates[] = $names[$x] . ' & ' . $names[$y];
        $candidates[] = $first($names[$x]) . ' & ' . $first($names[$y]);
        $candidates[] = $first($names[$x]) . ' & ' . $names[$y];
        $candidates[] = $names[$x] . ' & ' . $first($names[$y]);
    }

    return in_array($canonical($input), array_map($canonical, $candidates), true);
}

/**
 * Zimmerpreise aus der Einstellung «accommodation_prices»: eine Zeile pro Zimmerart, «Bezeichnung | Preis».
 *
 * @return array<int, array{name:string, price:string}>
 */
function accommodation_price_rows(): array
{
    $rows = [];
    foreach (preg_split('/\R/u', (string) setting('accommodation_prices', '')) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        [$name, $price] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
        $rows[] = ['name' => $name, 'price' => $price];
    }
    return $rows;
}

/** Abhak-Liste der Haushalte: Spalte => Beschriftung. */
function guest_checklist(): array
{
    return [
        'invitation_done' => 'Einladung',
        'place_card_done' => 'Namenskarte / Gastgeschenk',
        'thanks_card_done' => 'Dankeskarte',
    ];
}

/** Auslastung eines Wunsches in Haushalten (nicht Personen); $limit null = unbegrenzt. */
function household_label(int $count, ?int $limit): string
{
    if ($limit === null) {
        return match (true) {
            $count <= 0 => 'Noch kein Beitrag',
            $count === 1 => '1 Haushalt beteiligt sich bereits',
            default => $count . ' Haushalte beteiligen sich bereits',
        };
    }
    return $count . ' von ' . $limit . ($limit === 1 ? ' Haushalt' : ' Haushalten');
}

/** Gespeichertes Limit eines Wunsches als int oder null (unbegrenzt). */
function wish_limit(array $item): ?int
{
    return $item['max_households'] === null ? null : max(1, (int) $item['max_households']);
}

/** Gemeinsame Version für CSS, JS und Service-Worker; ändert sich automatisch, sobald eine der Dateien geändert wird. */
function asset_version(): string
{
    static $version = null;
    if ($version === null) {
        $hash = '';
        foreach (['/assets/styles.css', '/assets/app.js', '/sw.js'] as $file) {
            $hash .= (string) @md5_file(APP_ROOT . '/web' . $file);
        }
        $version = substr(md5($hash), 0, 10);
    }
    return $version;
}

/** Inline-SVG-Icon (24x24, Linienstil, Farbe über currentColor) für die Kacheln der Gästeseiten. */
function icon(string $name): string
{
    $shapes = [
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5"/><circle cx="12" cy="7.6" r=".6" fill="currentColor"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/>',
        'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M4.5 12v8a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1v-8M12 8v13"/><path d="M12 8c-1.4-3.2-5-3.6-5-1.3 0 1.6 2 1.3 5 1.3zm0 0c1.4-3.2 5-3.6 5-1.3 0 1.6-2 1.3-5 1.3z"/>',
        'pencil' => '<path d="M4 20l1-4L16.5 4.5a2.1 2.1 0 0 1 3 3L8 19l-4 1z"/><path d="M14.5 6.5l3 3"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'download' => '<path d="M12 4v12M7 11l5 5 5-5M4 20h16"/>',
        'bell' => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'camera' => '<path d="M4 8h3l1.5-2h7L17 8h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><circle cx="12" cy="13" r="3.5"/>',
        'cutlery' => '<path d="M5 3v5a2 2 0 0 0 4 0V3M7 3v18"/><path d="M16 21V3c2.6 1.2 4 4.2 4 8h-4"/>',
    ];
    if (!isset($shapes[$name])) {
        return '';
    }
    return '<svg class="icon" viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $shapes[$name] . '</svg>';
}

/** Runder Pfeil-Button, der sanft nach unten scrollt; app.js blendet ihn am Seitenende aus. */
function scroll_hint(): string
{
    return '<button type="button" class="scroll-hint" data-scroll-hint aria-label="Nach unten scrollen" hidden>'
        . '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M6 13l6 6 6-6"/></svg>'
        . '</button>';
}

/** Absoluter Login-Link eines Haushalts, den das Brautpaar an Gäste senden kann. */
function guest_login_url(int $groupId, string $normalizedLogin): string
{
    return site_base_url() . '/einladung/' . $groupId . '.' . Auth::guestLinkSignature($groupId, $normalizedLogin);
}

/** Basis-URL der aktuellen Anfrage (Schema und Host), ohne abschliessenden Schrägstrich. */
function site_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
    return ($https ? 'https' : 'http') . '://' . $host;
}

/** True, wenn die angemeldete Gästegruppe nur aus einer Person besteht (Ansprache «du» statt «ihr»). */
function guest_is_single(): bool
{
    static $single = null;
    $single ??= (static function (): bool {
        $group = Auth::guestGroup();
        return $group !== null && (int) ($group['guest_count'] ?? 0) === 1;
    })();
    return $single;
}

/** Wählt die Formulierung nach Ansprache: Mehrzahl («ihr») oder Einzahl («du»). */
function you(string $plural, string $singular): string
{
    return guest_is_single() ? $singular : $plural;
}

function partner_initial(string $settingKey): string
{
    $name = trim((string) setting($settingKey, ''));
    return $name === '' ? '?' : text_slice($name, 0, 1);
}

/**
 * Alle Einstellungen werden einmal pro Request geladen; das Layout allein liest sonst rund ein Dutzend Schlüssel.
 *
 * @return array<string, string|null>
 */
function content_settings_cache(bool $reset = false): array
{
    /** @var array<string, string|null>|null $cache */
    static $cache = null;

    if ($reset) {
        $cache = null;
        return [];
    }
    if ($cache !== null) {
        return $cache;
    }

    $cache = [];
    foreach (Database::connection()->query('SELECT setting_key, setting_value FROM content_settings')->fetchAll() as $row) {
        $cache[(string) $row['setting_key']] = $row['setting_value'] === null ? null : (string) $row['setting_value'];
    }
    return $cache;
}

function reset_content_setting_cache(): void
{
    content_settings_cache(true);
}

function content_setting(string $key, ?string $default = null): ?string
{
    $cache = content_settings_cache();
    return array_key_exists($key, $cache) ? ($cache[$key] ?? $default) : $default;
}

function set_content_setting(string $key, ?string $value): void
{
    set_content_settings([$key => $value]);
}

/** @param array<string, string|null> $values */
function set_content_settings(array $values): void
{
    if ($values === []) {
        return;
    }

    $pdo = Database::connection();
    $statement = $pdo->prepare(
        'INSERT INTO content_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }
    try {
        foreach ($values as $key => $value) {
            $statement->execute(['setting_key' => $key, 'setting_value' => $value]);
        }
        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $exception) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    reset_content_setting_cache();
}

/**
 * Kartenlink eines Programmpunkts: Koordinaten, eine fertige URL und/oder ein eigener Google-Maps-Link.
 * Bei Koordinaten öffnet ein Klick eine OpenStreetMap-Karte direkt auf der Seite (Dialog, siehe app.js);
 * ein hinterlegter Google-Maps-Link ersetzt dort den aus den Koordinaten gebauten Link.
 * Ohne JavaScript führt der Link auf openstreetmap.org.
 */
function map_link(string $value, string $title = '', string $googleUrl = ''): string
{
    $value = trim($value);
    $googleUrl = Settings::normalizeGoogleMapsUrl($googleUrl) ?? '';
    if ($value === '' && $googleUrl === '') {
        return '';
    }
    if ($value === '') {
        $value = $googleUrl;
    }

    $coordinates = Settings::parseCoordinates($value);
    if ($coordinates === null) {
        return sprintf(
            '<a class="text-link" href="%s" target="_blank" rel="noopener noreferrer">Karte öffnen →</a>',
            h($value)
        );
    }

    [$latitude, $longitude] = explode(',', $coordinates);

    return sprintf(
        '<a class="text-link" href="%s" data-map-lat="%s" data-map-lon="%s" data-map-title="%s"%s target="_blank" rel="noopener noreferrer">Karte öffnen →</a>',
        h(sprintf('https://www.openstreetmap.org/?mlat=%s&mlon=%s#map=17/%s/%s', $latitude, $longitude, $latitude, $longitude)),
        h($latitude),
        h($longitude),
        h(trim($title)),
        $googleUrl === '' ? '' : sprintf(' data-map-google="%s"', h($googleUrl))
    );
}

/**
 * Neutralises spreadsheet formulas in CSV cells (CSV injection): text starting with = + - @, a tab or a carriage
 * return, also after leading whitespace, gets a leading single quote. Plain numbers stay untouched.
 */
function csv_safe_cell(mixed $value): mixed
{
    if (!is_string($value) || preg_match('/^-?\d+(?:[.,]\d+)?$/', $value) === 1) {
        return $value;
    }
    return preg_match('/^[\s]*[=+\-@\t\r]/u', $value) === 1 ? "'" . $value : $value;
}

function text_length(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

function text_slice(string $value, int $start, int $length): string
{
    return mb_substr($value, $start, $length, 'UTF-8');
}
