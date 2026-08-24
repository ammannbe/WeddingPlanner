<?php

declare(strict_types=1);

/**
 * Packliste des Brautpaars, gruppiert nach Taschen oder Personen.
 */
final class Packing
{
    public const GENERAL_GROUP = 'Allgemein';

    /**
     * Startinhalt einer frischen Installation.
     *
     * @return array<string, array<int, string>>
     */
    public static function defaults(): array
    {
        return [
            self::GENERAL_GROUP => [
                'Ringe',
                'Taschentücher',
                'Blasenpflaster',
                'Regenschirm',
                'Wasser / Snacks',
                'Sonnenbrille',
            ],
            'Notfalltasche Person 1' => [
                'Wechselhemd',
                'Socken',
                'Deo',
                'Fleckenstift?',
            ],
            'Notfalltasche Person 2' => [
                'Kontaktlinsen / Brille',
            ],
        ];
    }

    public static function seedDefaults(): void
    {
        $pdo = Database::connection();
        $insertGroup = $pdo->prepare('INSERT INTO packing_groups (title, sort_order) VALUES (:title, :sort_order)');
        $insertItem = $pdo->prepare(
            'INSERT INTO packing_items (group_id, title, sort_order) VALUES (:group_id, :title, :sort_order)'
        );

        $groupOrder = 10;
        foreach (self::defaults() as $title => $items) {
            $insertGroup->execute(['title' => $title, 'sort_order' => $groupOrder]);
            $groupId = (int) $pdo->lastInsertId();
            $itemOrder = 10;
            foreach ($items as $item) {
                $insertItem->execute(['group_id' => $groupId, 'title' => $item, 'sort_order' => $itemOrder]);
                $itemOrder += 10;
            }
            $groupOrder += 10;
        }
    }

    /**
     * Alle Gruppen inklusive ihrer Einträge in Anzeigereihenfolge.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function groupsWithItems(): array
    {
        $pdo = Database::connection();
        $groups = $pdo->query('SELECT id, title, sort_order FROM packing_groups ORDER BY sort_order, id')->fetchAll();
        $items = $pdo->query(
            'SELECT id, group_id, title, packed, sort_order FROM packing_items ORDER BY sort_order, id'
        )->fetchAll();

        $byGroup = [];
        foreach ($items as $item) {
            $byGroup[(int) $item['group_id']][] = $item;
        }

        foreach ($groups as &$group) {
            $group['items'] = $byGroup[(int) $group['id']] ?? [];
        }
        unset($group);

        return $groups;
    }

    /** @return array{total:int, packed:int} */
    public static function counts(): array
    {
        $row = Database::connection()->query(
            'SELECT COUNT(*) AS total, COALESCE(SUM(packed), 0) AS packed FROM packing_items'
        )->fetch();
        return ['total' => (int) ($row['total'] ?? 0), 'packed' => (int) ($row['packed'] ?? 0)];
    }

    public static function groupExists(int $groupId): bool
    {
        $statement = Database::connection()->prepare('SELECT id FROM packing_groups WHERE id = :id');
        $statement->execute(['id' => $groupId]);
        return $statement->fetchColumn() !== false;
    }

    public static function itemExists(int $itemId): bool
    {
        $statement = Database::connection()->prepare('SELECT id FROM packing_items WHERE id = :id');
        $statement->execute(['id' => $itemId]);
        return $statement->fetchColumn() !== false;
    }

    public static function updateGroupTitle(int $groupId, string $title): void
    {
        $statement = Database::connection()->prepare('UPDATE packing_groups SET title = :title WHERE id = :id');
        $statement->execute(['title' => $title, 'id' => $groupId]);
    }

    public static function updateItemTitle(int $itemId, string $title): void
    {
        $statement = Database::connection()->prepare('UPDATE packing_items SET title = :title WHERE id = :id');
        $statement->execute(['title' => $title, 'id' => $itemId]);
    }

    public static function updateItemPacked(int $itemId, bool $packed): void
    {
        $statement = Database::connection()->prepare('UPDATE packing_items SET packed = :packed WHERE id = :id');
        $statement->execute(['packed' => $packed ? 1 : 0, 'id' => $itemId]);
    }

    public static function nextGroupSortOrder(): int
    {
        return (int) Database::connection()
            ->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM packing_groups')
            ->fetchColumn();
    }

    public static function nextItemSortOrder(int $groupId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(MAX(sort_order), 0) + 10 FROM packing_items WHERE group_id = :group_id'
        );
        $statement->execute(['group_id' => $groupId]);
        return (int) $statement->fetchColumn();
    }
}
