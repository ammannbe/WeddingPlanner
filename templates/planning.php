<?php

declare(strict_types=1);

$statuses = Planning::statuses();
?>
<section class="page-heading reveal-up">
    <p class="eyebrow">Für Tafelmajor und Trauzeugen</p>
    <h1>Planung</h1>
    <p>Haltet fest, was erledigt ist und was noch besprochen werden muss.</p>
</section>

<?php if (trim($notes) !== ''): ?>
    <section class="notice-card reveal-up">
        <h2>Notizen</h2>
        <p><?= nl2br(h($notes)) ?></p>
    </section>
<?php endif; ?>

<?php if (!$phases): ?>
    <p class="empty-hint reveal-up">Es sind noch keine Aufgaben erfasst.</p>
<?php else: ?>
    <form class="settings-form reveal-up" action="/planung" method="post">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <?php foreach ($phases as $phase): ?>
            <fieldset class="settings-group planning-phase">
                <legend><?= h($phase['title']) ?></legend>
                <?php if (!$phase['tasks']): ?>
                    <p class="empty-hint">Noch keine Aufgaben in diesem Abschnitt.</p>
                <?php endif; ?>
                <?php foreach ($phase['tasks'] as $task): ?>
                    <div class="planning-task status-<?= h($task['status']) ?>">
                        <p class="planning-task-name"><?= h($task['title']) ?></p>
                        <label class="field planning-task-status">
                            <span class="sr-only">Status für <?= h($task['title']) ?></span>
                            <select name="tasks[<?= (int) $task['id'] ?>][status]">
                                <?php foreach ($statuses as $value => $label): ?>
                                    <option value="<?= h($value) ?>"<?= $task['status'] === $value ? ' selected' : '' ?>><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field planning-task-note">
                            <span class="sr-only">Notiz für <?= h($task['title']) ?></span>
                            <input type="text" name="tasks[<?= (int) $task['id'] ?>][note]" maxlength="2000" placeholder="Notiz" value="<?= h($task['note'] ?? '') ?>">
                        </label>
                    </div>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Änderungen speichern</button>
        </div>
    </form>
<?php endif; ?>
