<?php

declare(strict_types=1);

// Verschickt fällige zeitgesteuerte Push-Meldungen. Per Cron alle 5 bis 10 Minuten ausführen:
//   */10 * * * * /usr/bin/php /pfad/zum/projekt/bin/notify.php >> /pfad/zum/projekt/storage/logs/notify.log 2>&1
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

$result = Notifications::dispatchDue();
if ($result['sent'] > 0) {
    echo date('c') . ' ' . $result['sent'] . " Meldung(en) gesendet\n";
}
