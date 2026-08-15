<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_POST['action'] ?? '') !== 'reset-test-data') {
    http_response_code(404);
    exit;
}

try {
    require dirname(__DIR__) . '/app/bootstrap.php';
    $pdo = Database::connection();
    $tables = [
        'rsvp_answers',
        'rsvp_submissions',
        'wishlist_reservations',
        'wall_messages',
        'wishlist_items',
        'login_attempts',
        'privacy_purges',
    ];
    $before = [];
    foreach ($tables as $table) {
        $before[$table] = (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
    }

    $pdo->beginTransaction();
    $pdo->exec('DELETE FROM rsvp_answers');
    $pdo->exec('DELETE FROM rsvp_submissions');
    $pdo->exec('DELETE FROM wishlist_reservations');
    $pdo->exec('DELETE FROM wall_messages');
    $pdo->exec('DELETE FROM wishlist_items');
    $pdo->exec('DELETE FROM login_attempts');
    $pdo->exec('DELETE FROM privacy_purges');
    $pdo->commit();

    $menuPdf = dirname(__DIR__) . '/storage/menu/menu.pdf';
    $removedMenuPdf = is_file($menuPdf) ? unlink($menuPdf) : false;
    echo json_encode([
        'ok' => true,
        'before' => $before,
        'after_total' => 0,
        'preserved' => [
            'guest_groups' => (int) $pdo->query('SELECT COUNT(*) FROM guest_groups WHERE active = 1')->fetchColumn(),
            'guests' => (int) $pdo->query('SELECT COUNT(*) FROM guests')->fetchColumn(),
        ],
        'menu_pdf_removed' => $removedMenuPdf,
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false], JSON_THROW_ON_ERROR);
}
