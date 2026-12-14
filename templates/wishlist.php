<?php $hasChoice = $chosen !== []; ?>
<section class="page-heading reveal-up">
    <h1>Wunschliste</h1>
    <?php if ($hasChoice): ?>
        <p><?= h(you('Herzlichen Dank für euren Beitrag! Wir freuen uns sehr darüber.', 'Herzlichen Dank für deinen Beitrag! Wir freuen uns sehr darüber.')) ?></p>
    <?php else: ?>
        <p><?= h(you('Das grösste Geschenk ist, diesen Tag mit euch zu feiern. Wenn ihr uns darüber hinaus eine Freude machen möchtet, wählt gerne einen unserer Wünsche aus und beteiligt euch daran. Jeder Haushalt kann einen Wunsch wählen; ihr bestimmt den Betrag selbst.', 'Das grösste Geschenk ist, diesen Tag mit dir zu feiern. Wenn du uns darüber hinaus eine Freude machen möchtest, wähle gerne einen unserer Wünsche aus und beteilige dich daran. Jeder Haushalt kann einen Wunsch wählen; du bestimmst den Betrag selbst.')) ?></p>
    <?php endif; ?>
</section>

<?php if ($hasChoice): ?>
<section class="wishlist-thanks reveal-up" aria-live="polite">
    <?php foreach ($chosen as $item): ?>
        <article class="wish-card">
            <div>
                <h2>Danke!</h2>
                <p><?= h(you('Euer Beitrag zu «' . $item['title'] . '» ist notiert.', 'Dein Beitrag zu «' . $item['title'] . '» ist notiert.')) ?></p>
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
        <p><?= h(you('Euren Beitrag überweist ihr bequem auf unser Konto. Nennt in der Mitteilung gerne den Wunsch, zu dem ihr beitragt.', 'Deinen Beitrag überweist du bequem auf unser Konto. Nenne in der Mitteilung gerne den Wunsch, zu dem du beiträgst.')) ?></p>
        <dl class="bank-details">
            <div><dt>IBAN</dt><dd><button type="button" class="copy-value" data-copy="<?= h($bank['iban']) ?>"><?= h($bank['iban']) ?><span>Kopieren</span></button></dd></div>
            <div><dt>Kontoinhaber</dt><dd><?= h($bank['account_holders']) ?></dd></div>
            <div><dt>Adresse</dt><dd><?= h($bank['address']) ?></dd></div>
        </dl>
    </div>
    <?php if ($bank['has_qr']): ?><div class="qr-wrap">
        <img src="/bank-qr.svg" width="220" height="220" alt="QR-Code mit Zahlungsangaben">
        <small>QR-Code mit Zahlungsangaben</small>
    </div><?php endif; ?>
</section><?php endif; ?>
