<?php

declare(strict_types=1);

// Checks the program locations: coordinates, the optional Google Maps link and the rendered map link:
//   ddev exec php tests/location-check.php
require dirname(__DIR__) . '/app/bootstrap.php';

$results = [];
$google = static fn(string $value): ?string => Settings::normalizeGoogleMapsUrl($value);

$results['google_empty_ok'] = $google('  ') === '' ? 1 : 0;
$results['google_variants_ok'] = $google('https://www.google.com/maps/place/Foo/@47.37,8.54,17z/data=!3m1') !== null
    && $google('https://google.ch/maps?q=47.37,8.54') !== null
    && $google('https://maps.google.com/?q=47.37,8.54') !== null
    && $google('https://maps.app.goo.gl/AbC123') !== null
    && $google('https://goo.gl/maps/AbC123') !== null ? 1 : 0;
$results['google_http_refused'] = $google('http://www.google.com/maps/place/x') === null ? 1 : 0;
$results['google_other_host_refused'] = $google('https://example.org/maps/x') === null
    && $google('https://www.google.com.evil.org/maps/x') === null
    && $google('https://evilgoogle.com/maps/x') === null
    && $google('https://www.google.com/search?q=x') === null ? 1 : 0;
$results['google_scheme_refused'] = $google('javascript:alert(1)') === null && $google('//www.google.com/maps/x') === null ? 1 : 0;
$results['google_userinfo_refused'] = $google('https://user:pw' . chr(64) . 'www.google.com/maps/x') === null ? 1 : 0;
$results['google_whitespace_refused'] = $google('https://www.google.com/maps/a b') === null ? 1 : 0;
$results['google_too_long_refused'] = $google('https://www.google.com/maps/' . str_repeat('a', 1000)) === null ? 1 : 0;

$error = '';
$entry = Settings::normalizeLocation([
    'time' => '14:00', 'title' => 'Trauung', 'map_url' => '47.3769, 8.5417',
    'google_maps_url' => 'https://maps.app.goo.gl/AbC123', 'public' => '1',
], $error);
$results['entry_keeps_both'] = $entry !== null && $entry['map_url'] === '47.3769,8.5417'
    && $entry['google_maps_url'] === 'https://maps.app.goo.gl/AbC123' ? 1 : 0;
$bad = Settings::normalizeLocation(['google_maps_url' => 'https://example.org/x'], $error);
$results['entry_bad_google_refused'] = $bad === null && $error !== '' ? 1 : 0;
$old = Settings::normalizeLocation(['title' => 'Alt', 'map_url' => '47.1,8.2'], $error);
$results['entry_without_google_ok'] = $old !== null && $old['google_maps_url'] === '' ? 1 : 0;

$html = map_link('47.3769,8.5417', 'Trauung', 'https://maps.app.goo.gl/AbC123');
$results['link_has_google'] = str_contains($html, 'data-map-lat="47.3769"') && str_contains($html, 'data-map-google="https://maps.app.goo.gl/AbC123"') ? 1 : 0;
$results['link_without_google'] = !str_contains(map_link('47.3769,8.5417', 'Trauung'), 'data-map-google') ? 1 : 0;
$results['link_unsafe_google_dropped'] = !str_contains(map_link('47.3769,8.5417', 'T', 'javascript:alert(1)'), 'data-map-google') ? 1 : 0;
$results['link_google_only'] = str_contains(map_link('', 'T', 'https://maps.app.goo.gl/AbC123'), 'href="https://maps.app.goo.gl/AbC123"') ? 1 : 0;
$results['link_empty'] = map_link('', 'T') === '' ? 1 : 0;

echo json_encode($results, JSON_PRETTY_PRINT) . PHP_EOL;
exit(in_array(0, $results, true) ? 1 : 0);
