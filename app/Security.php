<?php

declare(strict_types=1);

final class Security
{
    public static function normalizeLogin(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = str_replace(['＋', '＆'], ['+', '&'], $value);
        return mb_strtolower($value, 'UTF-8');
    }

    public static function clientIdentifier(string $scope): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        return hash_hmac('sha256', $scope . '|' . $ip, Env::require('APP_SECRET'));
    }

    public static function isRateLimited(string $scope, int $maxAttempts = 8): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT attempt_count, window_started, blocked_until
             FROM login_attempts WHERE scope = :scope AND identifier_hash = :identifier_hash'
        );
        $statement->execute([
            'scope' => $scope,
            'identifier_hash' => self::clientIdentifier($scope),
        ]);
        $row = $statement->fetch();
        if (!$row) {
            return false;
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if (!empty($row['blocked_until']) && new DateTimeImmutable($row['blocked_until'], new DateTimeZone('UTC')) > $now) {
            return true;
        }

        $window = new DateTimeImmutable($row['window_started'], new DateTimeZone('UTC'));
        return $window > $now->modify('-15 minutes') && (int) $row['attempt_count'] >= $maxAttempts;
    }

    public static function recordFailure(string $scope): void
    {
        $pdo = Database::connection();
        $identifier = self::clientIdentifier($scope);
        $select = $pdo->prepare(
            'SELECT id, attempt_count, window_started FROM login_attempts
             WHERE scope = :scope AND identifier_hash = :identifier_hash'
        );
        $select->execute(['scope' => $scope, 'identifier_hash' => $identifier]);
        $row = $select->fetch();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        if (!$row) {
            $insert = $pdo->prepare(
                'INSERT INTO login_attempts (scope, identifier_hash, attempt_count, window_started)
                 VALUES (:scope, :identifier_hash, 1, UTC_TIMESTAMP())'
            );
            $insert->execute(['scope' => $scope, 'identifier_hash' => $identifier]);
            return;
        }

        $windowStarted = new DateTimeImmutable($row['window_started'], new DateTimeZone('UTC'));
        $attempts = $windowStarted <= $now->modify('-15 minutes') ? 1 : ((int) $row['attempt_count'] + 1);
        $blockedUntil = $attempts >= 8 ? $now->modify('+30 minutes')->format('Y-m-d H:i:s') : null;

        $update = $pdo->prepare(
            'UPDATE login_attempts SET attempt_count = :attempt_count,
             window_started = CASE WHEN :reset_window = 1 THEN UTC_TIMESTAMP() ELSE window_started END,
             blocked_until = :blocked_until WHERE id = :id'
        );
        $update->execute([
            'attempt_count' => $attempts,
            'reset_window' => $windowStarted <= $now->modify('-15 minutes') ? 1 : 0,
            'blocked_until' => $blockedUntil,
            'id' => (int) $row['id'],
        ]);
    }

    public static function clearFailures(string $scope): void
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM login_attempts WHERE scope = :scope AND identifier_hash = :identifier_hash'
        );
        $statement->execute([
            'scope' => $scope,
            'identifier_hash' => self::clientIdentifier($scope),
        ]);
    }

    public static function sendHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
    }
}
