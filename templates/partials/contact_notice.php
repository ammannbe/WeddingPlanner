<section class="notice-card reveal-up">
    <h2>Noch Fragen?</h2>
    <p><?= h(you('Wenn sich bei euch etwas ändert, zum Beispiel bei der Anmeldung, dem Menüwunsch oder den Allergien, meldet euch bitte direkt bei uns.', 'Wenn sich bei dir etwas ändert, zum Beispiel bei der Anmeldung, dem Menüwunsch oder den Allergien, melde dich bitte direkt bei uns.')) ?></p>
    <?php if (setting('change_contact', '') !== ''): ?><a class="button button-secondary" href="mailto:<?= h(setting('change_contact')) ?>"><?= h(setting('change_contact')) ?></a><?php endif; ?>
</section>
