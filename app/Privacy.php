<?php

declare(strict_types=1);

final class Privacy
{
    public static function purgeIfDue(): void
    {
        $deadline = setting_datetime('privacy_delete_at');
        if ($deadline === null || now_in_event_timezone() < $deadline) {
            return;
        }

        $pdo = Database::connection();
        $check = $pdo->prepare('SELECT purge_key FROM privacy_purges WHERE purge_key = :purge_key');
        $purgeKey = 'personal_data_' . substr(hash('sha256', $deadline->format(DATE_ATOM)), 0, 24);
        $check->execute(['purge_key' => $purgeKey]);
        if ($check->fetchColumn() !== false) {
            return;
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec('DELETE FROM rsvp_answers');
            $pdo->exec('DELETE FROM rsvp_submissions');
            $pdo->exec('DELETE FROM wishlist_reservations');
            $pdo->exec('DELETE FROM wall_messages');
            $insert = $pdo->prepare('INSERT INTO privacy_purges (purge_key) VALUES (:purge_key)');
            $insert->execute(['purge_key' => $purgeKey]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
