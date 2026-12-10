<?php
// Router for PHP's development server: php -S localhost:8000 router.php
// uploaded car photos in public/uploads/ are sent as files, everything else goes to index.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/public/uploads/[a-zA-Z0-9._-]+\.(?:jpe?g|png|webp)$#D', $path) && is_file(__DIR__ . $path)) {
    return false;
}
require __DIR__ . '/index.php';
