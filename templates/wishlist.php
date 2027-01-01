<?php $hasChoice = $chosen !== []; ?>
<section class="page-heading reveal-up">
    <h1>Wunschliste</h1>
    <?php if (!$hasChoice): ?>
        <p><?= h(you('Das grösste Geschenk ist, diesen Tag mit euch zu feiern. Wenn ihr uns darüber hinaus eine Freude machen möchtet, könnt ihr einen Wunsch auswählen und euch mit einem finanziellen Zustupf daran beteiligen.', 'Das grösste Geschenk ist, diesen Tag mit dir zu feiern. Wenn du uns darüber hinaus eine Freude machen möchtest, kannst du einen Wunsch auswählen und dich mit einem finanziellen Zustupf daran beteiligen.')) ?></p>
    <?php endif; ?>
</section>

<?php if ($hasChoice): ?>
<section class="wishlist-thanks reveal-up" aria-live="polite">
    <?php foreach ($chosen as $item): ?>
        <article class="wish-card">
            <div>
                <h2>Auswahl «<?= h($item['title']) ?>» ist notiert</h2>
                <p class="wish-thanks-note"><?= h(you('Wir freuen uns über euren finanziellen Zustupf per Überweisung oder bar.', 'Wir freuen uns über deinen finanziellen Zustupf per Überweisung oder bar.')) ?></p>
                <p class="reservation-capacity"><?= h(you('Habt ihr euch anders entschieden? Ihr könnt die Auswahl rückgängig machen und einen anderen Wunsch wählen.', 'Hast du dich anders entschieden? Du kannst die Auswahl rückgängig machen und einen anderen Wunsch wählen.')) ?></p>
            </div>
            <form class="wish-action" action="/wunschliste/freigeben" method="post">
                <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                <button class="button button-secondary" type="submit">Auswahl rückgängig machen</button>
            </form>
        </article>
    <?php endforeach; ?>
</section>
<?php else: ?>
<section class="wishlist-grid reveal-group">
    <?php if (!$items): ?>
        <article class="empty-card"><h2>Die Wunschliste entsteht noch</h2><p>Schaut gerne später nochmals vorbei.</p></article>
    <?php endif; ?>
    <?php foreach ($items as $item): ?>
        <?php
        $count = (int) $item['household_count'];
        $limit = wish_limit($item);
        $full = $limit !== null && $count >= $limit;
        $percent = $limit === null ? 0 : min(100, (int) round($count / $limit * 100));
        ?>
        <article class="wish-card <?= $full ? 'is-full' : '' ?>">
            <div>
                <h2><?= h($item['title']) ?></h2>
                <?php if ($item['description']): ?><p><?= nl2br(h($item['description'])) ?></p><?php endif; ?>
                <?php require __DIR__ . '/partials/wish_meter.php'; ?>
            </div>
            <?php if ($full): ?>
                <button class="button button-secondary" type="button" disabled>Bereits vergeben</button>
            <?php else: ?>
                <form class="wish-action" action="/wunschliste/reservieren" method="post">
                    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                    <button class="button button-primary" type="submit">Diesen Wunsch wählen</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($bank['iban'] !== '' || $bank['account_holders'] !== '' || $bank['address'] !== ''): ?><section class="bank-card watercolor-card reveal-up">
    <div>
        <h2>Beitrag per Banküberweisung</h2>
        <dl class="bank-details">
            <div><dt>IBAN</dt><dd><button type="button" class="copy-value" data-copy="<?= h($bank['iban']) ?>"><?= h($bank['iban']) ?><span>Kopieren</span></button></dd></div>
            <div><dt>Kontoinhaber</dt><dd><?= h($bank['account_holders']) ?></dd></div>
            <div><dt>Adresse</dt><dd><?= h($bank['address']) ?></dd></div>
        </dl>
    </div>
    <?php if ($bank['has_qr']): ?><div class="qr-wrap">
        <button class="qr-open" type="button" data-dialog-open="qr-dialog" aria-label="QR-Code vergrössern">
            <img src="/bank-qr.svg" width="250" height="250" alt="QR-Code mit Zahlungsangaben">
        </button>
        <small>QR-Code mit Zahlungsangaben<br>Zum Vergrössern antippen</small>
    </div><?php endif; ?>
</section>
<?php if ($bank['has_qr']): ?>
    <dialog class="price-dialog qr-dialog" id="qr-dialog" aria-labelledby="qr-dialog-title">
        <h2 id="qr-dialog-title">QR-Code mit Zahlungsangaben</h2>
        <img src="/bank-qr.svg" width="500" height="500" alt="QR-Code mit Zahlungsangaben" loading="lazy">
        <button class="button button-primary" type="button" data-dialog-close>Schliessen</button>
    </dialog>
<?php endif; ?>
<?php endif; ?>
