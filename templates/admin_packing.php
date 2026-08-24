<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $groups */
/** @var array{total:int, packed:int} $counts */
?>
<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Packliste</h1>
    <p><span data-packing-packed><?= (int) $counts['packed'] ?></span> von <span data-packing-total><?= (int) $counts['total'] ?></span> Einträgen gepackt</p>
</section>

<details class="disclosure reveal-up"<?= $groups ? '' : ' open' ?>>
    <summary>Gruppe hinzufügen</summary>
    <form class="stacked-form" action="/brautpaar/packliste/gruppe/neu" method="post">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <label class="field">
            <span class="field-label">Bezeichnung</span>
            <input type="text" name="title" maxlength="190" placeholder="z. B. Notfalltasche" required>
        </label>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Gruppe anlegen</button>
        </div>
    </form>
</details>

<?php if (!$groups): ?>
    <p class="empty-hint reveal-up">Noch keine Gruppen erfasst. Legt zuerst eine Gruppe an.</p>
<?php else: ?>
<form class="settings-form reveal-up" data-save-form data-packing-list action="/brautpaar/packliste/speichern" method="post">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <?php foreach ($groups as $group): ?>
        <fieldset class="settings-group packing-group" data-packing-group="<?= (int) $group['id'] ?>">
            <legend data-packing-group-legend><?= h($group['title']) ?></legend>

            <div class="planning-phase-head">
                <label class="field planning-phase-title">
                    <span class="sr-only">Bezeichnung der Gruppe</span>
                    <input type="text" name="groups[<?= (int) $group['id'] ?>][title]" maxlength="190" value="<?= h($group['title']) ?>" required>
                </label>
                <span class="save-state" data-packing-state aria-live="polite"></span>
                <button class="link-button danger" type="submit" form="delete-packing-group-<?= (int) $group['id'] ?>">Löschen</button>
            </div>

            <?php if (!$group['items']): ?>
                <p class="empty-hint">Noch keine Einträge in dieser Gruppe.</p>
            <?php endif; ?>

            <?php foreach ($group['items'] as $item): ?>
                <div class="packing-item<?= (int) $item['packed'] === 1 ? ' is-packed' : '' ?>" data-packing-item="<?= (int) $item['id'] ?>">
                    <label class="checkbox-row packing-item-check">
                        <input type="checkbox" name="items[<?= (int) $item['id'] ?>][packed]" value="1"<?= (int) $item['packed'] === 1 ? ' checked' : '' ?>>
                        <span class="sr-only">„<?= h($item['title']) ?>“ als gepackt markieren</span>
                    </label>
                    <label class="field packing-item-title">
                        <span class="sr-only">Eintrag</span>
                        <input type="text" name="items[<?= (int) $item['id'] ?>][title]" maxlength="190" value="<?= h($item['title']) ?>" required>
                    </label>
                    <span class="save-state" data-packing-state aria-live="polite"></span>
                    <button class="icon-button" type="submit" form="delete-packing-item-<?= (int) $item['id'] ?>" aria-label="Eintrag löschen">×</button>
                </div>
            <?php endforeach; ?>

            <div class="planning-add">
                <input type="text" name="title" maxlength="190" placeholder="Neuer Eintrag" form="add-packing-item-<?= (int) $group['id'] ?>" required>
                <button class="button button-secondary" type="submit" form="add-packing-item-<?= (int) $group['id'] ?>">Hinzufügen</button>
            </div>
        </fieldset>
    <?php endforeach; ?>

    <div class="form-actions">
        <button class="button button-primary" type="submit">Packliste speichern</button>
    </div>
</form>

<?php foreach ($groups as $group): ?>
    <form id="add-packing-item-<?= (int) $group['id'] ?>" action="/brautpaar/packliste/eintrag/neu" method="post" hidden>
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
    </form>
    <form id="delete-packing-group-<?= (int) $group['id'] ?>" action="/brautpaar/packliste/gruppe/loeschen" method="post" hidden
          data-confirm="„<?= h($group['title']) ?>“ wirklich löschen? Alle Einträge dieser Gruppe werden mitgelöscht.">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
    </form>
    <?php foreach ($group['items'] as $item): ?>
        <form id="delete-packing-item-<?= (int) $item['id'] ?>" action="/brautpaar/packliste/eintrag/loeschen" method="post" hidden
              data-confirm="Eintrag „<?= h($item['title']) ?>“ wirklich löschen?">
            <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
        </form>
    <?php endforeach; ?>
<?php endforeach; ?>
<?php endif; ?>
