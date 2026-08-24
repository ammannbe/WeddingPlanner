<?php

declare(strict_types=1);

/**
 * Aufgabenplanung des Brautpaars, gruppiert nach Zeitabschnitten.
 */
final class Planning
{
    public const NOTES_KEY = 'planning_notes';

    /**
     * Startinhalt einer frischen Installation: gängige Aufgaben nach Zeitabschnitten.
     *
     * @return array<string, array<int, string>>
     */
    public static function defaults(): array
    {
        return [
            '12 Monate vorher' => [
                'Termin festlegen',
                'Entscheiden: Feier mit oder ohne Kinder',
                'Stil der Hochzeit definieren',
                'Farbkonzept überlegen',
                'Location suchen und buchen',
                'Übernachtungsmöglichkeiten für Gäste prüfen',
                'Trauzeugen und Tafelmajor anfragen',
                'Hochzeitswebsite aufsetzen',
                'Gästeliste erstellen',
                'Save-the-Date-Karten gestalten und versenden',
                'Floristik anfragen und buchen',
                'Fotografie anfragen und buchen',
                'Musik, DJ und Tonanlage organisieren',
                'Fahrzeug oder Transport für den Tag klären',
                'Budgetplan erstellen',
                'Kleid und Anzug aussuchen',
                'Flitterwochen planen',
            ],
            '7 bis 11 Monate vorher' => [
                'Ehenamen festlegen',
                'Papiere für die Trauung zusammenstellen',
                'Eheringe aussuchen',
                'Ablaufplan für den Tag erstellen',
                'Programm mit Trauzeugen und Tafelmajor besprechen',
                'Probeessen vereinbaren',
                'Dekokonzept erstellen',
                'Probestyling vereinbaren',
                'Tanzkurs buchen',
                'Geschenkliste zusammenstellen',
                'Einladungskarten gestalten',
            ],
            '6 Monate vorher' => [
                'Trauung beim Zivilstandsamt anmelden',
                'Einladungen versenden',
            ],
            '3 bis 5 Monate vorher' => [
                'Gästeliste prüfen und nachfassen',
                'Unverträglichkeiten und Menüwünsche abfragen',
                'Dekoration vorbereiten',
                'Texte und Lieder für die Zeremonie auswählen',
                'Playlist zusammenstellen',
                'Gastgeschenke und Tischkarten vorbereiten',
                'Sitzplan erstellen',
                'Willkommensschild gestalten',
                'Gästebuch besorgen',
                'Kleid und Anzug abholen',
            ],
            '3 bis 4 Wochen vorher' => [
                'Trauringe abholen',
                'Outfit komplett probetragen',
                'Schuhe einlaufen',
                'Dankeskarten und Trinkgeld für Dienstleister vorbereiten',
            ],
            '2 Wochen vorher' => [
                'Besorgungen für die Flitterwochen erledigen',
                'Mit allen Dienstleistern abstimmen',
                'Ablauf nochmals durchgehen',
                'Definitive Gästezahl durchgeben',
                'Generalprobe durchführen',
                'Einzug mit Musik üben',
            ],
            '1 Woche vorher' => [
                'Koffer packen',
                'Bargeld in passender Währung besorgen',
                'Notfallkit für den Hochzeitstag packen',
                'Pediküre',
                'Maniküre',
                'Kosmetiktermin',
            ],
            '2 bis 3 Tage vorher' => [
                'Papiere und Trauringe bereitlegen',
                'Dankeskarten bereitlegen',
                'Wetterbericht verfolgen',
            ],
            '1 Tag vorher' => [
                'Garderobe bereitlegen',
                'Aufbau und Dekoration kontrollieren',
                'Wetter prüfen und Plan B festlegen',
                'Handys und Kameras laden',
            ],
            'Am Hochzeitstag' => [
                'Make-up und Frisur',
                'Ankleiden',
            ],
            'Nach der Hochzeit' => [
                'Kleider reinigen lassen',
                'Dienstleister bezahlen',
                'Geschenke für Trauzeugen und Helfer',
                'Dankeskarten versenden',
                'Namensänderungen veranlassen',
            ],
        ];
    }

    public static function seedDefaults(): void
    {
        $pdo = Database::connection();
        $insertPhase = $pdo->prepare('INSERT INTO planning_phases (title, sort_order) VALUES (:title, :sort_order)');
        $insertTask = $pdo->prepare(
            'INSERT INTO planning_tasks (phase_id, title, sort_order) VALUES (:phase_id, :title, :sort_order)'
        );

        $phaseOrder = 10;
        foreach (self::defaults() as $title => $tasks) {
            $insertPhase->execute(['title' => $title, 'sort_order' => $phaseOrder]);
            $phaseId = (int) $pdo->lastInsertId();
            $taskOrder = 10;
            foreach ($tasks as $task) {
                $insertTask->execute(['phase_id' => $phaseId, 'title' => $task, 'sort_order' => $taskOrder]);
                $taskOrder += 10;
            }
            $phaseOrder += 10;
        }
    }

    /** @return array<string, string> */
    public static function statuses(): array
    {
        return [
            'todo' => 'Offen',
            'working' => 'In Arbeit',
            'discuss' => 'Zu besprechen',
            'done' => 'Erledigt',
        ];
    }

    public static function isStatus(string $status): bool
    {
        return array_key_exists($status, self::statuses());
    }

    public static function statusLabel(string $status): string
    {
        return self::statuses()[$status] ?? $status;
    }

    /**
     * Alle Abschnitte inklusive ihrer Aufgaben in Anzeigereihenfolge.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function phasesWithTasks(): array
    {
        $pdo = Database::connection();
        $phases = $pdo->query(
            'SELECT id, title, sort_order FROM planning_phases ORDER BY sort_order, id'
        )->fetchAll();

        $tasks = $pdo->query(
            'SELECT id, phase_id, title, status, note, sort_order
             FROM planning_tasks ORDER BY sort_order, id'
        )->fetchAll();

        $byPhase = [];
        foreach ($tasks as $task) {
            $byPhase[(int) $task['phase_id']][] = $task;
        }

        foreach ($phases as &$phase) {
            $phase['tasks'] = $byPhase[(int) $phase['id']] ?? [];
        }
        unset($phase);

        return $phases;
    }

    /** @return array<string, int> */
    public static function statusCounts(): array
    {
        $counts = array_fill_keys(array_keys(self::statuses()), 0);
        $rows = Database::connection()->query(
            'SELECT status, COUNT(*) AS total FROM planning_tasks GROUP BY status'
        )->fetchAll();
        foreach ($rows as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    public static function nextPhaseSortOrder(): int
    {
        return (int) Database::connection()
            ->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM planning_phases')
            ->fetchColumn();
    }

    public static function nextTaskSortOrder(int $phaseId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(MAX(sort_order), 0) + 10 FROM planning_tasks WHERE phase_id = :phase_id'
        );
        $statement->execute(['phase_id' => $phaseId]);
        return (int) $statement->fetchColumn();
    }

    /** @return array<int, int> */
    public static function taskIdsInPhase(int $phaseId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id FROM planning_tasks WHERE phase_id = :phase_id ORDER BY sort_order, id'
        );
        $statement->execute(['phase_id' => $phaseId]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function phaseExists(int $phaseId): bool
    {
        $statement = Database::connection()->prepare('SELECT id FROM planning_phases WHERE id = :id');
        $statement->execute(['id' => $phaseId]);
        return $statement->fetchColumn() !== false;
    }

    public static function taskExists(int $taskId): bool
    {
        $statement = Database::connection()->prepare('SELECT id FROM planning_tasks WHERE id = :id');
        $statement->execute(['id' => $taskId]);
        return $statement->fetchColumn() !== false;
    }

    public static function updateTaskTitle(int $taskId, string $title): void
    {
        $statement = Database::connection()->prepare('UPDATE planning_tasks SET title = :title WHERE id = :id');
        $statement->execute(['title' => $title, 'id' => $taskId]);
    }

    public static function updatePhaseTitle(int $phaseId, string $title): void
    {
        $statement = Database::connection()->prepare('UPDATE planning_phases SET title = :title WHERE id = :id');
        $statement->execute(['title' => $title, 'id' => $phaseId]);
    }

    /** @return array<string, mixed>|null */
    public static function task(int $taskId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, phase_id, title, status, note FROM planning_tasks WHERE id = :id'
        );
        $statement->execute(['id' => $taskId]);
        return $statement->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function phase(int $phaseId): ?array
    {
        $statement = Database::connection()->prepare('SELECT id, title FROM planning_phases WHERE id = :id');
        $statement->execute(['id' => $phaseId]);
        return $statement->fetch() ?: null;
    }

    /**
     * Speichert Status und Notiz einer Aufgabe; auch Helfer dürfen das.
     */
    public static function updateProgress(int $taskId, string $status, ?string $note): bool
    {
        if (!self::isStatus($status)) {
            return false;
        }
        $statement = Database::connection()->prepare(
            'UPDATE planning_tasks SET status = :status, note = :note WHERE id = :id'
        );
        $statement->execute([
            'status' => $status,
            'note' => $note !== null && $note !== '' ? $note : null,
            'id' => $taskId,
        ]);
        return true;
    }

    /**
     * Übernimmt die Reihenfolge aus einer Liste von IDs.
     *
     * @param array<int, mixed> $orderedIds
     */
    public static function applyOrder(string $table, array $orderedIds): void
    {
        $allowed = ['planning_phases', 'planning_tasks'];
        if (!in_array($table, $allowed, true)) {
            throw new InvalidArgumentException('Unbekannte Tabelle.');
        }

        $statement = Database::connection()->prepare(
            sprintf('UPDATE %s SET sort_order = :sort_order WHERE id = :id', $table)
        );
        $position = 10;
        foreach ($orderedIds as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            $statement->execute(['sort_order' => $position, 'id' => $id]);
            $position += 10;
        }
    }
}
