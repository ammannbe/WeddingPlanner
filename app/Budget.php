<?php

declare(strict_types=1);

/**
 * Budgetposten mit geschätzten Kostenbereichen in Schweizer Franken.
 */
final class Budget
{
    /**
     * Grosszügige Startwerte für eine mittelgrosse Hochzeit in der Schweiz.
     *
    * @return array<int, array{title:string, from:string, to:string, note:string}>
     */
    public static function defaults(): array
    {
        return [
            ['title' => 'Einladungen und Porto', 'from' => '250.00', 'to' => '500.00', 'note' => 'Digital oder gedruckt'],
            ['title' => 'Dankeskarten und Porto', 'from' => '200.00', 'to' => '400.00', 'note' => 'Nach der Feier einplanen'],
            ['title' => 'Zivilstandsgebühren', 'from' => '500.00', 'to' => '1000.00', 'note' => 'Je nach Dokumenten und Zeremonie'],
            ['title' => 'Eheringe', 'from' => '2500.00', 'to' => '5000.00', 'note' => 'Material und Anfertigung bestimmen den Preis'],
            ['title' => 'Kleid, Schuhe und Accessoires', 'from' => '3000.00', 'to' => '5000.00', 'note' => 'Änderungen und Accessoires mitrechnen'],
            ['title' => 'Anzug, Schuhe und Accessoires', 'from' => '1500.00', 'to' => '2500.00', 'note' => 'Anpassungen mitrechnen'],
            ['title' => 'Frisur und Make-up', 'from' => '600.00', 'to' => '1000.00', 'note' => 'Inklusive Probetermin'],
            ['title' => 'Apéro und Snacks', 'from' => '1000.00', 'to' => '1800.00', 'note' => 'Abhängig von Gästezahl und Dauer'],
            ['title' => 'Essen und Getränke', 'from' => '10000.00', 'to' => '15000.00', 'note' => 'Service, Getränke und Nachtessen berücksichtigen'],
            ['title' => 'Location und Infrastruktur', 'from' => '1000.00', 'to' => '5000.00', 'note' => 'Miete, Mobiliar, Reinigung und Technik'],
            ['title' => 'Dekoration', 'from' => '800.00', 'to' => '1500.00', 'note' => 'Material, Drucksachen und Beleuchtung'],
            ['title' => 'Blumen', 'from' => '1200.00', 'to' => '2500.00', 'note' => 'Brautstrauss, Anstecker und Tischschmuck'],
            ['title' => 'Hochzeitstorte und Dessert', 'from' => '500.00', 'to' => '1000.00', 'note' => 'Gedeck- oder Servicekosten prüfen'],
            ['title' => 'Gastgeschenke', 'from' => '300.00', 'to' => '800.00', 'note' => 'Optional und gut für DIY geeignet'],
            ['title' => 'Fotografie', 'from' => '3500.00', 'to' => '5500.00', 'note' => 'Ganztagesreportage und Nachbearbeitung'],
            ['title' => 'Musik und DJ', 'from' => '1500.00', 'to' => '3000.00', 'note' => 'Tonanlage und Verlängerung berücksichtigen'],
            ['title' => 'Fotobox', 'from' => '800.00', 'to' => '1500.00', 'note' => 'Miete, Druck und Betreuung'],
            ['title' => 'Bus oder Shuttle', 'from' => '500.00', 'to' => '1500.00', 'note' => 'Anzahl Fahrten und Distanz berücksichtigen'],
            ['title' => 'Unvorhergesehenes', 'from' => '3000.00', 'to' => '5000.00', 'note' => 'Für Preisänderungen und spontane Zusatzkosten'],
        ];
    }

    public static function seedDefaults(): void
    {
        $insert = Database::connection()->prepare(
            'INSERT INTO budget_items (title, amount_from, amount_to, note, sort_order)
             VALUES (:title, :amount_from, :amount_to, :note, :sort_order)'
        );

        $sortOrder = 10;
        foreach (self::defaults() as $item) {
            $insert->execute([
                'title' => $item['title'],
                'amount_from' => $item['from'],
                'amount_to' => $item['to'],
                'note' => $item['note'],
                'sort_order' => $sortOrder,
            ]);
            $sortOrder += 10;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public static function items(): array
    {
        return Database::connection()->query(
            'SELECT id, title, amount_from, amount_to, amount_actual, note, sort_order
             FROM budget_items ORDER BY sort_order, id'
        )->fetchAll();
    }

    /** @return array{from:float, to:float, actual:float} */
    public static function totals(): array
    {
        $row = Database::connection()->query(
            'SELECT COALESCE(SUM(amount_from), 0) AS amount_from,
                    COALESCE(SUM(amount_to), 0) AS amount_to,
                    COALESCE(SUM(amount_actual), 0) AS amount_actual
             FROM budget_items'
        )->fetch();

        return [
            'from' => (float) ($row['amount_from'] ?? 0),
            'to' => (float) ($row['amount_to'] ?? 0),
            'actual' => (float) ($row['amount_actual'] ?? 0),
        ];
    }

    public static function nextSortOrder(): int
    {
        return (int) Database::connection()
            ->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM budget_items')
            ->fetchColumn();
    }

    public static function itemExists(int $itemId): bool
    {
        $statement = Database::connection()->prepare('SELECT id FROM budget_items WHERE id = :id');
        $statement->execute(['id' => $itemId]);
        return $statement->fetchColumn() !== false;
    }

    public static function normalizeAmount(mixed $value): ?string
    {
        $normalized = str_replace(["'", ' ', ','], ['', '', '.'], trim((string) $value));
        if ($normalized === '' || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $normalized)) {
            return null;
        }

        return number_format((float) $normalized, 2, '.', '');
    }

    public static function formatAmount(float $amount): string
    {
        return 'CHF ' . number_format($amount, 2, '.', "'");
    }
}
