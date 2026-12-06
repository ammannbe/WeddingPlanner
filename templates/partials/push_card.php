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
        <p>Du bekommst eine Meldung, wenn sich jemand anmeldet oder zu einem Wunsch beiträgt und wenn die Pinnwand geöffnet ist. Das gilt für dieses Gerät.</p>
    <?php else: ?>
        <p><?= h(you('Wir erinnern euch rechtzeitig: einen Monat und eine Woche vor der Hochzeit, wenn die Schnappschüsse freigeschaltet und das Hochzeitsmenü online sind und kurz vor dem Anmeldeschluss, falls ihr euch noch nicht angemeldet habt. Das gilt für dieses Gerät.', 'Wir erinnern dich rechtzeitig: einen Monat und eine Woche vor der Hochzeit, wenn die Schnappschüsse freigeschaltet und das Hochzeitsmenü online sind und kurz vor dem Anmeldeschluss, falls du dich noch nicht angemeldet hast. Das gilt für dieses Gerät.')) ?></p>
    <?php endif; ?>
    <p class="install-hint" data-push-note hidden></p>
    <?php if ($isToastmaster): ?>
        <label class="checkbox-row push-option" data-push-rsvp hidden><input type="checkbox"><span>Als Tafelmajor auch über neue Anmeldungen informieren</span></label>
    <?php endif; ?>
    <button class="button button-primary" type="button" data-push-toggle hidden>Benachrichtigungen aktivieren</button>
    <?php if ($pushAudience === 'couple'): ?>
        <button class="button button-secondary" type="button" data-push-test hidden>Testmeldung senden</button>
    <?php endif; ?>
</section>
