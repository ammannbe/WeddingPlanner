<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Programm und Orte</h1>
    <p>Ablauf des Tages mit Zeiten, Orten und Kartenlinks.</p>
</section>

<form class="settings-form reveal-up" data-repeatable="locations" data-repeatable-sortable action="/brautpaar/programm" method="post">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">

    <fieldset class="settings-group">
        <legend>Programmpunkte</legend>
        <p class="group-hint">Leere Einträge werden beim Speichern verworfen. Ohne Häkchen bei „Für alle Gäste sichtbar“ sehen den Punkt nur ihr, der Tafelmajor und die Trauzeugen. Die Reihenfolge lässt sich mit dem Griff oder den Pfeilen ändern und wird beim Speichern übernommen.</p>
        <div data-repeatable-list>
            <?php foreach ($locations as $index => $location): ?>
                <div class="repeatable-row" data-repeatable-row>
                    <div class="row-sort">
                        <span class="sort-grip" draggable="true" data-repeatable-handle title="Zum Sortieren ziehen">⠿</span>
                        <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Nach oben verschieben">↑</button>
                        <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Nach unten verschieben">↓</button>
                    </div>
                    <div class="field-grid">
                        <label class="field"><span class="field-label">Zeit</span><input type="text" name="locations[<?= (int) $index ?>][time]" maxlength="300" value="<?= h($location['time'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Titel</span><input type="text" name="locations[<?= (int) $index ?>][title]" maxlength="300" value="<?= h($location['title'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Ort</span><input type="text" name="locations[<?= (int) $index ?>][name]" maxlength="300" value="<?= h($location['name'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Adresse</span><input type="text" name="locations[<?= (int) $index ?>][address]" maxlength="300" value="<?= h($location['address'] ?? '') ?>"></label>
                        <label class="field field-wide"><span class="field-label">Kartenlink</span><input type="url" name="locations[<?= (int) $index ?>][map_url]" maxlength="300" value="<?= h($location['map_url'] ?? '') ?>"></label>
                    </div>
                    <label class="checkbox-row">
                        <input type="checkbox" name="locations[<?= (int) $index ?>][public]" value="1"<?= ($location['public'] ?? true) !== false ? ' checked' : '' ?>>
                        <span>Für alle Gäste sichtbar</span>
                    </label>
                    <button class="link-button danger" type="button" data-repeatable-remove>Entfernen</button>
                </div>
            <?php endforeach; ?>
        </div>
        <template data-repeatable-template>
            <div class="repeatable-row" data-repeatable-row>
                <div class="row-sort">
                    <span class="sort-grip" draggable="true" data-repeatable-handle title="Zum Sortieren ziehen">⠿</span>
                    <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Nach oben verschieben">↑</button>
                    <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Nach unten verschieben">↓</button>
                </div>
                <div class="field-grid">
                    <label class="field"><span class="field-label">Zeit</span><input type="text" name="locations[__index__][time]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Titel</span><input type="text" name="locations[__index__][title]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Ort</span><input type="text" name="locations[__index__][name]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Adresse</span><input type="text" name="locations[__index__][address]" maxlength="300"></label>
                    <label class="field field-wide"><span class="field-label">Kartenlink</span><input type="url" name="locations[__index__][map_url]" maxlength="300"></label>
                </div>
                <label class="checkbox-row">
                    <input type="checkbox" name="locations[__index__][public]" value="1" checked>
                    <span>Für alle Gäste sichtbar</span>
                </label>
                <button class="link-button danger" type="button" data-repeatable-remove>Entfernen</button>
            </div>
        </template>
        <p class="empty-hint" data-repeatable-empty<?= $locations ? ' hidden' : '' ?>>Noch keine Programmpunkte erfasst.</p>
        <button class="button button-secondary" type="button" data-repeatable-add>Programmpunkt hinzufügen</button>
    </fieldset>

    <div class="form-actions">
        <button class="button button-primary" type="submit">Programm speichern</button>
    </div>
</form>
