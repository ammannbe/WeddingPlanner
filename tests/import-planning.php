<?php

declare(strict_types=1);

/**
 * Importiert eine ODS-Tabelle in die Planung.
 *
 * Aufruf: ddev exec php tests/import-planning.php /pfad/zur/Planung.ods [--dry-run]
 *
 * Erwartetes Layout je Zeile: Aufgabe | Status | Notiz.
 * Eine Zeile, die nur in der ersten Spalte etwas enthält, gilt als Zeitabschnitt.
 * Der Import ist idempotent: Abschnitte und Aufgaben werden über ihre Bezeichnung
 * abgeglichen, ein erneuter Lauf aktualisiert statt zu duplizieren.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$arguments = array_values(array_filter(array_slice($argv, 1), static fn(string $a): bool => $a !== '--dry-run'));
$dryRun = in_array('--dry-run', $argv, true);
$source = $arguments[0] ?? '';

if ($source === '' || !is_file($source)) {
    fwrite(STDERR, "Aufruf: php tests/import-planning.php /pfad/zur/Planung.ods [--dry-run]\n");
    exit(1);
}

$archive = new ZipArchive();
if ($archive->open($source) !== true) {
    fwrite(STDERR, "Die Datei ist kein lesbares ODS-Archiv.\n");
    exit(1);
}
$content = $archive->getFromName('content.xml');
$archive->close();
if ($content === false) {
    fwrite(STDERR, "content.xml fehlt im Archiv.\n");
    exit(1);
}

$document = new DOMDocument();
if (!$document->loadXML($content, LIBXML_NONET)) {
    fwrite(STDERR, "content.xml konnte nicht gelesen werden.\n");
    exit(1);
}

const TABLE_NS = 'urn:oasis:names:tc:opendocument:xmlns:table:1.0';

/** Setzt wiederholte Zellen und Zeilen in einzelne Werte um. */
function cellValues(DOMElement $row): array
{
    $values = [];
    foreach ($row->getElementsByTagNameNS(TABLE_NS, 'table-cell') as $cell) {
        $repeat = (int) ($cell->getAttributeNS(TABLE_NS, 'number-columns-repeated') ?: 1);
        $repeat = max(1, min($repeat, 64));
        $text = trim(preg_replace('/\s+/u', ' ', $cell->textContent) ?? '');
        for ($i = 0; $i < $repeat; $i++) {
            $values[] = $text;
        }
    }
    while ($values !== [] && end($values) === '') {
        array_pop($values);
    }
    return $values;
}

/**
 * Abschnittszeilen nennen einen Zeitraum und tragen keine weiteren Spalten.
 */
function isPhaseRow(string $first, bool $hasDetail): bool
{
    if ($hasDetail) {
        return false;
    }
    $value = mb_strtolower($first, 'UTF-8');
    return (bool) preg_match('/\b(monat|monate|woche|wochen|tag|tage|jahr|jahre)\b/u', $value)
        || str_contains($value, 'vor der hochzeit')
        || str_contains($value, 'nach der hochzeit')
        || str_contains($value, 'hochzeitstag');
}

function normalizeStatus(string $raw): string
{
    $value = mb_strtolower(trim($raw), 'UTF-8');
    return match (true) {
        $value === '' => 'todo',
        str_contains($value, 'erledigt'), str_contains($value, 'done'), $value === 'ok', $value === 'x' => 'done',
        str_contains($value, 'arbeit'), str_contains($value, 'working'), str_contains($value, 'laufend') => 'working',
        str_contains($value, 'bespre'), str_contains($value, 'discuss'), str_contains($value, 'klären') => 'discuss',
        default => 'todo',
    };
}

require dirname(__DIR__) . '/app/bootstrap.php';

$rows = $document->getElementsByTagNameNS(TABLE_NS, 'table-row');
$phases = [];
$currentPhase = null;
$headerSkipped = false;

foreach ($rows as $row) {
    $values = cellValues($row);
    if ($values === []) {
        continue;
    }

    $first = $values[0] ?? '';
    $rest = array_slice($values, 1);
    $hasDetail = implode('', $rest) !== '';

    if (!$headerSkipped && $hasDetail) {
        $lowered = mb_strtolower($first, 'UTF-8');
        if (str_contains($lowered, 'aufgabe') || str_contains($lowered, 'task')) {
            $headerSkipped = true;
            continue;
        }
    }

    if ($first !== '' && isPhaseRow($first, $hasDetail)) {
        $currentPhase = $first;
        $phases[$currentPhase] ??= [];
        continue;
    }
    if ($first === '') {
        continue;
    }

    $currentPhase ??= 'Ohne Zeitabschnitt';
    $phases[$currentPhase] ??= [];
    $phases[$currentPhase][] = [
        'title' => mb_substr($first, 0, 190, 'UTF-8'),
        'status' => normalizeStatus($rest[0] ?? ''),
        'note' => ($rest[1] ?? '') !== '' ? mb_substr($rest[1], 0, 2000, 'UTF-8') : null,
    ];
}

if ($phases === []) {
    fwrite(STDERR, "Keine Zeilen erkannt. Erwartet werden Spalten: Aufgabe | Status | Notiz.\n");
    exit(1);
}

if ($dryRun) {
    foreach ($phases as $phase => $tasks) {
        printf("%s (%d)\n", $phase, count($tasks));
        foreach ($tasks as $task) {
            printf("    [%s] %s%s\n", $task['status'], $task['title'], $task['note'] !== null ? ' — ' . $task['note'] : '');
        }
    }
    exit(0);
}

$pdo = Database::connection();
$pdo->beginTransaction();
try {
    $findPhase = $pdo->prepare('SELECT id FROM planning_phases WHERE title = :title');
    $insertPhase = $pdo->prepare('INSERT INTO planning_phases (title, sort_order) VALUES (:title, :sort_order)');
    $findTask = $pdo->prepare('SELECT id FROM planning_tasks WHERE phase_id = :phase_id AND title = :title');
    $insertTask = $pdo->prepare(
        'INSERT INTO planning_tasks (phase_id, title, status, note, sort_order)
         VALUES (:phase_id, :title, :status, :note, :sort_order)'
    );
    $updateTask = $pdo->prepare(
        'UPDATE planning_tasks SET status = :status, note = :note, sort_order = :sort_order WHERE id = :id'
    );

    $phaseOrder = 10;
    $created = 0;
    $updated = 0;

    foreach ($phases as $phaseTitle => $tasks) {
        $phaseTitle = mb_substr((string) $phaseTitle, 0, 190, 'UTF-8');
        $findPhase->execute(['title' => $phaseTitle]);
        $phaseId = $findPhase->fetchColumn();
        if ($phaseId === false) {
            $insertPhase->execute(['title' => $phaseTitle, 'sort_order' => $phaseOrder]);
            $phaseId = $pdo->lastInsertId();
        }
        $phaseId = (int) $phaseId;
        $phaseOrder += 10;

        $taskOrder = 10;
        foreach ($tasks as $task) {
            $findTask->execute(['phase_id' => $phaseId, 'title' => $task['title']]);
            $taskId = $findTask->fetchColumn();
            $payload = ['status' => $task['status'], 'note' => $task['note'], 'sort_order' => $taskOrder];
            if ($taskId === false) {
                $insertTask->execute($payload + ['phase_id' => $phaseId, 'title' => $task['title']]);
                $created++;
            } else {
                $updateTask->execute($payload + ['id' => (int) $taskId]);
                $updated++;
            }
            $taskOrder += 10;
        }
    }

    $pdo->commit();
    printf("%d Abschnitte, %d Aufgaben neu, %d aktualisiert.\n", count($phases), $created, $updated);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Import fehlgeschlagen: ' . $exception->getMessage() . "\n");
    exit(1);
}
