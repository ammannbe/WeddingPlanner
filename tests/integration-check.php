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
    $answerIds = [];
    foreach ($guestIds as $guestId) {
        $statement->execute(['submission_id' => $submissionId, 'guest_id' => $guestId]);
        $answerIds[$guestId] = (int) $pdo->lastInsertId();
    }

    $pdo->exec("INSERT INTO accommodation_room_types (name, capacity, active, sort_order) VALUES ('Test Einzel', 1, 1, 10)");
    $singleTypeId = (int) $pdo->lastInsertId();
    $pdo->exec("INSERT INTO accommodation_room_types (name, capacity, active, sort_order) VALUES ('Test Doppel', 2, 1, 20)");
    $doubleTypeId = (int) $pdo->lastInsertId();
    $normalizedAccommodation = Accommodation::normalizeSubmission([
        'decision' => 'yes',
        'rooms' => [
            ['room_type_id' => $doubleTypeId, 'guest_ids' => [$guestIds[0], $guestIds[1]]],
            ['room_type_id' => $singleTypeId, 'guest_ids' => [$guestIds[2]]],
        ],
    ], array_map(static fn(int $guestId): array => ['guest_id' => $guestId, 'attendance' => 'yes'], $guestIds), Accommodation::roomTypes(true));
    $invalidAccommodationChecks = [];
    foreach ([
        'over_capacity' => [
            'input' => ['decision' => 'yes', 'rooms' => [['room_type_id' => $singleTypeId, 'guest_ids' => [$guestIds[0], $guestIds[1]]]]],
            'answers' => array_map(static fn(int $guestId): array => ['guest_id' => $guestId, 'attendance' => 'yes'], $guestIds),
        ],
        'duplicate_guest' => [
            'input' => ['decision' => 'yes', 'rooms' => [
                ['room_type_id' => $doubleTypeId, 'guest_ids' => [$guestIds[0]]],
                ['room_type_id' => $singleTypeId, 'guest_ids' => [$guestIds[0]]],
            ]],
            'answers' => array_map(static fn(int $guestId): array => ['guest_id' => $guestId, 'attendance' => 'yes'], $guestIds),
        ],
        'declined_guest' => [
            'input' => ['decision' => 'yes', 'rooms' => [['room_type_id' => $singleTypeId, 'guest_ids' => [$guestIds[0]]]]],
            'answers' => [['guest_id' => $guestIds[0], 'attendance' => 'no']],
        ],
        'rooms_with_no' => [
            'input' => ['decision' => 'no', 'rooms' => [['room_type_id' => $singleTypeId, 'guest_ids' => [$guestIds[0]]]]],
            'answers' => array_map(static fn(int $guestId): array => ['guest_id' => $guestId, 'attendance' => 'yes'], $guestIds),
        ],
    ] as $name => $case) {
        try {
            Accommodation::normalizeSubmission($case['input'], $case['answers'], Accommodation::roomTypes(true));
            $invalidAccommodationChecks[$name] = 0;
        } catch (InvalidArgumentException) {
            $invalidAccommodationChecks[$name] = 1;
        }
    }

    $statement = $pdo->prepare('INSERT INTO rsvp_accommodation_requests (submission_id, decision) VALUES (:submission_id, :decision)');
    $statement->execute(['submission_id' => $submissionId, 'decision' => $normalizedAccommodation['decision']]);
    $requestId = (int) $pdo->lastInsertId();
    $roomInsert = $pdo->prepare(
        'INSERT INTO rsvp_accommodation_rooms
            (request_id, room_type_id, room_type_name, room_type_capacity, sort_order)
         VALUES (:request_id, :room_type_id, :room_type_name, :room_type_capacity, :sort_order)'
    );
    $assignmentInsert = $pdo->prepare(
        'INSERT INTO rsvp_accommodation_assignments (room_id, answer_id) VALUES (:room_id, :answer_id)'
    );
    foreach ($normalizedAccommodation['rooms'] as $room) {
        $roomInsert->execute(['request_id' => $requestId] + array_diff_key($room, ['guest_ids' => true]));
        $roomId = (int) $pdo->lastInsertId();
        foreach ($room['guest_ids'] as $guestId) {
            $assignmentInsert->execute(['room_id' => $roomId, 'answer_id' => $answerIds[$guestId]]);
        }
    }
    $duplicateAccommodationBlocked = false;
    try {
        $lastRoomId = (int) $pdo->lastInsertId();
        $assignmentInsert->execute(['room_id' => $lastRoomId, 'answer_id' => $answerIds[$guestIds[0]]]);
    } catch (PDOException $exception) {
        if ((string) $exception->getCode() !== '23000') {
            throw $exception;
        }
        $duplicateAccommodationBlocked = true;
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
        'accommodation_rooms' => (int) $pdo->query('SELECT COUNT(*) FROM rsvp_accommodation_rooms WHERE request_id = ' . $requestId)->fetchColumn() === 2 ? 1 : 0,
        'accommodation_assignments' => (int) $pdo->query(
            'SELECT COUNT(*) FROM rsvp_accommodation_assignments raa
             JOIN rsvp_accommodation_rooms rar ON rar.id = raa.room_id
             WHERE rar.request_id = ' . $requestId
        )->fetchColumn() === 3 ? 1 : 0,
        'accommodation_snapshot' => (int) $pdo->query(
            "SELECT COUNT(*) FROM rsvp_accommodation_rooms
             WHERE request_id = {$requestId} AND room_type_name IN ('Test Einzel', 'Test Doppel')"
        )->fetchColumn() === 2 ? 1 : 0,
        'accommodation_duplicate_blocked' => $duplicateAccommodationBlocked ? 1 : 0,
        'accommodation_over_capacity_blocked' => $invalidAccommodationChecks['over_capacity'],
        'accommodation_duplicate_guest_blocked' => $invalidAccommodationChecks['duplicate_guest'],
        'accommodation_declined_guest_blocked' => $invalidAccommodationChecks['declined_guest'],
        'accommodation_rooms_with_no_blocked' => $invalidAccommodationChecks['rooms_with_no'],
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
