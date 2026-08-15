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
</section>

<section class="admin-actions reveal-group">
    <a class="feature-card" href="/brautpaar/anmeldungen"><h2>Anmeldungen</h2><p>Antworten, Menüs und Allergene ansehen</p></a>
    <a class="feature-card" href="/brautpaar/wunschliste"><h2>Wunschliste</h2><p>Wünsche verwalten und Reservationen prüfen</p></a>
    <a class="feature-card" href="/brautpaar/pinnwand"><h2>Pinnwand</h2><p><?= $wallReleased ? 'Beiträge lesen und präsentieren' : (setting_datetime('wall_release_at') !== null ? 'Freigabe am ' . h(format_event_date(setting_datetime('wall_release_at'), true)) : 'Noch nicht freigegeben') ?></p></a>
    <a class="feature-card" href="/brautpaar/menu"><h2>Menü</h2><p>HTML-Text und PDF vorbereiten</p></a>
</section>

<section class="notice-card">
    <h2>Datenschutz</h2>
    <?php if (setting_datetime('privacy_delete_at') !== null): ?><p>RSVP-, Allergen-, Geschenk- und Pinnwanddaten werden am <?= h(format_event_date(setting_datetime('privacy_delete_at'), true)) ?> automatisch gelöscht.</p><?php endif; ?>
</section>
