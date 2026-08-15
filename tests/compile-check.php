<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (!function_exists('opcache_compile_file')) {
    echo json_encode(['available' => false], JSON_THROW_ON_ERROR);
    exit;
}

$root = dirname(__DIR__);
$directories = ['app', 'templates'];
$files = [$root . '/index.php.stage'];
foreach ($directories as $directory) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}

$errors = [];
foreach ($files as $file) {
    try {
        if (!opcache_compile_file($file)) {
            $errors[] = str_replace($root . '/', '', $file);
        }
    } catch (Throwable $exception) {
        $errors[] = str_replace($root . '/', '', $file) . ': ' . $exception->getMessage();
    }
}

echo json_encode([
    'available' => true,
    'checked' => count($files),
    'errors' => $errors,
], JSON_THROW_ON_ERROR);
