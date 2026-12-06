<?php

declare(strict_types=1);

/** Benachrichtigungen an das Brautpaar und die Tafelmajore (E-Mail, später auch Push). */
final class Notifications
{
    /**
     * Informiert Brautpaar und Tafelmajor per E-Mail über eine neue Anmeldung. Die Mails enthalten nur Zahlen und den
     * Haushaltsnamen, keine Allergene oder Bemerkungen.
     *
     * @param array<string, mixed> $group
     * @param array<int, array{attendance:string, menu_choice:?string, allergens:?string, note:?string}> $answers
     */
    public static function onRsvpSubmitted(array $group, array $answers): void
    {
        try {
            $yes = count(array_filter($answers, static fn (array $a): bool => $a['attendance'] === 'yes'));
            $no = count($answers) - $yes;
            $vegetarian = count(array_filter($answers, static fn (array $a): bool => $a['menu_choice'] === 'vegetarian'));
            $meat = count(array_filter($answers, static fn (array $a): bool => $a['menu_choice'] === 'meat'));
            $hasNotes = array_filter($answers, static fn (array $a): bool => ($a['allergens'] ?? '') !== '' || ($a['note'] ?? '') !== '') !== [];

            $lines = [
                'Neue Anmeldung von ' . (string) $group['display_name'] . '.',
                '',
                'Zusagen: ' . $yes,
                'Absagen: ' . $no,
            ];
            if ($yes > 0) {
                $lines[] = 'Menü: ' . $vegetarian . ' vegetarisch, ' . $meat . ' Fleisch';
                $lines[] = 'Angaben zu Allergien oder Bemerkungen: ' . ($hasNotes ? 'ja' : 'nein');
            }
            $subject = 'Neue Anmeldung: ' . (string) $group['display_name'];

            $coupleBody = implode("\n", $lines) . "\n\nDetails: " . site_base_url() . "/brautpaar/anmeldungen\n";
            $toastmasterBody = implode("\n", $lines) . "\n\nDie Einzelheiten (auch zu Allergien) hat das Brautpaar.\n";

            $couple = trim((string) setting('change_contact', ''));
            $toastmaster = trim((string) setting('toastmaster_email', ''));
            if ($couple !== '') {
                Mailer::send($couple, $subject, $coupleBody);
            }
            if ($toastmaster !== '' && strcasecmp($toastmaster, $couple) !== 0) {
                Mailer::send($toastmaster, $subject, $toastmasterBody);
            }
        } catch (Throwable $exception) {
            error_log('Notifications::onRsvpSubmitted: ' . $exception->getMessage());
        }
    }
}
