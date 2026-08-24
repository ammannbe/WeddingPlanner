<?php
/** @var string $content */
/** @var string $pageTitle */
/** @var array<int, array{type:string, message:string}> $flashes */
$guestGroup = Auth::guestGroup();
$isAdmin = Auth::isAdmin();
$siteName = trim((string) setting('site_name', 'Hochzeitswebsite')) ?: 'Hochzeitswebsite';
$partnerOne = trim((string) setting('partner_one', ''));
$partnerTwo = trim((string) setting('partner_two', ''));
$eventDate = format_event_date(setting_datetime('wedding_at'));
$fullTitle = $pageTitle !== '' ? $pageTitle . ' · ' . $siteName : $siteName . ($eventDate !== '' ? ' · ' . $eventDate : '');
?>
<!doctype html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f2e9">
    <meta name="description" content="<?= h($siteName . ($eventDate !== '' ? ' · ' . $eventDate : '')) ?>">
    <title><?= h($fullTitle) ?></title>
    <link rel="stylesheet" href="/assets/styles.css?v=1787583920">
    <script src="/assets/app.js?v=1787583920" defer></script>
</head>
<body class="<?= $isAdmin ? 'admin-context' : '' ?>">
<a class="skip-link" href="#main">Zum Inhalt springen</a>

<?php if ($guestGroup || $isAdmin): ?>
    <header class="site-header">
        <a class="wordmark" href="<?= $isAdmin ? '/brautpaar/dashboard' : '/willkommen' ?>" aria-label="<?= h($siteName) ?> – Startseite">
            <span><?= h(partner_initial('partner_one')) ?></span><i>&amp;</i><span><?= h(partner_initial('partner_two')) ?></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="sr-only">Navigation öffnen</span>
            <span></span><span></span><span></span>
        </button>
        <nav id="site-nav" class="site-nav" aria-label="Hauptnavigation">
            <?php if ($guestGroup): ?>
                <a href="/willkommen">Übersicht</a>
                <a href="/infos">Infos</a>
                <a href="/anmeldung">Anmeldung</a>
                <a href="/wunschliste">Wunschliste</a>
                <a href="/pinnwand">Pinnwand</a>
                <a href="/schnappschuesse">Schnappschüsse</a>
                <a href="/menu">Menü</a>
                <?php if ((int) ($guestGroup['is_privileged'] ?? 0) === 1): ?><a href="/planung">Planung</a><?php endif; ?>
            <?php else: ?>
                <a href="/brautpaar/dashboard">Dashboard</a>
                <a href="/brautpaar/anmeldungen">Anmeldungen</a>
                <a href="/brautpaar/gaeste">Gäste</a>
                <a href="/brautpaar/programm">Programm</a>
                <a href="/brautpaar/planung">Planung</a>
                <a href="/brautpaar/packliste">Packliste</a>
                <a href="/brautpaar/budget">Budget</a>
                <a href="/brautpaar/wunschliste">Wunschliste</a>
                <a href="/brautpaar/pinnwand">Pinnwand</a>
                <a href="/brautpaar/menu">Menü</a>
                <a href="/brautpaar/einstellungen">Einstellungen</a>
            <?php endif; ?>
            <form action="/logout" method="post" class="logout-form">
                <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                <button type="submit" class="link-button">Abmelden</button>
            </form>
        </nav>
    </header>
<?php endif; ?>

<main id="main" class="site-main <?= (!$guestGroup && !$isAdmin) ? 'public-main' : '' ?>">
    <?php foreach ($flashes as $flash): ?>
        <div class="flash flash-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<?php if ($guestGroup || $isAdmin): ?>
    <footer class="site-footer">
        <?php if ($partnerOne !== ''): ?><span><?= h($partnerOne) ?></span><?php endif; ?><i>&amp;</i><?php if ($partnerTwo !== ''): ?><span><?= h($partnerTwo) ?></span><?php endif; ?>
        <?php if ($eventDate !== ''): ?><small><?= h($eventDate) ?></small><?php endif; ?>
    </footer>
<?php endif; ?>
</body>
</html>
