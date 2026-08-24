<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Programm und Orte</h1>
    <p>Ablauf des Tages mit Zeiten, Orten und Kartenlinks.</p>
</section>

<div class="tab-bar reveal-up" role="tablist" data-tabs>
    <button class="tab is-active" type="button" role="tab" id="tab-program" aria-controls="panel-program" aria-selected="true" data-tab-target="panel-program">Programmpunkte</button>
    <button class="tab" type="button" role="tab" id="tab-preview" aria-controls="panel-preview" aria-selected="false" data-tab-target="panel-preview">Vorschau</button>
</div>

<div id="panel-program" role="tabpanel" aria-labelledby="tab-program" data-tab-panel>
<form class="settings-form" data-save-form data-repeatable="locations" data-repeatable-sortable action="/brautpaar/programm" method="post">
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
                        <button class="link-button row-insert" type="button" data-repeatable-insert-before>Eintrag davor hinzufügen</button>
                    </div>
                    <div class="field-grid">
                        <label class="field"><span class="field-label">Zeit</span><input type="text" name="locations[<?= (int) $index ?>][time]" maxlength="300" value="<?= h($location['time'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Titel</span><input type="text" name="locations[<?= (int) $index ?>][title]" maxlength="300" value="<?= h($location['title'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Ort</span><input type="text" name="locations[<?= (int) $index ?>][name]" maxlength="300" value="<?= h($location['name'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Adresse</span><input type="text" name="locations[<?= (int) $index ?>][address]" maxlength="300" value="<?= h($location['address'] ?? '') ?>"></label>
                        <label class="field field-wide"><span class="field-label">Kartenlink <span class="field-hint">https-Adresse oder Koordinaten, z. B. 47.3769, 8.5417</span></span><input type="text" inputmode="url" name="locations[<?= (int) $index ?>][map_url]" maxlength="300" value="<?= h($location['map_url'] ?? '') ?>"></label>
                        <label class="field field-wide"><span class="field-label">Notiz</span><textarea name="locations[<?= (int) $index ?>][note]" rows="2" maxlength="2000" placeholder="Ergänzende Hinweise zu diesem Punkt"><?= h($location['note'] ?? '') ?></textarea></label>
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
                    <button class="link-button row-insert" type="button" data-repeatable-insert-before>Eintrag davor hinzufügen</button>
                </div>
                <div class="field-grid">
                    <label class="field"><span class="field-label">Zeit</span><input type="text" name="locations[__index__][time]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Titel</span><input type="text" name="locations[__index__][title]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Ort</span><input type="text" name="locations[__index__][name]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Adresse</span><input type="text" name="locations[__index__][address]" maxlength="300"></label>
                    <label class="field field-wide"><span class="field-label">Kartenlink <span class="field-hint">https-Adresse oder Koordinaten, z. B. 47.3769, 8.5417</span></span><input type="text" inputmode="url" name="locations[__index__][map_url]" maxlength="300"></label>
                    <label class="field field-wide"><span class="field-label">Notiz</span><textarea name="locations[__index__][note]" rows="2" maxlength="2000" placeholder="Ergänzende Hinweise zu diesem Punkt"></textarea></label>
                </div>
                <label class="checkbox-row">
                    <input type="checkbox" name="locations[__index__][public]" value="1">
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
</div>

<div id="panel-preview" role="tabpanel" aria-labelledby="tab-preview" data-tab-panel hidden>
    <?php if ($allLocations): ?>
        <section class="page-heading">
            <h2>Vorschau</h2>
            <p>So sehen die Gäste das Programm. Interne Punkte sind markiert und für normale Gäste unsichtbar.</p>
        </section>

        <section class="timeline">
            <?php foreach ($allLocations as $location): ?>
                <?php $isInternal = ($location['public'] ?? true) === false; ?>
                <article class="timeline-item<?= $isInternal ? ' is-internal' : '' ?>">
                    <time><?= h($location['time'] ?? '') ?></time>
                    <div>
                        <h2><?= h($location['title'] ?? '') ?><?php if ($isInternal): ?> <span class="badge badge-role">Intern</span><?php endif; ?></h2>
                        <?php if (!empty($location['name']) || !empty($location['address'])): ?><p><?= h($location['name'] ?? '') ?><?= !empty($location['name']) && !empty($location['address']) ? '<br>' : '' ?><?= h($location['address'] ?? '') ?></p><?php endif; ?>
                        <?php if (!empty($location['note'])): ?><p class="timeline-note"><?= nl2br(h($location['note'])) ?></p><?php endif; ?>
                        <?= map_link((string) ($location['map_url'] ?? '')) ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
        <p class="empty-hint"><?= count($guestLocations) ?> von <?= count($allLocations) ?> Punkten sind für alle Gäste sichtbar.</p>
    <?php else: ?>
        <p class="empty-hint">Noch keine Programmpunkte erfasst.</p>
    <?php endif; ?>
</div>
