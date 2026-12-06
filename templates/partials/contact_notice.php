<?php
$contactSections = $contactSections ?? ['toastmaster', 'couple'];
$toastmasterNames = trim((string) setting('toastmaster_names', ''));
$toastmasterEmail = trim((string) setting('toastmaster_email', ''));
$toastmasterPhone = trim((string) setting('toastmaster_phone', ''));
$coupleEmail = trim((string) setting('change_contact', ''));
$showToastmaster = in_array('toastmaster', $contactSections, true) && ($toastmasterNames !== '' || $toastmasterEmail !== '' || $toastmasterPhone !== '');
$showCouple = in_array('couple', $contactSections, true);
?>
<?php if ($showToastmaster || $showCouple): ?>
<section class="contact-box reveal-up" aria-labelledby="contact-title">
    <h2 id="contact-title">Noch Fragen?</h2>
    <div class="contact-grid">
        <?php if ($showToastmaster): ?>
            <article class="contact-card">
                <h3>Programm, Menü und Allergien</h3>
                <p><?= h(you('Bei Fragen wendet ihr euch an unsere Tafelmajore.', 'Bei Fragen wendest du dich an unsere Tafelmajore.')) ?></p>
                <?php if ($toastmasterNames !== ''): ?><p class="contact-names"><?= h($toastmasterNames) ?></p><?php endif; ?>
                <ul class="contact-links">
                    <?php if ($toastmasterEmail !== ''): ?><li><a href="mailto:<?= h($toastmasterEmail) ?>"><?= h($toastmasterEmail) ?></a></li><?php endif; ?>
                    <?php if ($toastmasterPhone !== ''): ?><li><a href="tel:<?= h(preg_replace('/[^\d+]/', '', $toastmasterPhone)) ?>"><?= h($toastmasterPhone) ?></a></li><?php endif; ?>
                </ul>
            </article>
        <?php endif; ?>
        <?php if ($showCouple): ?>
            <article class="contact-card">
                <h3>An- und Abmeldung</h3>
                <p><?= h(you('Bei Fragen zur An- oder Abmeldung meldet ihr euch direkt bei uns, per E-Mail oder telefonisch.', 'Bei Fragen zur An- oder Abmeldung meldest du dich direkt bei uns, per E-Mail oder telefonisch.')) ?></p>
                <?php if ($coupleEmail !== ''): ?>
                    <ul class="contact-links"><li><a href="mailto:<?= h($coupleEmail) ?>"><?= h($coupleEmail) ?></a></li></ul>
                <?php endif; ?>
            </article>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
