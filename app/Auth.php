<?php

declare(strict_types=1);

final class Auth
{
    private const REMEMBER_COOKIE = 'hochzeit_remember';
    /** Browser begrenzen die Laufzeit von Cookies auf rund 400 Tage; das Cookie wird deshalb bei Nutzung erneuert. */
    private const REMEMBER_DAYS = 400;

    /** @return array<string, mixed>|null */
    public static function guestGroup(): ?array
    {
        $groupId = $_SESSION['guest_group_id'] ?? null;
        if (!is_int($groupId) && !ctype_digit((string) $groupId)) {
            return null;
        }

        $statement = Database::connection()->prepare(
            'SELECT gg.id, gg.display_name,
                    EXISTS (SELECT 1 FROM guests g
                            WHERE g.group_id = gg.id AND (g.is_toastmaster = 1 OR g.is_witness = 1)) AS is_privileged,
                    (SELECT COUNT(*) FROM guests gc WHERE gc.group_id = gg.id) AS guest_count,
                    EXISTS (SELECT 1 FROM guests gt WHERE gt.group_id = gg.id AND gt.is_toastmaster = 1) AS is_toastmaster
             FROM guest_groups gg WHERE gg.id = :id AND gg.active = 1'
        );
        $statement->execute(['id' => (int) $groupId]);
        $group = $statement->fetch();
        return $group ?: null;
    }

    public static function loginGuest(string $name): bool
    {
        if (!Security::beginAttempt('guest')) {
            return false;
        }

        $statement = Database::connection()->prepare(
            'SELECT id FROM guest_groups WHERE normalized_login = :normalized_login AND active = 1'
        );
        $statement->execute(['normalized_login' => Security::normalizeLogin($name)]);
        $groupId = $statement->fetchColumn();

        if ($groupId === false) {
            // Tolerant fallback (accents, small typos), only when exactly one household is close.
            $groupId = NameMatcher::uniqueMatch(
                $name,
                Database::connection()->query('SELECT id, normalized_login, active FROM guest_groups')->fetchAll()
            );
            if ($groupId === null) {
                Security::recordFailure('guest');
                return false;
            }
            // A near miss keeps its attempt counted (and can trigger the block), so guessing
            // around a name stays limited.
            Security::keepAttempt('guest');
        } else {
            Security::releaseAttempt('guest');
        }

        session_regenerate_id(true);
        $_SESSION['guest_group_id'] = (int) $groupId;
        // Eine normale Gastanmeldung darf nie eine Rückkehr in den Brautpaar-Bereich erben.
        unset($_SESSION['admin_authenticated'], $_SESSION['admin_impersonation']);
        self::rememberLogin('guest', (int) $groupId);
        return true;
    }

    /** Signatur für den persönlichen Login-Link eines Haushalts (ungültig, sobald sich der Anmeldename ändert). */
    public static function guestLinkSignature(int $groupId, string $normalizedLogin): string
    {
        $digest = hash_hmac('sha256', 'guest-link|' . $groupId . '|' . $normalizedLogin, Env::require('APP_SECRET'), true);
        return rtrim(strtr(base64_encode(substr($digest, 0, 16)), '+/', '-_'), '=');
    }

    /** Meldet einen Haushalt über seinen Login-Link an. */
    public static function loginGuestByLink(int $groupId, string $signature): bool
    {
        if (!Security::beginAttempt('guest')) {
            return false;
        }

        $statement = Database::connection()->prepare(
            'SELECT id, normalized_login FROM guest_groups WHERE id = :id AND active = 1'
        );
        $statement->execute(['id' => $groupId]);
        $group = $statement->fetch();
        if (!$group || !hash_equals(self::guestLinkSignature((int) $group['id'], (string) $group['normalized_login']), $signature)) {
            Security::recordFailure('guest');
            return false;
        }

        Security::releaseAttempt('guest');
        session_regenerate_id(true);
        $_SESSION['guest_group_id'] = (int) $group['id'];
        unset($_SESSION['admin_authenticated'], $_SESSION['admin_impersonation']);
        self::rememberLogin('guest', (int) $group['id']);
        return true;
    }

    /**
     * Das Brautpaar sieht den Gastbereich mit den Rechten eines Haushalts.
     */
    public static function startGuestImpersonation(int $groupId): bool
    {
        if (!self::isAdmin()) {
            return false;
        }

        $statement = Database::connection()->prepare(
            'SELECT id FROM guest_groups WHERE id = :id AND active = 1'
        );
        $statement->execute(['id' => $groupId]);
        if ($statement->fetchColumn() === false) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['guest_group_id'] = $groupId;
        $_SESSION['admin_impersonation'] = true;
        unset($_SESSION['admin_authenticated']);
        return true;
    }

    public static function isImpersonating(): bool
    {
        return ($_SESSION['admin_impersonation'] ?? false) === true && isset($_SESSION['guest_group_id']);
    }

    public static function stopGuestImpersonation(): bool
    {
        if (!self::isImpersonating()) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['admin_authenticated'] = true;
        unset($_SESSION['guest_group_id'], $_SESSION['admin_impersonation']);
        return true;
    }

    public static function requireGuest(): array
    {
        $group = self::guestGroup();
        if ($group === null) {
            flash('error', 'Bitte zuerst anmelden.');
            redirect('/');
        }
        return $group;
    }

    public static function isAdmin(): bool
    {
        if (($_SESSION['admin_authenticated'] ?? false) !== true) {
            return false;
        }
        // A password change elsewhere invalidates this session immediately.
        $fingerprint = $_SESSION['admin_password_fingerprint'] ?? null;
        if (!is_string($fingerprint) || !hash_equals(self::adminPasswordFingerprint(), $fingerprint)) {
            unset($_SESSION['admin_authenticated'], $_SESSION['admin_password_fingerprint']);
            return false;
        }
        return true;
    }

    /** Binds an admin session to the current password; derived with the app secret so the hash never sits in the session. */
    private static function adminPasswordFingerprint(): string
    {
        $hash = self::adminPasswordHash();
        return $hash === '' ? '' : hash_hmac('sha256', 'admin-password|' . $hash, Env::require('APP_SECRET'));
    }

    private static function markAdminSession(): void
    {
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['admin_password_fingerprint'] = self::adminPasswordFingerprint();
    }

    public const MIN_PASSWORD_LENGTH = 20;

    public static function adminPasswordHash(): string
    {
        return trim((string) content_setting(Settings::PASSWORD_KEY, ''));
    }

    public static function loginAdmin(string $password): bool
    {
        if (!Security::beginAttempt('admin')) {
            return false;
        }

        $hash = self::adminPasswordHash();
        if ($hash === '' || !password_verify($password, $hash)) {
            Security::recordFailure('admin');
            return false;
        }

        Security::clearFailures('admin');
        session_regenerate_id(true);
        self::markAdminSession();
        unset($_SESSION['guest_group_id']);
        self::rememberLogin('admin', null);
        return true;
    }

    public static function setAdminPassword(string $password): void
    {
        set_content_setting(Settings::PASSWORD_KEY, password_hash($password, PASSWORD_DEFAULT));
        // Ein neues Passwort meldet alle anderen Geräte des Brautpaars ab; das aktuelle Gerät bleibt angemeldet.
        $wasAdmin = ($_SESSION['admin_authenticated'] ?? false) === true;
        Database::connection()->exec("DELETE FROM auth_tokens WHERE role = 'admin'");
        if ($wasAdmin) {
            self::markAdminSession();
            self::rememberLogin('admin', null);
        }
    }

    public static function requireAdmin(): void
    {
        if (!self::isAdmin()) {
            flash('error', 'Bitte im Brautpaar-Bereich anmelden.');
            redirect('/brautpaar');
        }
    }

    public static function logout(): void
    {
        self::forgetRememberedLogin();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
    /** Der Wert des Merk-Cookies, falls er wie ein gültiges Token aussieht. */
    public static function rememberToken(): ?string
    {
        $token = $_COOKIE[self::REMEMBER_COOKIE] ?? null;
        return is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) === 1 ? $token : null;
    }

    private static function setRememberCookie(string $value, int $expires): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie(self::REMEMBER_COOKIE, $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Hält Geräte praktisch dauerhaft angemeldet, unabhängig von der PHP-Session (die der Server nach kurzer
     * Zeit aufräumt). Jedes Gerät bekommt ein eigenes Token, beliebig viele Geräte pro Haushalt sind möglich.
     */
    public static function rememberLogin(string $role, ?int $groupId): void
    {
        self::forgetRememberedLogin();
        $token = bin2hex(random_bytes(32));
        $insert = Database::connection()->prepare(
            'INSERT INTO auth_tokens (token_hash, role, group_id) VALUES (:token_hash, :role, :group_id)'
        );
        $insert->execute(['token_hash' => hash('sha256', $token), 'role' => $role, 'group_id' => $groupId]);
        $_COOKIE[self::REMEMBER_COOKIE] = $token;
        self::setRememberCookie($token, time() + self::REMEMBER_DAYS * 86400);

        if (random_int(1, 50) === 1) {
            Database::connection()->exec('DELETE FROM auth_tokens WHERE last_used_at < (NOW() - INTERVAL 2 YEAR)');
        }
    }

    /** Stellt die Anmeldung aus dem Merk-Cookie wieder her, wenn die Session verloren ging, und erneuert das Cookie. */
    public static function bootRememberedLogin(): void
    {
        $token = self::rememberToken();
        if ($token === null) {
            return;
        }

        $statement = Database::connection()->prepare(
            'SELECT t.id, t.role, t.group_id, (t.last_used_at < (NOW() - INTERVAL 1 DAY)) AS stale,
                    (g.id IS NOT NULL AND g.active = 1) AS group_active
             FROM auth_tokens t LEFT JOIN guest_groups g ON g.id = t.group_id
             WHERE t.token_hash = :token_hash'
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $row = $statement->fetch();
        if (!$row || ($row['role'] === 'guest' && (int) $row['group_active'] !== 1)) {
            if ($row) {
                Database::connection()->prepare('DELETE FROM auth_tokens WHERE id = :id')->execute(['id' => $row['id']]);
            }
            self::setRememberCookie('', time() - 42000);
            unset($_COOKIE[self::REMEMBER_COOKIE]);
            return;
        }

        if (!self::isAdmin() && self::guestGroup() === null) {
            if ($row['role'] === 'admin') {
                self::markAdminSession();
            } else {
                $_SESSION['guest_group_id'] = (int) $row['group_id'];
            }
        }

        if ((int) $row['stale'] === 1) {
            Database::connection()->prepare('UPDATE auth_tokens SET last_used_at = NOW() WHERE id = :id')->execute(['id' => $row['id']]);
            self::setRememberCookie($token, time() + self::REMEMBER_DAYS * 86400);
        }
    }

    public static function forgetRememberedLogin(): void
    {
        $token = self::rememberToken();
        if ($token === null) {
            return;
        }
        Database::connection()->prepare('DELETE FROM auth_tokens WHERE token_hash = :token_hash')
            ->execute(['token_hash' => hash('sha256', $token)]);
        self::setRememberCookie('', time() - 42000);
        unset($_COOKIE[self::REMEMBER_COOKIE]);
    }
}
