<section class="page-heading reveal-up">
    <p class="eyebrow">Von Herzen</p>
    <h1>Wunschliste</h1>
    <p>Das grösste Geschenk ist, <?= h(you('diesen Tag mit euch zu feiern.', 'diesen Tag mit dir zu feiern.')) ?> Wer uns darüber hinaus eine Freude machen möchte, findet hier ein paar Ideen.</p>
</section>

<section class="wishlist-grid reveal-group">
    <?php if (!$items): ?>
        <article class="empty-card"><h2>Die Wunschliste entsteht noch</h2><p>Schaut gerne später nochmals vorbei.</p></article>
    <?php endif; ?>
    <?php foreach ($items as $item): ?>
        <?php
        $reservedByThisGroup = $item['reservation_id'] !== null;
        $reservationCount = (int) $item['reservation_count'];
        $reservationLimit = $item['reservation_limit'] !== null ? (int) $item['reservation_limit'] : null;
        $isFullyReserved = $reservationLimit !== null && $reservationCount >= $reservationLimit;
        ?>
        <article class="wish-card <?= ($reservedByThisGroup || $isFullyReserved) ? 'is-reserved' : '' ?>">
            <div>
                <h2><?= h($item['title']) ?></h2>
                <?php if ($item['description']): ?><p><?= nl2br(h($item['description'])) ?></p><?php endif; ?>
                <?php if ($reservationLimit !== null): ?>
                    <p class="reservation-capacity"><?= $reservationCount ?> von <?= $reservationLimit ?> reserviert</p>
                <?php endif; ?>
            </div>
            <?php if ($reservedByThisGroup): ?>
                <p class="reservation-label"><?= h(you('Von euch reserviert', 'Von dir reserviert')) ?></p>
                <form class="wish-action" action="/wunschliste/freigeben" method="post">
                    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                    <button class="button button-secondary" type="submit">Reservation aufheben</button>
                </form>
            <?php elseif (!$isFullyReserved): ?>
                <form class="wish-action" action="/wunschliste/reservieren" method="post">
                    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                    <button class="button button-primary" type="submit">Für uns reservieren</button>
                </form>
            <?php else: ?>
                <p class="reservation-label">Vollständig reserviert</p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>

<?php if ($bank['iban'] !== '' || $bank['account_holders'] !== '' || $bank['address'] !== ''): ?><section class="bank-card watercolor-card reveal-up">
    <div>
        <h2>Ein Zustupf per Banküberweisung</h2>
        <p>Wer uns einen Zustupf schenken möchte, darf dies gerne per Banküberweisung tun.</p>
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
