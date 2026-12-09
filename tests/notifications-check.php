<?php

declare(strict_types=1);

// Prüft den Zeitplan und die Regeln der Benachrichtigungen mit einem Ersatz-Sender, alles in einer Transaktion:
//   ddev exec php tests/notifications-check.php
require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::connection();
$results = [];
try {
    $pdo->beginTransaction();
    $pdo->exec('DELETE FROM push_subscriptions'); // Isolation: vorhandene Abonnements zählen im Test nicht (wird zurückgerollt)
    $suffix = bin2hex(random_bytes(4));

    $group = static function (string $name, int $persons) use ($pdo, $suffix): int {
        $pdo->prepare('INSERT INTO guest_groups (display_name, normalized_login) VALUES (:n, :l)')->execute(['n' => $name, 'l' => strtolower($name) . $suffix]);
        $id = (int) $pdo->lastInsertId();
        for ($i = 1; $i <= $persons; $i++) {
            $pdo->prepare('INSERT INTO guests (group_id, display_name, sort_order, is_toastmaster) VALUES (:g, :n, :o, :t)')
                ->execute(['g' => $id, 'n' => 'Person ' . $i, 'o' => $i, 't' => str_starts_with($name, 'Tafel') ? 1 : 0]);
        }
        return $id;
    };
    $sub = static function (string $audience, ?int $groupId, int $notifyRsvp = 0) use ($pdo, $suffix): int {
        static $n = 0;
        $n++;
        $pdo->prepare('INSERT INTO push_subscriptions (endpoint_hash, endpoint, p256dh, auth, audience, group_id, notify_rsvp) VALUES (:h, :e, :p, :a, :au, :g, :r)')
            ->execute(['h' => hash('sha256', $suffix . $n), 'e' => 'https://push.test/' . $suffix . $n, 'p' => 'x', 'a' => 'y', 'au' => $audience, 'g' => $groupId, 'r' => $notifyRsvp]);
        return (int) $pdo->lastInsertId();
    };

    $g1 = $group('Familie A', 2);
    $g2 = $group('Einzelperson B', 1);
    $g3 = $group('Tafelmajor C', 1);
    $answer = static function (int $groupId, string $attendance) use ($pdo): void {
        $pdo->prepare('INSERT INTO rsvp_submissions (group_id) VALUES (:g)')->execute(['g' => $groupId]);
        $submissionId = (int) $pdo->lastInsertId();
        $guests = $pdo->prepare('SELECT id FROM guests WHERE group_id = :g');
        $guests->execute(['g' => $groupId]);
        foreach ($guests->fetchAll(PDO::FETCH_COLUMN) as $guestId) {
            $pdo->prepare('INSERT INTO rsvp_answers (submission_id, guest_id, attendance) VALUES (:s, :g, :a)')
                ->execute(['s' => $submissionId, 'g' => (int) $guestId, 'a' => $attendance]);
        }
    };
    $answer($g2, 'yes');
    $g4 = $group('Absage D', 2);
    $answer($g4, 'no');
    $g5 = $group('Inaktiv E', 1);
    $pdo->prepare('UPDATE guest_groups SET active = 0 WHERE id = :g')->execute(['g' => $g5]);
    $s1 = $sub('guest', $g1);
    $s2 = $sub('guest', $g2);
    $s3 = $sub('couple', null);
    $s4 = $sub('guest', $g3, 1);
    $sub('guest', $g4); // answered, nobody attends: no countdown reminders
    $sub('guest', $g5); // deactivated household: no scheduled messages

    $calls = [];
    $status = 201;
    Notifications::useSender(static function (array $subscription, string $payload) use (&$calls, &$status): int {
        $calls[] = ['id' => (int) $subscription['id'], 'message' => json_decode($payload, true)];
        return $status;
    });
    $reset = static function () use (&$calls): void { $calls = []; };
    $at = static fn (string $time): DateTimeImmutable => new DateTimeImmutable($time, new DateTimeZone('Europe/Zurich'));
    $ids = static fn (): array => array_map(static fn (array $c): int => $c['id'], $GLOBALS['calls_ref'] ?? []);

    set_content_settings([
        'timezone' => 'Europe/Zurich', 'wedding_at' => '2027-06-04 14:00:00', 'rsvp_closes_at' => '2027-05-28 23:59:00',
        'wall_release_at' => '', 'menu_release_at' => '', 'photos_release_at' => '', 'change_contact' => '', 'toastmaster_email' => '',
    ]);
    $sentTo = static function () use (&$calls): array { $ids = array_map(static fn (array $c): int => $c['id'], $calls); sort($ids); return $ids; };

    // 1. Vor dem Zeitpunkt nichts, danach genau einmal an alle Gäste (nicht ans Brautpaar)
    Notifications::dispatchDue($at('2027-05-05 08:30'));
    $results['nothing_before_fire'] = $calls === [] ? 1 : 0;
    $reset(); $r = Notifications::dispatchDue($at('2027-05-05 09:10'));
    $expected = [$s1, $s2, $s4]; sort($expected);
    $results['monthly_reminder_to_guests'] = $sentTo() === $expected && $r['sent'] === 3 ? 1 : 0;
    $single = array_values(array_filter($calls, static fn (array $c): bool => $c['id'] === $s2))[0]['message']['body'] ?? '';
    $plural = array_values(array_filter($calls, static fn (array $c): bool => $c['id'] === $s1))[0]['message']['body'] ?? '';
    $results['singular_plural_wording'] = str_contains($single, 'auf dich') && str_contains($plural, 'auf euch') ? 1 : 0;
    $reset(); Notifications::dispatchDue($at('2027-05-05 09:20'));
    $results['no_duplicate'] = $calls === [] ? 1 : 0;

    // 2. Nachtruhe und Karenzzeit
    $reset(); $r = Notifications::dispatchDue($at('2027-05-06 07:30'));
    $results['quiet_hours'] = $r['skipped_quiet_hours'] === true && $calls === [] ? 1 : 0;
    $reset(); Notifications::dispatchDue($at('2027-05-09 10:00'));
    $results['grace_expired'] = $calls === [] ? 1 : 0;

    // 3. Überschneidung: Hochzeit in 7 Tagen und Anmeldeschluss-Erinnerung fallen auf denselben Tag
    set_content_settings(['wedding_at' => '2027-05-28 14:00:00', 'rsvp_closes_at' => '2027-05-28 23:59:00']);
    $reset(); Notifications::dispatchDue($at('2027-05-21 09:05'));
    $firstDay = [];
    foreach ($calls as $c) { $firstDay[$c['id']][] = $c['message']['tag']; }
    $results['one_per_day'] = (count($firstDay[$s1] ?? []) === 1 && count($firstDay[$s2] ?? []) === 1) ? 1 : 0;
    $results['week_before_first'] = ($firstDay[$s1][0] ?? '') === 'wedding-7d' ? 1 : 0;
    $reset(); Notifications::dispatchDue($at('2027-05-22 09:05'));
    $secondDay = [];
    foreach ($calls as $c) { $secondDay[$c['id']][] = $c['message']['tag']; }
    $results['reminder_next_day_only_unanswered'] = ($secondDay[$s1] ?? []) === ['rsvp-reminder'] && !isset($secondDay[$s2]) ? 1 : 0;

    // 4. Pinnwand nur ans Brautpaar
    set_content_settings(['wedding_at' => '2027-06-04 14:00:00', 'rsvp_closes_at' => '2027-05-28 23:59:00', 'wall_release_at' => '2027-06-04 08:00:00']);
    $reset(); Notifications::dispatchDue($at('2027-06-04 08:05'));
    $results['wall_only_couple'] = $sentTo() === [$s3] && ($calls[0]['message']['tag'] ?? '') === 'wall-open' ? 1 : 0;

    // 5. Ereignisse: neue Anmeldung geht ans Brautpaar und an Tafelmajore mit Opt-in, nicht an den anmeldenden Haushalt selbst
    $reset(); Notifications::onRsvpSubmitted(['id' => $g1, 'display_name' => 'Familie A'], [['attendance' => 'yes', 'menu_choice' => 'meat', 'allergens' => null, 'note' => null]]);
    $expected = [$s3, $s4]; sort($expected);
    $results['rsvp_push_recipients'] = $sentTo() === $expected ? 1 : 0;
    $reset(); Notifications::onRsvpSubmitted(['id' => $g3, 'display_name' => 'Tafelmajor C'], [['attendance' => 'no', 'menu_choice' => null, 'allergens' => null, 'note' => null]]);
    $results['rsvp_push_not_to_self'] = $sentTo() === [$s3] ? 1 : 0;
    $reset(); Notifications::onWishContribution('Kaffeemaschine', ['id' => $g1, 'display_name' => 'Familie A']);
    $results['wish_push_couple_only'] = $sentTo() === [$s3] ? 1 : 0;

    // 6. Ungültige Abonnements werden entfernt
    $reset(); $status = 410; Notifications::pushToCouple(['title' => 't', 'body' => 'b']);
    $gone = (int) $pdo->query('SELECT COUNT(*) FROM push_subscriptions WHERE id = ' . $s3)->fetchColumn();
    $results['gone_subscription_removed'] = $gone === 0 ? 1 : 0;

    // 7. Transient errors never count, client errors only remove long-failing subscriptions
    $failures = static fn (int $id): ?int => ($v = $pdo->query('SELECT failures FROM push_subscriptions WHERE id = ' . $id)->fetchColumn()) === false ? null : (int) $v;
    $s5 = $sub('couple', null);
    foreach ([0, 500, 503, 429] as $transient) { $status = $transient; Notifications::pushToCouple(['title' => 't', 'body' => 'b']); }
    $results['transient_not_counted'] = $failures($s5) === 0 ? 1 : 0;
    $status = 400; Notifications::pushToCouple(['title' => 't', 'body' => 'b']);
    $results['client_error_counted'] = $failures($s5) === 1 ? 1 : 0;
    $pdo->exec('UPDATE push_subscriptions SET failures = 7, last_success_at = NOW() - INTERVAL 1 DAY WHERE id = ' . $s5);
    Notifications::pushToCouple(['title' => 't', 'body' => 'b']);
    $results['recent_success_kept'] = $failures($s5) === 8 ? 1 : 0;
    $pdo->exec('UPDATE push_subscriptions SET last_success_at = NOW() - INTERVAL 30 DAY WHERE id = ' . $s5);
    Notifications::pushToCouple(['title' => 't', 'body' => 'b']);
    $results['stale_failing_removed'] = $failures($s5) === null ? 1 : 0;

    $pdo->rollBack();
    reset_content_setting_cache();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $results['exception'] = 0;
    fwrite(STDERR, $exception->getMessage() . ' @ ' . $exception->getFile() . ':' . $exception->getLine() . PHP_EOL);
}
echo json_encode(['ok' => !in_array(0, $results, true), 'checks' => $results]), PHP_EOL;
