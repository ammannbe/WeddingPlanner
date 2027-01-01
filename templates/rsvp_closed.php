<section class="status-page watercolor-card reveal-up">
    <p class="eyebrow">Anmeldeschluss</p>
    <h1>Die Online-Anmeldung ist geschlossen.</h1>
    <p><?= h(you('Für eine Rückmeldung oder Änderung meldet euch bitte direkt beim Tafelmajor.', 'Für eine Rückmeldung oder Änderung melde dich bitte direkt beim Tafelmajor.')) ?></p>
</section>

<div class="accommodation-aside">
    <?php require APP_ROOT . '/templates/partials/accommodation_card.php'; ?>
</div>

<?php $contactSections = ['toastmaster']; require APP_ROOT . '/templates/partials/contact_notice.php'; ?>
