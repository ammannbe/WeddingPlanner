<section class="page-heading reveal-up">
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
</section>

<section class="admin-actions reveal-group">
    <a class="feature-card" href="/brautpaar/anmeldungen"><h2>Anmeldungen</h2><p>Antworten, Menüs und Allergene ansehen</p></a>
    <a class="feature-card" href="/brautpaar/wunschliste"><h2>Wunschliste</h2><p>Wünsche verwalten und Beiträge prüfen</p></a>
    <a class="feature-card" href="/brautpaar/pinnwand"><h2>Pinnwand</h2><p><?= $wallReleased ? 'Beiträge lesen und präsentieren' : (setting_datetime('wall_release_at') !== null ? 'Freigabe am ' . h(format_event_date(setting_datetime('wall_release_at'), true)) : 'Noch nicht freigegeben') ?></p></a>
    <a class="feature-card" href="/brautpaar/menu"><h2>Hochzeitsmenü</h2><p>HTML-Text und PDF vorbereiten</p></a>
    <a class="feature-card" href="/brautpaar/musik"><h2>Musik</h2><p>Lieder für den Hochzeitstag sammeln</p></a>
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

<?php $pushAudience = 'couple'; require APP_ROOT . '/templates/partials/push_card.php'; ?>
