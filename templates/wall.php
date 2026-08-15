<section class="page-heading reveal-up">
    <p class="eyebrow">Ein paar Worte</p>
    <h1>Pinnwand</h1>
    <p>Hinterlasst uns einen Glückwunsch, einen Spruch oder eine kleine Erinnerung. Wir entdecken alle Beiträge erst an unserem Hochzeitstag.</p>
</section>

<?php if ($alreadySubmitted): ?>
    <section class="status-page watercolor-card reveal-up">
        <span class="status-mark">♡</span>
        <h2>Eure Nachricht wartet auf uns.</h2>
        <p>Sie bleibt bis zur Hochzeit verborgen – auch für euch.</p>
        <a class="button button-secondary" href="/willkommen">Zur Übersicht</a>
    </section>
<?php else: ?>
    <form class="wall-form watercolor-card reveal-up" action="/pinnwand" method="post">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <label for="wall-message">Eure Nachricht an uns</label>
        <textarea id="wall-message" name="message" rows="8" minlength="3" maxlength="2000" required placeholder="Was möchtet ihr uns mit auf den Weg geben?"></textarea>
        <div class="character-count" data-count-for="wall-message">0 / 2000</div>
        <button class="button button-primary" type="submit">Nachricht versiegeln</button>
        <p class="form-hint">Die Nachricht kann nach dem Absenden nicht mehr angezeigt oder geändert werden.</p>
    </form>
<?php endif; ?>
