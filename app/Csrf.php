<?php

declare(strict_types=1);

final class Csrf
{
    public static function token(): string
    {
        // Mit Merk-Cookie hängt das Token nicht an der PHP-Session, damit offene Formulare auch nach einem
        // Session-Verlust gültig bleiben.
        $remember = Auth::rememberToken();
        if ($remember !== null) {
            return hash_hmac('sha256', 'csrf|' . $remember, Env::require('APP_SECRET'));
        }
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(?string $token): void
    {
        if (!is_string($token) || !hash_equals(self::token(), $token)) {
            http_response_code(419);
            throw new RuntimeException('Die Sitzung ist abgelaufen. Bitte die Seite neu laden.');
        }
    }
}
