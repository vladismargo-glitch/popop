<?php
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    return;
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = trim(getenv('APP_BASE_PATH') ?: '', '/');
$prefix = $base === '' ? '' : '/' . $base;
if ($path === $prefix . '/css/style.css') {
    header('Content-Type: text/css; charset=utf-8');
    readfile(__DIR__ . '/css/style.css');
    return;
}
require __DIR__ . '/index.php';
