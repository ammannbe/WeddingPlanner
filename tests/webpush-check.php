<?php

declare(strict_types=1);

// Prüft Verschlüsselung (RFC 8291) und VAPID-JWT lokal mit einer eigenen Gegenstelle:
//   ddev exec php tests/webpush-check.php
require dirname(__DIR__) . '/app/Env.php';
require dirname(__DIR__) . '/app/WebPush.php';

$results = [];
try {
    // Browser-Seite: eigenes Schlüsselpaar und Auth-Secret
    $ua = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    $uaEc = openssl_pkey_get_details($ua)['ec'];
    $uaPublic = "\x04" . str_pad($uaEc['x'], 32, "\0", STR_PAD_LEFT) . str_pad($uaEc['y'], 32, "\0", STR_PAD_LEFT);
    $authSecret = random_bytes(16);

    $message = json_encode(['title' => 'Test', 'body' => 'Grüsse aus der Prüfung – äöü', 'url' => '/'], JSON_THROW_ON_ERROR);
    $body = WebPush::encrypt($message, WebPush::b64uEncode($uaPublic), WebPush::b64uEncode($authSecret));

    // Gegenstelle: entschlüsseln, wie es ein Browser täte
    $salt = substr($body, 0, 16);
    $recordSize = unpack('N', substr($body, 16, 4))[1];
    $keyLength = ord($body[20]);
    $asPublic = substr($body, 21, $keyLength);
    $encrypted = substr($body, 21 + $keyLength);
    $tag = substr($encrypted, -16);
    $cipher = substr($encrypted, 0, -16);

    $asPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $asPublic), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $shared = openssl_pkey_derive(openssl_pkey_get_public($asPem), $ua, 32);
    $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $plain = openssl_decrypt($cipher, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    $results['record_size'] = $recordSize === 4096 ? 1 : 0;
    $results['decrypts'] = $plain !== false && rtrim($plain, "\x02\0") === $message ? 1 : 0;
    $tamper = $encrypted; $tamper[0] = chr(ord($tamper[0]) ^ 1);
    $results['tamper_detected'] = openssl_decrypt(substr($tamper, 0, -16), 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag) === false ? 1 : 0;

    // VAPID-JWT mit frisch erzeugten Schlüsseln erstellen und mit dem öffentlichen Schlüssel prüfen
    $keys = WebPush::generateVapidKeys();
    Env::override(['VAPID_PUBLIC_KEY' => $keys['public'], 'VAPID_PRIVATE_KEY' => $keys['private'], 'VAPID_SUBJECT' => 'mailto:admin@localhost']);
    $jwt = WebPush::vapidJwt('https://push.example.invalid/send/abc');
    [$h, $c, $s] = explode('.', $jwt);
    $raw = WebPush::b64uDecode($s);
    $r = ltrim(substr($raw, 0, 32), "\0"); $sPart = ltrim(substr($raw, 32), "\0");
    $enc = static fn (string $v): string => (ord($v[0]) & 0x80 ? "\x02" . chr(strlen($v) + 1) . "\0" . $v : "\x02" . chr(strlen($v)) . $v);
    $seq = $enc($r) . $enc($sPart);
    $der = "\x30" . chr(strlen($seq)) . $seq;
    $pub = WebPush::b64uDecode($keys['public']);
    $pubPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $pub), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $results['jwt_signature_valid'] = openssl_verify($h . '.' . $c, $der, openssl_pkey_get_public($pubPem), OPENSSL_ALGO_SHA256) === 1 ? 1 : 0;
    $claims = json_decode(WebPush::b64uDecode($c), true);
    $results['jwt_audience'] = ($claims['aud'] ?? '') === 'https://push.example.invalid' ? 1 : 0;
} catch (Throwable $exception) {
    $results['exception'] = 0;
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
}
echo json_encode(['ok' => !in_array(0, $results, true), 'checks' => $results]), PHP_EOL;
