<section class="status-page watercolor-card reveal-up">
    <p class="eyebrow">Anmeldeschluss</p>
    <h1>Die Online-Anmeldung ist geschlossen.</h1>
    <p>Bitte wendet euch für eine Rückmeldung oder Änderung direkt an den Tafelmajor.</p>
    <?php if (setting('change_contact', '') !== ''): ?><a class="button button-primary" href="mailto:<?= h(setting('change_contact')) ?>"><?= h(setting('change_contact')) ?></a><?php endif; ?>
</section>
