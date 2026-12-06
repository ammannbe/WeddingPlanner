<?php

declare(strict_types=1);

$windowNote = static function (string $state, string $startKey, string $endKey): string {
    if ($state === 'pending') {
        $start = setting_datetime($startKey);
        return $start !== null ? 'Ab ' . format_event_date($start, true) . ' verfügbar.' : 'Wird zu gegebener Zeit freigeschaltet.';
    }
    $end = setting_datetime($endKey);
    return $end !== null ? 'Verfügbar bis ' . format_event_date($end, true) . '.' : '';
};
/** Hinweis auf den späteren Download nur, wenn ein Download-Link hinterlegt ist und der Download noch nicht vorbei ist. */
$laterDownload = !empty($photos['download_url']) && $downloadWindow !== 'open' && $downloadWindow !== 'expired';
?>
<section class="page-heading reveal-up">
    <h1>Schnappschüsse</h1>
    <p><?= h(you('Wenn der Fotograf Feierabend hat, seid ihr dran. Teilt eure liebsten, lustigsten und unerwartetsten Momente mit uns.', 'Wenn der Fotograf Feierabend hat, bist du dran. Teile deine liebsten, lustigsten und unerwartetsten Momente mit uns.')) ?></p>
</section>

<?php if ($uploadWindow === $downloadWindow && $uploadWindow !== 'open'): ?>
    <section class="locked-card watercolor-card reveal-up">
        <span class="lock-icon"><?= icon('camera') ?></span>
        <?php if ($uploadWindow === 'expired'): ?>
            <h2>Danke fürs Teilen!</h2>
            <p>Das Album ist inzwischen geschlossen.</p>
        <?php else: ?>
            <?php if (setting_datetime('photos_release_at') !== null): ?><h2>Ab <?= h(format_event_date(setting_datetime('photos_release_at'), true)) ?></h2><?php endif; ?>
            <p>Upload und Download werden pünktlich zum Start unserer Hochzeit freigeschaltet.</p>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="photo-actions reveal-group">
        <article class="action-card<?= $uploadWindow === 'open' ? '' : ' is-muted' ?>">
            <span class="card-icon"><?= icon('upload') ?></span>
            <h2>Fotos hochladen</h2>
            <?php if ($uploadWindow === 'open'): ?>
                <p>Direkt vom Handy in unser gemeinsames Album. <?= h($windowNote('open', 'photos_release_at', 'photos_release_end_at')) ?><?= $laterDownload ? ' Die Bilder können später heruntergeladen werden.' : '' ?></p>
                <?php if (!empty($photos['upload_url'])): ?><a class="button button-primary" href="<?= h($photos['upload_url']) ?>" target="_blank" rel="noopener noreferrer">Schnappschüsse hochladen</a><?php endif; ?>
            <?php elseif ($uploadWindow === 'expired'): ?>
                <p>Der Upload ist abgeschlossen. <?= h(you('Vielen Dank für eure Bilder!', 'Vielen Dank für deine Bilder!')) ?><?= $laterDownload ? ' Die Bilder können später heruntergeladen werden.' : '' ?></p>
            <?php else: ?>
                <p><?= h($windowNote('pending', 'photos_release_at', 'photos_release_end_at')) ?></p>
            <?php endif; ?>
        </article>
        <article class="action-card<?= $downloadWindow === 'open' ? '' : ' is-muted' ?>">
            <span class="card-icon"><?= icon('download') ?></span>
            <h2>Fotos herunterladen</h2>
            <?php if ($downloadWindow === 'open'): ?>
                <p>Alle geteilten Schnappschüsse an einem Ort. <?= h($windowNote('open', 'photos_download_release_at', 'photos_download_release_end_at')) ?></p>
                <?php if (!empty($photos['download_url'])): ?><a class="button button-secondary" href="<?= h($photos['download_url']) ?>" target="_blank" rel="noopener noreferrer">Album öffnen</a><?php endif; ?>
            <?php elseif ($downloadWindow === 'expired'): ?>
                <p>Das Album ist inzwischen geschlossen.</p>
            <?php else: ?>
                <p><?= h($windowNote('pending', 'photos_download_release_at', 'photos_download_release_end_at')) ?></p>
            <?php endif; ?>
        </article>
    </section>
<?php endif; ?>
