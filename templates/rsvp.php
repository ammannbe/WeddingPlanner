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

    <?php if ($accommodationEnabled): ?>
        <fieldset class="person-card accommodation-card reveal-up<?= $accommodationOpen ? '' : ' is-locked' ?>" data-accommodation<?= $accommodationOpen ? '' : ' data-deadline-locked' ?>
                  data-room-next-index="0">
            <legend>Übernachtung im <?= h($accommodationLocation) ?></legend>
            <?php if ($accommodationClosesAt !== null): ?>
                <p class="accommodation-deadline">Anmeldeschluss: <strong><?= h(format_event_date($accommodationClosesAt, true)) ?></strong></p>
            <?php endif; ?>
            <p>Die Zimmer werden gemeinsam für euren Haushalt gebucht. Ordnet jedem Zimmer die Personen zu, die darin übernachten. Teilnehmende ohne Zimmerzuordnung benötigen keine Übernachtung.</p>

            <div class="choice-grid">
                <label class="choice"><input type="radio" name="accommodation[decision]" value="yes"<?= $accommodationOpen ? ' required' : ' disabled' ?>><span>Ja, wir benötigen Zimmer</span></label>
                <label class="choice"><input type="radio" name="accommodation[decision]" value="no"<?= $accommodationOpen ? ' required' : ' disabled' ?>><span>Nein, keine Übernachtung</span></label>
            </div>

            <?php if ($accommodationOpen): ?>
                <div class="accommodation-editor" data-accommodation-editor hidden>
                    <div data-accommodation-room-list></div>
                    <template data-accommodation-room-template>
                        <section class="accommodation-room" data-accommodation-room>
                            <div class="accommodation-room-heading">
                                <h3>Zimmer <span data-room-number></span></h3>
                                <button class="link-button danger" type="button" data-accommodation-room-remove>Entfernen</button>
                            </div>
                            <label class="field"><span class="field-label">Zimmerart</span>
                                <select name="accommodation[rooms][__index__][room_type_id]" data-accommodation-room-type required>
                                    <option value="">Bitte wählen</option>
                                    <?php foreach ($roomTypes as $roomType): ?>
                                        <option value="<?= (int) $roomType['id'] ?>" data-capacity="<?= (int) $roomType['capacity'] ?>"><?= h((string) $roomType['name']) ?> (max. <?= (int) $roomType['capacity'] ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <div class="accommodation-people" data-accommodation-people>
                                <p class="field-label">Personen in diesem Zimmer</p>
                                <?php foreach ($guests as $guest): ?>
                                    <label class="checkbox-row" data-accommodation-guest="<?= (int) $guest['id'] ?>">
                                        <input type="checkbox" name="accommodation[rooms][__index__][guest_ids][]" value="<?= (int) $guest['id'] ?>">
                                        <span><?= h((string) $guest['display_name']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <p class="field-hint" data-accommodation-capacity>Wählt zuerst eine Zimmerart.</p>
                        </section>
                    </template>
                    <p class="empty-hint" data-accommodation-empty>Noch kein Zimmer hinzugefügt.</p>
                    <button class="button button-secondary" type="button" data-accommodation-room-add>Zimmer hinzufügen</button>
                </div>
            <?php else: ?>
                <p class="notice-inline">Die Frist für Übernachtungen ist abgelaufen. Änderungen oder Anfragen bitte direkt dem Tafelmajor mitteilen.<?php if (setting('change_contact', '') !== ''): ?> <a href="mailto:<?= h(setting('change_contact')) ?>"><?= h(setting('change_contact')) ?></a><?php endif; ?></p>
            <?php endif; ?>
        </fieldset>
    <?php endif; ?>

    <div class="submit-panel">
        <p><strong>Wichtig:</strong> Nach dem Absenden sind auch die Übernachtungsangaben endgültig und keine Änderungen mehr möglich.<?php if (setting('change_contact', '') !== ''): ?> Änderungen bitte unter <a href="mailto:<?= h(setting('change_contact')) ?>"><?= h(setting('change_contact')) ?></a> mitteilen.<?php endif; ?></p>
        <label class="confirm-check"><input type="checkbox" name="final_confirmation" value="1" required> Wir haben alle Angaben geprüft und möchten sie endgültig absenden.</label>
        <button class="button button-primary" type="submit">Anmeldung verbindlich senden</button>
    </div>
</form>
