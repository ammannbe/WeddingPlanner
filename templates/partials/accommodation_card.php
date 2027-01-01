<?php
/**
 * Hotel info card with price dialog. Self-contained so it can be shown on the
 * RSVP form as well as after submitting and after the RSVP deadline.
 */
$accommodationLocation = trim((string) setting('accommodation_location', ''));
if (setting('accommodation_enabled', '0') !== '1' || $accommodationLocation === '') {
    return;
}
$accommodationClosesAt = setting_datetime('accommodation_closes_at');
$accommodationUrl = trim((string) setting('accommodation_url', ''));
$accommodationPrices = accommodation_price_rows();
$accommodationPricesNote = trim((string) setting('accommodation_prices_note', ''));
?>
<section class="person-card accommodation-card reveal-up">
    <h2>Übernachtung im <?= h($accommodationLocation) ?></h2>
    <?php if ($accommodationClosesAt !== null): ?>
        <p class="accommodation-deadline">Anmeldeschluss: <strong><?= h(format_event_date($accommodationClosesAt)) ?></strong></p>
    <?php endif; ?>
    <p><?= h(you('Falls ihr eine Übernachtungsmöglichkeit sucht, besteht die Möglichkeit, direkt beim Hotel ein Zimmer zu buchen. Nennt bei der Buchung unsere Hochzeit.', 'Falls du eine Übernachtungsmöglichkeit suchst, besteht die Möglichkeit, direkt beim Hotel ein Zimmer zu buchen. Nenne bei der Buchung unsere Hochzeit.')) ?></p>
    <div class="accommodation-actions">
        <?php if ($accommodationPrices): ?>
            <button class="button button-secondary" type="button" data-dialog-open="price-dialog">Preise anzeigen</button>
        <?php endif; ?>
        <?php if ($accommodationUrl !== ''): ?>
            <a class="button button-secondary" href="<?= h($accommodationUrl) ?>" target="_blank" rel="noopener noreferrer">Zum Hotel</a>
        <?php endif; ?>
    </div>
</section>

<?php if ($accommodationPrices): ?>
    <dialog class="price-dialog" id="price-dialog" aria-labelledby="price-dialog-title">
        <h2 id="price-dialog-title">Preise <?= h($accommodationLocation) ?></h2>
        <table class="price-table">
            <tbody>
                <?php foreach ($accommodationPrices as $row): ?>
                    <tr><th scope="row"><?= h($row['name']) ?></th><td><?= h($row['price']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($accommodationPricesNote !== ''): ?><p class="price-note"><?= nl2br(h($accommodationPricesNote)) ?></p><?php endif; ?>
        <button class="button button-primary" type="button" data-dialog-close>Schliessen</button>
    </dialog>
<?php endif; ?>
