<section class="page-heading reveal-up">
    <p class="eyebrow">Eure Perspektive</p>
    <h1>Schnappschüsse</h1>
    <p>Wenn der Fotograf Feierabend hat, seid ihr dran. Teilt eure liebsten, lustigsten und unerwartetsten Momente mit uns.</p>
</section>

<?php if ($hasExpired): ?>
    <section class="locked-card watercolor-card reveal-up">
        <span class="lock-icon">◇</span>
        <h2>Danke fürs Teilen!</h2>
        <p>Das Album ist inzwischen geschlossen. Meldet euch bei uns, falls ihr die Bilder noch braucht.</p>
    </section>
<?php elseif (!$isReleased): ?>
    <section class="locked-card watercolor-card reveal-up">
        <span class="lock-icon">◇</span>
        <?php if (setting_datetime('photos_release_at') !== null): ?><h2>Ab <?= h(format_event_date(setting_datetime('photos_release_at'), true)) ?></h2><?php endif; ?>
        <p>Upload und Download werden pünktlich zum Start unserer Hochzeit freigeschaltet.</p>
    </section>
<?php else: ?>
    <section class="photo-actions reveal-group">
        <article class="action-card">
            <span class="card-icon">↑</span>
            <h2>Fotos hochladen</h2>
            <p>Direkt vom Handy in unser gemeinsames Album.<?php if (setting_datetime('photos_release_end_at') !== null): ?> Der Upload ist bis <?= h(format_event_date(setting_datetime('photos_release_end_at'), true)) ?> geöffnet.<?php endif; ?></p>
            <?php if (!empty($photos['upload_url'])): ?><a class="button button-primary" href="<?= h($photos['upload_url']) ?>" target="_blank" rel="noopener noreferrer">Schnappschüsse hochladen</a><?php endif; ?>
        </article>
        <article class="action-card">
            <span class="card-icon">↓</span>
            <h2>Fotos herunterladen</h2>
            <p>Alle geteilten Schnappschüsse an einem Ort.<?php if (setting_datetime('photos_release_end_at') !== null): ?> Der Download ist bis <?= h(format_event_date(setting_datetime('photos_release_end_at'), true)) ?> verfügbar.<?php endif; ?></p>
            <?php if (!empty($photos['download_url'])): ?><a class="button button-secondary" href="<?= h($photos['download_url']) ?>" target="_blank" rel="noopener noreferrer">Album öffnen</a><?php endif; ?>
        </article>
    </section>
<?php endif; ?>
