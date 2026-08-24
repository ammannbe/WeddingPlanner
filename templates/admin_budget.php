<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $items */
/** @var array{from:float, to:float, actual:float} $totals */
?>
<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Budget</h1>
    <p>Geschätzte Gesamtkosten von <span data-budget-total-from><?= h(Budget::formatAmount($totals['from'])) ?></span> bis <span data-budget-total-to><?= h(Budget::formatAmount($totals['to'])) ?></span></p>
</section>

<section class="budget-summary reveal-group" aria-label="Gesamtkosten">
    <article><span>Von</span><strong data-budget-total-from><?= h(Budget::formatAmount($totals['from'])) ?></strong></article>
    <article><span>Bis</span><strong data-budget-total-to><?= h(Budget::formatAmount($totals['to'])) ?></strong></article>
    <article><span>Tatsächlich</span><strong data-budget-total-actual><?= h(Budget::formatAmount($totals['actual'])) ?></strong></article>
</section>

<section class="settings-form reveal-up" data-budget-list data-repeatable data-repeatable-sortable>
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <p class="empty-hint" data-budget-empty<?= $items ? ' hidden' : '' ?>>Noch keine Budgetposten erfasst.</p>
    <div class="budget-list" data-repeatable-list>
        <?php foreach ($items as $item): ?>
            <article class="budget-item" data-repeatable-row data-budget-item="<?= (int) $item['id'] ?>">
                <div class="row-sort budget-sort">
                    <span class="sort-grip" data-repeatable-handle title="Ziehen zum Sortieren" aria-hidden="true">⋮⋮</span>
                    <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Budgetposten nach oben verschieben">↑</button>
                    <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Budgetposten nach unten verschieben">↓</button>
                    <span class="save-state" data-budget-state aria-live="polite"></span>
                    <button class="link-button row-insert" type="button" data-repeatable-insert-before>Eintrag davor hinzufügen</button>
                </div>
                <div class="budget-item-grid">
                    <label class="field budget-title-field">
                        <span class="field-label">Titel</span>
                        <input type="text" data-budget-field="title" maxlength="190" value="<?= h($item['title']) ?>" required>
                    </label>
                    <label class="field">
                        <span class="field-label">Preis von</span>
                        <span class="currency-input"><span>CHF</span><input type="number" data-budget-field="amount_from" min="0" max="99999999.99" step="0.01" value="<?= h(number_format((float) $item['amount_from'], 2, '.', '')) ?>" required></span>
                    </label>
                    <label class="field">
                        <span class="field-label">Preis bis</span>
                        <span class="currency-input"><span>CHF</span><input type="number" data-budget-field="amount_to" min="0" max="99999999.99" step="0.01" value="<?= h(number_format((float) $item['amount_to'], 2, '.', '')) ?>" required></span>
                    </label>
                    <label class="field">
                        <span class="field-label">Tatsächlich</span>
                        <span class="currency-input"><span>CHF</span><input type="number" data-budget-field="amount_actual" min="0" max="99999999.99" step="0.01" value="<?= h(number_format((float) $item['amount_actual'], 2, '.', '')) ?>" required></span>
                    </label>
                    <label class="field budget-note-field">
                        <span class="field-label">Notizen</span>
                        <textarea data-budget-field="note" maxlength="2000" rows="2"><?= h($item['note']) ?></textarea>
                    </label>
                    <button class="icon-button budget-delete" type="button" data-budget-delete aria-label="Budgetposten löschen">×</button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="form-actions">
        <button class="button button-secondary" type="button" data-budget-add>Budgetposten hinzufügen</button>
        <span class="save-state" data-budget-list-state aria-live="polite"></span>
    </div>
</section>

<template data-budget-row-template>
    <article class="budget-item" data-repeatable-row data-budget-item="__id__">
        <div class="row-sort budget-sort">
            <span class="sort-grip" data-repeatable-handle title="Ziehen zum Sortieren" aria-hidden="true">⋮⋮</span>
            <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Budgetposten nach oben verschieben">↑</button>
            <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Budgetposten nach unten verschieben">↓</button>
            <span class="save-state" data-budget-state aria-live="polite"></span>
            <button class="link-button row-insert" type="button" data-repeatable-insert-before>Eintrag davor hinzufügen</button>
        </div>
        <div class="budget-item-grid">
            <label class="field budget-title-field"><span class="field-label">Titel</span><input type="text" data-budget-field="title" maxlength="190" value="__title__" required></label>
            <label class="field"><span class="field-label">Preis von</span><span class="currency-input"><span>CHF</span><input type="number" data-budget-field="amount_from" min="0" max="99999999.99" step="0.01" value="0.00" required></span></label>
            <label class="field"><span class="field-label">Preis bis</span><span class="currency-input"><span>CHF</span><input type="number" data-budget-field="amount_to" min="0" max="99999999.99" step="0.01" value="0.00" required></span></label>
            <label class="field"><span class="field-label">Tatsächlich</span><span class="currency-input"><span>CHF</span><input type="number" data-budget-field="amount_actual" min="0" max="99999999.99" step="0.01" value="0.00" required></span></label>
            <label class="field budget-note-field"><span class="field-label">Notizen</span><textarea data-budget-field="note" maxlength="2000" rows="2"></textarea></label>
            <button class="icon-button budget-delete" type="button" data-budget-delete aria-label="Budgetposten löschen">×</button>
        </div>
    </article>
</template>
