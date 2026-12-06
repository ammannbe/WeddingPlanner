<?php

declare(strict_types=1);

/**
 * Minimaler Mailversand über den Server-MTA (sendmail). Fehler werden nur protokolliert und blockieren nie
 * eine Anfrage. Absender: MAIL_FROM aus der .env, sonst noreply@<Domain der Anfrage>.
 */
final class Mailer
{
    public static function fromAddress(): string
    {
        $from = trim((string) Env::get('MAIL_FROM', ''));
        if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL) !== false) {
            return $from;
        }
        $host = preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
        return 'noreply@' . ($host !== '' ? $host : 'localhost');
    }

    public static function send(string $to, string $subject, string $body): bool
    {
        $to = trim($to);
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $from = self::fromAddress();
        $subject = preg_replace('/[\r\n]+/', ' ', $subject) ?? $subject;
        $headers = [
            'From: ' . $from,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Auto-Response-Suppress: All',
        ];
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $sent = @mail($to, $encodedSubject, str_replace("\r\n", "\n", $body), implode("\r\n", $headers), '-f' . $from);
        if (!$sent) {
            error_log('Mailer: Versand an einen Empfänger fehlgeschlagen.');
        }
        return $sent;
    }
}
