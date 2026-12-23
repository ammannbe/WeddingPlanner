<?php

declare(strict_types=1);

// Checks the tolerant guest login (accents, small typos, ambiguity, rate limiting) with invented
// names, inside a transaction that is rolled back:
//   ddev exec php tests/login-match-check.php
require dirname(__DIR__) . '/app/bootstrap.php';

$results = [];
$close = static fn (string $input, string $stored): bool => NameMatcher::isClose($input, Security::normalizeLogin($stored));

// Accents, ligatures and spelling variants resolve without any edit; checked in both directions.
$pairs = [
    'accent_e' => ['Hélène Vogt', 'Helene Vogt'],
    'umlaut_plain' => ['Familie Bruggli', 'Familie Brüggli'],
    'umlaut_ue' => ['Familie Brueggli', 'Familie Brüggli'],
    'umlaut_ue_double_e' => ['Familie Fueegli', 'Familie Füegli'],
    'umlaut_ue_double_e_plain' => ['Familie Fueegli', 'Familie Fuegli'],
    'umlaut_ue_single' => ['Familie Fügli', 'Familie Füegli'],
    'umlaut_brunner' => ['Familie Bruenner', 'Familie Brünner'],
    'umlaut_brunner_plain' => ['Familie Brunner', 'Familie Brünner'],
    'umlaut_brunner_ue' => ['Familie Brunner', 'Familie Bruenner'],
    'umlaut_mueller' => ['Familie Mueller', 'Familie Müller'],
    'umlaut_muller' => ['Familie Muller', 'Familie Müller'],
    'umlaut_mueeller' => ['Familie Mueeller', 'Familie Müller'],
    'umlaut_mueeller_ue' => ['Familie Mueeller', 'Familie Mueller'],
    'sharp_s' => ['Tobias Strauss', 'Tobias Strauß'],
    'o_slash' => ['Soren Lind', 'Søren Lind'],
    'l_stroke' => ['Lukasz Nowak', 'Łukasz Nowak'],
    'cedilla' => ['Francois Roth', 'François Roth'],
    'n_tilde' => ['Ines Nunez', 'Inés Nuñez'],
    'ligature_ae' => ['Aeneas Holm', 'Æneas Holm'],
    'c_z' => ['Lucia Graf', 'Luzia Graf'],
    'c_k' => ['Erik Wyss', 'Eric Wyss'],
    'j_i' => ['Katia Frei', 'Katja Frei'],
    'ph_f' => ['Stefan Kunz', 'Stephan Kunz'],
    'x_ks' => ['Felix Graf', 'Feliks Graf'],
    'y_i' => ['Familie Meier', 'Familie Meyer'],
    'ai_ei' => ['Familie Maier', 'Familie Meier'],
    'double_letter' => ['Lukas Bruner & Renate Keler', 'Lukas Brunner & Renate Keller'],
    // Decomposed accents (NFD) and invisible characters from copy and paste.
    'nfd_accents' => ["He\u{0301}le\u{0300}ne Vogt", 'Hélène Vogt'],
    'nfd_umlaut' => ["Familie Bru\u{0308}ggli", 'Familie Brueggli'],
    'zero_width_space' => ["Lukas\u{200B} Brun\u{200B}ner", 'Lukas Brunner'],
    'soft_hyphen' => ["Lukas Brun\u{00AD}ner", 'Lukas Brunner'],
    'bom_and_marks' => ["\u{FEFF}Lukas \u{200E}Brunner\u{200F}", 'Lukas Brunner'],
    'nbsp' => ["Lukas\u{00A0}Brunner", 'Lukas Brunner'],
    'narrow_and_thin_space' => ["Lukas\u{202F}Brunner\u{2009}&\u{3000}Renate Keller", 'Lukas Brunner & Renate Keller'],
    // One small typo in a long word (never the first or last letter, except swapping the last two).
    'one_typo' => ['Lukas Brunner & Renate Hofstettr', 'Lukas Brunner & Renate Hofstetter'],
    'transposition' => ['Lukas Burnner & Renate Keller', 'Lukas Brunner & Renate Keller'],
    'swapped_last_two' => ['Familie Hofstettre', 'Familie Hofstetter'],
    'inner_substitution' => ['Familie Wandarlinger', 'Familie Wanderlinger'],
    // Case, spaces and connectors.
    'case_spaces' => ['  lukas   BRUNNER & renate keller ', 'Lukas Brunner & Renate Keller'],
    'und_plus' => ['Lukas Brunner und Renate Keller', 'Lukas Brunner + Renate Keller'],
    'and_amp' => ['Hans and Meier', 'Hans & Meier'],
    'fullwidth' => ['Lukas Brunner ＆ Renate Keller', 'Lukas Brunner & Renate Keller'],
    'hyphen' => ['Renate Keller Brunner', 'Renate Keller-Brunner'],
];
foreach ($pairs as $label => [$input, $stored]) {
    $results['match_' . $label] = $close($input, $stored) && $close($stored, $input) ? 1 : 0;
}

// Different names must not match, in neither direction.
$different = [
    'other_surname' => ['Lukas Brunner & Renate Keller', 'Lukas Brunner & Renate Huber'],
    'swapped_order' => ['Renate Keller & Lukas Brunner', 'Lukas Brunner & Renate Keller'],
    'swapped_words' => ['Brunner Lukas', 'Lukas Brunner'],
    'extra_token' => ['Lukas Brunner & Renate Keller Huber', 'Lukas Brunner & Renate Keller'],
    'missing_token' => ['Lukas Brunner', 'Lukas Brunner & Renate Keller'],
    'connector_vs_name' => ['Lukas & Keller', 'Lukas Brunner Keller'],
    'initial_u_is_no_connector' => ['Hans U. Meier', 'Hans & Meier'],
    'initial_u_vs_und' => ['Hans U Meier', 'Hans und Meier'],
    'short_token' => ['Jan Graf', 'Jon Graf'],
    'short_token_ian' => ['Ian Graf', 'Jan Graf'],
    'first_letter' => ['Familie Kunzmann', 'Familie Munzmann'],
    'two_typos_one_word' => ['Familie Wandrlingr', 'Familie Wanderlinger'],
    'two_typos_two_words' => ['Lukas Hofstettr & Renate Wandrlinger', 'Lukas Hofstetter & Renate Wanderlinger'],
    'last_letter_deleted' => ['Familie Hofstette', 'Familie Hofstetter'],
    'last_letter_changed' => ['Familie Hofstettel', 'Familie Hofstetter'],
    // Real first and last names one letter apart are different people.
    'simon_simone' => ['Simon Graf & Lena Huber', 'Simone Graf & Lena Huber'],
    'daniel_daniela' => ['Familie Daniel Frei', 'Familie Daniela Frei'],
    'andrea_andreas' => ['Andrea Vogt', 'Andreas Vogt'],
    'martin_martina' => ['Martin Holm', 'Martina Holm'],
    'maria_marie' => ['Maria Roth', 'Marie Roth'],
    'lena_lina' => ['Lena Huber', 'Lina Huber'],
    'marco_mario' => ['Marco Wyss', 'Mario Wyss'],
    'karin_katrin' => ['Karin Lind', 'Katrin Lind'],
    'juerg_joerg' => ['Jürg Nowak', 'Jörg Nowak'],
    'keller_kessler' => ['Familie Keller', 'Familie Kessler'],
    'kunz_kurz' => ['Familie Kunz', 'Familie Kurz'],
    'mueller_moeller' => ['Familie Müller', 'Familie Möller'],
    'huber_hubner' => ['Familie Huber', 'Familie Hubner'],
    'non_latin' => ['Иван Петров', 'Иван Петров'],
    'empty' => ['', 'Lukas Brunner'],
    'too_long' => [str_repeat('Lukas Brunner ', 20), str_repeat('Lukas Brunner ', 20)],
];
foreach ($different as $label => [$input, $stored]) {
    $results['reject_' . $label] = !$close($input, $stored) && !$close($stored, $input) ? 1 : 0;
}

// Pure helpers.
$results['fold'] = NameMatcher::fold('  Hélène  Strauß-Brüggli + Søren ') === 'helene strauss bruggli & soren' ? 1 : 0;
$results['fold_invisible'] = NameMatcher::fold("\u{FEFF}He\u{0301}le\u{0300}ne\u{00A0}Bru\u{00AD}ggli\u{200B}") === 'helene bruggli' ? 1 : 0;
$results['key_umlauts'] = NameMatcher::key('mueeller') === NameMatcher::key('muller')
    && NameMatcher::key('fueegli') === NameMatcher::key('fugli') && NameMatcher::key('bruenner') === 'bruner' ? 1 : 0;
$results['distance'] = NameMatcher::distance('brunner', 'burnner') === 1 && NameMatcher::distance('abc', '') === 3
    && NameMatcher::distance('keller', 'kelelr') === 1 && NameMatcher::distance('kunz', 'kunz') === 0 ? 1 : 0;
$results['distance_length_guard'] = NameMatcher::distance('abcdefgh', 'ab', 1) === 2
    && NameMatcher::distance('abcdef', 'abcdxf', 1) === 1 ? 1 : 0;
$results['tokens_too_long'] = NameMatcher::tokens(str_repeat('a', 201)) === null && NameMatcher::tokens(str_repeat('a', 200)) !== null ? 1 : 0;

// Property: folding and spelling keys are idempotent (random words from easily confused letters).
mt_srand(20261223);
$alphabet = ['a', 'e', 'i', 'o', 'u', 'y', 'j', 'c', 'k', 'z', 't', 'h', 'p', 'x', 's', 'r', 'n', 'ä', 'ö', 'ü', 'é', 'ß', 'æ', '-', ' ', '&', '+', "\u{0308}", "\u{00A0}", "\u{200B}", 'U', 'E', 'Ü'];
$idempotent = 1;
for ($i = 0; $i < 3000 && $idempotent === 1; $i++) {
    $value = '';
    for ($length = mt_rand(1, 14); $length > 0; $length--) {
        $value .= $alphabet[mt_rand(0, count($alphabet) - 1)];
    }
    $folded = NameMatcher::fold($value);
    $word = preg_replace('/[^a-z]/', '', $folded) ?? '';
    if (NameMatcher::fold($folded) !== $folded || NameMatcher::key(NameMatcher::key($word)) !== NameMatcher::key($word)
        || NameMatcher::tokens($folded) !== NameMatcher::tokens($value)) {
        $idempotent = 0;
        fwrite(STDERR, 'Not idempotent: ' . json_encode($value) . PHP_EOL);
    }
}
$results['fold_and_key_idempotent'] = $idempotent;

// Unique match, ambiguity and inactive households (pure, no database).
$households = [
    ['id' => 1, 'normalized_login' => 'familie meier', 'active' => 1],
    ['id' => 2, 'normalized_login' => 'familie maier', 'active' => 1],
    ['id' => 3, 'normalized_login' => 'lukas brunner & renate keller', 'active' => 1],
    ['id' => 4, 'normalized_login' => 'tobias wanderlinger', 'active' => 0],
    // The same household name stored once precomposed and once decomposed (NFD).
    ['id' => 6, 'normalized_login' => 'familie héritier', 'active' => 1],
    ['id' => 7, 'normalized_login' => "familie he\u{0301}ritier", 'active' => 1],
];
$results['unique_match'] = NameMatcher::uniqueMatch('Lukas Bruner & Renate Keler', $households) === 3 ? 1 : 0;
$results['ambiguous_rejected'] = NameMatcher::uniqueMatch('Familie Meyer', $households) === null ? 1 : 0;
$results['inactive_not_returned'] = NameMatcher::uniqueMatch('Tobias Wanderlnger', $households) === null ? 1 : 0;
$results['nfd_counts_for_ambiguity'] = NameMatcher::uniqueMatch('Familie Heritier', $households) === null ? 1 : 0;
$results['similar_names'] = NameMatcher::similarNames('Familie Mayer', [
    ['id' => 1, 'display_name' => 'Familie Meier', 'normalized_login' => 'familie meier'],
    ['id' => 5, 'display_name' => 'Familie Mayer', 'normalized_login' => 'familie mayer'],
    ['id' => 8, 'display_name' => 'Familie Moser', 'normalized_login' => 'familie moser'],
], 5) === ['Familie Meier'] ? 1 : 0;

// End to end through Auth::loginGuest with test households and a private rate-limit counter.
$pdo = Database::connection();
try {
    $pdo->beginTransaction();
    $_SERVER['REMOTE_ADDR'] = '2001:db8:' . dechex(random_int(1, 65000)) . ':2::' . dechex(random_int(1, 65000));
    $suffix = substr(str_shuffle('bcdfghklmnprstvwz'), 0, 6);
    $insert = $pdo->prepare('INSERT INTO guest_groups (display_name, normalized_login, active) VALUES (:name, :login, :active)');
    $ids = [];
    foreach ([
        'single' => ['Lukas Brunner & Renate Hofstetter ' . $suffix, 1],
        'meier' => ['Familie Meier ' . $suffix, 1],
        'maier' => ['Familie Maier ' . $suffix, 1],
        'inactive' => ['Familie Wanderlinger ' . $suffix, 0],
    ] as $key => [$name, $active]) {
        $insert->execute(['name' => $name, 'login' => Security::normalizeLogin($name), 'active' => $active]);
        $ids[$key] = (int) $pdo->lastInsertId();
    }
    $attempts = static function () use ($pdo): int {
        $statement = $pdo->prepare('SELECT attempt_count FROM login_attempts WHERE scope = :scope AND identifier_hash = :identifier_hash');
        $statement->execute(['scope' => 'guest', 'identifier_hash' => Security::clientIdentifier('guest')]);
        return (int) $statement->fetchColumn();
    };
    $login = static function (string $name): ?int {
        $_SESSION = [];
        return Auth::loginGuest($name) ? (int) $_SESSION['guest_group_id'] : null;
    };

    $results['exact_login'] = $login('Lukas Brunner & Renate Hofstetter ' . $suffix) === $ids['single'] ? 1 : 0;
    $results['exact_releases_attempt'] = $attempts() === 0 ? 1 : 0;

    $results['fuzzy_login'] = $login("lukas bru\u{0308}nner und renate hofstettr " . $suffix) === $ids['single'] ? 1 : 0;
    $results['fuzzy_keeps_attempt'] = $attempts() === 1 ? 1 : 0;

    // Exact name wins even though another household is close.
    $results['exact_wins'] = $login('Familie Meier ' . $suffix) === $ids['meier'] ? 1 : 0;
    $results['ambiguous_login_rejected'] = $login('Familie Meyer ' . $suffix) === null ? 1 : 0;
    $results['inactive_login_rejected'] = $login('Familie Wanderlinger ' . $suffix) === null
        && $login('Familie Wanderlnger ' . $suffix) === null ? 1 : 0;
    $results['unknown_rejected'] = $login('Familie Unbekannt ' . $suffix) === null ? 1 : 0;
    $results['failures_counted'] = $attempts() === 5 ? 1 : 0;

    $blocked = static function () use ($pdo): bool {
        $statement = $pdo->prepare('SELECT blocked_until > UTC_TIMESTAMP() FROM login_attempts WHERE scope = :scope AND identifier_hash = :identifier_hash');
        $statement->execute(['scope' => 'guest', 'identifier_hash' => Security::clientIdentifier('guest')]);
        return (int) $statement->fetchColumn() === 1;
    };

    // Near misses use up the same eight attempts; the one that reaches the limit still logs in, but
    // it is counted once and sets the 30-minute block, so afterwards even the exact name is refused.
    $nearMisses = [];
    for ($i = 0; $i < 3; $i++) {
        $nearMisses[] = $login('lukas brunner & renate hofstettre ' . $suffix) === $ids['single'];
        if ($i === 1) {
            $results['not_blocked_before_limit'] = $attempts() === 7 && !$blocked() ? 1 : 0;
        }
    }
    $results['near_misses_logged_in'] = $nearMisses === [true, true, true] ? 1 : 0;
    $results['fuzzy_success_blocks_at_limit'] = $attempts() === 8 && $blocked() ? 1 : 0;
    $results['limit_reached'] = $login('Lukas Brunner & Renate Hofstetter ' . $suffix) === null && $attempts() === 9 ? 1 : 0;

    $_SESSION = [];
    $pdo->rollBack();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $_SESSION = [];
    $results['exception'] = 0;
    fwrite(STDERR, $exception->getMessage() . ' @ ' . $exception->getFile() . ':' . $exception->getLine() . PHP_EOL);
}
echo json_encode(['ok' => !in_array(0, $results, true), 'checks' => $results]), PHP_EOL;
