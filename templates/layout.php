<?php
/** @var string $content */
/** @var string $pageTitle */
/** @var array<int, array{type:string, message:string}> $flashes */
$guestGroup = Auth::guestGroup();
$isAdmin = Auth::isAdmin();
$isImpersonating = Auth::isImpersonating();
$siteName = trim((string) setting('site_name', 'Hochzeitswebsite')) ?: 'Hochzeitswebsite';
$partnerOne = trim((string) setting('partner_one', ''));
$partnerTwo = trim((string) setting('partner_two', ''));
$eventDate = format_event_date(setting_datetime('wedding_at'));
$fullTitle = $pageTitle !== '' ? $pageTitle . ' · ' . $siteName : $siteName . ($eventDate !== '' ? ' · ' . $eventDate : '');
$currentPath = '/' . trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
$adminMenu = [
    'Überblick' => ['/brautpaar/dashboard' => 'Dashboard'],
    'Gäste' => ['/brautpaar/anmeldungen' => 'Anmeldungen', '/brautpaar/gaeste' => 'Gäste'],
    'Organisation' => [
        '/brautpaar/programm' => 'Programm',
        '/brautpaar/planung' => 'Planung',
        '/brautpaar/packliste' => 'Packliste',
        '/brautpaar/budget' => 'Budget',
    ],
    'Inhalte' => [
        '/brautpaar/wunschliste' => 'Wunschliste',
        '/brautpaar/pinnwand' => 'Pinnwand',
        '/brautpaar/menu' => 'Hochzeitsmenü',
        '/brautpaar/musik' => 'Musik',
    ],
    'Verwaltung' => ['/brautpaar/einstellungen' => 'Einstellungen'],
];
?>
<!doctype html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f2e9">
    <meta name="asset-version" content="<?= h(asset_version()) ?>">
    <meta name="csrf-token" content="<?= h(Csrf::token()) ?>">
    <meta name="description" content="<?= h($siteName . ($eventDate !== '' ? ' · ' . $eventDate : '')) ?>">
    <title><?= h($fullTitle) ?></title>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= h($fullTitle) ?>">
    <meta property="og:image" content="<?= h(site_base_url() . '/og-image.png?v=' . substr((string) @md5_file(APP_ROOT . '/web/og-image.png'), 0, 8)) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <?php /* https://realfavicongenerator.net */ ?>
    <link rel="icon" type="image/png" href="/favicon-96x96.png?v=b76e514f" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=b76e514f" />
    <link rel="shortcut icon" href="/favicon.ico?v=b76e514f" />
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=b76e514f" />
    <meta name="apple-mobile-web-app-title" content="Hochzeitswebsite" />
    <link rel="manifest" href="/site.webmanifest?v=b76e514f" />
    <link rel="stylesheet" href="/assets/styles.css?v=<?= h(asset_version()) ?>">
    <script src="/assets/app.js?v=<?= h(asset_version()) ?>" defer></script>
</head>
<body class="<?= $isAdmin ? 'admin-context has-sidebar' : '' ?>">
<a class="skip-link" href="#main">Zum Inhalt springen</a>
<div class="offline-banner" data-offline-banner role="status" hidden>Du bist offline. Bereits besuchte Seiten kannst du weiter lesen, Änderungen sind erst wieder mit Internet möglich.</div>

<?php if ($isAdmin): ?>
    <header class="admin-bar">
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="admin-sidebar">
            <span class="sr-only">Navigation öffnen</span>
            <span></span><span></span><span></span>
        </button>
        <a class="wordmark" href="/brautpaar/dashboard" aria-label="<?= h($siteName) ?> – Startseite">
            <span><?= h(partner_initial('partner_one')) ?></span><i>&amp;</i><span><?= h(partner_initial('partner_two')) ?></span>
        </a>
    </header>
    <div class="sidebar-scrim" data-sidebar-scrim hidden></div>
    <nav id="admin-sidebar" class="admin-sidebar" aria-label="Hauptnavigation">
        <a class="wordmark sidebar-brand" href="/brautpaar/dashboard" aria-label="<?= h($siteName) ?> – Startseite">
            <span><?= h(partner_initial('partner_one')) ?></span><i>&amp;</i><span><?= h(partner_initial('partner_two')) ?></span>
        </a>
        <div class="sidebar-scroll">
            <?php foreach ($adminMenu as $sectionTitle => $entries): ?>
                <p class="sidebar-heading"><?= h($sectionTitle) ?></p>
                <?php foreach ($entries as $href => $label): ?>
                    <a href="<?= h($href) ?>"<?= $currentPath === $href ? ' class="is-current" aria-current="page"' : '' ?>><?= h($label) ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <form action="/logout" method="post" class="logout-form sidebar-logout">
            <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
            <button type="submit" class="link-button">Abmelden</button>
        </form>
    </nav>
<?php elseif ($guestGroup): ?>
    <header class="site-header">
        <a class="wordmark" href="/willkommen" aria-label="<?= h($siteName) ?> – Startseite">
            <span><?= h(partner_initial('partner_one')) ?></span><i>&amp;</i><span><?= h(partner_initial('partner_two')) ?></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="sr-only">Navigation öffnen</span>
            <span></span><span></span><span></span>
        </button>
        <nav id="site-nav" class="site-nav" aria-label="Hauptnavigation">
            <?php foreach (['/willkommen' => 'Übersicht', '/infos' => 'Unser Tag', '/anmeldung' => 'Anmeldung', '/wunschliste' => 'Wunschliste', '/pinnwand' => 'Pinnwand', '/schnappschuesse' => 'Schnappschüsse', '/menu' => 'Hochzeitsmenü'] as $href => $label): ?>
                <a href="<?= h($href) ?>"<?= $currentPath === $href ? ' class="is-current" aria-current="page"' : '' ?>><?= h($label) ?></a>
            <?php endforeach; ?>
            <form action="/logout" method="post" class="logout-form">
                <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
                <button type="submit" class="link-button">Abmelden</button>
            </form>
        </nav>
    </header>
<?php endif; ?>

<?php if ($isImpersonating): ?>
    <div class="impersonation-bar" role="status">
        <span>Gastansicht als <strong><?= h((string) ($guestGroup['display_name'] ?? '')) ?></strong></span>
        <form action="/brautpaar-zurueck" method="post">
            <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
            <button class="button button-secondary" type="submit">Zurück zum Brautpaar-Bereich</button>
        </form>
    </div>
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
