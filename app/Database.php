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
            self::migrateWishlistCapacity();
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
            self::migrateAccommodation();
            return;
        }

        $statements = preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [];
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                self::connection()->exec($statement);
            }
        }
        self::migrateWishlistCapacity();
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
        self::migrateAccommodation();
    }

    private static function migrateAccommodation(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'accommodation-booking-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS accommodation_room_types (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(190) NOT NULL,
                capacity SMALLINT UNSIGNED NOT NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY accommodation_room_types_active_order (active, sort_order, id)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS rsvp_accommodation_requests (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                submission_id INT UNSIGNED NOT NULL,
                decision ENUM("yes", "no") NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY accommodation_request_submission_unique (submission_id),
                CONSTRAINT accommodation_request_submission_fk FOREIGN KEY (submission_id) REFERENCES rsvp_submissions(id) ON DELETE CASCADE
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS rsvp_accommodation_rooms (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                request_id INT UNSIGNED NOT NULL,
                room_type_id INT UNSIGNED NULL,
                room_type_name VARCHAR(190) NOT NULL,
                room_type_capacity SMALLINT UNSIGNED NOT NULL,
                sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY accommodation_rooms_request_order (request_id, sort_order, id),
                CONSTRAINT accommodation_room_request_fk FOREIGN KEY (request_id) REFERENCES rsvp_accommodation_requests(id) ON DELETE CASCADE,
                CONSTRAINT accommodation_room_type_fk FOREIGN KEY (room_type_id) REFERENCES accommodation_room_types(id) ON DELETE SET NULL
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS rsvp_accommodation_assignments (
                room_id INT UNSIGNED NOT NULL,
                answer_id INT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (room_id, answer_id),
                UNIQUE KEY accommodation_answer_unique (answer_id),
                CONSTRAINT accommodation_assignment_room_fk FOREIGN KEY (room_id) REFERENCES rsvp_accommodation_rooms(id) ON DELETE CASCADE,
                CONSTRAINT accommodation_assignment_answer_fk FOREIGN KEY (answer_id) REFERENCES rsvp_answers(id) ON DELETE CASCADE
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

    /**
     * Der Download bekommt ein eigenes Zeitfenster und übernimmt dabei die bisherigen Werte.
     */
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

    private static function migrateWishlistCapacity(): void
    {
        $pdo = self::connection();
        $migrationVersion = hash('sha256', 'wishlist-capacity-v1');
        $migrationCheck = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :version');
        $migrationCheck->execute(['version' => $migrationVersion]);
        if ($migrationCheck->fetchColumn() !== false) {
            return;
        }

        $column = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wishlist_items'
             AND COLUMN_NAME = 'reservation_limit'"
        );
        if ((int) $column->fetchColumn() === 0) {
            $pdo->exec(
                'ALTER TABLE wishlist_items
                 ADD COLUMN reservation_limit SMALLINT UNSIGNED NULL AFTER description'
            );
        }

        $indexes = $pdo->query(
            "SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns_list
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wishlist_reservations' AND NON_UNIQUE = 0
             GROUP BY INDEX_NAME"
        )->fetchAll();
        $hasCompositeIndex = false;
        $singleItemIndexes = [];
        foreach ($indexes as $index) {
            if ($index['columns_list'] === 'item_id,group_id') {
                $hasCompositeIndex = true;
                continue;
            }
            if ($index['columns_list'] === 'item_id') {
                $singleItemIndexes[] = (string) $index['INDEX_NAME'];
            }
        }
        if (!$hasCompositeIndex) {
            $pdo->exec(
                'ALTER TABLE wishlist_reservations
                 ADD UNIQUE KEY wishlist_item_group_unique (item_id, group_id)'
            );
        }
        foreach ($singleItemIndexes as $singleItemIndex) {
            $indexName = str_replace('`', '``', $singleItemIndex);
            $pdo->exec(sprintf('ALTER TABLE wishlist_reservations DROP INDEX `%s`', $indexName));
        }
        $insert = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $migrationVersion]);
    }

}
