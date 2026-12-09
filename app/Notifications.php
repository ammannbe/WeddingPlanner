<?php

declare(strict_types=1);

/**
 * Benachrichtigungen: E-Mail und Web-Push an das Brautpaar, die Tafelmajore und die Gäste.
 *
 * Zeitgesteuerte Meldungen (Erinnerungen, Freischaltungen) verschickt `bin/notify.php` per Cron; ereignisgesteuerte
 * (neue Anmeldung, neuer Wunsch-Beitrag) gehen direkt beim Speichern raus. Fehler blockieren nie eine Anfrage.
 */
final class Notifications
{
    /** Tageszeitfenster für zeitgesteuerte Meldungen (Ortszeit); ausserhalb wird auf den nächsten Morgen verschoben. */
    private const SEND_FROM_HOUR = 8;
    private const SEND_UNTIL_HOUR = 21;
    /** So lange nach dem geplanten Zeitpunkt wird eine Meldung noch nachgeholt (z. B. bei Verschiebung auf den nächsten Tag). */
    private const GRACE_HOURS = 72;
    /** A subscription is removed after this many client errors in a row, unless it worked within the grace days. */
    private const MAX_FAILURES = 8;
    private const FAILURE_GRACE_DAYS = 7;

    /** @var (callable(array, string): int)|null Ersatz für den Versand (Tests) */
    private static $sender = null;

    public static function useSender(?callable $sender): void
    {
        self::$sender = $sender;
    }

    // ---------------------------------------------------------------- Abonnements

    /** @param array<string, mixed> $input */
    public static function subscribe(array $input, string $audience, ?int $groupId): bool
    {
        $endpoint = trim((string) ($input['endpoint'] ?? ''));
        $p256dh = trim((string) ($input['p256dh'] ?? ''));
        $auth = trim((string) ($input['auth'] ?? ''));
        $secure = preg_match('#^https://#i', $endpoint) === 1 || (Env::get('PUSH_ALLOW_INSECURE', '') === '1' && preg_match('#^http://#i', $endpoint) === 1);
        if (!$secure || strlen($endpoint) > 2000 || strlen(WebPush::b64uDecode($p256dh)) !== 65 || strlen(WebPush::b64uDecode($auth)) < 16) {
            return false;
        }
        $statement = Database::connection()->prepare(
            'INSERT INTO push_subscriptions (endpoint_hash, endpoint, p256dh, auth, audience, group_id, notify_rsvp)
             VALUES (:hash, :endpoint, :p256dh, :auth, :audience, :group_id, :notify_rsvp)
             ON DUPLICATE KEY UPDATE endpoint = VALUES(endpoint), p256dh = VALUES(p256dh), auth = VALUES(auth),
                 audience = VALUES(audience), group_id = VALUES(group_id), notify_rsvp = VALUES(notify_rsvp), failures = 0'
        );
        $statement->execute([
            'hash' => hash('sha256', $endpoint),
            'endpoint' => $endpoint,
            'p256dh' => $p256dh,
            'auth' => $auth,
            'audience' => $audience,
            'group_id' => $groupId,
            'notify_rsvp' => ($input['notify_rsvp'] ?? '0') === '1' ? 1 : 0,
        ]);
        return true;
    }

    public static function unsubscribe(string $endpoint): void
    {
        Database::connection()->prepare('DELETE FROM push_subscriptions WHERE endpoint_hash = :hash')
            ->execute(['hash' => hash('sha256', $endpoint)]);
    }

    /** @return array{audience:string, group_id:?int, notify_rsvp:int}|null */
    public static function status(string $endpoint): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT audience, group_id, notify_rsvp FROM push_subscriptions WHERE endpoint_hash = :hash'
        );
        $statement->execute(['hash' => hash('sha256', $endpoint)]);
        return $statement->fetch() ?: null;
    }

    public static function setNotifyRsvp(string $endpoint, bool $enabled): void
    {
        Database::connection()->prepare('UPDATE push_subscriptions SET notify_rsvp = :on WHERE endpoint_hash = :hash')
            ->execute(['on' => $enabled ? 1 : 0, 'hash' => hash('sha256', $endpoint)]);
    }

    // ---------------------------------------------------------------- Versand

    /** @param array<string, mixed> $subscription @param array{title:string, body:string, url?:string, tag?:string} $message */
    public static function deliver(array $subscription, array $message): bool
    {
        // Without VAPID keys nothing can be sent; that must never count against a subscription.
        if (self::$sender === null && !WebPush::isConfigured()) {
            return false;
        }
        try {
            $payload = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $status = self::$sender !== null ? (self::$sender)($subscription, $payload) : WebPush::send($subscription, $payload);
        } catch (Throwable $exception) {
            error_log('Notifications::deliver: ' . $exception->getMessage());
            $status = 0;
        }

        $pdo = Database::connection();
        if ($status >= 200 && $status < 300) {
            $pdo->prepare('UPDATE push_subscriptions SET last_success_at = NOW(), failures = 0 WHERE id = :id')->execute(['id' => $subscription['id']]);
            return true;
        }
        if ($status === 404 || $status === 410) {
            $pdo->prepare('DELETE FROM push_subscriptions WHERE id = :id')->execute(['id' => $subscription['id']]);
        } elseif ($status >= 400 && $status < 500 && $status !== 429) {
            // Only real client errors count. Network errors (0), server errors (5xx) and rate limits (429) are
            // transient and must not cost a device its subscription.
            $pdo->prepare('UPDATE push_subscriptions SET failures = LEAST(failures + 1, 255) WHERE id = :id')->execute(['id' => $subscription['id']]);
            $pdo->prepare(
                'DELETE FROM push_subscriptions
                 WHERE id = :id AND failures >= ' . self::MAX_FAILURES . '
                   AND COALESCE(last_success_at, created_at) < NOW() - INTERVAL ' . self::FAILURE_GRACE_DAYS . ' DAY'
            )->execute(['id' => $subscription['id']]);
        }
        return false;
    }

    /** @return array<int, array<string, mixed>> */
    private static function subscriptions(string $where, array $params = []): array
    {
        $statement = Database::connection()->prepare('SELECT * FROM push_subscriptions WHERE ' . $where);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    /** @param array{title:string, body:string, url?:string, tag?:string} $message */
    public static function pushToCouple(array $message): int
    {
        $sent = 0;
        foreach (self::subscriptions("audience = 'couple'") as $subscription) {
            $sent += self::deliver($subscription, $message) ? 1 : 0;
        }
        return $sent;
    }

    /** Tafelmajore, die neue Anmeldungen per Push erhalten wollen (nicht der anmeldende Haushalt selbst). */
    private static function pushToRsvpWatchers(array $message, ?int $exceptGroupId): int
    {
        $sent = 0;
        foreach (self::subscriptions("audience = 'guest' AND notify_rsvp = 1 AND (group_id IS NULL OR group_id <> :except)", ['except' => (int) $exceptGroupId]) as $subscription) {
            $sent += self::deliver($subscription, $message) ? 1 : 0;
        }
        return $sent;
    }

    // ---------------------------------------------------------------- Ereignisse

    /**
     * Neue Anmeldung: E-Mail an Brautpaar und Tafelmajor (nur Zahlen und Haushaltsname, keine Allergene) und Push an
     * das Brautpaar sowie an Tafelmajore mit Opt-in.
     *
     * @param array<string, mixed> $group
     * @param array<int, array{attendance:string, menu_choice:?string, allergens:?string, note:?string}> $answers
     */
    public static function onRsvpSubmitted(array $group, array $answers): void
    {
        try {
            $yes = count(array_filter($answers, static fn (array $a): bool => $a['attendance'] === 'yes'));
            $no = count($answers) - $yes;
            $vegetarian = count(array_filter($answers, static fn (array $a): bool => $a['menu_choice'] === 'vegetarian'));
            $meat = count(array_filter($answers, static fn (array $a): bool => $a['menu_choice'] === 'meat'));
            $hasNotes = array_filter($answers, static fn (array $a): bool => ($a['allergens'] ?? '') !== '' || ($a['note'] ?? '') !== '') !== [];

            $lines = [
                'Neue Anmeldung von ' . (string) $group['display_name'] . '.',
                '',
                'Zusagen: ' . $yes,
                'Absagen: ' . $no,
            ];
            if ($yes > 0) {
                $lines[] = 'Menü: ' . $vegetarian . ' vegetarisch, ' . $meat . ' Fleisch';
                $lines[] = 'Angaben zu Allergien oder Bemerkungen: ' . ($hasNotes ? 'ja' : 'nein');
            }
            $subject = 'Neue Anmeldung: ' . (string) $group['display_name'];

            $coupleBody = implode("\n", $lines) . "\n\nDetails: " . site_base_url() . "/brautpaar/anmeldungen\n";
            $toastmasterBody = implode("\n", $lines) . "\n\nDie Einzelheiten (auch zu Allergien) hat das Brautpaar.\n";

            $couple = trim((string) setting('change_contact', ''));
            $toastmaster = trim((string) setting('toastmaster_email', ''));
            if ($couple !== '') {
                Mailer::send($couple, $subject, $coupleBody);
            }
            if ($toastmaster !== '' && strcasecmp($toastmaster, $couple) !== 0) {
                Mailer::send($toastmaster, $subject, $toastmasterBody);
            }

            $message = [
                'title' => 'Neue Anmeldung',
                'body' => (string) $group['display_name'] . ': ' . $yes . ' Zusage' . ($yes === 1 ? '' : 'n') . ', ' . $no . ' Absage' . ($no === 1 ? '' : 'n'),
                'url' => '/brautpaar/anmeldungen',
                'tag' => 'rsvp-' . (int) $group['id'],
            ];
            self::pushToCouple($message);
            self::pushToRsvpWatchers(['url' => '/willkommen'] + $message, (int) $group['id']);
        } catch (Throwable $exception) {
            error_log('Notifications::onRsvpSubmitted: ' . $exception->getMessage());
        }
    }

    /** @param array<string, mixed> $group */
    public static function onWishContribution(string $itemTitle, array $group): void
    {
        try {
            self::pushToCouple([
                'title' => 'Neuer Beitrag zur Wunschliste',
                'body' => (string) $group['display_name'] . ' beteiligt sich an «' . $itemTitle . '».',
                'url' => '/brautpaar/wunschliste',
                'tag' => 'wish',
            ]);
        } catch (Throwable $exception) {
            error_log('Notifications::onWishContribution: ' . $exception->getMessage());
        }
    }

    // ---------------------------------------------------------------- Zeitplan

    /**
     * Alle zeitgesteuerten Meldungen aus den Einstellungen. Der Schlüssel enthält das Datum, damit eine verschobene
     * Freigabe erneut ausgelöst wird.
     *
     * @return array<int, array{key:string, fire:DateTimeImmutable, audience:string, title:string, body:array{0:string,1:string}, url:string, only_unanswered?:bool, only_attending?:bool}>
     */
    public static function scheduledEvents(): array
    {
        $events = [];
        $add = static function (string $name, ?DateTimeImmutable $fire, string $audience, string $title, array $body, string $url, array $extra = []) use (&$events): void {
            if ($fire !== null) {
                $events[] = ['key' => $name . ':' . $fire->format('YmdHi'), 'fire' => $fire, 'audience' => $audience, 'title' => $title, 'body' => $body, 'url' => $url] + $extra;
            }
        };
        $morning = static fn (?DateTimeImmutable $day, string $modify): ?DateTimeImmutable => $day?->modify($modify)->setTime(9, 0);

        $wedding = setting_datetime('wedding_at');
        $add('wedding-30d', $morning($wedding, '-30 days'), 'guest', 'Noch ein Monat', ['In einem Monat ist es soweit. Wir freuen uns auf euch!', 'In einem Monat ist es soweit. Wir freuen uns auf dich!'], '/willkommen', ['only_attending' => true]);
        $add('wedding-7d', $morning($wedding, '-7 days'), 'guest', 'Noch eine Woche', ['In einer Woche feiern wir. Wir freuen uns auf euch!', 'In einer Woche feiern wir. Wir freuen uns auf dich!'], '/willkommen', ['only_attending' => true]);

        $closes = setting_datetime('rsvp_closes_at');
        $closesText = $closes !== null ? format_event_date($closes) : '';
        $add('rsvp-reminder', $morning($closes, '-7 days'), 'guest', 'Anmeldung nicht vergessen', [
            'Der Anmeldeschluss ist am ' . $closesText . '. Bitte meldet euch noch an.',
            'Der Anmeldeschluss ist am ' . $closesText . '. Bitte melde dich noch an.',
        ], '/anmeldung', ['only_unanswered' => true]);

        $add('photos-open', setting_datetime('photos_release_at'), 'guest', 'Schnappschüsse sind freigeschaltet', ['Jetzt könnt ihr eure Fotos mit uns teilen.', 'Jetzt kannst du deine Fotos mit uns teilen.'], '/schnappschuesse');
        $add('menu-online', setting_datetime('menu_release_at'), 'guest', 'Das Hochzeitsmenü ist online', ['Schaut euch an, was euch erwartet.', 'Schau dir an, was dich erwartet.'], '/menu');
        $add('wall-open', setting_datetime('wall_release_at'), 'couple', 'Die Pinnwand ist geöffnet', ['Die Nachrichten der Gäste warten auf euch.', 'Die Nachrichten der Gäste warten auf euch.'], '/brautpaar/pinnwand');

        usort($events, static fn (array $a, array $b): int => $a['fire'] <=> $b['fire']);
        return $events;
    }

    /**
     * Verschickt fällige zeitgesteuerte Meldungen. Pro Abonnement geht höchstens eine solche Meldung pro Tag raus,
     * damit sich Erinnerungen nicht überschneiden; weitere rutschen auf den nächsten Tag (bis zu 72 Stunden nach dem
     * geplanten Zeitpunkt). Versendet wird nur zwischen 08:00 und 21:00 Ortszeit.
     *
     * @return array{sent:int, skipped_quiet_hours:bool}
     */
    public static function dispatchDue(?DateTimeImmutable $now = null): array
    {
        $now ??= now_in_event_timezone();
        $hour = (int) $now->format('G');
        if ($hour < self::SEND_FROM_HOUR || $hour >= self::SEND_UNTIL_HOUR) {
            return ['sent' => 0, 'skipped_quiet_hours' => true];
        }

        $events = array_filter(
            self::scheduledEvents(),
            static fn (array $event): bool => $event['fire'] <= $now && $now <= $event['fire']->modify('+' . self::GRACE_HOURS . ' hours')
        );
        if ($events === []) {
            return ['sent' => 0, 'skipped_quiet_hours' => false];
        }

        $pdo = Database::connection();
        $todayStart = $now->setTime(0, 0)->format('Y-m-d H:i:s');
        $sentToday = $pdo->prepare('SELECT 1 FROM push_deliveries WHERE subscription_id = :id AND sent_at >= :start LIMIT 1');
        $already = $pdo->prepare('SELECT 1 FROM push_deliveries WHERE subscription_id = :id AND event_key = :key');
        $record = $pdo->prepare('INSERT IGNORE INTO push_deliveries (subscription_id, event_key, sent_at) VALUES (:id, :key, :sent_at)');
        $hasSubmission = $pdo->prepare('SELECT 1 FROM rsvp_submissions WHERE group_id = :group_id');
        $guestCount = $pdo->prepare('SELECT COUNT(*) FROM guests WHERE group_id = :group_id');
        // Households that answered but where nobody comes do not get the countdown reminders.
        $declinedAll = $pdo->prepare(
            "SELECT 1 FROM rsvp_submissions rs
             WHERE rs.group_id = :group_id
               AND NOT EXISTS (SELECT 1 FROM rsvp_answers ra WHERE ra.submission_id = rs.id AND ra.attendance = 'yes')"
        );

        $sent = 0;
        // Deactivated households no longer receive scheduled messages.
        $recipients = $pdo->query(
            "SELECT ps.* FROM push_subscriptions ps
             LEFT JOIN guest_groups gg ON gg.id = ps.group_id
             WHERE ps.audience = 'couple' OR (ps.group_id IS NOT NULL AND gg.active = 1)"
        )->fetchAll();
        foreach ($recipients as $subscription) {
            $sentToday->execute(['id' => $subscription['id'], 'start' => $todayStart]);
            if ($sentToday->fetchColumn() !== false) {
                continue;
            }
            foreach ($events as $event) {
                if ($event['audience'] !== $subscription['audience']) {
                    continue;
                }
                $already->execute(['id' => $subscription['id'], 'key' => $event['key']]);
                if ($already->fetchColumn() !== false) {
                    continue;
                }
                if (($event['only_unanswered'] ?? false) === true) {
                    $closes = setting_datetime('rsvp_closes_at');
                    $hasSubmission->execute(['group_id' => (int) $subscription['group_id']]);
                    if ($subscription['group_id'] === null || $hasSubmission->fetchColumn() !== false || ($closes !== null && $now > $closes)) {
                        continue;
                    }
                }

                if (($event['only_attending'] ?? false) === true && $subscription['group_id'] !== null) {
                    $declinedAll->execute(['group_id' => (int) $subscription['group_id']]);
                    if ($declinedAll->fetchColumn() !== false) {
                        continue;
                    }
                }

                $single = false;
                if ($subscription['group_id'] !== null) {
                    $guestCount->execute(['group_id' => (int) $subscription['group_id']]);
                    $single = (int) $guestCount->fetchColumn() === 1;
                }
                $delivered = self::deliver($subscription, [
                    'title' => $event['title'],
                    'body' => $event['body'][$single ? 1 : 0],
                    'url' => $event['url'],
                    'tag' => explode(':', $event['key'])[0],
                ]);
                if ($delivered) {
                    $record->execute(['id' => $subscription['id'], 'key' => $event['key'], 'sent_at' => $now->format('Y-m-d H:i:s')]);
                    $sent++;
                    break; // höchstens eine zeitgesteuerte Meldung pro Tag und Abonnement
                }
            }
        }
        return ['sent' => $sent, 'skipped_quiet_hours' => false];
    }
}
