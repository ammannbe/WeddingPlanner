<section class="status-page watercolor-card reveal-up">
    <span class="status-mark"><?= icon('check') ?></span>
    <p class="eyebrow">Vielen Dank</p>
    <h1><?= h(you('Eure Antwort ist eingegangen.', 'Deine Antwort ist eingegangen.')) ?></h1>
    <p>Die Angaben werden aus Datenschutzgründen hier nicht nochmals angezeigt und können nur im Brautpaar-Bereich eingesehen werden.</p>
    <?php if (setting('change_contact', '') !== ''): ?><p>Änderungen bitte unter <a href="mailto:<?= h(setting('change_contact')) ?>"><?= h(setting('change_contact')) ?></a> mitteilen.</p><?php endif; ?>
    <a class="button button-secondary" href="/willkommen">Zur Übersicht</a>
</section>

<div class="accommodation-aside">
    <?php require APP_ROOT . '/templates/partials/accommodation_card.php'; ?>
</div>
