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

    private const MAX_ATTEMPTS = 8;
    private const WINDOW_MINUTES = 15;
    private const BLOCK_MINUTES = 30;

    /**
     * Client key for rate limiting. IPv6 addresses are grouped by their /64 prefix, because a single
     * connection usually controls a whole /64 and could otherwise rotate addresses freely.
     */
    public static function clientAddress(?string $ip = null): string
    {
        $ip = $ip ?? (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return $ip;
        }
        $packed = inet_pton($ip);
        if ($packed === false || strlen($packed) !== 16) {
            return $ip;
        }
        // IPv4-mapped IPv6 (::ffff:a.b.c.d) is treated as the plain IPv4 address.
        if (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            return (string) inet_ntop(substr($packed, 12));
        }
        return inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64';
    }

    public static function clientIdentifier(string $scope): string
    {
        return hash_hmac('sha256', $scope . '|' . self::clientAddress(), Env::require('APP_SECRET'));
    }

    /** Read-only check whether the client is currently blocked or has used up its attempts. */
    public static function isRateLimited(string $scope, int $maxAttempts = self::MAX_ATTEMPTS): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT attempt_count,
                    (blocked_until IS NOT NULL AND blocked_until > UTC_TIMESTAMP()) AS blocked,
                    (window_started > UTC_TIMESTAMP() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE) AS window_open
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

        return (int) $row['blocked'] === 1
            || ((int) $row['window_open'] === 1 && (int) $row['attempt_count'] >= $maxAttempts);
    }

    /**
     * Reserves one login attempt atomically before the credentials are checked, so parallel requests
     * cannot exceed the limit. Returns false when the client is blocked or out of attempts.
     */
    public static function beginAttempt(string $scope, int $maxAttempts = self::MAX_ATTEMPTS): bool
    {
        $pdo = Database::connection();
        $identifier = self::clientIdentifier($scope);
        // Every assignment only reads columns that are assigned later (or not at all), so the result
        // is the same with MySQL's left-to-right and MariaDB's simultaneous assignment.
        $expired = '(window_started <= UTC_TIMESTAMP() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE
                     AND (blocked_until IS NULL OR blocked_until <= UTC_TIMESTAMP()))';
        $pdo->prepare(
            'INSERT INTO login_attempts (scope, identifier_hash, attempt_count, window_started)
             VALUES (:scope, :identifier_hash, 1, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                attempt_count = IF(' . $expired . ', 1, LEAST(attempt_count + 1, 65000)),
                window_started = IF(' . $expired . ', UTC_TIMESTAMP(), window_started)'
        )->execute(['scope' => $scope, 'identifier_hash' => $identifier]);

        $select = $pdo->prepare(
            'SELECT attempt_count, (blocked_until IS NOT NULL AND blocked_until > UTC_TIMESTAMP()) AS blocked
             FROM login_attempts WHERE scope = :scope AND identifier_hash = :identifier_hash'
        );
        $select->execute(['scope' => $scope, 'identifier_hash' => $identifier]);
        $row = $select->fetch();
        return $row !== false && (int) $row['blocked'] === 0 && (int) $row['attempt_count'] <= $maxAttempts;
    }

    /** Marks a reserved attempt as failed; reaching the limit blocks the client for 30 minutes. */
    public static function recordFailure(string $scope, int $maxAttempts = self::MAX_ATTEMPTS): void
    {
        self::keepAttempt($scope, $maxAttempts);
    }

    /**
     * Keeps a reserved attempt counted (no second increment) and, like a failure, blocks the client
     * for 30 minutes once the limit is reached. Used for logins that succeed only by approximation.
     */
    public static function keepAttempt(string $scope, int $maxAttempts = self::MAX_ATTEMPTS): void
    {
        Database::connection()->prepare(
            'UPDATE login_attempts
             SET blocked_until = IF(attempt_count >= :max_attempts,
                                    UTC_TIMESTAMP() + INTERVAL ' . self::BLOCK_MINUTES . ' MINUTE, blocked_until)
             WHERE scope = :scope AND identifier_hash = :identifier_hash'
        )->execute([
            'max_attempts' => $maxAttempts,
            'scope' => $scope,
            'identifier_hash' => self::clientIdentifier($scope),
        ]);
    }

    /**
     * Gives a reserved attempt back after a successful login without forgetting earlier failures,
     * so a valid login cannot be used to reset the counter while guessing other names.
     */
    public static function releaseAttempt(string $scope): void
    {
        Database::connection()->prepare(
            'UPDATE login_attempts SET attempt_count = GREATEST(CAST(attempt_count AS SIGNED) - 1, 0)
             WHERE scope = :scope AND identifier_hash = :identifier_hash'
        )->execute([
            'scope' => $scope,
            'identifier_hash' => self::clientIdentifier($scope),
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
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; style-src 'self'; script-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
    }
}
