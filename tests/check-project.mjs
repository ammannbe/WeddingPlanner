import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import PhpParser from 'php-parser';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const failures = [];
const assert = (condition, message) => { if (!condition) failures.push(message); };

function walk(directory) {
  return fs.readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
    const full = path.join(directory, entry.name);
    if (entry.name === 'node_modules' || entry.name === '.git') return [];
    return entry.isDirectory() ? walk(full) : [full];
  });
}

/**
 * Geprüft wird, was im Repository landen kann: verfolgte Dateien plus noch
 * nicht ignorierte neue Dateien. Ignoriertes wie .env oder .ddev/ bleibt aussen vor.
 */
function repositoryFiles() {
  try {
    const listed = execFileSync('git', ['ls-files', '--cached', '--others', '--exclude-standard', '-z'], {
      cwd: root,
      encoding: 'utf8',
      maxBuffer: 32 * 1024 * 1024,
    });
    const found = listed.split('\0').filter(Boolean).map((entry) => path.join(root, entry));
    if (found.length) return found.filter((file) => fs.existsSync(file));
  } catch {
    // Ohne Git (etwa im Archiv-Download) lieber alles prüfen als nichts.
  }
  return walk(root);
}

const files = repositoryFiles();
const relative = (file) => path.relative(root, file);
const expected = [
  'app/bootstrap.php', 'database/schema.sql', 'web/index.php',
  'web/.htaccess', 'web/assets/styles.css', 'web/assets/app.js',
  'templates/landing.php', 'templates/admin_dashboard.php',
  'templates/admin_settings.php', 'templates/admin_guests.php',
  'templates/admin_guest_detail.php', 'templates/admin_program.php', 'app/Settings.php',
  'templates/admin_planning.php', 'app/Planning.php',
  'templates/admin_packing.php', 'app/Packing.php',
  'templates/admin_budget.php', 'app/Budget.php',
  'templates/admin_music.php', 'app/Music.php',
  'app/QrCode.php', 'app/SwissQrBill.php',
  'web/assets/fonts/allura-latin-400-normal.woff2',
  'web/assets/fonts/cormorant-garamond-latin-400-normal.woff2',
  'web/assets/fonts/inter-latin-400-normal.woff2',
  'web/assets/vendor/leaflet/leaflet.js', 'web/assets/vendor/leaflet/leaflet.css', 'docs/licenses/LEAFLET-BSD-2-Clause.txt',
];
for (const file of expected) assert(fs.existsSync(path.join(root, file)), `Fehlende Datei: ${file}`);

const parser = new PhpParser({ parser: { php7: true }, ast: { withPositions: true } });
for (const file of files.filter((item) => item.endsWith('.php'))) {
  try {
    parser.parseCode(fs.readFileSync(file, 'utf8'), relative(file));
  } catch (error) {
    failures.push(`PHP-Syntax ${relative(file)}: ${error.message}`);
  }
}

assert(!fs.existsSync(path.join(root, 'data/guests.php')), 'Personenbezogene Gästeliste darf nicht im Repository liegen');
assert(!fs.existsSync(path.join(root, 'config/app.php')), 'Veranstaltungsdaten dürfen nicht im Code liegen');
assert(!fs.existsSync(path.join(root, 'web/assets/flitterwochen-qr.svg')), 'Zahlungs-QR darf nicht im Repository liegen');

const publicFiles = files.filter((file) => relative(file).startsWith('web/'));
assert(!publicFiles.some((file) => path.basename(file) === '.env'), '.env darf nicht im Web-Root liegen');
assert(!publicFiles.some((file) => file.endsWith('.sql')), 'SQL-Dateien dürfen nicht im Web-Root liegen');

const index = fs.readFileSync(path.join(root, 'web/index.php'), 'utf8');
for (const route of ['/anmeldung', '/wunschliste', '/pinnwand', '/schnappschuesse', '/menu', '/brautpaar',
  '/brautpaar/einstellungen', '/brautpaar/gaeste', '/brautpaar/passwort', '/brautpaar/programm',
  '/brautpaar/planung', '/brautpaar/packliste', '/brautpaar/budget', '/brautpaar/musik', '/brautpaar/musik.csv']) {
  assert(index.includes(`'${route}'`), `Route fehlt: ${route}`);
}
for (const route of ['/brautpaar/budget/eintrag', '/brautpaar/budget/anlegen',
  '/brautpaar/budget/loeschen', '/brautpaar/budget/reihenfolge']) {
  assert(index.includes(`'${route}'`), `Budget-AJAX-Route fehlt: ${route}`);
}
for (const route of ['/brautpaar/musik/eintrag', '/brautpaar/musik/anlegen',
  '/brautpaar/musik/loeschen', '/brautpaar/musik/reihenfolge']) {
  assert(index.includes(`'${route}'`), `Musik-AJAX-Route fehlt: ${route}`);
}
for (const route of ['/brautpaar/programm/eintrag', '/brautpaar/programm/anlegen',
  '/brautpaar/programm/loeschen', '/brautpaar/programm/reihenfolge']) {
  assert(index.includes(`'${route}'`), `Programm-AJAX-Route fehlt: ${route}`);
}
assert(index.includes('is_fetch_request'), 'AJAX-Formulare werden nicht generisch behandelt');
const phpSource = files.filter((file) => file.endsWith('.php')).map((file) => fs.readFileSync(file, 'utf8')).join('\n');
assert(phpSource.includes('Csrf::verify'), 'CSRF-Prüfung fehlt');
assert(phpSource.includes('admin_password_hash'), 'Brautpaar-Passwort wird nicht in der Datenbank verwaltet');
assert(index.includes('Security::normalizeLogin'), 'Anmeldename der Haushalte wird nicht normalisiert');
const guestsTemplate = fs.readFileSync(path.join(root, 'templates/admin_guests.php'), 'utf8');
assert(!/data-copy="<\?= h\(\$group\['normalized_login'\]\)/.test(guestsTemplate), 'Haushaltsname wird kleingeschrieben kopiert (display_name statt normalized_login verwenden)');
assert(index.includes('Auth::requireGuest'), 'Gastschutz fehlt');
assert(index.includes('Auth::requireAdmin'), 'Brautpaar-Schutz fehlt');
const helperSource = fs.readFileSync(path.join(root, 'app/helpers.php'), 'utf8');
assert(helperSource.includes('fastcgi_finish_request') && /redirect_then\('\/anmeldung',[^;]*onRsvpSubmitted/.test(index) && !/^\s*Notifications::onRsvpSubmitted/m.test(index),
  'Benachrichtigungen zur Anmeldung müssen nach der Antwort an den Gast laufen');
assert(index.includes('FOR UPDATE'), 'Reservationslimit ist nicht gegen parallele Buchungen geschützt');

const schema = fs.readFileSync(path.join(root, 'database/schema.sql'), 'utf8');
assert(!schema.includes('privacy_purges'), 'Die automatische Datenlöschung wurde entfernt');
assert(schema.includes('CREATE TABLE IF NOT EXISTS planning_phases'), 'Planungsabschnitte fehlen im Schema');
assert(schema.includes('CREATE TABLE IF NOT EXISTS planning_tasks'), 'Planungsaufgaben fehlen im Schema');
assert(schema.includes('CREATE TABLE IF NOT EXISTS packing_groups'), 'Packlistengruppen fehlen im Schema');
assert(schema.includes('CREATE TABLE IF NOT EXISTS packing_items'), 'Packlisteneinträge fehlen im Schema');
assert(schema.includes('CREATE TABLE IF NOT EXISTS budget_items'), 'Budgetposten fehlen im Schema');
assert(schema.includes('CREATE TABLE IF NOT EXISTS music_tracks'), 'Lieder fehlen im Schema');
assert(!schema.includes('accommodation'), 'Die Zimmerbuchung ist entfernt, das Schema darf keine Übernachtungstabellen mehr anlegen');
assert(!schema.includes('group_title'), 'Budgetposten dürfen keine Gruppen mehr enthalten');
const budgetTemplate = fs.readFileSync(path.join(root, 'templates/admin_budget.php'), 'utf8');
const appScript = fs.readFileSync(path.join(root, 'web/assets/app.js'), 'utf8');
assert(!budgetTemplate.includes('Budget speichern'), 'Das Budget darf keinen manuellen Speicherknopf enthalten');
assert(budgetTemplate.includes('data-budget-list'), 'Budget-Autosave-Markierung fehlt');
assert(appScript.includes("'/brautpaar/budget/eintrag'"), 'Budget-Autosave fehlt im Browser-Skript');
assert(appScript.includes("'/brautpaar/budget/reihenfolge'"), 'Automatisches Speichern der Budgetreihenfolge fehlt');
const programTemplate = fs.readFileSync(path.join(root, 'templates/admin_program.php'), 'utf8');
assert(!programTemplate.includes('Programm speichern'), 'Das Programm darf keinen manuellen Speicherknopf enthalten');
assert(programTemplate.includes('data-location-list'), 'Programm-Autosave-Markierung fehlt');
assert(appScript.includes("'/brautpaar/programm/eintrag'"), 'Programm-Autosave fehlt im Browser-Skript');
assert(appScript.includes('initWishlistAdmin') && index.includes('/brautpaar/wunschliste/reihenfolge') && index.includes('/brautpaar/wunschliste/loeschen'), 'Wunschliste muss sortier- und löschbar sein');
const authSource = fs.readFileSync(path.join(root, 'app/Auth.php'), 'utf8');
assert(schema.includes('CREATE TABLE IF NOT EXISTS auth_tokens') && authSource.includes('bootRememberedLogin') && authSource.includes('forgetRememberedLogin'), 'Dauerhafte Anmeldung über auth_tokens fehlt');
assert(fs.existsSync(path.join(root, 'web/sw.js')) && index.includes("'/offline'") && appScript.includes('serviceWorker.register'), 'Service-Worker und Offline-Seite fehlen');
const layoutTemplate = fs.readFileSync(path.join(root, 'templates/layout.php'), 'utf8');
const swSource = fs.readFileSync(path.join(root, 'web/sw.js'), 'utf8');
assert(layoutTemplate.includes('/assets/styles.css?v=<?= h(asset_version()) ?>">'), 'Die CSS-URL muss die Asset-Version genau einmal enthalten');
assert(index.includes('$showBank = $chosen !== [];') && index.includes('Guests only get the payment QR code after choosing a wish.'), 'Bankangaben und Zahlungs-QR dürfen erst nach der Auswahl eines Wunsches erscheinen');
const securitySource = fs.readFileSync(path.join(root, 'app/Security.php'), 'utf8');
assert(securitySource.includes("img-src 'self' data: https://tile.openstreetmap.org;"), 'Die CSP muss OpenStreetMap-Kacheln (und nur diese externe Bildquelle) erlauben');
assert(appScript.includes('In Karten-App öffnen') && appScript.includes('In Google Maps öffnen') && appScript.includes('In OpenStreetMap öffnen') && !/maps\.google|google\.com\/maps/.test(fs.readFileSync(path.join(root, 'app/helpers.php'), 'utf8')), 'Der Kartendialog braucht beide Fusszeilen-Links, und map_link() darf nicht direkt auf externe Karten zeigen');
assert(/credentials: 'omit'/.test(swSource) && !/'\/offline',\s*\]/.test(swSource), 'Die Offline-Seite muss ohne Cookies zwischengespeichert werden');
const manifestIcons = JSON.parse(fs.readFileSync(path.join(root, 'web/site.webmanifest'), 'utf8')).icons || [];
assert(manifestIcons.some((icon) => String(icon.purpose || 'any').split(' ').includes('any'))
  && manifestIcons.some((icon) => String(icon.purpose || '').split(' ').includes('maskable')), 'Manifest-Icons brauchen die Zwecke any und maskable');
assert(fs.existsSync(path.join(root, 'src/manifest-extra.json')) && appScript.includes('beforeinstallprompt'), 'PWA-Manifest oder Install-Hinweis fehlt');
for (const file of ['app/Notifications.php', 'app/WebPush.php', 'app/Mailer.php', 'bin/notify.php', 'bin/generate-vapid-keys.php', 'tests/webpush-check.php', 'tests/notifications-check.php']) assert(fs.existsSync(path.join(root, file)), `Fehlende Datei: ${file}`);
assert(schema.includes('CREATE TABLE IF NOT EXISTS push_subscriptions') && schema.includes('CREATE TABLE IF NOT EXISTS push_deliveries'), 'Push-Tabellen fehlen im Schema');
assert(!fs.readFileSync(path.join(root, '.env.example'), 'utf8').match(/VAPID_PRIVATE_KEY=.+/), 'Der VAPID-Schlüssel gehört nicht ins Repository');
assert(appScript.includes('X-Requested-With'), 'AJAX-Formularübermittlung fehlt im Browser-Skript');
assert(!index.includes('rsvp_accommodation') && !appScript.includes('initAccommodation'), 'Die Zimmerbuchung darf nicht mehr im Code vorkommen');
assert(!index.includes('final_confirmation'), 'Die Endgültig-Absenden-Checkbox ist entfernt');
assert(phpSource.includes('photos_download_release_at'), 'Eigenes Zeitfenster für den Fotodownload fehlt');
assert(schema.includes('max_households SMALLINT UNSIGNED NULL DEFAULT NULL'), 'Wünsche haben eine optionale Obergrenze in Haushalten (leer = unbegrenzt)');
assert(index.includes('max_households') && index.includes('(int) $item[\'max_households\']') && index.includes('FROM guest_groups WHERE id = :id FOR UPDATE'), 'Haushaltslimit und ein Wunsch pro Haushalt müssen serverseitig erzwungen werden');
assert(!index.includes('person_count') && !helperSource.includes('contribution_label'), 'Wünsche zählen Haushalte, nicht Personen');
assert(fs.existsSync(path.join(root, 'templates/partials/wish_meter.php')), 'Balken für die Wunschauslastung fehlt');
assert(schema.includes('UNIQUE KEY wishlist_item_group_unique (item_id, group_id)'), 'Mehrfachreservationen pro Wunsch fehlen');

const secretPatterns = [/DB_PASSWORD[ \t]*=[ \t]*[^\s#][^\r\n]*/, /COUPLE_PASSWORD_HASH[ \t]*=[ \t]*\$2[^\r\n]*/];
assert(!fs.readFileSync(path.join(root, '.env.example'), 'utf8').includes('COUPLE_PASSWORD_HASH'),
  'Das Brautpaar-Passwort gehört in die Datenbank, nicht in die .env');
const personalDataPatterns = [
  /[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i,
  /\bCH\d{2}(?:[ ]?\d){17}\b/,
  /20\d{2}-\d{2}-\d{2}T\d{2}:\d{2}/,
];
// The demo seed is deliberately fictional, so it is exempt from the personal-data scan.
const scanExempt = (item) => item.endsWith('.svg') || item.endsWith('package-lock.json') || relative(item) === 'database/demo-seed.sql';
for (const file of files.filter((item) => !scanExempt(item))) {
  const content = fs.readFileSync(file, 'utf8');
  for (const pattern of secretPatterns) assert(!pattern.test(content), `Mögliches Geheimnis in ${relative(file)}`);
  for (const pattern of personalDataPatterns) assert(!pattern.test(content), `Mögliche personenbezogene oder veranstaltungsspezifische Daten in ${relative(file)}`);
}
for (const key of ['partner_one', 'partner_two', 'wedding_at', 'locations_json', 'bank_iban', 'photos_json',
  'accommodation_enabled', 'accommodation_location', 'accommodation_closes_at', 'accommodation_url']) {
  assert(phpSource.includes(`'${key}'`), `Datenbankeinstellung fehlt: ${key}`);
}

if (failures.length) {
  console.error(failures.map((failure) => `✗ ${failure}`).join('\n'));
  process.exit(1);
}

console.log(`✓ ${files.filter((file) => file.endsWith('.php')).length} PHP-Dateien syntaktisch geprüft`);
console.log('✓ Keine Gästeliste oder Veranstaltungsdaten im Code');
console.log('✓ Web-Root, Routen, Datenbankeinstellungen, PII- und Secret-Scan geprüft');
