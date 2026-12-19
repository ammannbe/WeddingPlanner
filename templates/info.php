<section class="page-heading reveal-up">
    <h1>Unser Tag</h1>
    <?php if (setting_datetime('wedding_at') !== null): ?><p class="wedding-date"><?= h(format_event_date(setting_datetime('wedding_at'))) ?></p><?php endif; ?>
</section>

<section class="timeline reveal-group">
    <?php foreach ($locations as $location): ?>
        <article class="timeline-item<?= ($location['public'] ?? true) === false ? ' is-internal' : '' ?>">
            <time><?= h($location['time'] ?? '') ?></time>
            <div>
                <h2><?= h($location['title'] ?? '') ?></h2>
                <?php if (!empty($location['name']) || !empty($location['address'])): ?><p><?= h($location['name'] ?? '') ?><?= !empty($location['name']) && !empty($location['address']) ? '<br>' : '' ?><?= h($location['address'] ?? '') ?></p><?php endif; ?>
                <?php if (!empty($location['note'])): ?><p class="timeline-note"><?= nl2br(h($location['note'])) ?></p><?php endif; ?>
                <?= map_link((string) ($location['map_url'] ?? ''), (string) ($location['title'] ?? ''), (string) ($location['google_maps_url'] ?? '')) ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<?php require APP_ROOT . '/templates/partials/contact_notice.php'; ?>
