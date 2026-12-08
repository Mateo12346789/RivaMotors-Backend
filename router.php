<?php
// Router for PHP's development server: php -S localhost:8000 router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/favicon.ico' || $path === '/api/openapi.yaml' ||
    (preg_match('#^/public/(?:css|uploads)/[a-zA-Z0-9._/-]+$#D', $path) &&
     strpos($path, '..') === false && is_file(__DIR__ . $path) &&
     preg_match('/\.(?:css|jpe?g|png|webp)$/iD', $path))) {
    return false;
}
if ($path !== '/' && $path !== '/index.php' && !preg_match('#^/api/v1(?:/|$)#', $path)) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo '{"error":{"code":"not_found","message":"Endpoint not found."}}';
    return;
}
require __DIR__ . '/index.php';
