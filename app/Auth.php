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
                            WHERE g.group_id = gg.id AND (g.is_toastmaster = 1 OR g.is_witness = 1)) AS is_privileged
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
        unset($_SESSION['admin_authenticated']);
        return true;
    }

    public static function requireGuest(): array
    {
        $group = self::guestGroup();
        if ($group === null) {
            flash('error', 'Bitte melden Sie sich zuerst an.');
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
