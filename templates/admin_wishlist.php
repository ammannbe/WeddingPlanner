<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Wunschliste</h1>
</section>

<form class="inline-admin-form reveal-up" action="/brautpaar/wunschliste/neu" method="post">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <label>Titel<input type="text" name="title" maxlength="190" required></label>
    <label>Beschreibung<textarea name="description" rows="3" maxlength="2000"></textarea></label>
    <label>Maximale Anzahl Reservationen <span class="optional">(leer = unbegrenzt)</span><input type="number" name="reservation_limit" min="1" max="65535" inputmode="numeric"></label>
    <button class="button button-primary" type="submit">Wunsch hinzufügen</button>
</form>

<section class="admin-list card-grid reveal-group">
    <?php foreach ($items as $item): ?>
        <article>
            <div class="admin-wish-content"><h2><?= h($item['title']) ?></h2><p><?= $item['description'] ? nl2br(h($item['description'])) : 'Keine Beschreibung' ?></p>
                <p class="reservation-capacity"><?= (int) $item['reservation_count'] ?> Reservation<?= (int) $item['reservation_count'] === 1 ? '' : 'en' ?> · <?= $item['reservation_limit'] === null ? 'unbegrenzt' : 'maximal ' . (int) $item['reservation_limit'] ?></p>
                <?php foreach ($item['reservations'] as $reservation): ?>
                    <p class="reservation-label">Reserviert von <?= h($reservation['display_name']) ?> am <?= h($reservation['reserved_at']) ?></p>
                <?php endforeach; ?>
            </div>
            <div class="admin-wish-actions">
                <form action="/brautpaar/wunschliste/anzahl" method="post">
                    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                    <label>Maximale Anzahl <span class="optional">(leer = unbegrenzt)</span><input type="number" name="reservation_limit" min="1" max="65535" inputmode="numeric" value="<?= $item['reservation_limit'] !== null ? (int) $item['reservation_limit'] : '' ?>"></label>
                    <button class="button button-primary" type="submit">Anzahl speichern</button>
                </form>
                <form action="/brautpaar/wunschliste/status" method="post">
                    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                    <input type="hidden" name="active" value="<?= $item['active'] ? '0' : '1' ?>">
                    <button class="button button-secondary" type="submit"><?= $item['active'] ? 'Ausblenden' : 'Einblenden' ?></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$items): ?><article><p>Noch keine Wünsche erfasst.</p></article><?php endif; ?>
</section>
