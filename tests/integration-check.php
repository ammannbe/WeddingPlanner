<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

try {
    require dirname(__DIR__) . '/app/bootstrap.php';
    $pdo = Database::connection();
    $pdo->beginTransaction();
    $suffix = bin2hex(random_bytes(8));

    $statement = $pdo->prepare(
        'INSERT INTO guest_groups (display_name, normalized_login) VALUES (:name, :login)'
    );
    $statement->execute(['name' => 'Integration Test', 'login' => 'integration-' . $suffix]);
    $groupId = (int) $pdo->lastInsertId();
    $statement->execute(['name' => 'Integration Test 2', 'login' => 'integration-2-' . $suffix]);
    $secondGroupId = (int) $pdo->lastInsertId();

    $statement = $pdo->prepare('INSERT INTO guests (group_id, display_name, sort_order) VALUES (:group_id, :name, :sort_order)');
    $guestIds = [];
    foreach (['Testperson 1', 'Testperson 2', 'Testperson 3'] as $index => $name) {
        $statement->execute(['group_id' => $groupId, 'name' => $name, 'sort_order' => $index + 1]);
        $guestIds[] = (int) $pdo->lastInsertId();
    }

    $statement = $pdo->prepare('INSERT INTO rsvp_submissions (group_id) VALUES (:group_id)');
    $statement->execute(['group_id' => $groupId]);
    $submissionId = (int) $pdo->lastInsertId();

    $statement = $pdo->prepare(
        "INSERT INTO rsvp_answers (submission_id, guest_id, attendance, menu_choice, allergens)
         VALUES (:submission_id, :guest_id, 'yes', 'vegetarian', 'Keine')"
    );
    foreach ($guestIds as $guestId) {
        $statement->execute(['submission_id' => $submissionId, 'guest_id' => $guestId]);
    }

    $pdo->exec("INSERT INTO wishlist_items (title, reservation_limit) VALUES ('Integration Test', 2)");
    $itemId = (int) $pdo->lastInsertId();
    $statement = $pdo->prepare('INSERT INTO wishlist_reservations (item_id, group_id) VALUES (:item_id, :group_id)');
    $statement->execute(['item_id' => $itemId, 'group_id' => $groupId]);
    $statement->execute(['item_id' => $itemId, 'group_id' => $secondGroupId]);
    $duplicateBlocked = false;
    try {
        $statement->execute(['item_id' => $itemId, 'group_id' => $groupId]);
    } catch (PDOException $exception) {
        if ((string) $exception->getCode() !== '23000') {
            throw $exception;
        }
        $duplicateBlocked = true;
    }

    $statement = $pdo->prepare('INSERT INTO wall_messages (group_id, message) VALUES (:group_id, :message)');
    $statement->execute(['group_id' => $groupId, 'message' => 'Integration Test']);

    $statement = $pdo->prepare(
        "INSERT INTO content_settings (setting_key, setting_value) VALUES (:setting_key, 'ok')
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    $statement->execute(['setting_key' => 'integration_' . $suffix]);

    $checks = [
        'group' => (int) $pdo->query('SELECT COUNT(*) FROM guest_groups WHERE id = ' . $groupId)->fetchColumn(),
        'rsvp' => (int) $pdo->query('SELECT COUNT(*) FROM rsvp_answers WHERE submission_id = ' . $submissionId)->fetchColumn() === 3 ? 1 : 0,
        'reservations' => (int) $pdo->query('SELECT COUNT(*) FROM wishlist_reservations WHERE item_id = ' . $itemId)->fetchColumn() === 2 ? 1 : 0,
        'reservation_limit' => (int) $pdo->query('SELECT reservation_limit FROM wishlist_items WHERE id = ' . $itemId)->fetchColumn() === 2 ? 1 : 0,
        'duplicate_blocked' => $duplicateBlocked ? 1 : 0,
        'wall' => (int) $pdo->query('SELECT COUNT(*) FROM wall_messages WHERE group_id = ' . $groupId)->fetchColumn(),
    ];
    $pdo->rollBack();

    echo json_encode(['ok' => !in_array(0, $checks, true), 'checks' => $checks, 'rolled_back' => true], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false], JSON_THROW_ON_ERROR);
}
