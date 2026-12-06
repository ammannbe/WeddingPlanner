<section class="page-heading reveal-up">
    <h1>An- oder Abmeldung</h1>
    <?php if (setting_datetime('rsvp_closes_at') !== null): ?><p class="deadline-badge"><span>Anmeldeschluss</span><strong><?= h(format_event_date(setting_datetime('rsvp_closes_at'))) ?></strong></p><?php endif; ?>
    <p><?= h(you('Bitte füllt die Angaben für jede Person aus.', 'Bitte fülle die Angaben aus.')) ?></p>
</section>

<form class="stack-form" action="/anmeldung" method="post">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <?php foreach ($guests as $index => $guest): ?>
        <fieldset class="person-card reveal-up">
            <legend><?= h($guest['display_name']) ?></legend>
            <input type="hidden" name="guests[<?= (int) $index ?>][id]" value="<?= (int) $guest['id'] ?>">
            <div class="choice-grid">
                <label class="choice"><input type="radio" name="guests[<?= (int) $index ?>][attendance]" value="yes" required><span>Ja, ich bin dabei</span></label>
                <label class="choice"><input type="radio" name="guests[<?= (int) $index ?>][attendance]" value="no" required><span>Nein, leider nicht</span></label>
            </div>
            <div class="attendance-details" data-attendance-details hidden>
                <p class="field-label">Menüwunsch</p>
                <div class="choice-grid">
                    <label class="choice"><input type="radio" name="guests[<?= (int) $index ?>][menu_choice]" value="vegetarian" checked><span>Vegetarisch</span></label>
                    <label class="choice"><input type="radio" name="guests[<?= (int) $index ?>][menu_choice]" value="meat"><span>Fleisch</span></label>
                </div>
                <label>Allergene oder Unverträglichkeiten
                    <textarea name="guests[<?= (int) $index ?>][allergens]" maxlength="1000" rows="3" placeholder="Falls keine: leer lassen"></textarea>
                </label>
                <label>Bemerkung <span class="optional">optional</span>
                    <textarea name="guests[<?= (int) $index ?>][note]" maxlength="1000" rows="2"></textarea>
                </label>
            </div>
        </fieldset>
    <?php endforeach; ?>

    <?php if ($accommodationShown): ?>
        <section class="person-card accommodation-card reveal-up">
            <h2>Übernachtung im <?= h($accommodationLocation) ?></h2>
            <?php if ($accommodationClosesAt !== null): ?>
                <p class="accommodation-deadline">Anmeldeschluss: <strong><?= h(format_event_date($accommodationClosesAt)) ?></strong></p>
            <?php endif; ?>
            <p><?= h(you('Ihr könnt direkt beim Hotel ein Zimmer buchen. Nennt bei der Buchung unsere Hochzeit, dann erhaltet ihr einen Rabatt.', 'Du kannst direkt beim Hotel ein Zimmer buchen. Nenne bei der Buchung unsere Hochzeit, dann erhältst du einen Rabatt.')) ?></p>
            <?php if ($accommodationUrl !== ''): ?>
                <a class="button button-secondary" href="<?= h($accommodationUrl) ?>" target="_blank" rel="noopener noreferrer">Zum Hotel</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <div class="submit-panel">
        <p><strong>Wichtig:</strong> Nach dem Absenden sind keine Änderungen mehr online möglich.</p>
        <button class="button button-primary" type="submit">Anmeldung senden</button>
    </div>
</form>

<?php require APP_ROOT . '/templates/partials/contact_notice.php'; ?>
