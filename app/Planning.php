<?php

declare(strict_types=1);

/**
 * Aufgabenplanung des Brautpaars, gruppiert nach Zeitabschnitten.
 */
final class Planning
{
    public const NOTES_KEY = 'planning_notes';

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
