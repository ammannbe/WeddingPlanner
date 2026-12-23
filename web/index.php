<?php

declare(strict_types=1);

try {
    require dirname(__DIR__) . '/app/bootstrap.php';

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = '/' . trim(rawurldecode($path), '/');
    if ($path === '//') {
        $path = '/';
    }

    if ($path === '/' && request_method() === 'GET') {
        if (Auth::guestGroup()) {
            redirect('/willkommen');
        }
        if (Auth::isAdmin()) {
            redirect('/brautpaar/dashboard');
        }
        $weddingAt = setting_datetime('wedding_at');
        view('landing', [
            'countdownExpired' => $weddingAt === null || now_in_event_timezone() >= $weddingAt,
            'weddingAt' => $weddingAt,
        ]);
        exit;
    }

    if ($path === '/login' && request_method() === 'POST') {
        require_post();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name !== '' && is_couple_login($name)) {
            redirect('/brautpaar');
        }
        if ($name === '' || text_length($name) > 190 || !Auth::loginGuest($name)) {
            flash('error', 'Die Anmeldung war nicht möglich. Bitte den Namen genau so eingeben, wie er auf dem Couvert der Einladung steht.');
            redirect('/');
        }
        redirect('/willkommen');
    }

    if (preg_match('#^/einladung/(\d+)\.([A-Za-z0-9_-]{20,64})$#', $path, $matches) === 1 && request_method() === 'GET') {
        if (!Auth::loginGuestByLink((int) $matches[1], $matches[2])) {
            flash('error', 'Dieser Login-Link ist ungültig. Bitte den Namen gemäss Couvert der Einladung eingeben.');
            redirect('/');
        }
        redirect('/willkommen');
    }

    if (preg_match('#^/push/(abonnieren|abbestellen|status|rsvp|test)$#', $path, $matches) === 1 && request_method() === 'POST') {
        require_post();
        header('Content-Type: application/json; charset=utf-8');
        $pushGroup = Auth::guestGroup();
        $pushAdmin = Auth::isAdmin();
        if ((!$pushAdmin && $pushGroup === null) || Auth::isImpersonating() || !WebPush::isConfigured()) {
            http_response_code(403);
            echo json_encode(['error' => 'Benachrichtigungen sind hier nicht verfügbar.']);
            exit;
        }
        $audience = $pushAdmin ? 'couple' : 'guest';
        $groupId = $pushAdmin ? null : (int) $pushGroup['id'];
        $isToastmaster = !$pushAdmin && (int) ($pushGroup['is_toastmaster'] ?? 0) === 1;
        $endpoint = trim((string) ($_POST['endpoint'] ?? ''));
        $own = $endpoint !== '' ? Notifications::status($endpoint) : null;
        $ownsEndpoint = $own !== null && $own['audience'] === $audience && ($own['group_id'] === null ? $groupId === null : (int) $own['group_id'] === $groupId);

        switch ($matches[1]) {
            case 'abonnieren':
                $_POST['notify_rsvp'] = $isToastmaster ? (string) ($_POST['notify_rsvp'] ?? '0') : '0';
                if (!Notifications::subscribe($_POST, $audience, $groupId)) {
                    http_response_code(422);
                    echo json_encode(['error' => 'Das Abonnement ist ungültig.']);
                    exit;
                }
                echo json_encode(['ok' => true]);
                break;
            case 'abbestellen':
                if ($ownsEndpoint) {
                    Notifications::unsubscribe($endpoint);
                }
                echo json_encode(['ok' => true]);
                break;
            case 'status':
                echo json_encode(['subscribed' => $ownsEndpoint, 'notify_rsvp' => $ownsEndpoint && (int) $own['notify_rsvp'] === 1]);
                break;
            case 'rsvp':
                if ($ownsEndpoint && $isToastmaster) {
                    Notifications::setNotifyRsvp($endpoint, ($_POST['notify_rsvp'] ?? '0') === '1');
                }
                echo json_encode(['ok' => true]);
                break;
            case 'test':
                if (!$pushAdmin) {
                    http_response_code(403);
                    echo json_encode(['error' => 'Nur für das Brautpaar.']);
                    exit;
                }
                echo json_encode(['ok' => true, 'sent' => Notifications::pushToCouple([
                    'title' => 'Testmeldung',
                    'body' => 'Benachrichtigungen funktionieren auf diesem Gerät.',
                    'url' => '/brautpaar/dashboard',
                    'tag' => 'test',
                ])]);
                break;
        }
        exit;
    }

    if ($path === '/offline' && request_method() === 'GET') {
        view('offline', [], 'Offline');
        exit;
    }

    if ($path === '/logout' && request_method() === 'POST') {
        require_post();
        // This device should no longer receive pushes for the account it is leaving.
        $endpoint = trim((string) ($_POST['endpoint'] ?? ''));
        if ($endpoint !== '') {
            $own = Notifications::status($endpoint);
            $logoutGroup = Auth::guestGroup();
            $isCouple = Auth::isAdmin() || Auth::isImpersonating();
            if ($own !== null && (($own['audience'] === 'couple' && $isCouple)
                || ($own['audience'] === 'guest' && $logoutGroup !== null && (int) $own['group_id'] === (int) $logoutGroup['id']))) {
                Notifications::unsubscribe($endpoint);
            }
        }
        Auth::logout();
        header('Location: /', true, 303);
        exit;
    }

    if ($path === '/brautpaar-zurueck' && request_method() === 'POST') {
        require_post();
        if (!Auth::stopGuestImpersonation()) {
            flash('error', 'Diese Aktion ist nicht möglich.');
            redirect('/');
        }
        redirect('/brautpaar/gaeste');
    }

    if ($path === '/willkommen' && request_method() === 'GET') {
        $group = Auth::requireGuest();
        $statement = Database::connection()->prepare('SELECT id FROM rsvp_submissions WHERE group_id = :group_id');
        $statement->execute(['group_id' => (int) $group['id']]);
        view('guest_home', ['group' => $group, 'rsvpSubmitted' => $statement->fetchColumn() !== false], 'Willkommen');
        exit;
    }

    if ($path === '/infos' && request_method() === 'GET') {
        $group = Auth::requireGuest();
        $maySeeAll = (int) ($group['is_privileged'] ?? 0) === 1;
        view('info', [
            'locations' => visibleLocations($maySeeAll),
            'showsInternal' => $maySeeAll,
        ], 'Unser Tag');
        exit;
    }

    if ($path === '/anmeldung' && request_method() === 'GET') {
        $group = Auth::requireGuest();
        $submitted = Database::connection()->prepare('SELECT id FROM rsvp_submissions WHERE group_id = :group_id');
        $submitted->execute(['group_id' => (int) $group['id']]);
        if ($submitted->fetchColumn() !== false) {
            view('rsvp_done', [], 'Anmeldung');
            exit;
        }
        $rsvpClosesAt = setting_datetime('rsvp_closes_at');
        if ($rsvpClosesAt !== null && now_in_event_timezone() > $rsvpClosesAt) {
            view('rsvp_closed', [], 'Anmeldung geschlossen');
            exit;
        }
        $statement = Database::connection()->prepare(
            'SELECT id, display_name FROM guests WHERE group_id = :group_id ORDER BY sort_order'
        );
        $statement->execute(['group_id' => (int) $group['id']]);
        $accommodationLocation = trim((string) setting('accommodation_location', ''));
        view('rsvp', [
            'guests' => $statement->fetchAll(),
            'accommodationShown' => setting('accommodation_enabled', '0') === '1' && $accommodationLocation !== '',
            'accommodationLocation' => $accommodationLocation,
            'accommodationClosesAt' => setting_datetime('accommodation_closes_at'),
            'accommodationUrl' => trim((string) setting('accommodation_url', '')),
            'accommodationPrices' => accommodation_price_rows(),
            'accommodationPricesNote' => trim((string) setting('accommodation_prices_note', '')),
        ], 'Anmeldung');
        exit;
    }

    if ($path === '/anmeldung' && request_method() === 'POST') {
        require_post();
        $group = Auth::requireGuest();
        $rsvpClosesAt = setting_datetime('rsvp_closes_at');
        if ($rsvpClosesAt !== null && now_in_event_timezone() > $rsvpClosesAt) {
            flash('error', 'Der Anmeldeschluss ist bereits vorbei.');
            redirect('/anmeldung');
        }
        $guestStatement = Database::connection()->prepare(
            'SELECT id, display_name FROM guests WHERE group_id = :group_id ORDER BY sort_order'
        );
        $guestStatement->execute(['group_id' => (int) $group['id']]);
        $expectedGuests = $guestStatement->fetchAll();
        $inputGuests = $_POST['guests'] ?? [];
        if (!is_array($inputGuests) || count($inputGuests) !== count($expectedGuests)) {
            flash('error', you('Die Anmeldung ist unvollständig. Bitte prüft alle Personen.', 'Die Anmeldung ist unvollständig. Bitte prüfe deine Angaben.'));
            redirect('/anmeldung');
        }

        $answers = [];
        foreach ($expectedGuests as $index => $expectedGuest) {
            $input = $inputGuests[$index] ?? null;
            if (!is_array($input) || (int) ($input['id'] ?? 0) !== (int) $expectedGuest['id']) {
                flash('error', 'Die Personenzuordnung ist ungültig. Bitte die Seite neu laden.');
                redirect('/anmeldung');
            }
            $attendance = (string) ($input['attendance'] ?? '');
            if (!in_array($attendance, ['yes', 'no'], true)) {
                flash('error', you('Bitte gebt für jede Person eine Zu- oder Absage an.', 'Bitte gib eine Zu- oder Absage an.'));
                redirect('/anmeldung');
            }
            $menuChoice = $attendance === 'yes' ? (string) ($input['menu_choice'] ?? 'vegetarian') : null;
            if ($attendance === 'yes' && !in_array($menuChoice, ['vegetarian', 'meat'], true)) {
                flash('error', 'Der Menüwunsch ist ungültig.');
                redirect('/anmeldung');
            }
            $allergens = $attendance === 'yes' ? trim((string) ($input['allergens'] ?? '')) : '';
            $note = $attendance === 'yes' ? trim((string) ($input['note'] ?? '')) : '';
            if (text_length($allergens) > 1000 || text_length($note) > 1000) {
                flash('error', 'Allergene oder Bemerkung sind zu lang.');
                redirect('/anmeldung');
            }
            $answers[] = [
                'guest_id' => (int) $expectedGuest['id'],
                'attendance' => $attendance,
                'menu_choice' => $menuChoice,
                'allergens' => $allergens !== '' ? $allergens : null,
                'note' => $note !== '' ? $note : null,
            ];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM guest_groups WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => (int) $group['id']]);
            $exists = $pdo->prepare('SELECT id FROM rsvp_submissions WHERE group_id = :group_id');
            $exists->execute(['group_id' => (int) $group['id']]);
            if ($exists->fetchColumn() !== false) {
                $pdo->rollBack();
                redirect('/anmeldung');
            }
            $submission = $pdo->prepare('INSERT INTO rsvp_submissions (group_id) VALUES (:group_id)');
            $submission->execute(['group_id' => (int) $group['id']]);
            $submissionId = (int) $pdo->lastInsertId();
            $answerStatement = $pdo->prepare(
                'INSERT INTO rsvp_answers (submission_id, guest_id, attendance, menu_choice, allergens, note)
                 VALUES (:submission_id, :guest_id, :attendance, :menu_choice, :allergens, :note)'
            );
            foreach ($answers as $answer) {
                $answerStatement->execute(['submission_id' => $submissionId] + $answer);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        flash('success', you('Eure Antwort wurde sicher gespeichert.', 'Deine Antwort wurde sicher gespeichert.'));
        // The answer is saved; mails and pushes run after the response so they can neither delay nor break it.
        redirect_then('/anmeldung', static fn () => Notifications::onRsvpSubmitted($group, $answers));
    }

    if ($path === '/wunschliste' && request_method() === 'GET') {
        $group = Auth::requireGuest();
        $statement = Database::connection()->prepare(
            'SELECT wi.*,
                (SELECT COUNT(*) FROM wishlist_reservations wr WHERE wr.item_id = wi.id) AS household_count,
                (SELECT wr.id FROM wishlist_reservations wr
                 WHERE wr.item_id = wi.id AND wr.group_id = :group_id LIMIT 1) AS reservation_id
             FROM wishlist_items wi
             WHERE wi.active = 1
                OR EXISTS (SELECT 1 FROM wishlist_reservations wr WHERE wr.item_id = wi.id AND wr.group_id = :own_group_id)
             ORDER BY wi.sort_order, wi.id'
        );
        $statement->execute(['group_id' => (int) $group['id'], 'own_group_id' => (int) $group['id']]);
        $items = $statement->fetchAll();
        $chosen = array_values(array_filter($items, static fn (array $item): bool => $item['reservation_id'] !== null));
        // Payment details only appear once the household has chosen a wish.
        $showBank = $chosen !== [];
        view('wishlist', ['group' => $group, 'items' => $items, 'chosen' => $chosen, 'bank' => [
            'iban' => $showBank ? setting('bank_iban', '') : '',
            'account_holders' => $showBank ? setting('bank_account_holders', '') : '',
            'address' => $showBank ? setting('bank_address', '') : '',
            'has_qr' => $showBank && trim((string) setting('bank_qr_svg', '')) !== '',
        ]], 'Wunschliste');
        exit;
    }

    if ($path === '/wunschliste/reservieren' && request_method() === 'POST') {
        require_post();
        $group = Auth::requireGuest();
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$itemId) {
            flash('error', 'Der Wunsch ist ungültig.');
            redirect('/wunschliste');
        }
        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $check = $pdo->prepare(
                'SELECT id, title, max_households FROM wishlist_items
                 WHERE id = :id AND active = 1 FOR UPDATE'
            );
            $check->execute(['id' => $itemId]);
            $item = $check->fetch();
            if (!$item) {
                $pdo->rollBack();
                flash('error', 'Dieser Wunsch ist nicht mehr verfügbar.');
                redirect('/wunschliste');
            }

            // One wish per household. Concurrent requests of the same household serialise on the guest group row.
            $lockGroup = $pdo->prepare('SELECT id FROM guest_groups WHERE id = :id FOR UPDATE');
            $lockGroup->execute(['id' => (int) $group['id']]);
            $existing = $pdo->prepare('SELECT COUNT(*) FROM wishlist_reservations WHERE group_id = :group_id');
            $existing->execute(['group_id' => (int) $group['id']]);
            if ((int) $existing->fetchColumn() > 0) {
                $pdo->rollBack();
                flash('error', you('Ihr habt bereits einen Wunsch ausgewählt. Nehmt die Auswahl zuerst zurück, um einen anderen zu wählen.', 'Du hast bereits einen Wunsch ausgewählt. Nimm die Auswahl zuerst zurück, um einen anderen zu wählen.'));
                redirect('/wunschliste');
            }

            $taken = $pdo->prepare('SELECT COUNT(*) FROM wishlist_reservations WHERE item_id = :item_id');
            $taken->execute(['item_id' => $itemId]);
            if ($item['max_households'] !== null && (int) $taken->fetchColumn() >= (int) $item['max_households']) {
                $pdo->rollBack();
                flash('error', 'Dieser Wunsch ist leider schon vergeben. Bitte wählt einen anderen.');
                redirect('/wunschliste');
            }

            $insert = $pdo->prepare(
                'INSERT INTO wishlist_reservations (item_id, group_id) VALUES (:item_id, :group_id)'
            );
            $insert->execute(['item_id' => $itemId, 'group_id' => (int) $group['id']]);
            $pdo->commit();
            Notifications::onWishContribution((string) $item['title'], $group);
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $exception->getCode() === '23000') {
                flash('error', you('Ihr habt bereits einen Wunsch ausgewählt.', 'Du hast bereits einen Wunsch ausgewählt.'));
            } else {
                throw $exception;
            }
        }
        redirect('/wunschliste');
    }

    if ($path === '/wunschliste/freigeben' && request_method() === 'POST') {
        require_post();
        $group = Auth::requireGuest();
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT);
        $delete = Database::connection()->prepare(
            'DELETE FROM wishlist_reservations WHERE item_id = :item_id AND group_id = :group_id'
        );
        $delete->execute(['item_id' => (int) $itemId, 'group_id' => (int) $group['id']]);
        flash('success', you('Eure Auswahl wurde zurückgenommen. Ihr könnt jetzt einen anderen Wunsch wählen.', 'Deine Auswahl wurde zurückgenommen. Du kannst jetzt einen anderen Wunsch wählen.'));
        redirect('/wunschliste');
    }

    if ($path === '/pinnwand' && request_method() === 'GET') {
        $group = Auth::requireGuest();
        $statement = Database::connection()->prepare('SELECT id FROM wall_messages WHERE group_id = :group_id');
        $statement->execute(['group_id' => (int) $group['id']]);
        view('wall', ['alreadySubmitted' => $statement->fetchColumn() !== false], 'Pinnwand');
        exit;
    }

    if ($path === '/bank-qr.svg' && request_method() === 'GET') {
        if (!Auth::isAdmin()) {
            $qrGroup = Auth::requireGuest();
            // Guests only get the payment QR code after choosing a wish.
            $reservations = Database::connection()->prepare('SELECT COUNT(*) FROM wishlist_reservations WHERE group_id = :group_id');
            $reservations->execute(['group_id' => (int) $qrGroup['id']]);
            if ((int) $reservations->fetchColumn() === 0) {
                http_response_code(404);
                exit;
            }
        }
        $svg = trim((string) setting('bank_qr_svg', ''));
        if ($svg === '' || !str_starts_with($svg, '<svg')) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: image/svg+xml; charset=UTF-8');
        header('Cache-Control: private, max-age=300');
        echo $svg;
        exit;
    }

    if ($path === '/pinnwand' && request_method() === 'POST') {
        require_post();
        $group = Auth::requireGuest();
        $message = trim((string) ($_POST['message'] ?? ''));
        if (text_length($message) < 3 || text_length($message) > 2000) {
            flash('error', 'Die Nachricht muss zwischen 3 und 2000 Zeichen lang sein.');
            redirect('/pinnwand');
        }
        try {
            $insert = Database::connection()->prepare(
                'INSERT INTO wall_messages (group_id, message) VALUES (:group_id, :message)'
            );
            $insert->execute(['group_id' => (int) $group['id'], 'message' => $message]);
            flash('success', you('Eure Nachricht wurde versiegelt.', 'Deine Nachricht wurde versiegelt.'));
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
        }
        redirect('/pinnwand');
    }

    if ($path === '/schnappschuesse' && request_method() === 'GET') {
        Auth::requireGuest();
        view('snapshots', [
            'uploadWindow' => release_window('photos_release_at', 'photos_release_end_at'),
            'downloadWindow' => release_window('photos_download_release_at', 'photos_download_release_end_at'),
            'photos' => setting_json('photos_json'),
        ], 'Schnappschüsse');
        exit;
    }

    if ($path === '/menu' && request_method() === 'GET') {
        Auth::requireGuest();
        view('menu', [
            'isReleased' => released('menu_release_at'),
            'menuText' => content_setting('menu_text', ''),
            'hasPdf' => is_file(APP_ROOT . '/storage/menu/menu.pdf'),
        ], 'Hochzeitsmenü');
        exit;
    }

    if ($path === '/menu.pdf' && request_method() === 'GET') {
        Auth::requireGuest();
        if (!released('menu_release_at')) {
            http_response_code(404);
            view('error', ['heading' => 'Noch nicht verfügbar', 'message' => 'Das Menü wird zum konfigurierten Zeitpunkt enthüllt.'], 'Hochzeitsmenü');
            exit;
        }
        streamMenuPdf();
    }

    if ($path === '/brautpaar' && request_method() === 'GET') {
        if (Auth::isAdmin()) {
            redirect('/brautpaar/dashboard');
        }
        view('admin_login', ['passwordConfigured' => Auth::adminPasswordHash() !== ''], 'Brautpaar');
        exit;
    }

    if ($path === '/brautpaar' && request_method() === 'POST') {
        require_post();
        if (!Auth::loginAdmin((string) ($_POST['password'] ?? ''))) {
            flash('error', 'Die Anmeldung war nicht möglich.');
            redirect('/brautpaar');
        }
        redirect('/brautpaar/dashboard');
    }

    if ($path === '/brautpaar/dashboard' && request_method() === 'GET') {
        Auth::requireAdmin();
        $stats = Database::connection()->query(
            "SELECT
                (SELECT COUNT(*) FROM guest_groups WHERE active = 1) AS groups_total,
                (SELECT COUNT(*) FROM rsvp_submissions) AS groups_replied,
                (SELECT COUNT(*) FROM rsvp_answers WHERE attendance = 'yes') AS guests_yes,
                (SELECT COUNT(*) FROM rsvp_answers WHERE attendance = 'no') AS guests_no,
                (SELECT COUNT(*) FROM rsvp_answers WHERE menu_choice = 'vegetarian') AS vegetarian,
                (SELECT COUNT(*) FROM rsvp_answers WHERE menu_choice = 'meat') AS meat"
        )->fetch();
        view('admin_dashboard', [
            'stats' => $stats,
            'generatedAt' => now_in_event_timezone()->format('d.m.Y, H:i'),
            'wallReleased' => released('wall_release_at'),
        ], 'Dashboard');
        exit;
    }

    if ($path === '/brautpaar/passwort' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $repeat = (string) ($_POST['new_password_repeat'] ?? '');

        // Same limit as the couple login, so a stolen session cannot be used to guess the password.
        if (Security::isRateLimited('admin') || !Security::beginAttempt('admin')) {
            flash('error', 'Zu viele Versuche. Bitte später erneut versuchen.');
            redirect('/brautpaar/dashboard');
        }
        if (!password_verify($current, Auth::adminPasswordHash())) {
            Security::recordFailure('admin');
            flash('error', 'Das aktuelle Passwort stimmt nicht.');
            redirect('/brautpaar/dashboard');
        }
        if (text_length($new) < Auth::MIN_PASSWORD_LENGTH) {
            flash('error', 'Das neue Passwort muss mindestens ' . Auth::MIN_PASSWORD_LENGTH . ' Zeichen lang sein.');
            redirect('/brautpaar/dashboard');
        }
        if ($new !== $repeat) {
            flash('error', 'Die beiden neuen Passwörter stimmen nicht überein.');
            redirect('/brautpaar/dashboard');
        }

        Auth::setAdminPassword($new);
        Security::clearFailures('admin');
        session_regenerate_id(true);
        flash('success', 'Das Passwort wurde geändert.');
        redirect('/brautpaar/dashboard');
    }

    if ($path === '/brautpaar/programm' && request_method() === 'GET') {
        Auth::requireAdmin();
        $locations = Settings::locations();
        view('admin_program', [
            'locations' => $locations,
            'guestLocations' => visibleLocations(false),
            'allLocations' => $locations,
        ], 'Programm und Orte');
        exit;
    }

    // Einzelne Programmpunkte speichern ohne Seitenwechsel; Antwort als JSON für das Skript.
    if ($path === '/brautpaar/programm/eintrag' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $locationId = trim((string) ($_POST['id'] ?? ''));
        if ($locationId === '') {
            http_response_code(422);
            echo json_encode(['error' => 'Der Programmpunkt wurde nicht gefunden.']);
            exit;
        }

        $error = '';
        $entry = Settings::normalizeLocation($_POST, $error);
        if ($entry === null) {
            http_response_code(422);
            echo json_encode(['error' => $error]);
            exit;
        }
        $entry['id'] = $locationId;

        $locations = Settings::locations();
        $found = false;
        foreach ($locations as &$location) {
            if (($location['id'] ?? '') === $locationId) {
                $location = $entry;
                $found = true;
                break;
            }
        }
        unset($location);
        if (!$found) {
            http_response_code(404);
            echo json_encode(['error' => 'Der Programmpunkt wurde nicht gefunden.']);
            exit;
        }

        Settings::saveLocations($locations);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/programm/anlegen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $locations = Settings::locations();
        $entry = [
            'id' => bin2hex(random_bytes(6)),
            'time' => '', 'title' => '', 'name' => '', 'address' => '', 'map_url' => '', 'google_maps_url' => '', 'note' => '',
            'public' => true,
        ];
        $locations[] = $entry;
        Settings::saveLocations($locations);

        echo json_encode(['ok' => true, 'id' => $entry['id']]);
        exit;
    }

    if ($path === '/brautpaar/programm/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $locationId = trim((string) ($_POST['id'] ?? ''));
        $locations = array_values(array_filter(
            Settings::locations(),
            static fn(array $location): bool => ($location['id'] ?? '') !== $locationId
        ));
        Settings::saveLocations($locations);

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/programm/reihenfolge' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $orderedIds = array_map('strval', (array) ($_POST['location_ids'] ?? []));
        $locations = Settings::locations();
        $byId = [];
        foreach ($locations as $location) {
            $byId[(string) ($location['id'] ?? '')] = $location;
        }
        // Exactly the existing IDs, each once; a repeated ID would otherwise silently drop another location.
        if (array_diff($orderedIds, array_keys($byId)) !== [] || count($orderedIds) !== count($byId)
            || count(array_unique($orderedIds)) !== count($orderedIds)) {
            http_response_code(422);
            echo json_encode(['error' => 'Die Reihenfolge ist nicht gültig.']);
            exit;
        }

        $reordered = [];
        foreach ($orderedIds as $id) {
            $reordered[] = $byId[$id];
        }
        Settings::saveLocations($reordered);

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/planung' && request_method() === 'GET') {
        Auth::requireAdmin();
        view('admin_planning', [
            'phases' => Planning::phasesWithTasks(),
            'notes' => (string) setting(Planning::NOTES_KEY, ''),
        ], 'Planung');
        exit;
    }

    if ($path === '/brautpaar/planung/notizen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $notes = trim((string) ($_POST['notes'] ?? ''));
        if (text_length($notes) > 10000) {
            flash('error', 'Die Notizen sind zu lang (maximal 10000 Zeichen).');
            redirect('/brautpaar/planung');
        }
        set_content_setting(Planning::NOTES_KEY, $notes);
        flash('success', 'Die Notizen wurden gespeichert.');
        redirect('/brautpaar/planung');
    }

    if ($path === '/brautpaar/planung/abschnitt/neu' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '' || text_length($title) > 190) {
            flash('error', 'Bitte eine Bezeichnung mit höchstens 190 Zeichen angeben.');
            redirect('/brautpaar/planung');
        }
        $insert = Database::connection()->prepare(
            'INSERT INTO planning_phases (title, sort_order) VALUES (:title, :sort_order)'
        );
        $insert->execute(['title' => $title, 'sort_order' => Planning::nextPhaseSortOrder()]);
        flash('success', 'Der Zeitabschnitt wurde angelegt.');
        redirect('/brautpaar/planung');
    }

    if ($path === '/brautpaar/planung/abschnitt/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $phaseId = (int) filter_var($_POST['phase_id'] ?? 0, FILTER_VALIDATE_INT);
        $delete = Database::connection()->prepare('DELETE FROM planning_phases WHERE id = :id');
        $delete->execute(['id' => $phaseId]);
        flash('success', 'Der Zeitabschnitt und seine Aufgaben wurden gelöscht.');
        redirect('/brautpaar/planung');
    }

    if ($path === '/brautpaar/planung/aufgabe/neu' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $phaseId = (int) filter_var($_POST['phase_id'] ?? 0, FILTER_VALIDATE_INT);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($phaseId <= 0 || !Planning::phaseExists($phaseId) || $title === '' || text_length($title) > 190) {
            flash('error', 'Bitte einen Zeitabschnitt und eine Bezeichnung mit höchstens 190 Zeichen wählen.');
            redirect('/brautpaar/planung');
        }
        $insert = Database::connection()->prepare(
            'INSERT INTO planning_tasks (phase_id, title, sort_order) VALUES (:phase_id, :title, :sort_order)'
        );
        $insert->execute([
            'phase_id' => $phaseId,
            'title' => $title,
            'sort_order' => Planning::nextTaskSortOrder($phaseId),
        ]);
        flash('success', 'Die Aufgabe wurde hinzugefügt.');
        redirect('/brautpaar/planung');
    }

    if ($path === '/brautpaar/planung/aufgabe/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $taskId = (int) filter_var($_POST['task_id'] ?? 0, FILTER_VALIDATE_INT);
        $delete = Database::connection()->prepare('DELETE FROM planning_tasks WHERE id = :id');
        $delete->execute(['id' => $taskId]);
        flash('success', 'Die Aufgabe wurde gelöscht.');
        redirect('/brautpaar/planung');
    }

    if ($path === '/brautpaar/planung/speichern' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        savePlanningTasks((array) ($_POST['tasks'] ?? []));
        flash('success', 'Die Planung wurde gespeichert.');
        redirect('/brautpaar/planung');
    }

    // Einzelne Aufgaben und Abschnitte speichern ohne Seitenwechsel; Antwort als JSON für das Skript.
    if ($path === '/brautpaar/planung/aufgabe' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $taskId = (int) filter_var($_POST['task_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($taskId <= 0 || !Planning::taskExists($taskId)) {
            http_response_code(404);
            echo json_encode(['error' => 'Die Aufgabe wurde nicht gefunden.']);
            exit;
        }

        if (array_key_exists('title', $_POST)) {
            $title = trim((string) $_POST['title']);
            if ($title === '' || text_length($title) > 190) {
                http_response_code(422);
                echo json_encode(['error' => 'Aufgaben brauchen eine Bezeichnung mit höchstens 190 Zeichen.']);
                exit;
            }
            Planning::updateTaskTitle($taskId, $title);
        }

        if (array_key_exists('status', $_POST) || array_key_exists('note', $_POST)) {
            $current = Planning::task($taskId);
            $status = (string) ($_POST['status'] ?? $current['status'] ?? 'todo');
            $note = trim((string) ($_POST['note'] ?? $current['note'] ?? ''));
            if (text_length($note) > 2000) {
                http_response_code(422);
                echo json_encode(['error' => 'Die Notiz ist zu lang (maximal 2000 Zeichen).']);
                exit;
            }
            if (!Planning::updateProgress($taskId, $status, $note)) {
                http_response_code(422);
                echo json_encode(['error' => 'Der Status ist ungültig.']);
                exit;
            }
        }

        echo json_encode(['ok' => true, 'status' => Planning::task($taskId)['status'] ?? 'todo']);
        exit;
    }

    if ($path === '/brautpaar/planung/abschnitt' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $phaseId = (int) filter_var($_POST['phase_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($phaseId <= 0 || !Planning::phaseExists($phaseId)) {
            http_response_code(404);
            echo json_encode(['error' => 'Der Zeitabschnitt wurde nicht gefunden.']);
            exit;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '' || text_length($title) > 190) {
            http_response_code(422);
            echo json_encode(['error' => 'Zeitabschnitte brauchen eine Bezeichnung mit höchstens 190 Zeichen.']);
            exit;
        }
        Planning::updatePhaseTitle($phaseId, $title);

        echo json_encode(['ok' => true, 'title' => $title]);
        exit;
    }

    if ($path === '/brautpaar/planung/reihenfolge' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $phaseIds = array_map('intval', (array) ($_POST['phase_ids'] ?? []));
        foreach ($phaseIds as $phaseId) {
            if ($phaseId <= 0 || !Planning::phaseExists($phaseId)) {
                http_response_code(404);
                echo json_encode(['error' => 'Der Zeitabschnitt wurde nicht gefunden.']);
                exit;
            }
        }
        Planning::applyOrder('planning_phases', $phaseIds);

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/planung/aufgaben-reihenfolge' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $phaseId = (int) filter_var($_POST['phase_id'] ?? 0, FILTER_VALIDATE_INT);
        $orderedTaskIds = array_map('intval', (array) ($_POST['task_ids'] ?? []));
        $taskIds = $orderedTaskIds;
        $existingTaskIds = Planning::taskIdsInPhase($phaseId);
        sort($taskIds);
        $sortedExistingTaskIds = $existingTaskIds;
        sort($sortedExistingTaskIds);
        if ($phaseId <= 0 || !Planning::phaseExists($phaseId) || $taskIds !== $sortedExistingTaskIds) {
            http_response_code(422);
            echo json_encode(['error' => 'Die Aufgabenreihenfolge ist nicht gültig.']);
            exit;
        }

        Planning::applyOrder('planning_tasks', $orderedTaskIds);

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/planung/aufgabe/anlegen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $phaseId = (int) filter_var($_POST['phase_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($phaseId <= 0 || !Planning::phaseExists($phaseId)) {
            http_response_code(404);
            echo json_encode(['error' => 'Der Zeitabschnitt wurde nicht gefunden.']);
            exit;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '' || text_length($title) > 190) {
            http_response_code(422);
            echo json_encode(['error' => 'Aufgaben brauchen eine Bezeichnung mit höchstens 190 Zeichen.']);
            exit;
        }

        $insert = Database::connection()->prepare(
            'INSERT INTO planning_tasks (phase_id, title, sort_order) VALUES (:phase_id, :title, :sort_order)'
        );
        $insert->execute([
            'phase_id' => $phaseId,
            'title' => $title,
            'sort_order' => Planning::nextTaskSortOrder($phaseId),
        ]);

        echo json_encode([
            'ok' => true,
            'id' => (int) Database::connection()->lastInsertId(),
            'title' => $title,
            'status' => 'todo',
            'csrf' => Csrf::token(),
        ]);
        exit;
    }

    if ($path === '/brautpaar/packliste' && request_method() === 'GET') {
        Auth::requireAdmin();
        view('admin_packing', [
            'groups' => Packing::groupsWithItems(),
            'counts' => Packing::counts(),
        ], 'Packliste');
        exit;
    }

    if ($path === '/brautpaar/packliste/gruppe/neu' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '' || text_length($title) > 190) {
            flash('error', 'Bitte eine Bezeichnung mit höchstens 190 Zeichen angeben.');
            redirect('/brautpaar/packliste');
        }
        $insert = Database::connection()->prepare(
            'INSERT INTO packing_groups (title, sort_order) VALUES (:title, :sort_order)'
        );
        $insert->execute(['title' => $title, 'sort_order' => Packing::nextGroupSortOrder()]);
        flash('success', 'Die Gruppe wurde angelegt.');
        redirect('/brautpaar/packliste');
    }

    if ($path === '/brautpaar/packliste/gruppe/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $groupId = (int) filter_var($_POST['group_id'] ?? 0, FILTER_VALIDATE_INT);
        $delete = Database::connection()->prepare('DELETE FROM packing_groups WHERE id = :id');
        $delete->execute(['id' => $groupId]);
        flash('success', 'Die Gruppe und ihre Einträge wurden gelöscht.');
        redirect('/brautpaar/packliste');
    }

    if ($path === '/brautpaar/packliste/eintrag/neu' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $groupId = (int) filter_var($_POST['group_id'] ?? 0, FILTER_VALIDATE_INT);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($groupId <= 0 || !Packing::groupExists($groupId) || $title === '' || text_length($title) > 190) {
            flash('error', 'Bitte eine Gruppe und eine Bezeichnung mit höchstens 190 Zeichen wählen.');
            redirect('/brautpaar/packliste');
        }
        $insert = Database::connection()->prepare(
            'INSERT INTO packing_items (group_id, title, sort_order) VALUES (:group_id, :title, :sort_order)'
        );
        $insert->execute([
            'group_id' => $groupId,
            'title' => $title,
            'sort_order' => Packing::nextItemSortOrder($groupId),
        ]);
        flash('success', 'Der Eintrag wurde hinzugefügt.');
        redirect('/brautpaar/packliste');
    }

    if ($path === '/brautpaar/packliste/eintrag/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $itemId = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        $delete = Database::connection()->prepare('DELETE FROM packing_items WHERE id = :id');
        $delete->execute(['id' => $itemId]);
        flash('success', 'Der Eintrag wurde gelöscht.');
        redirect('/brautpaar/packliste');
    }

    if ($path === '/brautpaar/packliste/speichern' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        savePackingList((array) ($_POST['items'] ?? []), (array) ($_POST['groups'] ?? []));
        flash('success', 'Die Packliste wurde gespeichert.');
        redirect('/brautpaar/packliste');
    }

    // Einzelne Einträge speichern ohne Seitenwechsel; Antwort als JSON für das Skript.
    if ($path === '/brautpaar/packliste/eintrag' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $itemId = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($itemId <= 0 || !Packing::itemExists($itemId)) {
            http_response_code(404);
            echo json_encode(['error' => 'Der Eintrag wurde nicht gefunden.']);
            exit;
        }

        if (array_key_exists('title', $_POST)) {
            $title = trim((string) $_POST['title']);
            if ($title === '' || text_length($title) > 190) {
                http_response_code(422);
                echo json_encode(['error' => 'Einträge brauchen eine Bezeichnung mit höchstens 190 Zeichen.']);
                exit;
            }
            Packing::updateItemTitle($itemId, $title);
        }
        if (array_key_exists('packed', $_POST)) {
            Packing::updateItemPacked($itemId, (string) $_POST['packed'] === '1');
        }

        echo json_encode(['ok' => true] + Packing::counts());
        exit;
    }

    if ($path === '/brautpaar/packliste/gruppe' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $groupId = (int) filter_var($_POST['group_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($groupId <= 0 || !Packing::groupExists($groupId)) {
            http_response_code(404);
            echo json_encode(['error' => 'Die Gruppe wurde nicht gefunden.']);
            exit;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '' || text_length($title) > 190) {
            http_response_code(422);
            echo json_encode(['error' => 'Gruppen brauchen eine Bezeichnung mit höchstens 190 Zeichen.']);
            exit;
        }
        Packing::updateGroupTitle($groupId, $title);

        echo json_encode(['ok' => true, 'title' => $title]);
        exit;
    }

    if ($path === '/brautpaar/budget' && request_method() === 'GET') {
        Auth::requireAdmin();
        view('admin_budget', [
            'items' => Budget::items(),
            'totals' => Budget::totals(),
        ], 'Budget');
        exit;
    }

    if ($path === '/brautpaar/budget/neu' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $insert = Database::connection()->prepare(
            'INSERT INTO budget_items (title, amount_from, amount_to, note, sort_order)
             VALUES (:title, 0, 0, NULL, :sort_order)'
        );
        $insert->execute([
            'title' => 'Neuer Budgetposten',
            'sort_order' => Budget::nextSortOrder(),
        ]);
        flash('success', 'Der Budgetposten wurde hinzugefügt.');
        redirect('/brautpaar/budget');
    }

    if ($path === '/brautpaar/budget/anlegen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $insert = Database::connection()->prepare(
            'INSERT INTO budget_items (title, amount_from, amount_to, note, sort_order)
             VALUES (:title, 0, 0, NULL, :sort_order)'
        );
        $insert->execute([
            'title' => 'Neuer Budgetposten',
            'sort_order' => Budget::nextSortOrder(),
        ]);
        echo json_encode([
            'ok' => true,
            'id' => (int) Database::connection()->lastInsertId(),
            'title' => 'Neuer Budgetposten',
        ] + Budget::totals());
        exit;
    }

    if ($path === '/brautpaar/budget/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $itemId = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        $delete = Database::connection()->prepare('DELETE FROM budget_items WHERE id = :id');
        $delete->execute(['id' => $itemId]);
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true] + Budget::totals());
            exit;
        }
        flash('success', 'Der Budgetposten wurde gelöscht.');
        redirect('/brautpaar/budget');
    }

    if ($path === '/brautpaar/budget/eintrag' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $itemId = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($itemId <= 0 || !Budget::itemExists($itemId)) {
            http_response_code(404);
            echo json_encode(['error' => 'Der Budgetposten wurde nicht gefunden.']);
            exit;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));
        $amountFrom = Budget::normalizeAmount($_POST['amount_from'] ?? '');
        $amountTo = Budget::normalizeAmount($_POST['amount_to'] ?? '');
        $amountActual = Budget::normalizeAmount($_POST['amount_actual'] ?? '');
        if ($title === '' || text_length($title) > 190 || text_length($note) > 2000
            || $amountFrom === null || $amountTo === null || $amountActual === null
            || (float) $amountFrom > (float) $amountTo) {
            http_response_code(422);
            echo json_encode(['error' => 'Bitte den Budgetposten prüfen. Der Von-Betrag darf den Bis-Betrag nicht übersteigen.']);
            exit;
        }

        $update = Database::connection()->prepare(
            'UPDATE budget_items
             SET title = :title, amount_from = :amount_from, amount_to = :amount_to,
                 amount_actual = :amount_actual, note = :note
             WHERE id = :id'
        );
        $update->execute([
            'title' => $title,
            'amount_from' => $amountFrom,
            'amount_to' => $amountTo,
            'amount_actual' => $amountActual,
            'note' => $note === '' ? null : $note,
            'id' => $itemId,
        ]);
        echo json_encode(['ok' => true] + Budget::totals());
        exit;
    }

    if ($path === '/brautpaar/budget/reihenfolge' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $itemIds = array_map('intval', (array) ($_POST['item_ids'] ?? []));
        $submittedIds = $itemIds;
        $existingIds = array_map('intval', Database::connection()->query(
            'SELECT id FROM budget_items ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_COLUMN));
        sort($submittedIds);
        sort($existingIds);
        if ($submittedIds !== $existingIds) {
            http_response_code(422);
            echo json_encode(['error' => 'Die Budgetreihenfolge ist nicht gültig.']);
            exit;
        }
        $updateOrder = Database::connection()->prepare(
            'UPDATE budget_items SET sort_order = :sort_order WHERE id = :id'
        );
        $sortOrder = 10;
        foreach ($itemIds as $itemId) {
            $updateOrder->execute(['sort_order' => $sortOrder, 'id' => $itemId]);
            $sortOrder += 10;
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/budget/speichern' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $rows = (array) ($_POST['items'] ?? []);
        $pdo = Database::connection();
        $update = $pdo->prepare(
            'UPDATE budget_items
             SET title = :title, amount_from = :amount_from,
                 amount_to = :amount_to, note = :note, sort_order = :sort_order
             WHERE id = :id'
        );

        $pdo->beginTransaction();
        try {
            $sortOrder = 10;
            foreach ($rows as $itemId => $row) {
                $id = (int) filter_var($itemId, FILTER_VALIDATE_INT);
                if ($id <= 0 || !Budget::itemExists($id) || !is_array($row)) {
                    continue;
                }
                $title = trim((string) ($row['title'] ?? ''));
                $note = trim((string) ($row['note'] ?? ''));
                $amountFrom = Budget::normalizeAmount($row['amount_from'] ?? '');
                $amountTo = Budget::normalizeAmount($row['amount_to'] ?? '');
                if ($title === '' || text_length($title) > 190 || text_length($note) > 2000
                    || $amountFrom === null || $amountTo === null || (float) $amountFrom > (float) $amountTo) {
                    throw new InvalidArgumentException('Bitte alle Budgetposten prüfen. Der Von-Betrag darf den Bis-Betrag nicht übersteigen.');
                }
                $update->execute([
                    'title' => $title,
                    'amount_from' => $amountFrom,
                    'amount_to' => $amountTo,
                    'note' => $note === '' ? null : $note,
                    'sort_order' => $sortOrder,
                    'id' => $id,
                ]);
                $sortOrder += 10;
            }
            $pdo->commit();
        } catch (InvalidArgumentException $exception) {
            $pdo->rollBack();
            flash('error', $exception->getMessage());
            redirect('/brautpaar/budget');
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        flash('success', 'Das Budget wurde gespeichert.');
        redirect('/brautpaar/budget');
    }

    if ($path === '/brautpaar/musik' && request_method() === 'GET') {
        Auth::requireAdmin();
        view('admin_music', [
            'items' => Music::items(),
            'counts' => Music::counts(),
        ], 'Musik');
        exit;
    }

    if ($path === '/brautpaar/musik.csv' && request_method() === 'GET') {
        Auth::requireAdmin();
        sendCsv('musik-hochzeit.csv', ['Moment', 'Titel', 'Interpret', 'Fix', 'Link', 'Notiz'], array_map(
            static fn(array $row): array => [
                $row['moment'] ?? '', $row['title'], $row['artist'] ?? '',
                (int) $row['fixed'] === 1 ? 'Ja' : 'Nein', $row['link'] ?? '', $row['note'] ?? '',
            ],
            Music::items()
        ));
    }

    if ($path === '/brautpaar/musik/anlegen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $insert = Database::connection()->prepare(
            'INSERT INTO music_tracks (title, sort_order) VALUES (:title, :sort_order)'
        );
        $insert->execute(['title' => 'Neues Lied', 'sort_order' => Music::nextSortOrder()]);
        echo json_encode([
            'ok' => true,
            'id' => (int) Database::connection()->lastInsertId(),
            'title' => 'Neues Lied',
        ] + Music::counts());
        exit;
    }

    if ($path === '/brautpaar/musik/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $itemId = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        $delete = Database::connection()->prepare('DELETE FROM music_tracks WHERE id = :id');
        $delete->execute(['id' => $itemId]);
        echo json_encode(['ok' => true] + Music::counts());
        exit;
    }

    if ($path === '/brautpaar/musik/eintrag' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $itemId = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($itemId <= 0 || !Music::itemExists($itemId)) {
            http_response_code(404);
            echo json_encode(['error' => 'Das Lied wurde nicht gefunden.']);
            exit;
        }

        $moment = trim((string) ($_POST['moment'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $artist = trim((string) ($_POST['artist'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));
        $link = Music::normalizeLink((string) ($_POST['link'] ?? ''));
        if ($title === '' || text_length($title) > 190 || text_length($moment) > 120
            || text_length($artist) > 190 || text_length($note) > 1000) {
            http_response_code(422);
            echo json_encode(['error' => 'Bitte Titel, Moment, Interpret und Notiz prüfen (Titel ist Pflicht).']);
            exit;
        }
        if ($link === null) {
            http_response_code(422);
            echo json_encode(['error' => 'Der Link muss mit https:// beginnen und darf höchstens 500 Zeichen haben.']);
            exit;
        }

        $update = Database::connection()->prepare(
            'UPDATE music_tracks
             SET moment = :moment, title = :title, artist = :artist, link = :link, note = :note, fixed = :fixed
             WHERE id = :id'
        );
        $update->execute([
            'moment' => $moment === '' ? null : $moment,
            'title' => $title,
            'artist' => $artist === '' ? null : $artist,
            'link' => $link === '' ? null : $link,
            'note' => $note === '' ? null : $note,
            'fixed' => (string) ($_POST['fixed'] ?? '') === '1' ? 1 : 0,
            'id' => $itemId,
        ]);
        echo json_encode(['ok' => true] + Music::counts());
        exit;
    }

    if ($path === '/brautpaar/musik/reihenfolge' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $itemIds = array_map('intval', (array) ($_POST['item_ids'] ?? []));
        $submittedIds = $itemIds;
        $existingIds = array_map('intval', Database::connection()->query(
            'SELECT id FROM music_tracks ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_COLUMN));
        sort($submittedIds);
        sort($existingIds);
        if ($submittedIds !== $existingIds || count(array_unique($itemIds)) !== count($itemIds)) {
            http_response_code(422);
            echo json_encode(['error' => 'Die Reihenfolge ist nicht gültig.']);
            exit;
        }
        $updateOrder = Database::connection()->prepare(
            'UPDATE music_tracks SET sort_order = :sort_order WHERE id = :id'
        );
        $sortOrder = 10;
        foreach ($itemIds as $itemId) {
            $updateOrder->execute(['sort_order' => $sortOrder, 'id' => $itemId]);
            $sortOrder += 10;
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/einstellungen/qr-rechnung' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $result = SwissQrBill::svg(
            (string) setting('bank_iban', ''),
            (string) setting('bank_account_holders', ''),
            (string) setting('bank_address', '')
        );
        if (isset($result['error'])) {
            flash('error', $result['error']);
            redirect('/brautpaar/einstellungen');
        }
        set_content_setting('bank_qr_svg', $result['svg']);
        flash('success', 'Die QR-Rechnung wurde erzeugt.');
        redirect('/brautpaar/einstellungen');
    }

    if ($path === '/brautpaar/einstellungen' && request_method() === 'GET') {
        Auth::requireAdmin();
        view('admin_settings', [
            'photos' => setting_json('photos_json'),
            'hasQr' => trim((string) setting('bank_qr_svg', '')) !== '',
        ], 'Einstellungen');
        exit;
    }

    if ($path === '/brautpaar/einstellungen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $result = Settings::validate($_POST);
        $errors = $result['errors'];
        if ($errors !== []) {
            flash('error', implode(' ', array_unique($errors)));
            redirect('/brautpaar/einstellungen');
        }

        $values = $result['values'];
        $file = $_FILES['bank_qr_svg'] ?? null;
        if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            if (($file['size'] ?? 0) > 200 * 1024) {
                flash('error', 'Die QR-Grafik darf höchstens 200 KB gross sein.');
                redirect('/brautpaar/einstellungen');
            }
            $svg = Settings::sanitizeQrSvg((string) file_get_contents((string) $file['tmp_name']));
            if ($svg === null) {
                flash('error', 'Die Datei ist keine zulässige SVG-Grafik.');
                redirect('/brautpaar/einstellungen');
            }
            $values['bank_qr_svg'] = $svg;
        } elseif (($_POST['remove_bank_qr'] ?? '') === '1') {
            $values['bank_qr_svg'] = '';
        }

        // A stored QR bill must never show outdated payment details: rebuild it when the bank data changes.
        $qrNotice = '';
        $bankKeys = ['bank_iban', 'bank_account_holders', 'bank_address'];
        $bankChanged = false;
        foreach ($bankKeys as $bankKey) {
            if (array_key_exists($bankKey, $values) && trim((string) $values[$bankKey]) !== trim((string) setting($bankKey, ''))) {
                $bankChanged = true;
            }
        }
        if ($bankChanged && !isset($values['bank_qr_svg']) && trim((string) setting('bank_qr_svg', '')) !== '') {
            $bank = [];
            foreach ($bankKeys as $bankKey) {
                $bank[$bankKey] = (string) ($values[$bankKey] ?? setting($bankKey, ''));
            }
            $qr = SwissQrBill::svg($bank['bank_iban'], $bank['bank_account_holders'], $bank['bank_address']);
            $values['bank_qr_svg'] = isset($qr['error']) ? '' : (string) $qr['svg'];
            $qrNotice = isset($qr['error'])
                ? ' Die QR-Rechnung wurde entfernt, weil sie mit den neuen Bankangaben nicht erzeugt werden konnte.'
                : ' Die QR-Rechnung wurde mit den neuen Bankangaben neu erzeugt.';
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            set_content_settings($values);
            $pdo->commit();
        } catch (InvalidArgumentException $exception) {
            $pdo->rollBack();
            reset_content_setting_cache();
            flash('error', $exception->getMessage());
            redirect('/brautpaar/einstellungen');
        } catch (Throwable $exception) {
            $pdo->rollBack();
            reset_content_setting_cache();
            throw $exception;
        }
        date_default_timezone_set(event_timezone()->getName());
        flash('success', 'Die Einstellungen wurden gespeichert.' . $qrNotice);
        redirect('/brautpaar/einstellungen');
    }

    if ($path === '/brautpaar/anmeldungen' && request_method() === 'GET') {
        Auth::requireAdmin();
        $rows = fetchRsvpRows();
        $pending = Database::connection()->query(
            'SELECT gg.display_name FROM guest_groups gg
             LEFT JOIN rsvp_submissions rs ON rs.group_id = gg.id
             WHERE gg.active = 1 AND rs.id IS NULL ORDER BY gg.display_name'
        )->fetchAll();
        view('admin_rsvps', ['rows' => $rows, 'pendingGroups' => $pending], 'Anmeldungen');
        exit;
    }

    if ($path === '/brautpaar/anmeldungen.csv' && request_method() === 'GET') {
        Auth::requireAdmin();
        sendCsv('anmeldungen-hochzeit.csv', ['Haushalt', 'Person', 'Teilnahme', 'Menü', 'Allergene', 'Bemerkung', 'Eingang'], array_map(
            static fn(array $row): array => [
                $row['group_name'], $row['guest_name'], $row['attendance'] === 'yes' ? 'Ja' : 'Nein',
                $row['menu_choice'] === 'meat' ? 'Fleisch' : ($row['menu_choice'] === 'vegetarian' ? 'Vegetarisch' : ''),
                $row['allergens'] ?? '', $row['note'] ?? '',
                $row['submitted_at'],
            ],
            fetchRsvpRows()
        ));
    }

    if ($path === '/brautpaar/gaeste' && request_method() === 'GET') {
        Auth::requireAdmin();
        $groups = Database::connection()->query(
            'SELECT gg.id, gg.display_name, gg.normalized_login, gg.active,
                    gg.invitation_done, gg.place_card_done, gg.thanks_card_done,
                    (SELECT COUNT(*) FROM guests g WHERE g.group_id = gg.id AND g.is_child = 0) AS adult_count,
                    (SELECT COUNT(*) FROM guests g WHERE g.group_id = gg.id AND g.is_child = 1) AS child_count,
                    (SELECT COUNT(*) FROM guests g WHERE g.group_id = gg.id AND g.is_toastmaster = 1) AS toastmaster_count,
                    (SELECT COUNT(*) FROM guests g WHERE g.group_id = gg.id AND g.is_witness = 1) AS witness_count,
                    (SELECT COUNT(*) FROM rsvp_submissions rs WHERE rs.group_id = gg.id) AS has_rsvp,
                    (SELECT GROUP_CONCAT(g.display_name ORDER BY g.sort_order SEPARATOR ", ")
                     FROM guests g WHERE g.group_id = gg.id) AS member_names
             FROM guest_groups gg ORDER BY gg.display_name'
        )->fetchAll();
        $totals = Database::connection()->query(
            'SELECT SUM(is_child = 0) AS adults, SUM(is_child = 1) AS children FROM guests'
        )->fetch();
        view('admin_guests', [
            'groups' => $groups,
            'adultTotal' => (int) ($totals['adults'] ?? 0),
            'childTotal' => (int) ($totals['children'] ?? 0),
        ], 'Gäste');
        exit;
    }

    if (preg_match('#^/brautpaar/gaeste/(\d+)$#', $path, $matches) === 1 && request_method() === 'GET') {
        Auth::requireAdmin();
        $group = fetchGuestGroup((int) $matches[1]);
        if ($group === null) {
            flash('error', 'Dieser Haushalt existiert nicht mehr.');
            redirect('/brautpaar/gaeste');
        }
        $members = Database::connection()->prepare(
            'SELECT id, display_name, is_child, is_toastmaster, is_witness, sort_order
             FROM guests WHERE group_id = :group_id ORDER BY sort_order, id'
        );
        $members->execute(['group_id' => (int) $group['id']]);
        $rsvp = Database::connection()->prepare('SELECT id FROM rsvp_submissions WHERE group_id = :group_id');
        $rsvp->execute(['group_id' => (int) $group['id']]);
        view('admin_guest_detail', [
            'group' => $group,
            'members' => $members->fetchAll(),
            'hasRsvp' => $rsvp->fetchColumn() !== false,
        ], 'Haushalt');
        exit;
    }

    if ($path === '/brautpaar/gaeste/neu' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        if ($displayName === '' || text_length($displayName) > 190) {
            flash('error', 'Bitte eine Bezeichnung mit höchstens 190 Zeichen angeben.');
            redirect('/brautpaar/gaeste');
        }

        $people = collectGuestPeople($_POST['guests'] ?? []);
        if ($people === null) {
            flash('error', 'Ein Personenname ist zu lang (maximal 190 Zeichen).');
            redirect('/brautpaar/gaeste');
        }
        if ($people === []) {
            flash('error', 'Bitte mindestens eine Person erfassen.');
            redirect('/brautpaar/gaeste');
        }

        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $insertGroup = $pdo->prepare(
                'INSERT INTO guest_groups (display_name, normalized_login) VALUES (:display_name, :normalized_login)'
            );
            $insertGroup->execute([
                'display_name' => $displayName,
                'normalized_login' => Security::normalizeLogin($displayName),
            ]);
            $groupId = (int) $pdo->lastInsertId();
            $insertGuest = $pdo->prepare(
                'INSERT INTO guests (group_id, display_name, is_child, is_toastmaster, is_witness, sort_order)
                 VALUES (:group_id, :display_name, :is_child, :is_toastmaster, :is_witness, :sort_order)'
            );
            foreach ($people as $index => $person) {
                $insertGuest->execute($person + ['group_id' => $groupId, 'sort_order' => $index + 1]);
            }
            $pdo->commit();
            flash('success', 'Der Haushalt wurde angelegt.');
            flashSimilarHouseholds($displayName, $groupId);
            redirect('/brautpaar/gaeste/' . $groupId);
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            flash('error', 'Diese Bezeichnung wird bereits verwendet. Bitte eine eindeutige Bezeichnung wählen.');
            redirect('/brautpaar/gaeste');
        }
    }

    if ($path === '/brautpaar/gaeste/aendern' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $groupId = (int) filter_var($_POST['group_id'] ?? 0, FILTER_VALIDATE_INT);
        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        if ($groupId <= 0 || $displayName === '' || text_length($displayName) > 190) {
            flash('error', 'Bitte eine gültige Bezeichnung angeben.');
            redirect('/brautpaar/gaeste');
        }

        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $update = $pdo->prepare(
                'UPDATE guest_groups SET display_name = :display_name, normalized_login = :normalized_login WHERE id = :id'
            );
            $update->execute([
                'display_name' => $displayName,
                'normalized_login' => Security::normalizeLogin($displayName),
                'id' => $groupId,
            ]);
            $existing = $pdo->prepare('SELECT id FROM guests WHERE group_id = :group_id FOR UPDATE');
            $existing->execute(['group_id' => $groupId]);
            $existingIds = array_map('intval', $existing->fetchAll(PDO::FETCH_COLUMN));

            $keptIds = [];
            $rename = $pdo->prepare(
                'UPDATE guests SET display_name = :display_name, is_child = :is_child,
                        is_toastmaster = :is_toastmaster, is_witness = :is_witness
                 WHERE id = :id AND group_id = :group_id'
            );
            foreach ((array) ($_POST['members'] ?? []) as $memberId => $member) {
                $memberId = (int) $memberId;
                if (!in_array($memberId, $existingIds, true) || !is_array($member)) {
                    continue;
                }
                $name = trim((string) ($member['display_name'] ?? ''));
                if ($name === '' || text_length($name) > 190) {
                    $pdo->rollBack();
                    flash('error', 'Personennamen dürfen nicht leer und höchstens 190 Zeichen lang sein.');
                    redirect('/brautpaar/gaeste/' . $groupId);
                }
                $rename->execute(
                    ['display_name' => $name, 'id' => $memberId, 'group_id' => $groupId] + guestRoleFlags($member)
                );
                $keptIds[] = $memberId;
            }

            $newPeople = collectGuestPeople($_POST['new_members'] ?? []);
            if ($newPeople === null) {
                $pdo->rollBack();
                flash('error', 'Ein Personenname ist zu lang (maximal 190 Zeichen).');
                redirect('/brautpaar/gaeste/' . $groupId);
            }

            if ($keptIds === [] && $newPeople === []) {
                $pdo->rollBack();
                flash('error', 'Ein Haushalt braucht mindestens eine Person.');
                redirect('/brautpaar/gaeste/' . $groupId);
            }

            $removedIds = array_diff($existingIds, $keptIds);
            if ($removedIds !== []) {
                $placeholders = implode(',', array_fill(0, count($removedIds), '?'));
                $remove = $pdo->prepare("DELETE FROM guests WHERE group_id = ? AND id IN ($placeholders)");
                $remove->execute(array_merge([$groupId], array_values($removedIds)));
            }

            if ($newPeople !== []) {
                $next = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM guests WHERE group_id = :group_id');
                $next->execute(['group_id' => $groupId]);
                $sortOrder = (int) $next->fetchColumn();
                $addGuest = $pdo->prepare(
                    'INSERT INTO guests (group_id, display_name, is_child, is_toastmaster, is_witness, sort_order)
                     VALUES (:group_id, :display_name, :is_child, :is_toastmaster, :is_witness, :sort_order)'
                );
                foreach ($newPeople as $person) {
                    $addGuest->execute($person + ['group_id' => $groupId, 'sort_order' => ++$sortOrder]);
                }
            }

            resequenceGuests($groupId);
            $pdo->commit();
            flash('success', 'Der Haushalt wurde aktualisiert.');
            flashSimilarHouseholds($displayName, $groupId);
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            flash('error', 'Diese Bezeichnung wird bereits verwendet. Bitte eine eindeutige Bezeichnung wählen.');
        }
        redirect('/brautpaar/gaeste/' . $groupId);
    }

    if ($path === '/brautpaar/gaeste/ansehen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $groupId = (int) filter_var($_POST['group_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($groupId <= 0 || !Auth::startGuestImpersonation($groupId)) {
            flash('error', 'Dieser Haushalt kann nicht angesehen werden.');
            redirect('/brautpaar/gaeste');
        }
        redirect('/willkommen');
    }

    if ($path === '/brautpaar/gaeste/erledigt' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $groupId = (int) filter_var($_POST['group_id'] ?? 0, FILTER_VALIDATE_INT);
        $field = (string) ($_POST['field'] ?? '');
        if (!array_key_exists($field, guest_checklist()) || fetchGuestGroup($groupId) === null) {
            http_response_code(422);
            echo json_encode(['error' => 'Die Angabe ist ungültig.']);
            exit;
        }
        $done = ($_POST['value'] ?? '') === '1' ? 1 : 0;
        // $field comes from the fixed whitelist above, so it is safe to use as a column name.
        $update = Database::connection()->prepare(sprintf('UPDATE guest_groups SET %s = :done WHERE id = :id', $field));
        $update->execute(['done' => $done, 'id' => $groupId]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/gaeste/status' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $groupId = (int) filter_var($_POST['group_id'] ?? 0, FILTER_VALIDATE_INT);
        $active = ($_POST['active'] ?? '') === '1' ? 1 : 0;
        $update = Database::connection()->prepare('UPDATE guest_groups SET active = :active WHERE id = :id');
        $update->execute(['active' => $active, 'id' => $groupId]);
        flash('success', $active ? 'Der Haushalt kann sich wieder anmelden.' : 'Der Haushalt wurde deaktiviert.');
        redirect('/brautpaar/gaeste');
    }

    if ($path === '/brautpaar/gaeste/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $groupId = (int) filter_var($_POST['group_id'] ?? 0, FILTER_VALIDATE_INT);
        $group = fetchGuestGroup($groupId);
        if ($group === null) {
            flash('error', 'Dieser Haushalt existiert nicht mehr.');
            redirect('/brautpaar/gaeste');
        }
        $delete = Database::connection()->prepare('DELETE FROM guest_groups WHERE id = :id');
        $delete->execute(['id' => $groupId]);
        flash('success', 'Der Haushalt und alle zugehörigen Daten wurden gelöscht.');
        redirect('/brautpaar/gaeste');
    }

    if ($path === '/brautpaar/wunschliste' && request_method() === 'GET') {
        Auth::requireAdmin();
        $items = Database::connection()->query(
            'SELECT wi.*,
                (SELECT COUNT(*) FROM wishlist_reservations wr WHERE wr.item_id = wi.id) AS reservation_count
             FROM wishlist_items wi
             ORDER BY wi.sort_order, wi.id'
        )->fetchAll();
        $reservationRows = Database::connection()->query(
            'SELECT wr.item_id, wr.reserved_at, gg.display_name
             FROM wishlist_reservations wr
             JOIN guest_groups gg ON gg.id = wr.group_id
             ORDER BY wr.reserved_at, wr.id'
        )->fetchAll();
        $reservationsByItem = [];
        foreach ($reservationRows as $reservation) {
            $reservationsByItem[(int) $reservation['item_id']][] = $reservation;
        }
        foreach ($items as &$item) {
            $item['reservations'] = $reservationsByItem[(int) $item['id']] ?? [];
        }
        unset($item);
        view('admin_wishlist', ['items' => $items], 'Wunschliste verwalten');
        exit;
    }

    if ($path === '/brautpaar/wunschliste/anlegen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $pdo = Database::connection();
        $nextOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM wishlist_items')->fetchColumn();
        $insert = $pdo->prepare('INSERT INTO wishlist_items (title, sort_order) VALUES (:title, :sort_order)');
        $insert->execute(['title' => 'Neuer Wunsch', 'sort_order' => min($nextOrder, 65535)]);
        echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId(), 'title' => 'Neuer Wunsch']);
        exit;
    }

    if ($path === '/brautpaar/wunschliste/eintrag' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $pdo = Database::connection();
        $itemId = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        $exists = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE id = :id');
        $exists->execute(['id' => $itemId]);
        if ($itemId <= 0 || (int) $exists->fetchColumn() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Der Wunsch wurde nicht gefunden.']);
            exit;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $active = ($_POST['active'] ?? '1') === '0' ? 0 : 1;
        // Empty or the infinity sign means unlimited.
        $rawLimit = trim((string) ($_POST['max_households'] ?? ''));
        $maxHouseholds = in_array($rawLimit, ['', '∞'], true)
            ? null
            : filter_var($rawLimit, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);
        if ($title === '' || text_length($title) > 190 || text_length($description) > 2000 || $maxHouseholds === false) {
            http_response_code(422);
            echo json_encode(['error' => 'Bitte Titel, Beschreibung und Anzahl Haushalte (1–999 oder leer für unbegrenzt) prüfen.']);
            exit;
        }
        $update = $pdo->prepare(
            'UPDATE wishlist_items SET title = :title, description = :description, max_households = :max_households, active = :active WHERE id = :id'
        );
        $update->execute([
            'title' => $title,
            'description' => $description === '' ? null : $description,
            'max_households' => $maxHouseholds,
            'active' => $active,
            'id' => $itemId,
        ]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/wunschliste/reihenfolge' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $itemIds = array_map('intval', (array) ($_POST['item_ids'] ?? []));
        $submittedIds = $itemIds;
        $existingIds = array_map('intval', Database::connection()->query(
            'SELECT id FROM wishlist_items ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_COLUMN));
        sort($submittedIds);
        sort($existingIds);
        if ($submittedIds !== $existingIds) {
            http_response_code(422);
            echo json_encode(['error' => 'Die Reihenfolge der Wünsche ist nicht gültig.']);
            exit;
        }
        $updateOrder = Database::connection()->prepare('UPDATE wishlist_items SET sort_order = :sort_order WHERE id = :id');
        $sortOrder = 10;
        foreach ($itemIds as $itemId) {
            $updateOrder->execute(['sort_order' => min($sortOrder, 65535), 'id' => $itemId]);
            $sortOrder += 10;
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/wunschliste/loeschen' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        $itemId = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        $delete = Database::connection()->prepare('DELETE FROM wishlist_items WHERE id = :id');
        $delete->execute(['id' => $itemId]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($path === '/brautpaar/pinnwand' && request_method() === 'GET') {
        Auth::requireAdmin();
        if (!released('wall_release_at')) {
            $count = (int) Database::connection()->query('SELECT COUNT(*) FROM wall_messages')->fetchColumn();
            view('admin_wall_locked', ['messageCount' => $count], 'Pinnwand');
            exit;
        }
        view('admin_wall', ['messages' => fetchWallMessages(true)], 'Pinnwand');
        exit;
    }

    if ($path === '/brautpaar/pinnwand/vollbild' && request_method() === 'GET') {
        Auth::requireAdmin();
        if (!released('wall_release_at')) {
            redirect('/brautpaar/pinnwand');
        }
        view('admin_wall_fullscreen', ['messages' => fetchWallMessages(false)], 'Pinnwand Vollbild');
        exit;
    }

    if ($path === '/brautpaar/pinnwand/status' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        if (!released('wall_release_at')) {
            redirect('/brautpaar/pinnwand');
        }
        $messageId = filter_var($_POST['message_id'] ?? null, FILTER_VALIDATE_INT);
        $hidden = ($_POST['hidden'] ?? '') === '1' ? 1 : 0;
        $update = Database::connection()->prepare('UPDATE wall_messages SET hidden = :hidden WHERE id = :id');
        $update->execute(['hidden' => $hidden, 'id' => (int) $messageId]);
        redirect('/brautpaar/pinnwand');
    }

    if ($path === '/brautpaar/pinnwand.csv' && request_method() === 'GET') {
        Auth::requireAdmin();
        if (!released('wall_release_at')) {
            http_response_code(404);
            exit;
        }
        sendCsv('pinnwand-hochzeit.csv', ['Haushalt', 'Nachricht', 'Eingang'], array_map(
            static fn(array $message): array => [$message['display_name'], $message['message'], $message['created_at']],
            fetchWallMessages(true)
        ));
    }

    if ($path === '/brautpaar/menu' && request_method() === 'GET') {
        Auth::requireAdmin();
        view('admin_menu', [
            'menuText' => content_setting('menu_text', ''),
            'hasPdf' => is_file(APP_ROOT . '/storage/menu/menu.pdf'),
        ], 'Hochzeitsmenü verwalten');
        exit;
    }

    if ($path === '/brautpaar/menu/text' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $menuText = trim((string) ($_POST['menu_text'] ?? ''));
        if (text_length($menuText) > 10000) {
            flash('error', 'Der Menütext ist zu lang.');
            redirect('/brautpaar/menu');
        }
        set_content_setting('menu_text', $menuText);
        flash('success', 'Das HTML-Menü wurde gespeichert.');
        redirect('/brautpaar/menu');
    }

    if ($path === '/brautpaar/menu/pdf' && request_method() === 'POST') {
        require_post();
        Auth::requireAdmin();
        $file = $_FILES['menu_pdf'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 10 * 1024 * 1024) {
            flash('error', 'Das PDF konnte nicht hochgeladen werden oder ist grösser als 10 MB.');
            redirect('/brautpaar/menu');
        }
        $tmpName = (string) $file['tmp_name'];
        $handle = fopen($tmpName, 'rb');
        $signature = $handle ? fread($handle, 5) : false;
        if ($handle) {
            fclose($handle);
        }
        if ($signature !== '%PDF-') {
            flash('error', 'Die Datei ist kein gültiges PDF.');
            redirect('/brautpaar/menu');
        }
        $target = APP_ROOT . '/storage/menu/menu.pdf';
        if (!is_dir(dirname($target)) || !is_writable(dirname($target)) || !move_uploaded_file($tmpName, $target)) {
            throw new RuntimeException('Das PDF konnte auf dem Server nicht gespeichert werden.');
        }
        flash('success', 'Das Menü-PDF wurde gespeichert.');
        redirect('/brautpaar/menu');
    }

    if ($path === '/brautpaar/menu.pdf' && request_method() === 'GET') {
        Auth::requireAdmin();
        streamMenuPdf();
    }

    http_response_code(404);
    view('error', ['heading' => 'Seite nicht gefunden', 'message' => 'Diese Seite gibt es leider nicht.'], 'Nicht gefunden');
} catch (Throwable $exception) {
    error_log('[wedding-app] ' . $exception::class . ': ' . $exception->getMessage());
    $status = http_response_code();
    if ($status < 400) {
        $status = 500;
        http_response_code(500);
    }
    $message = $status === 419 ? 'Bitte die Seite neu laden und es nochmals versuchen.' : 'Bitte später nochmals versuchen.';
    if (function_exists('is_fetch_request') && is_fetch_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $message]);
    } elseif (defined('APP_ROOT') && function_exists('view')) {
        view('error', [
            'heading' => $status === 419 ? 'Sitzung abgelaufen' : 'Das hat nicht geklappt',
            'message' => $message,
        ], 'Fehler');
    } else {
        echo '<!doctype html><html lang="de"><meta charset="utf-8"><title>Wartung</title><p>Die Hochzeitswebsite ist vorübergehend nicht verfügbar.</p></html>';
    }
}

function fetchRsvpRows(): array
{
    return Database::connection()->query(
        'SELECT gg.display_name AS group_name, g.display_name AS guest_name,
                ra.attendance, ra.menu_choice, ra.allergens, ra.note,
                DATE_FORMAT(rs.submitted_at, "%d.%m.%Y %H:%i") AS submitted_at
         FROM rsvp_answers ra
         JOIN rsvp_submissions rs ON rs.id = ra.submission_id
         JOIN guests g ON g.id = ra.guest_id
         JOIN guest_groups gg ON gg.id = g.group_id
         ORDER BY rs.submitted_at, gg.display_name, g.sort_order'
    )->fetchAll();
}

function fetchGuestGroup(int $groupId): ?array
{
    $statement = Database::connection()->prepare(
        'SELECT id, display_name, normalized_login, active FROM guest_groups WHERE id = :id'
    );
    $statement->execute(['id' => $groupId]);
    return $statement->fetch() ?: null;
}

/**
 * Übernimmt Bezeichnungen, Status, Notizen und Reihenfolge der gesamten Planung.
 *
 * @param array<int|string, mixed> $rows
 */
function savePlanningTasks(array $rows): void
{
    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        $orderedIds = [];
        foreach ($rows as $taskId => $row) {
            if (!is_array($row)) {
                continue;
            }
            $taskId = (int) $taskId;
            if ($taskId <= 0) {
                continue;
            }
            $orderedIds[] = $taskId;

            $note = trim((string) ($row['note'] ?? ''));
            if (text_length($note) > 2000) {
                $pdo->rollBack();
                flash('error', 'Eine Notiz ist zu lang (maximal 2000 Zeichen).');
                redirect('/brautpaar/planung');
            }
            if (!Planning::updateProgress($taskId, (string) ($row['status'] ?? 'todo'), $note)) {
                $pdo->rollBack();
                flash('error', 'Ein Status ist ungültig.');
                redirect('/brautpaar/planung');
            }

            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '' || text_length($title) > 190) {
                $pdo->rollBack();
                flash('error', 'Aufgaben brauchen eine Bezeichnung mit höchstens 190 Zeichen.');
                redirect('/brautpaar/planung');
            }
            $update = $pdo->prepare('UPDATE planning_tasks SET title = :title WHERE id = :id');
            $update->execute(['title' => $title, 'id' => $taskId]);
        }

        $renamePhase = $pdo->prepare('UPDATE planning_phases SET title = :title WHERE id = :id');
        $phaseIds = [];
        foreach ((array) ($_POST['phases'] ?? []) as $phaseId => $phase) {
            $phaseId = (int) $phaseId;
            if ($phaseId <= 0 || !is_array($phase)) {
                continue;
            }
            $title = trim((string) ($phase['title'] ?? ''));
            if ($title === '' || text_length($title) > 190) {
                $pdo->rollBack();
                flash('error', 'Zeitabschnitte brauchen eine Bezeichnung mit höchstens 190 Zeichen.');
                redirect('/brautpaar/planung');
            }
            $renamePhase->execute(['title' => $title, 'id' => $phaseId]);
            $phaseIds[] = $phaseId;
        }
        Planning::applyOrder('planning_tasks', $orderedIds);
        Planning::applyOrder('planning_phases', $phaseIds);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/**
 * Übernimmt Bezeichnungen, Packstatus und Reihenfolge der gesamten Packliste.
 *
 * @param array<int|string, mixed> $itemRows
 * @param array<int|string, mixed> $groupRows
 */
function savePackingList(array $itemRows, array $groupRows): void
{
    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        $updateItem = $pdo->prepare(
            'UPDATE packing_items SET title = :title, packed = :packed, sort_order = :sort_order WHERE id = :id'
        );
        $position = 10;
        foreach ($itemRows as $itemId => $row) {
            $itemId = (int) $itemId;
            if ($itemId <= 0 || !is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '' || text_length($title) > 190) {
                $pdo->rollBack();
                flash('error', 'Einträge brauchen eine Bezeichnung mit höchstens 190 Zeichen.');
                redirect('/brautpaar/packliste');
            }
            $updateItem->execute([
                'title' => $title,
                'packed' => ($row['packed'] ?? '') === '1' ? 1 : 0,
                'sort_order' => $position,
                'id' => $itemId,
            ]);
            $position += 10;
        }

        $updateGroup = $pdo->prepare('UPDATE packing_groups SET title = :title, sort_order = :sort_order WHERE id = :id');
        $position = 10;
        foreach ($groupRows as $groupId => $row) {
            $groupId = (int) $groupId;
            if ($groupId <= 0 || !is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '' || text_length($title) > 190) {
                $pdo->rollBack();
                flash('error', 'Gruppen brauchen eine Bezeichnung mit höchstens 190 Zeichen.');
                redirect('/brautpaar/packliste');
            }
            $updateGroup->execute(['title' => $title, 'sort_order' => $position, 'id' => $groupId]);
            $position += 10;
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/**
 * Programmpunkte ohne Freigabe sehen nur Brautpaar, Tafelmajor und Trauzeugen.
 *
 * @return array<int, array<string, mixed>>
 */
function visibleLocations(bool $includeInternal): array
{
    $locations = array_values(setting_json('locations_json'));
    if ($includeInternal) {
        return $locations;
    }
    return array_values(array_filter(
        $locations,
        static fn(array $location): bool => ($location['public'] ?? true) !== false
    ));
}

/**
 * Warns the couple when a household name is so close to another one that the tolerant guest login
 * can no longer pick either of them on a typo (the exact name keeps working).
 */
function flashSimilarHouseholds(string $displayName, int $groupId): void
{
    $households = Database::connection()->query('SELECT id, display_name, normalized_login FROM guest_groups')->fetchAll();
    $similar = NameMatcher::similarNames($displayName, $households, $groupId);
    if ($similar !== []) {
        flash('warning', 'Hinweis: Die Bezeichnung ist sehr ähnlich wie «' . implode('», «', $similar)
            . '». Beim Gast-Login werden Tippfehler für diese Haushalte deshalb nicht erkannt; der genaue Name funktioniert weiterhin.');
    }
}

/**
 * Normalisiert die Personeneingaben eines Formulars; null signalisiert einen zu langen Namen.
 *
 * @return array<int, array{display_name:string, is_child:int, is_toastmaster:int, is_witness:int}>|null
 */
function collectGuestPeople(mixed $rows): ?array
{
    $people = [];
    foreach ((array) $rows as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $name = trim((string) ($entry['display_name'] ?? ''));
        if ($name === '') {
            continue;
        }
        if (text_length($name) > 190) {
            return null;
        }
        $people[] = ['display_name' => $name] + guestRoleFlags($entry);
    }
    return $people;
}

/**
 * @param array<string, mixed> $entry
 * @return array{is_child:int, is_toastmaster:int, is_witness:int}
 */
function guestRoleFlags(array $entry): array
{
    return [
        'is_child' => ($entry['is_child'] ?? '') === '1' ? 1 : 0,
        'is_toastmaster' => ($entry['is_toastmaster'] ?? '') === '1' ? 1 : 0,
        'is_witness' => ($entry['is_witness'] ?? '') === '1' ? 1 : 0,
    ];
}

/**
 * Hält sort_order lückenlos, sonst kollidiert der UNIQUE-Index beim nächsten Einfügen.
 */
function resequenceGuests(int $groupId): void
{
    $pdo = Database::connection();
    $rows = $pdo->prepare('SELECT id FROM guests WHERE group_id = :group_id ORDER BY sort_order, id FOR UPDATE');
    $rows->execute(['group_id' => $groupId]);
    $ids = $rows->fetchAll(PDO::FETCH_COLUMN);

    $park = $pdo->prepare('UPDATE guests SET sort_order = :sort_order WHERE id = :id');
    foreach ($ids as $index => $id) {
        $park->execute(['sort_order' => 100 + $index, 'id' => (int) $id]);
    }
    foreach ($ids as $index => $id) {
        $park->execute(['sort_order' => $index + 1, 'id' => (int) $id]);
    }
}

function fetchWallMessages(bool $includeHidden): array
{
    $sql = 'SELECT wm.id, wm.message, wm.hidden, DATE_FORMAT(wm.created_at, "%d.%m.%Y %H:%i") AS created_at,
                   gg.display_name
            FROM wall_messages wm JOIN guest_groups gg ON gg.id = wm.group_id';
    if (!$includeHidden) {
        $sql .= ' WHERE wm.hidden = 0';
    }
    $sql .= ' ORDER BY wm.created_at, wm.id';
    return Database::connection()->query($sql)->fetchAll();
}

function sendCsv(string $filename, array $headers, array $rows): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, private');
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'wb');
    fputcsv($output, $headers, ';');
    foreach ($rows as $row) {
        fputcsv($output, array_map('csv_safe_cell', $row), ';');
    }
    fclose($output);
    exit;
}

function streamMenuPdf(): never
{
    $path = APP_ROOT . '/storage/menu/menu.pdf';
    if (!is_file($path)) {
        http_response_code(404);
        view('error', ['heading' => 'PDF noch nicht verfügbar', 'message' => 'Das Menü-PDF wurde noch nicht hinterlegt.'], 'Hochzeitsmenü');
        exit;
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="hochzeitsmenu.pdf"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}
