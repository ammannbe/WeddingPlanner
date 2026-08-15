<section class="landing watercolor-frame">
    <div class="landing-inner reveal-up">
        <p class="eyebrow">Wir heiraten</p>
        <h1><span><?= h(setting('partner_one', '')) ?></span><b>&amp;</b><span><?= h(setting('partner_two', '')) ?></span></h1>
        <?php if ($weddingAt !== null): ?><p class="wedding-date"><?= h(format_event_date($weddingAt)) ?></p><?php endif; ?>

        <?php if (!$countdownExpired): ?>
            <div class="countdown" data-countdown="<?= h($weddingAt?->format(DATE_ATOM)) ?>" aria-label="Countdown bis zur Hochzeit">
                <div><strong data-days>–</strong><span>Tage</span></div>
                <div><strong data-hours>–</strong><span>Stunden</span></div>
                <div><strong data-minutes>–</strong><span>Minuten</span></div>
                <div><strong data-seconds>–</strong><span>Sekunden</span></div>
            </div>
        <?php endif; ?>

        <form class="login-card" action="/login" method="post" autocomplete="off">
            <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
            <label for="guest-name">Willkommen – wie lautet der Name auf eurer Einladung?</label>
            <div class="input-action">
                <input id="guest-name" name="name" type="text" maxlength="190" required autocomplete="name" placeholder="Name auf der Einladung">
                <button type="submit" class="button button-primary">Eintreten</button>
            </div>
            <p class="form-hint">Bitte die Paar- oder Haushaltsbezeichnung wie auf der Einladung eingeben.</p>
        </form>

        <a class="couple-link" href="/brautpaar">Brautpaar-Bereich</a>
    </div>
</section>
