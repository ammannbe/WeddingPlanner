<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $driver = Env::get('DB_CONNECTION', 'mysql');
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            throw new RuntimeException('Nur MySQL/MariaDB wird unterstützt.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Env::require('DB_HOST'),
            Env::get('DB_PORT', '3306'),
            Env::require('DB_DATABASE')
        );

        self::$connection = new PDO($dsn, Env::require('DB_USERNAME'), Env::require('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        return self::$connection;
    }

    public static function migrate(string $schemaPath): void
    {
        $schema = file_get_contents($schemaPath);
        if ($schema === false) {
            throw new RuntimeException('Das Datenbankschema fehlt.');
        }

        $version = hash('sha256', $schema);
        self::connection()->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version CHAR(64) PRIMARY KEY,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $check = self::connection()->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $check->execute(['version' => $version]);
        if ($check->fetchColumn() !== false) {
            self::migrateAdminPassword();
            self::dropPrivacyPurge();
            self::migrateGuestChildFlag();
            self::migrateGuestRoles();
            self::migratePlanning();
            self::seedPlanningDefaults();
            self::migratePacking();
            self::migrateBudget();
            self::migrateBudgetWithoutGroups();
            self::migrateBudgetActualAmount();
            self::migratePhotoWindows();
            self::migrateWishlistLimit();
            self::migrateGuestChecklist();
            self::migrateMusic();
            return;
        }

        $statements = preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [];
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                self::connection()->exec($statement);
            }
        }
        $insert = self::connection()->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $version]);
        self::migrateAdminPassword();
        self::dropPrivacyPurge();
        self::migrateGuestChildFlag();
        self::migrateGuestRoles();
        self::migratePlanning();
        self::seedPlanningDefaults();
        self::migratePacking();
        self::migrateBudget();
        self::migrateBudgetWithoutGroups();
        self::migrateBudgetActualAmount();
        self::migratePhotoWindows();
        self::migrateWishlistLimit();
        self::migrateGuestChecklist();
        self::migrateMusic();
    }

    /** Adds the "done" flags (invitation, place card, thank-you card) to guest households. */
    private static function migrateGuestChecklist(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'guest-checklist-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        foreach (['invitation_done', 'place_card_done', 'thanks_card_done'] as $columnName) {
            $column = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'guest_groups' AND COLUMN_NAME = :column_name"
            );
            $column->execute(['column_name' => $columnName]);
            if ((int) $column->fetchColumn() === 0) {
                $pdo->exec(sprintf('ALTER TABLE guest_groups ADD COLUMN %s TINYINT(1) NOT NULL DEFAULT 0', $columnName));
            }
        }
        $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)')->execute(['version' => $migrationVersion]);
    }

    /** Adds the per-wish household limit to databases created before it existed. */
    private static function migrateWishlistLimit(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'wishlist-max-households-v2');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $column = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wishlist_items' AND COLUMN_NAME = 'max_households'"
        );
        // NULL means unlimited (the default); a number caps the households per wish.
        if ((int) $column->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE wishlist_items ADD COLUMN max_households SMALLINT UNSIGNED NULL DEFAULT NULL AFTER description');
        } else {
            $pdo->exec('ALTER TABLE wishlist_items MODIFY max_households SMALLINT UNSIGNED NULL DEFAULT NULL');
        }
        $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)')->execute(['version' => $migrationVersion]);
    }

    private static function migratePhotoWindows(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'photo-download-window-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $read = $pdo->prepare('SELECT setting_value FROM content_settings WHERE setting_key = :setting_key');
        $copy = $pdo->prepare(
            'INSERT INTO content_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
             ON DUPLICATE KEY UPDATE
                setting_value = IF(TRIM(COALESCE(content_settings.setting_value, "")) = "",
                                   VALUES(setting_value), content_settings.setting_value)'
        );
        foreach ([
            'photos_download_release_at' => 'photos_release_at',
            'photos_download_release_end_at' => 'photos_release_end_at',
        ] as $target => $source) {
            $read->execute(['setting_key' => $source]);
            $value = $read->fetchColumn();
            if ($value !== false) {
                $copy->execute(['setting_key' => $target, 'setting_value' => $value]);
            }
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    /** Creates the song list of the couple (table is also part of schema.sql for fresh installs). */
    private static function migrateMusic(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'music-tracks-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS music_tracks (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                moment VARCHAR(120) NULL,
                title VARCHAR(190) NOT NULL,
                artist VARCHAR(190) NULL,
                link VARCHAR(500) NULL,
                note VARCHAR(1000) NULL,
                fixed TINYINT(1) NOT NULL DEFAULT 0,
                sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY music_tracks_order (sort_order)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    private static function migratePacking(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'packing-tables-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS packing_groups (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(190) NOT NULL,
                sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS packing_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                group_id INT UNSIGNED NOT NULL,
                title VARCHAR(190) NOT NULL,
                packed TINYINT(1) NOT NULL DEFAULT 0,
                sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY packing_items_group (group_id, sort_order),
                CONSTRAINT packing_item_group_fk FOREIGN KEY (group_id) REFERENCES packing_groups(id) ON DELETE CASCADE
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        if ((int) $pdo->query('SELECT COUNT(*) FROM packing_groups')->fetchColumn() === 0) {
            Packing::seedDefaults();
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    private static function migrateBudget(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'budget-items-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS budget_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(190) NOT NULL,
                amount_from DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0,
                amount_to DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0,
                amount_actual DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0,
                note TEXT NULL,
                sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY budget_items_order (sort_order)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        if ((int) $pdo->query('SELECT COUNT(*) FROM budget_items')->fetchColumn() === 0) {
            Budget::seedDefaults();
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    private static function migrateBudgetWithoutGroups(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'budget-without-groups-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $column = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'budget_items' AND COLUMN_NAME = 'group_title'"
        );
        if ((int) $column->fetchColumn() > 0) {
            $pdo->exec('ALTER TABLE budget_items DROP COLUMN group_title');
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    private static function migrateBudgetActualAmount(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'budget-actual-amount-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $column = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'budget_items' AND COLUMN_NAME = 'amount_actual'"
        );
        if ((int) $column->fetchColumn() === 0) {
            $pdo->exec(
                'ALTER TABLE budget_items
                 ADD COLUMN amount_actual DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0 AFTER amount_to'
            );
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    private static function migratePlanning(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'planning-tables-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS planning_phases (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(190) NOT NULL,
                sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS planning_tasks (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                phase_id INT UNSIGNED NOT NULL,
                title VARCHAR(190) NOT NULL,
                status ENUM('todo', 'working', 'discuss', 'done') NOT NULL DEFAULT 'todo',
                note TEXT NULL,
                sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY planning_tasks_phase (phase_id, sort_order),
                CONSTRAINT planning_task_phase_fk FOREIGN KEY (phase_id) REFERENCES planning_phases(id) ON DELETE CASCADE
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    /**
     * Eigene Version, weil die Planungstabellen vor den Standardaufgaben entstanden sind.
     */
    private static function seedPlanningDefaults(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'planning-defaults-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        // Nur befüllen, solange niemand eigene Abschnitte angelegt hat.
        if ((int) $pdo->query('SELECT COUNT(*) FROM planning_phases')->fetchColumn() === 0) {
            Planning::seedDefaults();
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    /**
     * Tafelmajor und Trauzeugen sehen zusätzliche Programmpunkte.
     */
    private static function migrateGuestRoles(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'guest-roles-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        foreach (['is_toastmaster' => 'is_child', 'is_witness' => 'is_toastmaster'] as $column => $after) {
            $exists = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'guests' AND COLUMN_NAME = :column"
            );
            $exists->execute(['column' => $column]);
            if ((int) $exists->fetchColumn() === 0) {
                $pdo->exec(sprintf(
                    'ALTER TABLE guests ADD COLUMN %s TINYINT(1) NOT NULL DEFAULT 0 AFTER %s',
                    $column,
                    $after
                ));
            }
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    /**
     * Ersetzt die manuell gepflegte Erwachsenenzahl durch ein Kind-Kennzeichen pro Person.
     */
    private static function migrateGuestChildFlag(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'guest-child-flag-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $column = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'guests' AND COLUMN_NAME = 'is_child'"
        );
        if ((int) $column->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE guests ADD COLUMN is_child TINYINT(1) NOT NULL DEFAULT 0 AFTER display_name');
        }

        $legacy = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'guest_groups' AND COLUMN_NAME = 'adult_count'"
        );
        if ((int) $legacy->fetchColumn() > 0) {
            // Personen jenseits der bisherigen Erwachsenenzahl gelten als Kinder.
            $pdo->exec(
                'UPDATE guests g
                 JOIN guest_groups gg ON gg.id = g.group_id
                 SET g.is_child = 1
                 WHERE g.sort_order > gg.adult_count'
            );
            $pdo->exec('ALTER TABLE guest_groups DROP COLUMN adult_count');
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    /**
     * Entfernt die Reste der automatischen Datenlöschung.
     */
    private static function dropPrivacyPurge(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'drop-privacy-purge-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $pdo->exec('DROP TABLE IF EXISTS privacy_purges');
        $pdo->prepare('DELETE FROM content_settings WHERE setting_key = :setting_key')
            ->execute(['setting_key' => 'privacy_delete_at']);

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    /**
     * Übernimmt das bisher in der .env hinterlegte Brautpaar-Passwort einmalig in die Datenbank.
     */
    private static function migrateAdminPassword(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'admin-password-to-db-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $legacyHash = trim(Env::get('COUPLE_PASSWORD_HASH', ''));
        if ($legacyHash !== '') {
            $seed = $pdo->prepare(
                'INSERT INTO content_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
                 ON DUPLICATE KEY UPDATE
                    setting_value = IF(TRIM(COALESCE(content_settings.setting_value, "")) = "",
                                       VALUES(setting_value), content_settings.setting_value)'
            );
            $seed->execute(['setting_key' => Settings::PASSWORD_KEY, 'setting_value' => $legacyHash]);
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

}
