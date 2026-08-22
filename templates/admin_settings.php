<?php

declare(strict_types=1);

/** Wandelt einen gespeicherten Zeitpunkt in den Wert eines datetime-local-Feldes. */
$datetimeValue = static function (string $key): string {
    $value = setting_datetime($key);
    return $value === null ? '' : $value->format('Y-m-d\TH:i');
};
$groups = Settings::groups();

$renderField = static function (array $field) use ($datetimeValue): void {
    $max = (int) ($field['max'] ?? 190);
    echo '<label class="field"><span class="field-label">' . h($field['label']) . '</span>';
    if ($field['type'] === 'datetime') {
        echo '<input type="datetime-local" name="' . h($field['key']) . '" value="' . h($datetimeValue($field['key'])) . '">';
    } elseif ($field['type'] === 'timezone') {
        $current = (string) setting($field['key'], 'UTC');
        echo '<select name="' . h($field['key']) . '">';
        foreach (DateTimeZone::listIdentifiers() as $identifier) {
            echo '<option value="' . h($identifier) . '"' . ($identifier === $current ? ' selected' : '') . '>' . h($identifier) . '</option>';
        }
        echo '</select>';
    } elseif ($field['type'] === 'textarea') {
        echo '<textarea name="' . h($field['key']) . '" rows="2" maxlength="' . $max . '">' . h(setting($field['key'], '')) . '</textarea>';
    } else {
        echo '<input type="text" name="' . h($field['key']) . '" maxlength="' . $max . '" value="' . h(setting($field['key'], '')) . '">';
    }
    if (!empty($field['hint'])) {
        echo '<span class="field-hint">' . h($field['hint']) . '</span>';
    }
    echo '</label>';
};
?>
<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Einstellungen</h1>
    <p>Alle Inhalte der Website lassen sich hier pflegen.</p>
</section>

<form class="settings-form reveal-up" action="/brautpaar/einstellungen" method="post" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">

    <fieldset class="settings-group">
        <legend><?= h($groups['general']) ?></legend>
        <div class="field-grid">
            <?php foreach (Settings::definitionsForGroup('general') as $field) { $renderField($field); } ?>
        </div>
    </fieldset>

    <fieldset class="settings-group">
        <legend><?= h($groups['dates']) ?></legend>
        <p class="group-hint">Freigaben schalten die jeweilige Seite für die Gäste frei. Leer bedeutet: bleibt gesperrt.</p>
        <div class="field-grid">
            <?php foreach (Settings::definitionsForGroup('dates') as $field) { $renderField($field); } ?>
        </div>
    </fieldset>

    <fieldset class="settings-group" data-repeatable="locations">
        <legend><?= h($groups['locations']) ?></legend>
        <p class="group-hint">Zeitpunkt, Titel, Ort, Adresse und optional ein Kartenlink. Leere Einträge werden beim Speichern verworfen.</p>
        <div data-repeatable-list>
            <?php foreach ($locations as $index => $location): ?>
                <div class="repeatable-row" data-repeatable-row>
                    <div class="field-grid">
                        <label class="field"><span class="field-label">Zeit</span><input type="text" name="locations[<?= (int) $index ?>][time]" maxlength="300" value="<?= h($location['time'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Titel</span><input type="text" name="locations[<?= (int) $index ?>][title]" maxlength="300" value="<?= h($location['title'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Ort</span><input type="text" name="locations[<?= (int) $index ?>][name]" maxlength="300" value="<?= h($location['name'] ?? '') ?>"></label>
                        <label class="field"><span class="field-label">Adresse</span><input type="text" name="locations[<?= (int) $index ?>][address]" maxlength="300" value="<?= h($location['address'] ?? '') ?>"></label>
                        <label class="field field-wide"><span class="field-label">Kartenlink</span><input type="url" name="locations[<?= (int) $index ?>][map_url]" maxlength="300" value="<?= h($location['map_url'] ?? '') ?>"></label>
                    </div>
                    <button class="link-button danger" type="button" data-repeatable-remove>Entfernen</button>
                </div>
            <?php endforeach; ?>
        </div>
        <template data-repeatable-template>
            <div class="repeatable-row" data-repeatable-row>
                <div class="field-grid">
                    <label class="field"><span class="field-label">Zeit</span><input type="text" name="locations[__index__][time]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Titel</span><input type="text" name="locations[__index__][title]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Ort</span><input type="text" name="locations[__index__][name]" maxlength="300"></label>
                    <label class="field"><span class="field-label">Adresse</span><input type="text" name="locations[__index__][address]" maxlength="300"></label>
                    <label class="field field-wide"><span class="field-label">Kartenlink</span><input type="url" name="locations[__index__][map_url]" maxlength="300"></label>
                </div>
                <button class="link-button danger" type="button" data-repeatable-remove>Entfernen</button>
            </div>
        </template>
        <p class="empty-hint" data-repeatable-empty<?= $locations ? ' hidden' : '' ?>>Noch keine Programmpunkte erfasst.</p>
        <button class="button button-secondary" type="button" data-repeatable-add>Programmpunkt hinzufügen</button>
    </fieldset>

    <fieldset class="settings-group">
        <legend><?= h($groups['photos']) ?></legend>
        <p class="group-hint">Links zum Foto-Album. Die Felder „verfügbar bis“ sind freier Text und erscheinen als Hinweis.</p>
        <div class="field-grid">
            <?php foreach (Settings::photoFields() as $field => $definition): ?>
                <label class="field">
                    <span class="field-label"><?= h($definition['label']) ?></span>
                    <input type="<?= h($definition['type']) ?>" name="photos[<?= h($field) ?>]" maxlength="500" value="<?= h($photos[$field] ?? '') ?>">
                    <?php if (!empty($definition['hint'])): ?><span class="field-hint"><?= h($definition['hint']) ?></span><?php endif; ?>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <fieldset class="settings-group">
        <legend><?= h($groups['bank']) ?></legend>
        <div class="field-grid">
            <?php foreach (Settings::definitionsForGroup('bank') as $field) { $renderField($field); } ?>
        </div>
        <label class="field">
            <span class="field-label">QR-Grafik (SVG)</span>
            <input type="file" name="bank_qr_svg" accept="image/svg+xml,.svg">
            <span class="field-hint">QR-Rechnung extern erstellen und hier als SVG hochladen (maximal 200 KB). Skripte und externe Referenzen werden abgewiesen.</span>
        </label>
        <?php if ($hasQr): ?>
            <p class="qr-status">Eine QR-Grafik ist hinterlegt.</p>
            <label class="checkbox-row">
                <input type="checkbox" name="remove_bank_qr" value="1">
                <span>Hinterlegte QR-Grafik entfernen</span>
            </label>
        <?php endif; ?>
    </fieldset>

    <div class="form-actions">
        <button class="button button-primary" type="submit">Einstellungen speichern</button>
    </div>
</form>
