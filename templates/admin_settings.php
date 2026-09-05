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
    if ($field['type'] === 'boolean') {
        echo '<label class="checkbox-row"><input type="checkbox" name="' . h($field['key']) . '" value="1"' . (setting($field['key'], '0') === '1' ? ' checked' : '') . '>';
        echo '<span>' . h($field['label']) . '</span></label>';
        if (!empty($field['hint'])) {
            echo '<span class="field-hint">' . h($field['hint']) . '</span>';
        }
        return;
    }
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

    <fieldset class="settings-group" data-repeatable data-repeatable-sortable>
        <legend><?= h($groups['accommodation']) ?></legend>
        <p class="group-hint">Der Haushalt stellt bei der Anmeldung gemeinsame Zimmer zusammen und ordnet die übernachtenden Personen zu. Die Kapazität begrenzt die Personen pro Zimmer.</p>
        <div class="field-grid accommodation-settings">
            <?php foreach (Settings::definitionsForGroup('accommodation') as $field) { $renderField($field); } ?>
        </div>

        <div class="accommodation-room-types" data-repeatable-list>
            <?php foreach ($roomTypes as $index => $roomType): ?>
                <div class="repeatable-row accommodation-room-type" data-repeatable-row>
                    <input type="hidden" name="room_types[<?= $index ?>][id]" value="<?= (int) $roomType['id'] ?>">
                    <div class="row-sort">
                        <span class="sort-grip" draggable="true" data-repeatable-handle title="Zum Sortieren ziehen">⠿</span>
                        <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Nach oben verschieben">↑</button>
                        <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Nach unten verschieben">↓</button>
                    </div>
                    <div class="accommodation-room-type-fields">
                        <label class="field"><span class="field-label">Zimmerart</span><input type="text" name="room_types[<?= $index ?>][name]" maxlength="190" required value="<?= h((string) $roomType['name']) ?>"></label>
                        <label class="field"><span class="field-label">Kapazität</span><input type="number" name="room_types[<?= $index ?>][capacity]" min="1" max="255" required value="<?= (int) $roomType['capacity'] ?>"></label>
                        <label class="checkbox-row"><input type="checkbox" name="room_types[<?= $index ?>][active]" value="1"<?= (int) $roomType['active'] === 1 ? ' checked' : '' ?>><span>Aktiv</span></label>
                        <button class="link-button danger" type="button" data-repeatable-remove>Entfernen</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <template data-repeatable-template>
            <div class="repeatable-row accommodation-room-type" data-repeatable-row>
                <input type="hidden" name="room_types[__index__][id]" value="0">
                <div class="row-sort">
                    <span class="sort-grip" draggable="true" data-repeatable-handle title="Zum Sortieren ziehen">⠿</span>
                    <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Nach oben verschieben">↑</button>
                    <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Nach unten verschieben">↓</button>
                </div>
                <div class="accommodation-room-type-fields">
                    <label class="field"><span class="field-label">Zimmerart</span><input type="text" name="room_types[__index__][name]" maxlength="190" required></label>
                    <label class="field"><span class="field-label">Kapazität</span><input type="number" name="room_types[__index__][capacity]" min="1" max="255" required value="1"></label>
                    <label class="checkbox-row"><input type="checkbox" name="room_types[__index__][active]" value="1" checked><span>Aktiv</span></label>
                    <button class="link-button danger" type="button" data-repeatable-remove>Entfernen</button>
                </div>
            </div>
        </template>
        <p class="empty-hint" data-repeatable-empty<?= $roomTypes ? ' hidden' : '' ?>>Noch keine Zimmerarten erfasst.</p>
        <button class="button button-secondary" type="button" data-repeatable-add>Zimmerart hinzufügen</button>
    </fieldset>

    <fieldset class="settings-group">
        <legend><?= h($groups['dates']) ?></legend>
        <p class="group-hint">Freigaben schalten die jeweilige Seite für die Gäste frei. Leer bedeutet: bleibt gesperrt.</p>
        <div class="field-grid">
            <?php foreach (Settings::definitionsForGroup('dates') as $field) { $renderField($field); } ?>
        </div>
    </fieldset>

    <fieldset class="settings-group">
        <legend><?= h($groups['photos']) ?></legend>
        <p class="group-hint">Links zum Foto-Album. Der Zeitraum wird unter „Termine und Freigaben“ gesteuert.</p>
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

            <label class="field">
                <span class="field-label">QR-Grafik (SVG)</span>
                <input type="file" name="bank_qr_svg" accept="image/svg+xml,.svg">
                <span class="field-hint">Eigene Grafik hochladen (maximal 200 KB). Skripte und externe Referenzen werden abgewiesen.</span>
            </label>
            <?php if ($hasQr): ?>
                <label class="checkbox-row">
                    <input type="checkbox" name="remove_bank_qr" value="1">
                    <span>Hinterlegte QR-Grafik entfernen</span>
                </label>
            <?php endif; ?>
        </div>
    </fieldset>

    <fieldset class="settings-group">
        <legend>QR-Rechnung</legend>
        <p class="group-hint">Erzeugt eine Schweizer QR-Rechnung ohne Betrag und ohne Referenz aus IBAN, Kontoinhaber und Adresse. Die Adresse braucht eine Zeile mit Strasse und eine Zeile mit Postleitzahl und Ort. Speichert die Bankangaben zuerst. Eine QR-IBAN funktioniert hier nicht, dafür braucht es die normale IBAN eures Kontos.</p>
        <div class="qr-preview">
            <?php if ($hasQr): ?>
                <img src="/bank-qr.svg" width="180" height="180" alt="Hinterlegte QR-Grafik">
            <?php else: ?>
                <p class="empty-hint">Noch keine QR-Grafik hinterlegt.</p>
            <?php endif; ?>
        </div>
        <div class="form-actions">
            <button class="button button-secondary" type="submit" form="generate-qr">QR-Rechnung erzeugen</button>
        </div>
    </fieldset>

    <div class="form-actions">
        <button class="button button-primary" type="submit">Einstellungen speichern</button>
    </div>
</form>

<form id="generate-qr" action="/brautpaar/einstellungen/qr-rechnung" method="post" hidden
      data-confirm="QR-Rechnung aus den gespeicherten Bankangaben erzeugen? Eine bereits hinterlegte Grafik wird ersetzt.">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
</form>
