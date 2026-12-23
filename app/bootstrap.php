<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/app/Env.php';
require APP_ROOT . '/app/Database.php';
require APP_ROOT . '/app/Security.php';
require APP_ROOT . '/app/NameMatcher.php';
require APP_ROOT . '/app/Csrf.php';
require APP_ROOT . '/app/Auth.php';
require APP_ROOT . '/app/Settings.php';
require APP_ROOT . '/app/Planning.php';
require APP_ROOT . '/app/Packing.php';
require APP_ROOT . '/app/Budget.php';
require APP_ROOT . '/app/Music.php';
require APP_ROOT . '/app/Mailer.php';
require APP_ROOT . '/app/WebPush.php';
require APP_ROOT . '/app/Notifications.php';
require APP_ROOT . '/app/QrCode.php';
require APP_ROOT . '/app/SwissQrBill.php';
require APP_ROOT . '/app/helpers.php';

Env::load(APP_ROOT . '/.env');
date_default_timezone_set('UTC');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_name('hochzeit_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', '2592000');
ini_set('display_errors', '0');
session_start();

Security::sendHeaders();

Database::migrate(APP_ROOT . '/database/schema.sql');
Auth::bootRememberedLogin();
date_default_timezone_set(event_timezone()->getName());
