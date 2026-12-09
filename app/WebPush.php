<?php

declare(strict_types=1);

/**
 * Web-Push ohne Abhängigkeiten: VAPID (RFC 8292) und Nachrichtenverschlüsselung aes128gcm (RFC 8291 / RFC 8188).
 * Schlüssel stehen in der .env: VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY (je base64url) und VAPID_SUBJECT (mailto:…).
 */
final class WebPush
{
    private const SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';
    private const SEC1_PREFIX = '30770201010420';
    private const SEC1_MIDDLE = 'a00a06082a8648ce3d030107a144034200';
    public const MAX_PAYLOAD = 3500;

    public static function b64uEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public static function b64uDecode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
    }

    public static function isConfigured(): bool
    {
        return self::publicKey() !== '' && Env::get('VAPID_PRIVATE_KEY', '') !== '';
    }

    public static function publicKey(): string
    {
        return trim((string) Env::get('VAPID_PUBLIC_KEY', ''));
    }

    /** @return array{public:string, private:string} base64url-codierte Schlüssel (öffentlich: 65-Byte-Punkt, privat: 32 Byte) */
    public static function generateVapidKeys(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($key === false) {
            throw new RuntimeException('Schlüsselerzeugung fehlgeschlagen.');
        }
        $ec = openssl_pkey_get_details($key)['ec'];
        return [
            'public' => self::b64uEncode("\x04" . self::pad($ec['x']) . self::pad($ec['y'])),
            'private' => self::b64uEncode(self::pad($ec['d'])),
        ];
    }

    private static function pad(string $value): string
    {
        return str_pad($value, 32, "\0", STR_PAD_LEFT);
    }

    /** Schlüsselressource aus einem rohen öffentlichen Punkt (65 Byte, unkomprimiert). */
    private static function publicKeyFromPoint(string $point): OpenSSLAsymmetricKey
    {
        $der = hex2bin(self::SPKI_PREFIX) . $point;
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $key = openssl_pkey_get_public($pem);
        if ($key === false) {
            throw new InvalidArgumentException('Ungültiger öffentlicher Schlüssel.');
        }
        return $key;
    }

    private static function privateKeyFromRaw(string $private, string $point): OpenSSLAsymmetricKey
    {
        $der = hex2bin(self::SEC1_PREFIX) . self::pad($private) . hex2bin(self::SEC1_MIDDLE) . $point;
        $pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
        $key = openssl_pkey_get_private($pem);
        if ($key === false) {
            throw new InvalidArgumentException('Ungültiger privater Schlüssel.');
        }
        return $key;
    }

    /** ECDSA-Signatur im DER-Format in die rohe Form R||S (64 Byte) umwandeln, wie sie JWT (ES256) verlangt. */
    private static function derToRaw(string $der): string
    {
        $offset = 2 + ((ord($der[1]) & 0x80) ? (ord($der[1]) & 0x7f) : 0);
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            $length = ord($der[$offset + 1]);
            $parts[] = substr($der, $offset + 2, $length);
            $offset += 2 + $length;
        }
        return implode('', array_map(static fn (string $part): string => str_pad(ltrim($part, "\0"), 32, "\0", STR_PAD_LEFT), $parts));
    }

    /** VAPID-JWT (ES256) für den Push-Dienst, an den gesendet wird. */
    public static function vapidJwt(string $endpoint, ?int $now = null): string
    {
        $parts = parse_url($endpoint);
        $audience = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $claims = ['aud' => $audience, 'exp' => ($now ?? time()) + 12 * 3600, 'sub' => (string) Env::get('VAPID_SUBJECT', 'mailto:admin@localhost')];
        $signingInput = self::b64uEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'], JSON_THROW_ON_ERROR))
            . '.' . self::b64uEncode(json_encode($claims, JSON_THROW_ON_ERROR));
        $key = self::privateKeyFromRaw(self::b64uDecode((string) Env::get('VAPID_PRIVATE_KEY', '')), self::b64uDecode(self::publicKey()));
        if (!openssl_sign($signingInput, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('JWT konnte nicht signiert werden.');
        }
        return $signingInput . '.' . self::b64uEncode(self::derToRaw($der));
    }

    /**
     * Verschlüsselt eine Nachricht für ein Abonnement (aes128gcm, ein Datensatz).
     *
     * @param string $p256dh öffentlicher Schlüssel des Browsers (base64url)
     * @param string $auth Auth-Secret des Browsers (base64url)
     * @param string|null $salt nur für Tests: feste 16-Byte-Salt
     * @param array{public:string, private:string}|null $sender nur für Tests: fester Absender-Schlüssel (rohe Bytes)
     */
    public static function encrypt(string $payload, string $p256dh, string $auth, ?string $salt = null, ?array $sender = null): string
    {
        if (strlen($payload) > self::MAX_PAYLOAD) {
            throw new InvalidArgumentException('Die Nachricht ist zu lang.');
        }
        $uaPublic = self::b64uDecode($p256dh);
        $authSecret = self::b64uDecode($auth);
        if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04" || strlen($authSecret) < 16) {
            throw new InvalidArgumentException('Ungültiges Abonnement.');
        }

        if ($sender === null) {
            $generated = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
            $ec = openssl_pkey_get_details($generated)['ec'];
            $asPublic = "\x04" . self::pad($ec['x']) . self::pad($ec['y']);
            $asPrivate = $generated;
        } else {
            $asPublic = $sender['public'];
            $asPrivate = self::privateKeyFromRaw($sender['private'], $asPublic);
        }

        $shared = openssl_pkey_derive(self::publicKeyFromPoint($uaPublic), $asPrivate, 32);
        if ($shared === false) {
            throw new RuntimeException('ECDH fehlgeschlagen.');
        }
        $salt ??= random_bytes(16);
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) {
            throw new RuntimeException('Verschlüsselung fehlgeschlagen.');
        }
        return $salt . pack('N', 4096) . chr(strlen($asPublic)) . $asPublic . $cipher . $tag;
    }

    /**
     * Sendet eine Nachricht. Rückgabe: HTTP-Status des Push-Dienstes (201 = angenommen, 404/410 = Abonnement ungültig,
     * 0 = Verbindungsfehler oder keine VAPID-Schlüssel; zählt nie als Fehler des Abonnements).
     *
     * @param array{endpoint:string, p256dh:string, auth:string} $subscription
     */
    public static function send(array $subscription, string $payload, int $ttl = 86400): int
    {
        if (!self::isConfigured()) {
            return 0;
        }
        $endpoint = (string) $subscription['endpoint'];
        if (!preg_match('#^https://#i', $endpoint) && Env::get('PUSH_ALLOW_INSECURE', '') !== '1') {
            return 0;
        }
        $body = self::encrypt($payload, (string) $subscription['p256dh'], (string) $subscription['auth']);
        $handle = curl_init($endpoint);
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Authorization: vapid t=' . self::vapidJwt($endpoint) . ', k=' . self::publicKey(),
                'Content-Encoding: aes128gcm',
                'Content-Type: application/octet-stream',
                'Content-Length: ' . strlen($body),
                'TTL: ' . $ttl,
                'Urgency: normal',
            ],
        ]);
        curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);
        return $status;
    }
}
