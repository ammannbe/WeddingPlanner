<section class="page-heading reveal-up">
    <p class="eyebrow">Endlich geöffnet</p>
    <h1>Eure Pinnwand</h1>
    <p><a class="button button-primary" href="/brautpaar/pinnwand/vollbild">Vollbildansicht starten</a> <a class="button button-secondary" href="/brautpaar/pinnwand.csv">CSV exportieren</a></p>
</section>

<section class="message-grid reveal-group">
    <?php foreach ($messages as $message): ?>
        <article class="message-card <?= $message['hidden'] ? 'is-hidden' : '' ?>">
            <blockquote><?= nl2br(h($message['message'])) ?></blockquote>
            <footer>— <?= h($message['display_name']) ?></footer>
            <form action="/brautpaar/pinnwand/status" method="post">
                <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                <input type="hidden" name="message_id" value="<?= (int) $message['id'] ?>">
                <input type="hidden" name="hidden" value="<?= $message['hidden'] ? '0' : '1' ?>">
                <button type="submit" class="link-button"><?= $message['hidden'] ? 'Einblenden' : 'Ausblenden' ?></button>
            </form>
        </article>
    <?php endforeach; ?>
    <?php if (!$messages): ?><article class="empty-card"><p>Es wurden keine Nachrichten hinterlassen.</p></article><?php endif; ?>
</section>
