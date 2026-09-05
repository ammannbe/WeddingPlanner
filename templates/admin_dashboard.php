<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Übersicht</h1>
    <p>Stand <?= h($generatedAt) ?></p>
</section>

<section class="stats-grid reveal-group">
    <article><strong><?= (int) $stats['groups_total'] ?></strong><span>Haushalte</span></article>
    <article><strong><?= (int) $stats['groups_replied'] ?></strong><span>Antworten</span></article>
    <article><strong><?= (int) $stats['guests_yes'] ?></strong><span>Zusagen</span></article>
    <article><strong><?= (int) $stats['guests_no'] ?></strong><span>Absagen</span></article>
    <article><strong><?= (int) $stats['vegetarian'] ?></strong><span>Vegetarisch</span></article>
    <article><strong><?= (int) $stats['meat'] ?></strong><span>Fleisch</span></article>
    <article><strong><?= (int) $stats['accommodation_yes'] ?></strong><span>Haushalte mit Zimmer</span></article>
    <article><strong><?= (int) $stats['accommodation_no'] ?></strong><span>Ohne Übernachtung</span></article>
    <article><strong><?= (int) $stats['accommodation_missing'] ?></strong><span>Keine Online-Angabe</span></article>
    <article><strong><?= (int) $stats['accommodation_rooms'] ?></strong><span>Zimmer</span></article>
    <article><strong><?= (int) $stats['accommodation_guests'] ?></strong><span>Übernachtende</span></article>
</section>

<?php if ($roomTypeStats): ?>
<section class="table-wrap reveal-up dashboard-room-types">
    <table>
        <thead><tr><th>Zimmerart</th><th>Kapazität</th><th>Zimmer</th><th>Personen</th></tr></thead>
        <tbody>
        <?php foreach ($roomTypeStats as $roomType): ?>
            <tr>
                <td><?= h($roomType['room_type_name']) ?></td>
                <td><?= (int) $roomType['room_type_capacity'] ?></td>
                <td><?= (int) $roomType['room_count'] ?></td>
                <td><?= (int) $roomType['guest_count'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>

<section class="admin-actions reveal-group">
    <a class="feature-card" href="/brautpaar/anmeldungen"><h2>Anmeldungen</h2><p>Antworten, Menüs und Allergene ansehen</p></a>
    <a class="feature-card" href="/brautpaar/wunschliste"><h2>Wunschliste</h2><p>Wünsche verwalten und Reservationen prüfen</p></a>
    <a class="feature-card" href="/brautpaar/pinnwand"><h2>Pinnwand</h2><p><?= $wallReleased ? 'Beiträge lesen und präsentieren' : (setting_datetime('wall_release_at') !== null ? 'Freigabe am ' . h(format_event_date(setting_datetime('wall_release_at'), true)) : 'Noch nicht freigegeben') ?></p></a>
    <a class="feature-card" href="/brautpaar/menu"><h2>Menü</h2><p>HTML-Text und PDF vorbereiten</p></a>
    <a class="feature-card" href="/brautpaar/gaeste"><h2>Gäste</h2><p>Haushalte und Personen verwalten</p></a>
    <a class="feature-card" href="/brautpaar/programm"><h2>Programm</h2><p>Ablauf, Orte und interne Punkte</p></a>
    <a class="feature-card" href="/brautpaar/planung"><h2>Planung</h2><p>Aufgaben nach Zeitabschnitten</p></a>
    <a class="feature-card" href="/brautpaar/packliste"><h2>Packliste</h2><p>Was am Hochzeitstag mitmuss</p></a>
    <a class="feature-card" href="/brautpaar/budget"><h2>Budget</h2><p>Kostenbereiche und Gesamtsumme planen</p></a>
    <a class="feature-card" href="/brautpaar/einstellungen"><h2>Einstellungen</h2><p>Namen, Termine und Bankverbindung</p></a>
</section>

<section class="notice-card">
    <h2>Passwort ändern</h2>
    <form class="inline-admin-form" action="/brautpaar/passwort" method="post">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <label>Aktuelles Passwort<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>Neues Passwort <span class="optional">(mindestens <?= (int) Auth::MIN_PASSWORD_LENGTH ?> Zeichen)</span><input type="password" name="new_password" minlength="<?= (int) Auth::MIN_PASSWORD_LENGTH ?>" required autocomplete="new-password"></label>
        <label>Neues Passwort wiederholen<input type="password" name="new_password_repeat" minlength="<?= (int) Auth::MIN_PASSWORD_LENGTH ?>" required autocomplete="new-password"></label>
        <button class="button button-primary" type="submit">Passwort speichern</button>
    </form>
</section>

