<section class="page-hero reveal-up">
    <p class="eyebrow"><?= h(you('Schön, seid ihr dabei', 'Schön, bist du dabei')) ?></p>
    <h1><span class="script-accent"><?= join('<br>&<br>', array_map(fn ($v) => h(trim($v)), explode('&', $group['display_name']))) ?></span></h1>
    <p><?= h(you('Hier findet ihr alles Wichtige für unseren gemeinsamen Tag.', 'Hier findest du alles Wichtige für unseren gemeinsamen Tag.')) ?></p>
</section>

<section class="card-grid feature-grid reveal-group" aria-label="Bereiche der Hochzeitswebsite">
    <a class="feature-card" href="/infos"><span class="card-icon"><?= icon('info') ?></span><h2>Unser Tag</h2></a>
    <a class="feature-card" href="/anmeldung"><span class="card-icon"><?= icon('check') ?></span><h2>Anmeldung</h2></a>
    <a class="feature-card" href="/wunschliste"><span class="card-icon"><?= icon('gift') ?></span><h2>Wunschliste</h2></a>
    <a class="feature-card" href="/pinnwand"><span class="card-icon"><?= icon('pencil') ?></span><h2>Pinnwand</h2></a>
    <a class="feature-card" href="/schnappschuesse"><span class="card-icon"><?= icon('camera') ?></span><h2>Schnappschüsse</h2></a>
    <a class="feature-card" href="/menu"><span class="card-icon"><?= icon('cutlery') ?></span><h2>Hochzeitsmenü</h2></a>
</section>

<div class="app-sections">
    <?php require APP_ROOT . '/templates/partials/install_app.php'; ?>
    <?php $pushAudience = 'guest'; require APP_ROOT . '/templates/partials/push_card.php'; ?>
</div>

<?= scroll_hint() ?>
