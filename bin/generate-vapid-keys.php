<?php

declare(strict_types=1);

// Erzeugt ein VAPID-Schlüsselpaar für Web-Push. Ausgabe in die .env des Servers übernehmen (nie ins Repository):
//   php bin/generate-vapid-keys.php mailto:<adresse-des-brautpaars>
require dirname(__DIR__) . '/app/Env.php';
require dirname(__DIR__) . '/app/WebPush.php';

$keys = WebPush::generateVapidKeys();
$subject = $argv[1] ?? 'mailto:admin@localhost';
echo 'VAPID_PUBLIC_KEY=' . $keys['public'] . PHP_EOL;
echo 'VAPID_PRIVATE_KEY=' . $keys['private'] . PHP_EOL;
echo 'VAPID_SUBJECT=' . $subject . PHP_EOL;
