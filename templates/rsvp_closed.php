<section class="status-page watercolor-card reveal-up">
    <p class="eyebrow">Anmeldeschluss</p>
    <h1>Die Online-Anmeldung ist geschlossen.</h1>
    <p><?= h(you('Für eine Rückmeldung oder Änderung meldet euch bitte direkt bei uns.', 'Für eine Rückmeldung oder Änderung melde dich bitte direkt bei uns.')) ?></p>
    <?php if (setting('change_contact', '') !== ''): ?><a class="button button-primary" href="mailto:<?= h(setting('change_contact')) ?>"><?= h(setting('change_contact')) ?></a><?php endif; ?>
</section>
