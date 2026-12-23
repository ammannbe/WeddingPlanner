<?php

declare(strict_types=1);

// Checks the tolerant guest login (accents, small typos, ambiguity, rate limiting) with invented
// names, inside a transaction that is rolled back:
//   ddev exec php tests/login-match-check.php
require dirname(__DIR__) . '/app/bootstrap.php';

$results = [];
$close = static fn (string $input, string $stored): bool => NameMatcher::isClose($input, Security::normalizeLogin($stored));

// Accents and ligatures, both directions.
$pairs = [
    'accent_e' => ['Hélène Vogt', 'Helene Vogt'],
    'accent_e_reverse' => ['Helene Vogt', 'Hélène Vogt'],
    'umlaut_plain' => ['Familie Bruggli', 'Familie Brüggli'],
    'umlaut_ue' => ['Familie Brueggli', 'Familie Brüggli'],
    'umlaut_reverse' => ['Familie Brüggli', 'Familie Brueggli'],
    'sharp_s' => ['Tobias Strauss', 'Tobias Strauß'],
    'o_slash' => ['Soren Lind', 'Søren Lind'],
    'l_stroke' => ['Lukasz Nowak', 'Łukasz Nowak'],
    'cedilla' => ['Francois Roth', 'François Roth'],
    'n_tilde' => ['Ines Nunez', 'Inés Nuñez'],
    'ligature_ae' => ['Aeneas Holm', 'Æneas Holm'],
    // Spelling variants and small typos.
    'c_z' => ['Lucia Graf', 'Luzia Graf'],
    'c_k' => ['Erik Wyss', 'Eric Wyss'],
    'j_i' => ['Katia Frei', 'Katja Frei'],
    'ph_f' => ['Stefan Kunz', 'Stephan Kunz'],
    'y_i' => ['Familie Meier', 'Familie Meyer'],
    'ai_ei' => ['Familie Maier', 'Familie Meier'],
    'double_letter' => ['Lukas Bruner & Renate Keler', 'Lukas Brunner & Renate Keller'],
    'one_typo' => ['Lukas Brunnr & Renate Keller', 'Lukas Brunner & Renate Keller'],
    'transposition' => ['Lukas Burnner & Renate Keller', 'Lukas Brunner & Renate Keller'],
    'two_typos_long' => ['Familie Wandrlingr', 'Familie Wanderlinger'],
    // Case, spaces and connectors.
    'case_spaces' => ['  lukas   BRUNNER & renate keller ', 'Lukas Brunner & Renate Keller'],
    'und_plus' => ['Lukas Brunner und Renate Keller', 'Lukas Brunner + Renate Keller'],
    'fullwidth' => ['Lukas Brunner ＆ Renate Keller', 'Lukas Brunner & Renate Keller'],
    'hyphen' => ['Renate Keller Brunner', 'Renate Keller-Brunner'],
];
foreach ($pairs as $label => [$input, $stored]) {
    $results['match_' . $label] = $close($input, $stored) ? 1 : 0;
}

// Clearly different names must not match.
$different = [
    'other_surname' => ['Lukas Brunner & Renate Keller', 'Lukas Brunner & Renate Huber'],
    'swapped_order' => ['Renate Keller & Lukas Brunner', 'Lukas Brunner & Renate Keller'],
    'swapped_words' => ['Brunner Lukas', 'Lukas Brunner'],
    'extra_token' => ['Lukas Brunner & Renate Keller Huber', 'Lukas Brunner & Renate Keller'],
    'missing_token' => ['Lukas Brunner', 'Lukas Brunner & Renate Keller'],
    'connector_vs_name' => ['Lukas & Keller', 'Lukas Brunner Keller'],
    'short_token' => ['Jan Graf', 'Jon Graf'],
    'short_token_ian' => ['Ian Graf', 'Jan Graf'],
    'first_letter' => ['Familie Kunz', 'Familie Munz'],
    'two_typos_short' => ['Familie Bruner', 'Familie Brxnxr'],
    'typo_budget' => ['Lukaz Brunnr & Renatte Kellr', 'Lukas Brunner & Renate Keller'],
    'non_latin' => ['Иван Петров', 'Иван Петров'],
    'empty' => ['', 'Lukas Brunner'],
];
foreach ($different as $label => [$input, $stored]) {
    $results['reject_' . $label] = !$close($input, $stored) ? 1 : 0;
}

// Pure helpers.
$results['fold'] = NameMatcher::fold('  Hélène  Strauß-Brüggli + Søren ') === 'helene strauss bruggli & soren' ? 1 : 0;
$results['distance'] = NameMatcher::distance('brunner', 'burnner') === 1 && NameMatcher::distance('abc', '') === 3
    && NameMatcher::distance('keller', 'kelelr') === 1 && NameMatcher::distance('kunz', 'kunz') === 0 ? 1 : 0;

// Unique match, ambiguity and inactive households (pure, no database).
$households = [
    ['id' => 1, 'normalized_login' => 'familie meier', 'active' => 1],
    ['id' => 2, 'normalized_login' => 'familie maier', 'active' => 1],
    ['id' => 3, 'normalized_login' => 'lukas brunner & renate keller', 'active' => 1],
    ['id' => 4, 'normalized_login' => 'tobias kunz', 'active' => 0],
];
$results['unique_match'] = NameMatcher::uniqueMatch('Lukas Bruner & Renate Keler', $households) === 3 ? 1 : 0;
$results['ambiguous_rejected'] = NameMatcher::uniqueMatch('Familie Meyer', $households) === null ? 1 : 0;
$results['inactive_not_returned'] = NameMatcher::uniqueMatch('Tobias Kuntz', $households) === null ? 1 : 0;
$results['similar_names'] = NameMatcher::similarNames('Familie Mayer', [
    ['id' => 1, 'display_name' => 'Familie Meier', 'normalized_login' => 'familie meier'],
    ['id' => 5, 'display_name' => 'Familie Mayer', 'normalized_login' => 'familie mayer'],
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
        'single' => ['Lukas Brunner & Renate Keller ' . $suffix, 1],
        'meier' => ['Familie Meier ' . $suffix, 1],
        'maier' => ['Familie Maier ' . $suffix, 1],
        'inactive' => ['Familie Hofstetter ' . $suffix, 0],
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

    $results['exact_login'] = $login('Lukas Brunner & Renate Keller ' . $suffix) === $ids['single'] ? 1 : 0;
    $results['exact_releases_attempt'] = $attempts() === 0 ? 1 : 0;

    $results['fuzzy_login'] = $login('lukas bruner und renate keler ' . $suffix) === $ids['single'] ? 1 : 0;
    $results['fuzzy_keeps_attempt'] = $attempts() === 1 ? 1 : 0;

    // Exact name wins even though another household is close.
    $results['exact_wins'] = $login('Familie Meier ' . $suffix) === $ids['meier'] ? 1 : 0;
    $results['ambiguous_login_rejected'] = $login('Familie Meyer ' . $suffix) === null ? 1 : 0;
    $results['inactive_login_rejected'] = $login('Familie Hofstetter ' . $suffix) === null
        && $login('Familie Hofstettr ' . $suffix) === null ? 1 : 0;
    $results['unknown_rejected'] = $login('Familie Unbekannt ' . $suffix) === null ? 1 : 0;
    $results['failures_counted'] = $attempts() === 5 ? 1 : 0;

    // Near misses use up the same eight attempts; afterwards even the exact name is refused.
    for ($i = 0; $i < 3; $i++) {
        $login('lukas brunner & renate kelle ' . $suffix);
    }
    $results['limit_reached'] = $attempts() === 8 && $login('Lukas Brunner & Renate Keller ' . $suffix) === null ? 1 : 0;

    $_SESSION = [];
    $pdo->rollBack();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $_SESSION = [];
    $results['exception'] = 0;
    fwrite(STDERR, $exception->getMessage() . ' @ ' . $exception->getFile() . ':' . $exception->getLine() . PHP_EOL);
}
echo json_encode(['ok' => !in_array(0, $results, true), 'checks' => $results]), PHP_EOL;
