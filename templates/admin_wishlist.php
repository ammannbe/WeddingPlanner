<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $items */
?>
<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Wunschliste</h1>
    <p>Gäste beteiligen sich mit einem Geldbetrag an einem Wunsch. Änderungen werden automatisch gespeichert.</p>
</section>

<section class="settings-form reveal-up" data-wish-list data-repeatable data-repeatable-sortable>
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <p class="empty-hint" data-wish-empty<?= $items ? ' hidden' : '' ?>>Noch keine Wünsche erfasst.</p>
    <div class="wish-admin-list" data-repeatable-list>
        <?php foreach ($items as $item): ?>
            <article class="wish-admin-item" data-repeatable-row data-wish-item="<?= (int) $item['id'] ?>">
                <div class="row-sort wish-sort">
                    <span class="sort-grip" data-repeatable-handle title="Ziehen zum Sortieren" aria-hidden="true">⋮⋮</span>
                    <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Wunsch nach oben verschieben">↑</button>
                    <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Wunsch nach unten verschieben">↓</button>
                    <span class="save-state" data-wish-state aria-live="polite"></span>
                </div>
                <div class="wish-admin-grid">
                    <label class="field wish-title-field">
                        <span class="field-label">Titel</span>
                        <input type="text" data-wish-field="title" maxlength="190" value="<?= h($item['title']) ?>" required>
                    </label>
                    <label class="field wish-limit-field">
                        <span class="field-label">Maximale Anzahl Beiträge <span class="optional">(leer = unbegrenzt)</span></span>
                        <input type="number" data-wish-field="reservation_limit" min="1" max="65535" inputmode="numeric" value="<?= $item['reservation_limit'] !== null ? (int) $item['reservation_limit'] : '' ?>">
                    </label>
                    <label class="field wish-description-field">
                        <span class="field-label">Beschreibung</span>
                        <textarea data-wish-field="description" rows="3" maxlength="2000"><?= h((string) ($item['description'] ?? '')) ?></textarea>
                    </label>
                    <label class="checkbox-row wish-active-field"><input type="checkbox" data-wish-field="active" <?= $item['active'] ? 'checked' : '' ?>><span>Für Gäste sichtbar</span></label>
                    <button class="icon-button wish-delete" type="button" data-wish-delete data-contributions="<?= (int) $item['reservation_count'] ?>" aria-label="Wunsch löschen">×</button>
                </div>
                <p class="reservation-capacity"><?= (int) $item['reservation_count'] ?> von <?= $item['reservation_limit'] === null ? '∞' : (int) $item['reservation_limit'] ?> zugesagt<?= $item['reservations'] ? ': ' . h(implode(', ', array_column($item['reservations'], 'display_name'))) : '' ?></p>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="form-actions">
        <button class="button button-secondary" type="button" data-wish-add>Wunsch hinzufügen</button>
        <span class="save-state" data-wish-list-state aria-live="polite"></span>
    </div>
</section>

<template data-wish-row-template>
    <article class="wish-admin-item" data-repeatable-row data-wish-item="__id__">
        <div class="row-sort wish-sort">
            <span class="sort-grip" data-repeatable-handle title="Ziehen zum Sortieren" aria-hidden="true">⋮⋮</span>
            <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Wunsch nach oben verschieben">↑</button>
            <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Wunsch nach unten verschieben">↓</button>
            <span class="save-state" data-wish-state aria-live="polite"></span>
        </div>
        <div class="wish-admin-grid">
            <label class="field wish-title-field"><span class="field-label">Titel</span><input type="text" data-wish-field="title" maxlength="190" value="" required></label>
            <label class="field wish-limit-field"><span class="field-label">Maximale Anzahl Beiträge <span class="optional">(leer = unbegrenzt)</span></span><input type="number" data-wish-field="reservation_limit" min="1" max="65535" inputmode="numeric" value=""></label>
            <label class="field wish-description-field"><span class="field-label">Beschreibung</span><textarea data-wish-field="description" rows="3" maxlength="2000"></textarea></label>
            <label class="checkbox-row wish-active-field"><input type="checkbox" data-wish-field="active" checked><span>Für Gäste sichtbar</span></label>
            <button class="icon-button wish-delete" type="button" data-wish-delete data-contributions="0" aria-label="Wunsch löschen">×</button>
        </div>
        <p class="reservation-capacity">0 von ∞ zugesagt</p>
    </article>
</template>
