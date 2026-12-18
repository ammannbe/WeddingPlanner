<?php

declare(strict_types=1);

// Checks the song list model: link validation and the stored list, inside a transaction that is rolled back:
//   ddev exec php tests/music-check.php
require dirname(__DIR__) . '/app/bootstrap.php';

$results = [];
$results['link_empty_ok'] = Music::normalizeLink('  ') === '' ? 1 : 0;
$results['link_https_ok'] = Music::normalizeLink(' https://open.spotify.com/track/abc?si=1 ') === 'https://open.spotify.com/track/abc?si=1' ? 1 : 0;
$results['link_http_refused'] = Music::normalizeLink('http://example.org/x') === null ? 1 : 0;
$results['link_script_refused'] = Music::normalizeLink('javascript:alert(1)') === null
    && Music::normalizeLink('data:text/html,x') === null && Music::normalizeLink('//example.org') === null ? 1 : 0;
$results['link_userinfo_refused'] = Music::normalizeLink('https://user:pw' . chr(64) . 'example.org/') === null ? 1 : 0;
$results['link_whitespace_refused'] = Music::normalizeLink('https://example.org/a b') === null ? 1 : 0;
$results['link_too_long_refused'] = Music::normalizeLink('https://example.org/' . str_repeat('a', 500)) === null ? 1 : 0;

$pdo = Database::connection();
try {
    $pdo->beginTransaction();
    $before = Music::counts();
    $insert = $pdo->prepare('INSERT INTO music_tracks (title, fixed, sort_order) VALUES (:title, :fixed, :sort_order)');
    $insert->execute(['title' => 'Test A', 'fixed' => 1, 'sort_order' => Music::nextSortOrder()]);
    $firstId = (int) $pdo->lastInsertId();
    $insert->execute(['title' => 'Test B', 'fixed' => 0, 'sort_order' => Music::nextSortOrder()]);
    $after = Music::counts();
    $results['counts_total'] = $after['total'] === $before['total'] + 2 ? 1 : 0;
    $results['counts_fixed'] = $after['fixed'] === $before['fixed'] + 1 ? 1 : 0;
    $results['item_exists'] = Music::itemExists($firstId) && !Music::itemExists(0) ? 1 : 0;
    $titles = array_column(Music::items(), 'title');
    $results['order_by_sort_order'] = array_search('Test A', $titles, true) < array_search('Test B', $titles, true) ? 1 : 0;
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo json_encode($results, JSON_PRETTY_PRINT) . PHP_EOL;
exit(in_array(0, $results, true) ? 1 : 0);
