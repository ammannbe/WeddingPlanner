<section class="status-page watercolor-card reveal-up">
    <p class="eyebrow">Hoppla</p>
    <h1><?= h($heading) ?></h1>
    <p><?= h($message) ?></p>
    <a class="button button-secondary" href="<?= Auth::isAdmin() ? '/brautpaar/dashboard' : (Auth::guestGroup() ? '/willkommen' : '/') ?>">Zurück zur Übersicht</a>
</section>
