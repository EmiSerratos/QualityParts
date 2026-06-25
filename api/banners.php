<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

$root = dirname(__DIR__);
$patterns = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
$files = [];

foreach ($patterns as $ext) {
    foreach (glob($root . '/banner_*.' . $ext) ?: [] as $path) {
        $files[] = basename($path);
    }
}

$files = array_values(array_unique($files));
natsort($files);
$files = array_values($files);

echo json_encode([
    'ok' => true,
    'banners' => $files,
]);
