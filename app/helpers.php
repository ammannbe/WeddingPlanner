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
        // Der Flash bleibt in der Session erhalten, bis der Browser die Zielseite normal lädt.
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['redirect' => url($path)]);
        exit;
    }
    header('Location: ' . url($path), true, 303);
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
 * Kartenlink eines Programmpunkts: entweder eine fertige URL oder Koordinaten.
 * Bei Koordinaten wird auf dem Handy die Karten-App (geo:) und sonst OpenStreetMap geöffnet.
 */
function map_link(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    $coordinates = Settings::parseCoordinates($value);
    if ($coordinates === null) {
        return sprintf(
            '<a class="text-link" href="%s" target="_blank" rel="noopener noreferrer">Karte öffnen →</a>',
            h($value)
        );
    }

    [$latitude, $longitude] = explode(',', $coordinates);
    $osm = sprintf(
        'https://www.openstreetmap.org/?mlat=%s&mlon=%s#map=17/%s/%s',
        $latitude,
        $longitude,
        $latitude,
        $longitude
    );

    return sprintf(
        '<a class="text-link" href="%s" data-geo-url="geo:%s?q=%s" target="_blank" rel="noopener noreferrer">Karte öffnen →</a>',
        h($osm),
        h($coordinates),
        h($coordinates)
    );
}

function text_length(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

function text_slice(string $value, int $start, int $length): string
{
    return mb_substr($value, $start, $length, 'UTF-8');
}
