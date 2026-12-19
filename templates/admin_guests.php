<section class="page-heading reveal-up">
    <h1>Gäste</h1>
    <p><?= count($groups) ?> Haushalt<?= count($groups) === 1 ? '' : 'e' ?> · <?= (int) $adultTotal ?> Erwachsene<?php if ((int) $childTotal > 0): ?> · <?= (int) $childTotal ?> Kind<?= (int) $childTotal === 1 ? '' : 'er' ?><?php endif; ?></p>
</section>

<?php
$activeGroups = array_values(array_filter($groups, static fn (array $group): bool => (int) $group['active'] === 1));
?>
<?php if ($activeGroups): ?>
<section class="guest-progress reveal-up" data-guest-progress aria-label="Fortschritt">
    <?php foreach (guest_checklist() as $field => $label): ?>
        <?php $done = count(array_filter($activeGroups, static fn (array $group): bool => (int) $group[$field] === 1)); ?>
        <div class="guest-progress-item" data-guest-progress-item="<?= h($field) ?>" data-total="<?= count($activeGroups) ?>">
            <span class="guest-progress-label"><?= h($label) ?></span>
            <strong data-guest-progress-count><?= $done ?> von <?= count($activeGroups) ?></strong>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<details class="disclosure reveal-up"<?= $groups ? '' : ' open' ?>>
    <summary>Neuen Haushalt anlegen</summary>
    <form class="stacked-form" data-repeatable="new-guests" data-repeatable-min="1" action="/brautpaar/gaeste/neu" method="post">
        <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
        <label class="field">
            <span class="field-label">Bezeichnung des Haushalts</span>
            <input type="text" name="display_name" maxlength="190" required>
            <span class="field-hint">Genau so, wie sie auf der Einladung steht. Damit meldet sich der Haushalt an.</span>
        </label>

        <span class="field-label">Personen</span>
        <div class="person-rows" data-repeatable-list>
            <div class="person-row" data-repeatable-row>
                <input type="text" name="guests[0][display_name]" maxlength="190" placeholder="Vor- und Nachname" required>
                <label class="role-toggle"><input type="checkbox" name="guests[0][is_child]" value="1"> Kind</label>
                <label class="role-toggle"><input type="checkbox" name="guests[0][is_toastmaster]" value="1"> Tafelmajor</label>
                <label class="role-toggle"><input type="checkbox" name="guests[0][is_witness]" value="1"> Trauzeuge/-zeugin</label>
                <button class="icon-button" type="button" data-repeatable-remove aria-label="Person entfernen">×</button>
            </div>
        </div>
        <template data-repeatable-template>
            <div class="person-row" data-repeatable-row>
                <input type="text" name="guests[__index__][display_name]" maxlength="190" placeholder="Vor- und Nachname">
                <label class="role-toggle"><input type="checkbox" name="guests[__index__][is_child]" value="1"> Kind</label>
                <label class="role-toggle"><input type="checkbox" name="guests[__index__][is_toastmaster]" value="1"> Tafelmajor</label>
                <label class="role-toggle"><input type="checkbox" name="guests[__index__][is_witness]" value="1"> Trauzeuge/-zeugin</label>
                <button class="icon-button" type="button" data-repeatable-remove aria-label="Person entfernen">×</button>
            </div>
        </template>
        <button class="link-button" type="button" data-repeatable-add>+ Weitere Person</button>

        <div class="form-actions">
            <button class="button button-primary" type="submit">Haushalt anlegen</button>
        </div>
    </form>
</details>

<div class="guest-list reveal-group" data-guest-checks-root>
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <?php if ($groups): ?>
    <div class="guest-list-head" aria-hidden="true">
        <span>Haushalt</span>
        <span>Personen</span>
        <span>Status</span>
        <span class="guest-list-check">Einladung</span>
        <span class="guest-list-check">Namens&shy;karte</span>
        <span class="guest-list-check">Dankes&shy;karte</span>
        <span></span>
    </div>
    <?php endif; ?>
    <?php foreach ($groups as $group): ?>
        <article class="guest-row<?= $group['active'] ? '' : ' is-inactive' ?>">
            <div class="guest-main">
                <button class="guest-title copy-value" type="button" data-copy="<?= h($group['normalized_login']) ?>" title="Anmeldename kopieren">
                    <h2><?= h($group['display_name']) ?></h2>
                    <span>Kopieren</span>
                </button>
                <p class="guest-members"><?= trim((string) ($group['member_names'] ?? '')) !== '' ? h((string) $group['member_names']) : 'Noch keine Personen' ?></p>
                <?php if (!$group['active']): ?><p class="field-hint">Deaktiviert – kann sich nicht anmelden.</p><?php endif; ?>
            </div>
            <div class="guest-people">
                <p class="guest-counts"><?= (int) $group['adult_count'] ?> Erwachsene<?php if ((int) $group['child_count'] > 0): ?> · <?= (int) $group['child_count'] ?> Kind<?= (int) $group['child_count'] === 1 ? '' : 'er' ?><?php endif; ?></p>
                <?php if ((int) $group['toastmaster_count'] > 0 || (int) $group['witness_count'] > 0): ?>
                    <p class="role-badges">
                        <?php if ((int) $group['toastmaster_count'] > 0): ?><span class="badge badge-role">Tafelmajor</span><?php endif; ?>
                        <?php if ((int) $group['witness_count'] > 0): ?><span class="badge badge-role">Trauzeuge</span><?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="guest-status"><span class="badge <?= (int) $group['has_rsvp'] > 0 ? 'badge-success' : 'badge-muted' ?>"><?= (int) $group['has_rsvp'] > 0 ? 'Angemeldet' : 'Offen' ?></span></div>
            <fieldset class="guest-checks" data-group-id="<?= (int) $group['id'] ?>">
                <legend class="sr-only">Erledigt für <?= h($group['display_name']) ?></legend>
                <?php foreach (guest_checklist() as $field => $label): ?>
                    <label class="guest-check"><input type="checkbox" data-guest-check="<?= h($field) ?>"<?= (int) $group[$field] === 1 ? ' checked' : '' ?>><span class="guest-check-label"><?= h($label) ?></span></label>
                <?php endforeach; ?>
                <span class="save-state" data-guest-check-state aria-live="polite"></span>
            </fieldset>
            <div class="guest-actions">
                <a class="button button-secondary" href="/brautpaar/gaeste/<?= (int) $group['id'] ?>">Bearbeiten</a>
                <details class="action-menu" data-action-menu>
                    <summary aria-label="Weitere Aktionen für <?= h($group['display_name']) ?>"><span class="action-menu-dots" aria-hidden="true"></span></summary>
                    <div class="action-menu-list">
                        <?php if ($group['active']): ?>
                            <button class="link-button" type="button" data-copy="<?= h(guest_login_url((int) $group['id'], (string) $group['normalized_login'])) ?>" title="Persönlichen Login-Link in die Zwischenablage kopieren"><span>Login-Link kopieren</span></button>
                            <form action="/brautpaar/gaeste/ansehen" method="post">
                                <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                                <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
                                <button class="link-button" type="submit">Als Gast anmelden</button>
                            </form>
                        <?php endif; ?>
                        <form action="/brautpaar/gaeste/status" method="post">
                            <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                            <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
                            <input type="hidden" name="active" value="<?= $group['active'] ? '0' : '1' ?>">
                            <button class="link-button<?= $group['active'] ? ' danger' : '' ?>" type="submit"><?= $group['active'] ? 'Deaktivieren' : 'Aktivieren' ?></button>
                        </form>
                    </div>
                </details>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php if (!$groups): ?><p class="empty-hint reveal-up">Noch keine Haushalte erfasst.</p><?php endif; ?>
