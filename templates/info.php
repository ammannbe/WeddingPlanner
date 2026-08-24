<section class="page-heading reveal-up">
    <p class="eyebrow">Unser Tag</p>
    <h1>Programm &amp; Orte</h1>
    <?php if (setting_datetime('wedding_at') !== null): ?><p><?= h(format_event_date(setting_datetime('wedding_at'))) ?></p><?php endif; ?>
</section>

<section class="timeline reveal-group">
    <?php foreach ($locations as $location): ?>
        <article class="timeline-item<?= ($location['public'] ?? true) === false ? ' is-internal' : '' ?>">
            <time><?= h($location['time'] ?? '') ?></time>
            <div>
                <h2><?= h($location['title'] ?? '') ?><?php if (($location['public'] ?? true) === false): ?> <span class="badge badge-role">Intern</span><?php endif; ?></h2>
                <?php if (!empty($location['name']) || !empty($location['address'])): ?><p><?= h($location['name'] ?? '') ?><?= !empty($location['name']) && !empty($location['address']) ? '<br>' : '' ?><?= h($location['address'] ?? '') ?></p><?php endif; ?>
                <?php if (!empty($location['note'])): ?><p class="timeline-note"><?= nl2br(h($location['note'])) ?></p><?php endif; ?>
                <?php if (!empty($location['map_url'])): ?><a class="text-link" href="<?= h($location['map_url']) ?>" target="_blank" rel="noopener noreferrer">In Karten öffnen →</a><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<section class="notice-card reveal-up">
    <h2>Noch Fragen?</h2>
    <p>Änderungen zur Anmeldung oder zum Menüwunsch bitte direkt dem Tafelmajor mitteilen.</p>
    <?php if (setting('change_contact', '') !== ''): ?><a class="button button-secondary" href="mailto:<?= h(setting('change_contact')) ?>"><?= h(setting('change_contact')) ?></a><?php endif; ?>
</section>
