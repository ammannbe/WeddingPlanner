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
    header('Location: ' . url($path), true, 303);
    exit;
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

function format_event_date(?DateTimeImmutable $dateTime, bool $withTime = false): string
{
    if ($dateTime === null) {
        return '';
    }
    $months = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    $formatted = $dateTime->format('j.') . ' ' . $months[(int) $dateTime->format('n')] . ' ' . $dateTime->format('Y');
    return $withTime ? $formatted . ', ' . $dateTime->format('H:i') . ' Uhr' : $formatted;
}

function partner_initial(string $settingKey): string
{
    $name = trim((string) setting($settingKey, ''));
    return $name === '' ? '?' : text_slice($name, 0, 1);
}

function content_setting(string $key, ?string $default = null): ?string
{
    $statement = Database::connection()->prepare('SELECT setting_value FROM content_settings WHERE setting_key = :setting_key');
    $statement->execute(['setting_key' => $key]);
    $value = $statement->fetchColumn();
    return $value === false ? $default : (string) $value;
}

function set_content_setting(string $key, ?string $value): void
{
    $statement = Database::connection()->prepare(
        'INSERT INTO content_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $statement->execute(['setting_key' => $key, 'setting_value' => $value]);
}

function text_length(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

function text_slice(string $value, int $start, int $length): string
{
    return mb_substr($value, $start, $length, 'UTF-8');
}
