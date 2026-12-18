<?php

declare(strict_types=1);

/**
 * Songs the couple wants to hear on the wedding day, as one sortable list.
 * "moment" is free text with suggestions (e.g. "Einzug"); "fixed" marks a song as decided.
 */
final class Music
{
    /** Suggestions for the "Moment" field, shown as datalist options. */
    public const MOMENTS = [
        'Einzug', 'Trauung', 'Auszug', 'Apéro', 'Essen', 'Eröffnungstanz', 'Party', 'Absacker',
    ];

    /** @return array<int, array<string, mixed>> */
    public static function items(): array
    {
        return Database::connection()->query(
            'SELECT id, moment, title, artist, link, note, fixed, sort_order
             FROM music_tracks ORDER BY sort_order, id'
        )->fetchAll();
    }

    /** @return array{total:int, fixed:int} */
    public static function counts(): array
    {
        $row = Database::connection()->query(
            'SELECT COUNT(*) AS total, COALESCE(SUM(fixed), 0) AS fixed FROM music_tracks'
        )->fetch();
        return ['total' => (int) ($row['total'] ?? 0), 'fixed' => (int) ($row['fixed'] ?? 0)];
    }

    public static function itemExists(int $itemId): bool
    {
        $statement = Database::connection()->prepare('SELECT id FROM music_tracks WHERE id = :id');
        $statement->execute(['id' => $itemId]);
        return $statement->fetchColumn() !== false;
    }

    public static function nextSortOrder(): int
    {
        return (int) Database::connection()
            ->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM music_tracks')
            ->fetchColumn();
    }

    /**
     * Returns the trimmed link when it is empty or a plain https URL, otherwise null.
     * Only https is accepted, so a link can never carry a javascript: or data: scheme.
     */
    public static function normalizeLink(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (strlen($value) > 500 || preg_match('/\s/', $value) === 1) {
            return null;
        }
        $parts = parse_url($value);
        if ($parts === false || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || ($parts['host'] ?? '') === '' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        return $value;
    }
}
