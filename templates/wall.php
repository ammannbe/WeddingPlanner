<section class="page-heading reveal-up">
    <p class="eyebrow">Ein paar Worte</p>
    <h1>Pinnwand</h1>
    <p><?= h(you('Hinterlasst uns', 'Hinterlasse uns')) ?> einen Glückwunsch, einen Spruch oder eine kleine Erinnerung. Wir entdecken alle Beiträge erst an unserem Hochzeitstag.</p>
</section>

<?php if ($alreadySubmitted): ?>
    <section class="status-page watercolor-card reveal-up">
        <span class="status-mark">♡</span>
        <h2><?= h(you('Eure Nachricht wartet auf uns.', 'Deine Nachricht wartet auf uns.')) ?></h2>
        <p>Sie bleibt bis zur Hochzeit verborgen – <?= h(you('auch für euch.', 'auch für dich.')) ?></p>
        <a class="button button-secondary" href="/willkommen">Zur Übersicht</a>
    </section>
<?php else: ?>
    <form class="wall-form watercolor-card reveal-up" action="/pinnwand" method="post">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <label for="wall-message"><?= h(you('Eure Nachricht an uns', 'Deine Nachricht an uns')) ?></label>
        <textarea id="wall-message" name="message" rows="8" minlength="3" maxlength="2000" required placeholder="<?= h(you('Was möchtet ihr uns mit auf den Weg geben?', 'Was möchtest du uns mit auf den Weg geben?')) ?>"></textarea>
        <div class="character-count" data-count-for="wall-message">0 / 2000</div>
        <button class="button button-primary" type="submit">Nachricht versiegeln</button>
        <p class="form-hint">Die Nachricht kann nach dem Absenden nicht mehr angezeigt oder geändert werden.</p>
    </form>
<?php endif; ?>
