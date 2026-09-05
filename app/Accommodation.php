<?php

declare(strict_types=1);

final class Accommodation
{
    /** @return array<int, array<string, mixed>> */
    public static function roomTypes(bool $activeOnly = false): array
    {
        $where = $activeOnly ? ' WHERE active = 1' : '';
        return Database::connection()->query(
            'SELECT id, name, capacity, active, sort_order
             FROM accommodation_room_types' . $where . ' ORDER BY sort_order, id'
        )->fetchAll();
    }

    /**
     * @return array{rows:array<int, array{id:int,name:string,capacity:int,active:int,sort_order:int}>, errors:array<int, string>}
     */
    public static function validateRoomTypes(mixed $input): array
    {
        if (!is_array($input)) {
            return ['rows' => [], 'errors' => ['Die Zimmerarten sind ungültig.']];
        }

        $rows = [];
        $errors = [];
        $seenIds = [];
        foreach (array_values($input) as $index => $inputRow) {
            if (!is_array($inputRow)) {
                $errors[] = 'Eine Zimmerart ist ungültig.';
                continue;
            }

            $id = (int) ($inputRow['id'] ?? 0);
            $name = trim((string) ($inputRow['name'] ?? ''));
            $capacityValue = trim((string) ($inputRow['capacity'] ?? ''));
            if ($id < 0 || ($id > 0 && isset($seenIds[$id]))) {
                $errors[] = 'Eine Zimmerart wurde mehrfach oder mit einer ungültigen ID übermittelt.';
                continue;
            }
            if ($name === '' || text_length($name) > 190) {
                $errors[] = 'Jede Zimmerart braucht einen Namen mit maximal 190 Zeichen.';
                continue;
            }
            if (!preg_match('/^\d+$/', $capacityValue)) {
                $errors[] = sprintf('Die Kapazität von „%s“ ist ungültig.', $name);
                continue;
            }
            $capacity = (int) $capacityValue;
            if ($capacity < 1 || $capacity > 255) {
                $errors[] = sprintf('Die Kapazität von „%s“ muss zwischen 1 und 255 liegen.', $name);
                continue;
            }

            if ($id > 0) {
                $seenIds[$id] = true;
            }
            $rows[] = [
                'id' => $id,
                'name' => $name,
                'capacity' => $capacity,
                'active' => ($inputRow['active'] ?? '') === '1' ? 1 : 0,
                'sort_order' => ($index + 1) * 10,
            ];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    /** @param array<int, array{id:int,name:string,capacity:int,active:int,sort_order:int}> $rows */
    public static function saveRoomTypes(array $rows): void
    {
        $pdo = Database::connection();
        $existingIds = array_map('intval', $pdo->query('SELECT id FROM accommodation_room_types')->fetchAll(PDO::FETCH_COLUMN));
        $existingLookup = array_fill_keys($existingIds, true);
        $submittedIds = [];
        $update = $pdo->prepare(
            'UPDATE accommodation_room_types
             SET name = :name, capacity = :capacity, active = :active, sort_order = :sort_order
             WHERE id = :id'
        );
        $insert = $pdo->prepare(
            'INSERT INTO accommodation_room_types (name, capacity, active, sort_order)
             VALUES (:name, :capacity, :active, :sort_order)'
        );

        foreach ($rows as $row) {
            $values = [
                'name' => $row['name'],
                'capacity' => $row['capacity'],
                'active' => $row['active'],
                'sort_order' => $row['sort_order'],
            ];
            if ($row['id'] > 0) {
                if (!isset($existingLookup[$row['id']])) {
                    throw new InvalidArgumentException('Eine Zimmerart ist nicht mehr vorhanden. Bitte ladet die Seite neu.');
                }
                $update->execute($values + ['id' => $row['id']]);
                $submittedIds[$row['id']] = true;
                continue;
            }
            $insert->execute($values);
        }

        $missingIds = array_values(array_filter($existingIds, static fn(int $id): bool => !isset($submittedIds[$id])));
        if ($missingIds !== []) {
            $placeholders = implode(',', array_fill(0, count($missingIds), '?'));
            $deactivate = $pdo->prepare('UPDATE accommodation_room_types SET active = 0 WHERE id IN (' . $placeholders . ')');
            $deactivate->execute($missingIds);
        }
    }

    /**
     * @param array<int, array{guest_id:int,attendance:string}> $answers
     * @param array<int, array<string, mixed>> $roomTypes
     * @return array{decision:string,rooms:array<int, array{room_type_id:int,room_type_name:string,room_type_capacity:int,guest_ids:array<int, int>,sort_order:int}>}
     */
    public static function normalizeSubmission(mixed $input, array $answers, array $roomTypes): array
    {
        if (!is_array($input)) {
            throw new InvalidArgumentException('Bitte gebt an, ob ihr eine Übernachtung benötigt.');
        }
        $decision = (string) ($input['decision'] ?? '');
        if (!in_array($decision, ['yes', 'no'], true)) {
            throw new InvalidArgumentException('Bitte gebt an, ob ihr eine Übernachtung benötigt.');
        }

        $inputRooms = $input['rooms'] ?? [];
        if (!is_array($inputRooms)) {
            throw new InvalidArgumentException('Die Zimmerauswahl ist ungültig.');
        }
        if ($decision === 'no') {
            if ($inputRooms !== []) {
                throw new InvalidArgumentException('Bei „Keine Übernachtung“ dürfen keine Zimmer ausgewählt sein.');
            }
            return ['decision' => 'no', 'rooms' => []];
        }
        if ($inputRooms === []) {
            throw new InvalidArgumentException('Bitte fügt mindestens ein Zimmer hinzu.');
        }

        $answerLookup = [];
        foreach ($answers as $answer) {
            $answerLookup[(int) $answer['guest_id']] = (string) $answer['attendance'];
        }
        $typeLookup = [];
        foreach ($roomTypes as $roomType) {
            if ((int) ($roomType['active'] ?? 0) === 1) {
                $typeLookup[(int) $roomType['id']] = $roomType;
            }
        }

        $rooms = [];
        $assignedGuests = [];
        foreach (array_values($inputRooms) as $index => $inputRoom) {
            if (!is_array($inputRoom)) {
                throw new InvalidArgumentException('Ein Zimmer ist ungültig.');
            }
            $roomTypeId = (int) ($inputRoom['room_type_id'] ?? 0);
            $roomType = $typeLookup[$roomTypeId] ?? null;
            if ($roomType === null) {
                throw new InvalidArgumentException('Eine ausgewählte Zimmerart ist nicht verfügbar.');
            }
            $guestIds = $inputRoom['guest_ids'] ?? [];
            if (!is_array($guestIds) || $guestIds === []) {
                throw new InvalidArgumentException('Bitte ordnet jedem Zimmer mindestens eine Person zu.');
            }
            $normalizedGuestIds = [];
            foreach ($guestIds as $guestIdValue) {
                $guestId = (int) $guestIdValue;
                if (($answerLookup[$guestId] ?? null) !== 'yes') {
                    throw new InvalidArgumentException('Einem Zimmer dürfen nur teilnehmende Personen dieses Haushalts zugeordnet werden.');
                }
                if (isset($assignedGuests[$guestId])) {
                    throw new InvalidArgumentException('Eine Person darf nur einem Zimmer zugeordnet werden.');
                }
                $assignedGuests[$guestId] = true;
                $normalizedGuestIds[] = $guestId;
            }
            $capacity = (int) $roomType['capacity'];
            if (count($normalizedGuestIds) > $capacity) {
                throw new InvalidArgumentException(sprintf('Das Zimmer „%s“ ist überbelegt.', (string) $roomType['name']));
            }
            $rooms[] = [
                'room_type_id' => $roomTypeId,
                'room_type_name' => (string) $roomType['name'],
                'room_type_capacity' => $capacity,
                'guest_ids' => $normalizedGuestIds,
                'sort_order' => ($index + 1) * 10,
            ];
        }

        return ['decision' => 'yes', 'rooms' => $rooms];
    }
}
