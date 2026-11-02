<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$assets = realpath(__DIR__ . '/../../modules/addons/sawbroker/assets');

if (strpos($path, '/assets/') === 0) {
    $file = realpath($assets . substr($path, strlen('/assets')));
    if ($file === false || strpos($file, $assets . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {
        http_response_code(404);
        return true;
    }

    $types = ['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'woff2' => 'font/woff2'];
    header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('Cache-Control: no-store');
    readfile($file);
    return true;
}

require __DIR__ . '/index.php';
