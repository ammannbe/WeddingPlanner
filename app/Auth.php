<?php

declare(strict_types=1);

final class Auth
{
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
                    (SELECT COUNT(*) FROM guests gc WHERE gc.group_id = gg.id) AS guest_count
             FROM guest_groups gg WHERE gg.id = :id AND gg.active = 1'
        );
        $statement->execute(['id' => (int) $groupId]);
        $group = $statement->fetch();
        return $group ?: null;
    }

    public static function loginGuest(string $name): bool
    {
        if (Security::isRateLimited('guest')) {
            return false;
        }

        $statement = Database::connection()->prepare(
            'SELECT id FROM guest_groups WHERE normalized_login = :normalized_login AND active = 1'
        );
        $statement->execute(['normalized_login' => Security::normalizeLogin($name)]);
        $groupId = $statement->fetchColumn();

        if ($groupId === false) {
            Security::recordFailure('guest');
            return false;
        }

        Security::clearFailures('guest');
        session_regenerate_id(true);
        $_SESSION['guest_group_id'] = (int) $groupId;
        // Eine normale Gastanmeldung darf nie eine Rückkehr in den Brautpaar-Bereich erben.
        unset($_SESSION['admin_authenticated'], $_SESSION['admin_impersonation']);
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
        if (Security::isRateLimited('guest')) {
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

        Security::clearFailures('guest');
        session_regenerate_id(true);
        $_SESSION['guest_group_id'] = (int) $group['id'];
        unset($_SESSION['admin_authenticated'], $_SESSION['admin_impersonation']);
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
        return ($_SESSION['admin_authenticated'] ?? false) === true;
    }

    public const MIN_PASSWORD_LENGTH = 20;

    public static function adminPasswordHash(): string
    {
        return trim((string) content_setting(Settings::PASSWORD_KEY, ''));
    }

    public static function loginAdmin(string $password): bool
    {
        if (Security::isRateLimited('admin')) {
            return false;
        }

        $hash = self::adminPasswordHash();
        if ($hash === '' || !password_verify($password, $hash)) {
            Security::recordFailure('admin');
            return false;
        }

        Security::clearFailures('admin');
        session_regenerate_id(true);
        $_SESSION['admin_authenticated'] = true;
        unset($_SESSION['guest_group_id']);
        return true;
    }

    public static function setAdminPassword(string $password): void
    {
        set_content_setting(Settings::PASSWORD_KEY, password_hash($password, PASSWORD_DEFAULT));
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
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
