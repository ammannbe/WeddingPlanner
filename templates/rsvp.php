<section class="page-heading reveal-up">
    <p class="eyebrow">Eure Rückmeldung</p>
    <h1>An- oder Abmeldung</h1>
    <?php if (setting_datetime('rsvp_closes_at') !== null): ?><p class="deadline-badge"><span>Anmeldeschluss</span><strong><?= h(format_event_date(setting_datetime('rsvp_closes_at'))) ?></strong></p><?php endif; ?>
    <p>Bitte füllt die Angaben für jede Person aus.</p>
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

    <div class="submit-panel">
        <p><strong>Wichtig:</strong> Nach dem Absenden sind keine Änderungen mehr möglich.<?php if (setting('change_contact', '') !== ''): ?> Änderungen bitte unter <a href="mailto:<?= h(setting('change_contact')) ?>"><?= h(setting('change_contact')) ?></a> mitteilen.<?php endif; ?></p>
        <label class="confirm-check"><input type="checkbox" name="final_confirmation" value="1" required> Wir haben alle Angaben geprüft und möchten sie endgültig absenden.</label>
        <button class="button button-primary" type="submit">Anmeldung verbindlich senden</button>
    </div>
</form>
