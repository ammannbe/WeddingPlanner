<section class="page-heading reveal-up">
    <h1>Gäste</h1>
    <p><?= count($groups) ?> Haushalt<?= count($groups) === 1 ? '' : 'e' ?> · <?= (int) $adultTotal ?> Erwachsene<?php if ((int) $childTotal > 0): ?> · <?= (int) $childTotal ?> Kind<?= (int) $childTotal === 1 ? '' : 'er' ?><?php endif; ?></p>
</section>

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

<div class="card-grid reveal-group">
    <?php foreach ($groups as $group): ?>
        <article class="guest-card<?= $group['active'] ? '' : ' is-inactive' ?>">
            <header>
                <button class="guest-title copy-value" type="button" data-copy="<?= h($group['normalized_login']) ?>" title="Anmeldename kopieren">
                    <h2><?= h($group['display_name']) ?></h2>
                    <span>Kopieren</span>
                </button>
                <span class="badge <?= (int) $group['has_rsvp'] > 0 ? 'badge-success' : 'badge-muted' ?>"><?= (int) $group['has_rsvp'] > 0 ? 'Angemeldet' : 'Offen' ?></span>
            </header>
            <p class="guest-members"><?= trim((string) ($group['member_names'] ?? '')) !== '' ? h((string) $group['member_names']) : 'Noch keine Personen' ?></p>
            <p class="guest-counts"><?= (int) $group['adult_count'] ?> Erwachsene<?php if ((int) $group['child_count'] > 0): ?> · <?= (int) $group['child_count'] ?> Kind<?= (int) $group['child_count'] === 1 ? '' : 'er' ?><?php endif; ?></p>
            <?php if ((int) $group['toastmaster_count'] > 0 || (int) $group['witness_count'] > 0): ?>
                <p class="role-badges">
                    <?php if ((int) $group['toastmaster_count'] > 0): ?><span class="badge badge-role">Tafelmajor</span><?php endif; ?>
                    <?php if ((int) $group['witness_count'] > 0): ?><span class="badge badge-role">Trauzeuge</span><?php endif; ?>
                </p>
            <?php endif; ?>
            <?php if (!$group['active']): ?><p class="field-hint">Deaktiviert – dieser Haushalt kann sich nicht anmelden.</p><?php endif; ?>
            <footer>
                <a class="button button-secondary" href="/brautpaar/gaeste/<?= (int) $group['id'] ?>">Bearbeiten</a>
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
                    <button class="link-button" type="submit"><?= $group['active'] ? 'Deaktivieren' : 'Aktivieren' ?></button>
                </form>
            </footer>
        </article>
    <?php endforeach; ?>
</div>
<?php if (!$groups): ?><p class="empty-hint reveal-up">Noch keine Haushalte erfasst.</p><?php endif; ?>
