<section class="page-heading reveal-up">
    <h1>Hochzeitsmenü vorbereiten</h1>
    <?php if (setting_datetime('menu_release_at') !== null): ?><p>Für Gäste wird alles erst am <?= h(format_event_date(setting_datetime('menu_release_at'), true)) ?> sichtbar.</p><?php endif; ?>
</section>

<form class="stack-form reveal-up" action="/brautpaar/menu/text" method="post" data-autosave>
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <label>Menütext für die Website
        <textarea name="menu_text" rows="14" maxlength="10000" placeholder="Apéro&#10;&#10;Vorspeise …&#10;&#10;Hauptgang …&#10;&#10;Dessert …"><?= h($menuText) ?></textarea>
    </label>
    <span class="save-state autosave-state" data-autosave-state aria-live="polite"></span>
</form>

<form class="stack-form reveal-up" action="/brautpaar/menu/pdf" method="post" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
    <label>PDF-Menü (maximal 10 MB)<input type="file" name="menu_pdf" accept="application/pdf,.pdf" required></label>
    <button class="button button-secondary" type="submit">PDF hochladen</button>
    <?php if ($hasPdf): ?><p><a class="text-link" href="/brautpaar/menu.pdf">Aktuelles PDF öffnen →</a></p><?php endif; ?>
</form>
