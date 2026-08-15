<?php

declare(strict_types=1);

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');

$password = $_POST['password'] ?? '';
if (!is_string($password) || strlen($password) < 20) {
    http_response_code(400);
    exit;
}

echo password_hash($password, PASSWORD_DEFAULT);
