<section class="install-card reveal-up" data-install hidden aria-labelledby="install-title">
    <span class="card-icon"><?= icon('download') ?></span>
    <h2 id="install-title">Als App speichern</h2>
    <p><?= h(you('Speichert die Seite als App auf eurem Startbildschirm. So ist sie mit einem Tipp erreichbar und die bereits besuchten Seiten lassen sich auch ohne Internet lesen.', 'Speichere die Seite als App auf deinem Startbildschirm. So ist sie mit einem Tipp erreichbar und die bereits besuchten Seiten lassen sich auch ohne Internet lesen.')) ?></p>
    <button class="button button-primary" type="button" data-install-button hidden>App installieren</button>
    <ol class="install-steps" data-install-ios hidden>
        <li><?= h(you('Tippt in Safari unten auf «Teilen».', 'Tippe in Safari unten auf «Teilen».')) ?></li>
        <li><?= h(you('Wählt «Zum Home-Bildschirm».', 'Wähle «Zum Home-Bildschirm».')) ?></li>
        <li><?= h(you('Bestätigt mit «Hinzufügen».', 'Bestätige mit «Hinzufügen».')) ?></li>
    </ol>
    <p class="install-hint" data-install-other hidden><?= h(you('Öffnet das Browser-Menü und wählt «App installieren» oder «Zum Startbildschirm hinzufügen».', 'Öffne das Browser-Menü und wähle «App installieren» oder «Zum Startbildschirm hinzufügen».')) ?></p>
</section>
