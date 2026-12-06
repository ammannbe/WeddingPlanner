<section class="install-card reveal-up" data-install hidden aria-labelledby="install-title">
    <span class="card-icon"><?= icon('download') ?></span>
    <h2 id="install-title">Als App speichern</h2>
    <p><?= h(you('Speichert die Seite als App auf eurem Startbildschirm.', 'Speichere die Seite als App auf deinem Startbildschirm.')) ?></p>
    <button class="button button-primary" type="button" data-install-button hidden>App installieren</button>
    <p class="install-hint" data-install-ios hidden><?= h(you('Tippt in Safari auf «Teilen» und wählt «Zum Home-Bildschirm».', 'Tippe in Safari auf «Teilen» und wähle «Zum Home-Bildschirm».')) ?></p>
    <p class="install-hint" data-install-other hidden>Im Browser-Menü «App installieren» wählen.</p>
</section>
