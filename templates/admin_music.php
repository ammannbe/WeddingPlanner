<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $items */
/** @var array{total:int, fixed:int} $counts */
?>
<section class="page-heading reveal-up">
    <h1>Musik</h1>
    <p>Lieder insgesamt: <span data-music-total><?= (int) $counts['total'] ?></span> · davon fix: <span data-music-fixed><?= (int) $counts['fixed'] ?></span></p>
</section>

<datalist id="music-moments">
    <?php foreach (Music::MOMENTS as $moment): ?>
        <option value="<?= h($moment) ?>"></option>
    <?php endforeach; ?>
</datalist>

<section class="settings-form reveal-up" data-music-list data-repeatable data-repeatable-sortable>
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <p class="empty-hint" data-music-empty<?= $items ? ' hidden' : '' ?>>Noch keine Lieder erfasst. Sammelt hier, was ihr am Hochzeitstag hören möchtet.</p>
    <div class="music-list" data-repeatable-list>
        <?php foreach ($items as $item): ?>
        <article class="music-item" data-repeatable-row data-music-item="<?= (int) $item['id'] ?>">
            <div class="row-sort music-sort">
                <span class="sort-grip" data-repeatable-handle title="Ziehen zum Sortieren" aria-hidden="true">⋮⋮</span>
                <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Lied nach oben verschieben">↑</button>
                <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Lied nach unten verschieben">↓</button>
                <span class="save-state" data-music-state aria-live="polite"></span>
                <button class="link-button row-insert" type="button" data-repeatable-insert-before>Lied davor hinzufügen</button>
            </div>
            <div class="music-item-grid">
                <label class="field music-moment-field">
                    <span class="field-label">Moment</span>
                    <input type="text" data-music-field="moment" list="music-moments" maxlength="120" value="<?= h($item['moment']) ?>" placeholder="z. B. Einzug" autocomplete="off">
                </label>
                <label class="field music-title-field">
                    <span class="field-label">Titel</span>
                    <input type="text" data-music-field="title" maxlength="190" value="<?= h($item['title']) ?>" required>
                </label>
                <label class="field music-artist-field">
                    <span class="field-label">Interpret</span>
                    <input type="text" data-music-field="artist" maxlength="190" value="<?= h($item['artist']) ?>">
                </label>
                <label class="field music-link-field">
                    <span class="field-label">Link (Spotify, YouTube …)</span>
                    <input type="text" inputmode="url" data-music-field="link" maxlength="500" value="<?= h($item['link']) ?>" placeholder="https://…" autocomplete="off">
                </label>
                <label class="field music-note-field">
                    <span class="field-label">Notiz</span>
                    <input type="text" data-music-field="note" maxlength="1000" value="<?= h($item['note']) ?>" placeholder="z. B. nur Instrumental">
                </label>
                <label class="checkbox-row music-fixed-field">
                    <input type="checkbox" data-music-field="fixed" value="1"<?= (int) $item['fixed'] === 1 ? ' checked' : '' ?>>
                    <span>Fix</span>
                </label>
                <button class="icon-button music-delete" type="button" data-music-delete aria-label="Lied löschen">×</button>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <div class="form-actions">
        <button class="button button-secondary" type="button" data-music-add>Lied hinzufügen</button>
        <button class="button button-secondary" type="button" data-music-copy>Liste kopieren</button>
        <a class="button button-secondary" href="/brautpaar/musik.csv">Als CSV herunterladen</a>
        <span class="save-state" data-music-list-state aria-live="polite"></span>
    </div>
</section>

<template data-music-row-template>
    <article class="music-item" data-repeatable-row data-music-item="__id__">
        <div class="row-sort music-sort">
            <span class="sort-grip" data-repeatable-handle title="Ziehen zum Sortieren" aria-hidden="true">⋮⋮</span>
            <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Lied nach oben verschieben">↑</button>
            <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Lied nach unten verschieben">↓</button>
            <span class="save-state" data-music-state aria-live="polite"></span>
            <button class="link-button row-insert" type="button" data-repeatable-insert-before>Lied davor hinzufügen</button>
        </div>
        <div class="music-item-grid">
            <label class="field music-moment-field">
                <span class="field-label">Moment</span>
                <input type="text" data-music-field="moment" list="music-moments" maxlength="120" value="" placeholder="z. B. Einzug" autocomplete="off">
            </label>
            <label class="field music-title-field">
                <span class="field-label">Titel</span>
                <input type="text" data-music-field="title" maxlength="190" value="__title__" required>
            </label>
            <label class="field music-artist-field">
                <span class="field-label">Interpret</span>
                <input type="text" data-music-field="artist" maxlength="190" value="">
            </label>
            <label class="field music-link-field">
                <span class="field-label">Link (Spotify, YouTube …)</span>
                <input type="text" inputmode="url" data-music-field="link" maxlength="500" value="" placeholder="https://…" autocomplete="off">
            </label>
            <label class="field music-note-field">
                <span class="field-label">Notiz</span>
                <input type="text" data-music-field="note" maxlength="1000" value="" placeholder="z. B. nur Instrumental">
            </label>
            <label class="checkbox-row music-fixed-field">
                <input type="checkbox" data-music-field="fixed" value="1">
                <span>Fix</span>
            </label>
            <button class="icon-button music-delete" type="button" data-music-delete aria-label="Lied löschen">×</button>
        </div>
    </article>
</template>
