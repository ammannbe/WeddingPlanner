<section class="page-heading reveal-up">
    <p class="eyebrow"><?= h(you('Lasst euch überraschen', 'Lass dich überraschen')) ?></p>
    <h1>Das Hochzeitsmenü</h1>
</section>

<?php if (!$isReleased): ?>
    <section class="locked-card watercolor-card reveal-up">
        <span class="lock-icon"><?= icon('cutlery') ?></span>
        <?php if (setting_datetime('menu_release_at') !== null): ?><h2>Das Menü wird am <?= h(format_event_date(setting_datetime('menu_release_at'), true)) ?> enthüllt.</h2><?php endif; ?>
        <p>Am Hochzeitstag lüften wir hier das kulinarische Geheimnis.</p>
    </section>
<?php else: ?>
    <section class="menu-card watercolor-card reveal-up">
        <?php if ($menuText): ?>
            <div class="menu-text"><?= nl2br(h($menuText)) ?></div>
        <?php else: ?>
            <p class="eyebrow">Bald serviert</p>
            <h2>Das Menü folgt in Kürze.</h2>
        <?php endif; ?>
        <?php if ($hasPdf): ?>
            <a class="button button-primary" href="/menu.pdf">Menü als PDF öffnen</a>
        <?php endif; ?>
    </section>
<?php endif; ?>
