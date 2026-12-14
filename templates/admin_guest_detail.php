<section class="page-heading reveal-up">
    <p class="eyebrow"><a class="text-link" href="/brautpaar/gaeste">← Gäste</a></p>
    <h1><?= h($group['display_name']) ?></h1>
</section>

<?php if ($hasRsvp): ?>
    <p class="notice-inline reveal-up">Dieser Haushalt hat bereits geantwortet. Personen zu entfernen löscht auch deren Antwort.</p>
<?php endif; ?>

<form class="stacked-form reveal-up" data-repeatable="members" action="/brautpaar/gaeste/aendern" method="post" data-autosave data-autosave-structure<?= $hasRsvp ? ' data-autosave-confirm-remove="Person wirklich entfernen? Ihre Antwort wird ebenfalls gelöscht."' : '' ?>>
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">

    <label class="field">
        <span class="field-label">Bezeichnung des Haushalts</span>
        <input type="text" name="display_name" maxlength="190" value="<?= h($group['display_name']) ?>" required>
        <span class="field-hint">Ändert auch den Anmeldenamen auf der Einladung.</span>
    </label>

    <span class="field-label">Personen</span>
    <div class="person-rows" data-repeatable-list>
        <?php foreach ($members as $member): ?>
            <div class="person-row" data-repeatable-row>
                <input type="text" name="members[<?= (int) $member['id'] ?>][display_name]" maxlength="190" value="<?= h($member['display_name']) ?>" required>
                <label class="role-toggle"><input type="checkbox" name="members[<?= (int) $member['id'] ?>][is_child]" value="1"<?= (int) $member['is_child'] === 1 ? ' checked' : '' ?>> Kind</label>
                <label class="role-toggle"><input type="checkbox" name="members[<?= (int) $member['id'] ?>][is_toastmaster]" value="1"<?= (int) $member['is_toastmaster'] === 1 ? ' checked' : '' ?>> Tafelmajor</label>
                <label class="role-toggle"><input type="checkbox" name="members[<?= (int) $member['id'] ?>][is_witness]" value="1"<?= (int) $member['is_witness'] === 1 ? ' checked' : '' ?>> Trauzeuge/-zeugin</label>
                <button class="icon-button" type="button" data-repeatable-remove aria-label="Person entfernen">×</button>
            </div>
        <?php endforeach; ?>
    </div>
    <template data-repeatable-template>
        <div class="person-row" data-repeatable-row>
            <input type="text" name="new_members[__index__][display_name]" maxlength="190" placeholder="Vor- und Nachname">
            <label class="role-toggle"><input type="checkbox" name="new_members[__index__][is_child]" value="1"> Kind</label>
            <label class="role-toggle"><input type="checkbox" name="new_members[__index__][is_toastmaster]" value="1"> Tafelmajor</label>
            <label class="role-toggle"><input type="checkbox" name="new_members[__index__][is_witness]" value="1"> Trauzeuge/-zeugin</label>
            <button class="icon-button" type="button" data-repeatable-remove aria-label="Person entfernen">×</button>
        </div>
    </template>
    <button class="link-button" type="button" data-repeatable-add>+ Weitere Person</button>

    <div class="form-actions">
        <a class="button button-secondary" href="/brautpaar/gaeste">Zurück zur Übersicht</a>
        <span class="save-state autosave-state" data-autosave-state aria-live="polite"></span>
        <button class="link-button danger delete-action" type="submit" form="delete-group">Haushalt löschen</button>
    </div>
</form>

<form id="delete-group" action="/brautpaar/gaeste/loeschen" method="post"
      data-confirm="„<?= h($group['display_name']) ?>“ wirklich löschen? Anmeldung, Menüwünsche, Allergene, reservierte Wünsche und der Pinnwandbeitrag dieses Haushalts werden unwiderruflich gelöscht.">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
</form>
