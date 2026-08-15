<section class="wall-stage" data-wall-stage>
    <header><p><?= h(setting('site_name', '')) ?></p><h1>Worte von unseren Lieblingsmenschen</h1></header>
    <?php foreach ($messages as $index => $message): ?>
        <article class="wall-slide <?= $index === 0 ? 'is-active' : '' ?>" data-wall-slide>
            <blockquote><?= nl2br(h($message['message'])) ?></blockquote>
            <footer>— <?= h($message['display_name']) ?></footer>
        </article>
    <?php endforeach; ?>
    <?php if (!$messages): ?><article class="wall-slide is-active"><blockquote>Keine sichtbaren Nachrichten vorhanden.</blockquote></article><?php endif; ?>
    <div class="stage-controls">
        <button class="button button-secondary" type="button" data-wall-prev>Zurück</button>
        <span data-wall-position>1 / <?= max(1, count($messages)) ?></span>
        <button class="button button-primary" type="button" data-wall-next>Weiter</button>
        <button class="link-button" type="button" data-fullscreen>Vollbild</button>
        <a class="link-button" href="/brautpaar/pinnwand">Schliessen</a>
    </div>
</section>
