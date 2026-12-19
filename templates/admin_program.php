<section class="page-heading reveal-up">
    <h1>Programm und Orte</h1>
    <p>Ablauf des Tages mit Zeiten, Orten und Kartenlinks.</p>
</section>

<div class="tab-bar reveal-up" role="tablist" data-tabs>
    <button class="tab is-active" type="button" role="tab" id="tab-program" aria-controls="panel-program" aria-selected="true" data-tab-target="panel-program">Programmpunkte</button>
    <button class="tab" type="button" role="tab" id="tab-preview" aria-controls="panel-preview" aria-selected="false" data-tab-target="panel-preview">Vorschau</button>
</div>

<div id="panel-program" role="tabpanel" aria-labelledby="tab-program" data-tab-panel>
<section class="settings-form" data-location-list data-repeatable data-repeatable-sortable>
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">

    <fieldset class="settings-group">
        <legend>Programmpunkte</legend>
        <p class="group-hint">Änderungen werden automatisch gespeichert. Ohne Häkchen bei „Für alle Gäste sichtbar“ sehen den Punkt nur ihr. Die Reihenfolge lässt sich mit dem Griff oder den Pfeilen ändern.</p>
        <div data-repeatable-list>
            <?php foreach ($locations as $location): ?>
                <div class="repeatable-row" data-repeatable-row data-location-item="<?= h((string) ($location['id'] ?? '')) ?>">
                    <div class="row-sort">
                        <span class="sort-grip" draggable="true" data-repeatable-handle title="Zum Sortieren ziehen">⠿</span>
                        <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Nach oben verschieben">↑</button>
                        <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Nach unten verschieben">↓</button>
                        <span class="save-state" data-location-state aria-live="polite"></span>
                    </div>
                    <div class="field-grid">
                        <label class="field"><span class="field-label">Zeit</span><input type="text" data-location-field="time" maxlength="300" value="<?= h($location['time'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Titel</span><input type="text" data-location-field="title" maxlength="300" value="<?= h($location['title'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Ort</span><input type="text" data-location-field="name" maxlength="300" value="<?= h($location['name'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Adresse</span><input type="text" data-location-field="address" maxlength="300" value="<?= h($location['address'] ?? '') ?>"></label>
                        <label class="field field-wide"><span class="field-label">Koordinaten <span class="field-hint">z. B. 47.3769, 8.5417 (statt Koordinaten ist auch eine https-Adresse möglich)</span></span><input type="text" inputmode="decimal" data-location-field="map_url" maxlength="300" value="<?= h($location['map_url'] ?? '') ?>"></label>
                        <label class="field field-wide"><span class="field-label">Google-Maps-Link <span class="field-hint">optional, für «In Google Maps öffnen», z. B. wenn Google die Koordinaten falsch zuordnet</span></span><input type="url" inputmode="url" data-location-field="google_maps_url" maxlength="1000" placeholder="https://maps.app.goo.gl/…" value="<?= h($location['google_maps_url'] ?? '') ?>"></label>
                        <label class="field field-wide"><span class="field-label">Notiz</span><textarea data-location-field="note" rows="2" maxlength="2000" placeholder="Ergänzende Hinweise zu diesem Punkt"><?= h($location['note'] ?? '') ?></textarea></label>
                    </div>
                    <label class="checkbox-row">
                        <input type="checkbox" data-location-field="public" value="1"<?= ($location['public'] ?? true) !== false ? ' checked' : '' ?>>
                        <span>Für alle Gäste sichtbar</span>
                    </label>
                    <button class="link-button danger" type="button" data-location-delete>Entfernen</button>
                </div>
            <?php endforeach; ?>
        </div>
        <template data-location-row-template>
            <div class="repeatable-row" data-repeatable-row data-location-item="__id__">
                <div class="row-sort">
                    <span class="sort-grip" draggable="true" data-repeatable-handle title="Zum Sortieren ziehen">⠿</span>
                    <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Nach oben verschieben">↑</button>
                    <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Nach unten verschieben">↓</button>
                    <span class="save-state" data-location-state aria-live="polite"></span>
                </div>
                <div class="field-grid">
                    <label class="field"><span class="field-label">Zeit</span><input type="text" data-location-field="time" maxlength="300"></label>
                    <label class="field"><span class="field-label">Titel</span><input type="text" data-location-field="title" maxlength="300"></label>
                    <label class="field"><span class="field-label">Ort</span><input type="text" data-location-field="name" maxlength="300"></label>
                    <label class="field"><span class="field-label">Adresse</span><input type="text" data-location-field="address" maxlength="300"></label>
                    <label class="field field-wide"><span class="field-label">Koordinaten <span class="field-hint">z. B. 47.3769, 8.5417 (statt Koordinaten ist auch eine https-Adresse möglich)</span></span><input type="text" inputmode="decimal" data-location-field="map_url" maxlength="300"></label>
                    <label class="field field-wide"><span class="field-label">Google-Maps-Link <span class="field-hint">optional, für «In Google Maps öffnen», z. B. wenn Google die Koordinaten falsch zuordnet</span></span><input type="url" inputmode="url" data-location-field="google_maps_url" maxlength="1000" placeholder="https://maps.app.goo.gl/…"></label>
                    <label class="field field-wide"><span class="field-label">Notiz</span><textarea data-location-field="note" rows="2" maxlength="2000" placeholder="Ergänzende Hinweise zu diesem Punkt"></textarea></label>
                </div>
                <label class="checkbox-row">
                    <input type="checkbox" data-location-field="public" value="1" checked>
                    <span>Für alle Gäste sichtbar</span>
                </label>
                <button class="link-button danger" type="button" data-location-delete>Entfernen</button>
            </div>
        </template>
        <p class="empty-hint" data-repeatable-empty<?= $locations ? ' hidden' : '' ?>>Noch keine Programmpunkte erfasst.</p>
        <button class="button button-secondary" type="button" data-location-add>Programmpunkt hinzufügen</button>
    </fieldset>
</section>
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
                        <h2><?= h($location['title'] ?? '') ?></h2>
                        <?php if (!empty($location['name']) || !empty($location['address'])): ?><p><?= h($location['name'] ?? '') ?><?= !empty($location['name']) && !empty($location['address']) ? '<br>' : '' ?><?= h($location['address'] ?? '') ?></p><?php endif; ?>
                        <?php if (!empty($location['note'])): ?><p class="timeline-note"><?= nl2br(h($location['note'])) ?></p><?php endif; ?>
                        <?= map_link((string) ($location['map_url'] ?? ''), (string) ($location['title'] ?? ''), (string) ($location['google_maps_url'] ?? '')) ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
        <p class="empty-hint"><?= count($guestLocations) ?> von <?= count($allLocations) ?> Punkten sind für alle Gäste sichtbar.</p>
    <?php else: ?>
        <p class="empty-hint">Noch keine Programmpunkte erfasst.</p>
    <?php endif; ?>
</div>
