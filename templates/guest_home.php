<section class="page-hero reveal-up">
    <p class="eyebrow"><?= h(you('Schön, seid ihr dabei', 'Schön, bist du dabei')) ?></p>
    <h1><span class="script-accent"><?= join('<br>&<br>', array_map(fn ($v) => h(trim($v)), explode('&', $group['display_name']))) ?></span></h1>
    <p><?= h(you('Hier findet ihr alles Wichtige für unseren gemeinsamen Tag.', 'Hier findest du alles Wichtige für unseren gemeinsamen Tag.')) ?></p>
</section>

<section class="card-grid reveal-group" aria-label="Bereiche der Hochzeitswebsite">
    <a class="feature-card" href="/infos"><span class="card-icon">⌖</span><h2>Infos</h2><p>Programm, Orte und Anreise</p></a>
    <a class="feature-card" href="/anmeldung"><span class="card-icon">✓</span><h2>Anmeldung</h2><p><?= $rsvpSubmitted ? 'Antwort ist eingegangen' : 'Zu- oder absagen' ?></p></a>
    <a class="feature-card" href="/wunschliste"><span class="card-icon">◇</span><h2>Wunschliste</h2><p>Wünsche und Flitterwochen-Zustupf</p></a>
    <a class="feature-card" href="/pinnwand"><span class="card-icon">✎</span><h2>Pinnwand</h2><p>Ein paar Worte für uns</p></a>
    <a class="feature-card" href="/schnappschuesse"><span class="card-icon">◎</span><h2>Schnappschüsse</h2><p>Fotos teilen und herunterladen</p></a>
    <a class="feature-card" href="/menu"><span class="card-icon">☼</span><h2>Menü</h2><p>Wird am Hochzeitstag enthüllt</p></a>
</section>
