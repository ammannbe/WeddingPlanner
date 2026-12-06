<?php
/** @var string $pushAudience 'guest' oder 'couple' */
$pushAudience = $pushAudience ?? 'guest';
$isToastmaster = $pushAudience === 'guest' && (int) (Auth::guestGroup()['is_toastmaster'] ?? 0) === 1;
if (!WebPush::isConfigured()) {
    return;
}
?>
<section class="install-card push-card reveal-up" data-push data-push-key="<?= h(WebPush::publicKey()) ?>" hidden aria-labelledby="push-title">
    <span class="card-icon"><?= icon('bell') ?></span>
    <h2 id="push-title">Benachrichtigungen</h2>
    <?php if ($pushAudience === 'couple'): ?>
        <p>Meldungen bei neuen Anmeldungen, Wunsch-Beiträgen und geöffneter Pinnwand.</p>
    <?php else: ?>
        <p><?= h(you('Wir erinnern euch an wichtige Termine.', 'Wir erinnern dich an wichtige Termine.')) ?></p>
    <?php endif; ?>
    <p class="install-hint" data-push-note hidden></p>
    <?php if ($isToastmaster): ?>
        <label class="checkbox-row push-option" data-push-rsvp hidden><input type="checkbox"><span>Auch neue Anmeldungen melden</span></label>
    <?php endif; ?>
    <button class="button button-primary" type="button" data-push-toggle hidden>Benachrichtigungen aktivieren</button>
    <?php if ($pushAudience === 'couple'): ?>
        <button class="button button-secondary" type="button" data-push-test hidden>Testmeldung senden</button>
    <?php endif; ?>
</section>
