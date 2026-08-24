<?php

declare(strict_types=1);

$statuses = Planning::statuses();
$taskTotal = array_sum(array_map(static fn(array $phase): int => count($phase['tasks']), $phases));
?>
<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Planung</h1>
    <p><?= count($phases) ?> Zeitabschnitt<?= count($phases) === 1 ? '' : 'e' ?> · <?= (int) $taskTotal ?> Aufgabe<?= (int) $taskTotal === 1 ? '' : 'n' ?></p>
</section>

<form class="planning-form stacked-form reveal-up" action="/brautpaar/planung/notizen" method="post">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <label class="field">
        <span class="field-label">Allgemeine Notizen</span>
        <textarea class="planning-notes" name="notes" rows="12" maxlength="10000" placeholder="Was ihr euch merken wollt."><?= h($notes) ?></textarea>
    </label>
    <div class="form-actions">
        <button class="button button-secondary" type="submit">Notizen speichern</button>
    </div>
</form>

<details class="disclosure reveal-up"<?= $phases ? '' : ' open' ?>>
    <summary>Zeitabschnitt hinzufügen</summary>
    <form class="stacked-form" action="/brautpaar/planung/abschnitt/neu" method="post">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <label class="field">
            <span class="field-label">Bezeichnung</span>
            <input type="text" name="title" maxlength="190" placeholder="z. B. 12 Monate vor der Hochzeit" required>
        </label>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Abschnitt anlegen</button>
        </div>
    </form>
</details>

<?php if (!$phases): ?>
    <p class="empty-hint reveal-up">Noch keine Zeitabschnitte erfasst. Legt zuerst einen Abschnitt an.</p>
<?php else: ?>
<form class="settings-form reveal-up" data-save-form data-planning-list data-repeatable="phases" data-repeatable-sortable action="/brautpaar/planung/speichern" method="post">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <div data-repeatable-list>
        <?php foreach ($phases as $phase): ?>
            <fieldset class="settings-group planning-phase" data-repeatable-row data-planning-phase="<?= (int) $phase['id'] ?>">
                <legend data-planning-phase-legend><?= h($phase['title']) ?></legend>

                <div class="planning-phase-head">
                    <div class="row-sort">
                        <span class="sort-grip" draggable="true" data-repeatable-handle title="Zum Sortieren ziehen">⠿</span>
                        <button class="icon-button" type="button" data-repeatable-move="up" aria-label="Abschnitt nach oben">↑</button>
                        <button class="icon-button" type="button" data-repeatable-move="down" aria-label="Abschnitt nach unten">↓</button>
                    </div>
                    <label class="field planning-phase-title">
                        <span class="sr-only">Bezeichnung des Zeitabschnitts</span>
                        <input type="text" name="phases[<?= (int) $phase['id'] ?>][title]" maxlength="190" value="<?= h($phase['title']) ?>" required>
                    </label>
                    <span class="save-state" data-planning-state aria-live="polite"></span>
                    <button class="link-button danger" type="submit" form="delete-phase-<?= (int) $phase['id'] ?>">Löschen</button>
                </div>

                <p class="empty-hint" data-planning-empty<?= $phase['tasks'] ? ' hidden' : '' ?>>Noch keine Aufgaben in diesem Abschnitt.</p>

                <div data-planning-tasks>
                    <?php foreach ($phase['tasks'] as $task): ?>
                        <div class="planning-task status-<?= h($task['status']) ?>" data-planning-task="<?= (int) $task['id'] ?>">
                            <span class="planning-task-sort-grip" data-planning-task-handle title="Aufgabe zum Sortieren ziehen"><span class="sr-only">Aufgabe zum Sortieren ziehen</span></span>
                            <label class="field planning-task-title">
                                <span class="sr-only">Aufgabe</span>
                                <input type="text" name="tasks[<?= (int) $task['id'] ?>][title]" maxlength="190" value="<?= h($task['title']) ?>" required>
                            </label>
                            <label class="field planning-task-status">
                                <span class="sr-only">Status</span>
                                <select name="tasks[<?= (int) $task['id'] ?>][status]">
                                    <?php foreach ($statuses as $value => $label): ?>
                                        <option value="<?= h($value) ?>"<?= $task['status'] === $value ? ' selected' : '' ?>><?= h($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="field planning-task-note">
                                <span class="sr-only">Notiz</span>
                                <input type="text" name="tasks[<?= (int) $task['id'] ?>][note]" maxlength="2000" placeholder="Notiz" value="<?= h($task['note'] ?? '') ?>">
                            </label>
                            <span class="save-state" data-planning-state aria-live="polite"></span>
                            <button class="icon-button" type="submit" form="delete-task-<?= (int) $task['id'] ?>" aria-label="Aufgabe löschen">×</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="planning-add">
                    <input type="text" name="title" maxlength="190" placeholder="Neue Aufgabe" form="add-task-<?= (int) $phase['id'] ?>" required>
                    <button class="button button-secondary" type="submit" form="add-task-<?= (int) $phase['id'] ?>">Hinzufügen</button>
                </div>
            </fieldset>
        <?php endforeach; ?>
    </div>

</form>

<template data-planning-task-template>
    <div class="planning-task status-todo" data-planning-task="__id__">
        <span class="planning-task-sort-grip" data-planning-task-handle title="Aufgabe zum Sortieren ziehen"><span class="sr-only">Aufgabe zum Sortieren ziehen</span></span>
        <span class="planning-status-badge" data-planning-status-label>Offen</span>
        <label class="field planning-task-title">
            <span class="sr-only">Aufgabe</span>
            <input type="text" name="tasks[__id__][title]" maxlength="190" value="" required>
        </label>
        <label class="field planning-task-status">
            <span class="sr-only">Status</span>
            <select name="tasks[__id__][status]">
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= h($value) ?>"<?= $value === 'todo' ? ' selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field planning-task-note">
            <span class="sr-only">Notiz</span>
            <input type="text" name="tasks[__id__][note]" maxlength="2000" placeholder="Notiz" value="">
        </label>
        <span class="save-state" data-planning-state aria-live="polite"></span>
        <button class="icon-button" type="submit" form="delete-task-__id__" aria-label="Aufgabe löschen">×</button>
    </div>
</template>

<?php foreach ($phases as $phase): ?>
    <form id="add-task-<?= (int) $phase['id'] ?>" action="/brautpaar/planung/aufgabe/neu" method="post" hidden>
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <input type="hidden" name="phase_id" value="<?= (int) $phase['id'] ?>">
    </form>
    <form id="delete-phase-<?= (int) $phase['id'] ?>" action="/brautpaar/planung/abschnitt/loeschen" method="post" hidden
          data-confirm="„<?= h($phase['title']) ?>“ wirklich löschen? Alle Aufgaben dieses Abschnitts werden mitgelöscht.">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <input type="hidden" name="phase_id" value="<?= (int) $phase['id'] ?>">
    </form>
    <?php foreach ($phase['tasks'] as $task): ?>
        <form id="delete-task-<?= (int) $task['id'] ?>" action="/brautpaar/planung/aufgabe/loeschen" method="post" hidden
              data-confirm="Aufgabe „<?= h($task['title']) ?>“ wirklich löschen?">
            <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
            <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
        </form>
    <?php endforeach; ?>
<?php endforeach; ?>

<template data-planning-delete-template>
    <form id="delete-task-__id__" action="/brautpaar/planung/aufgabe/loeschen" method="post" hidden
          data-confirm="Aufgabe wirklich löschen?">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <input type="hidden" name="task_id" value="__id__">
    </form>
</template>
<?php endif; ?>
