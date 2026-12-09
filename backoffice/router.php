<?php
// Lets the backoffice run on PHP's built-in server, next to the API, without changing the team's router.php:
//
//   cd <project folder>
//   php -S localhost:8001 backoffice/router.php
//
// then open http://localhost:8001  (the API keeps running on :8000 with the normal router.php)
//
// With MAMP/Apache you don't need this file: open http://localhost:8888/<project folder>/backoffice/

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = dirname(__DIR__);

// static files: the backoffice CSS and uploaded car photos
$static = [
    '#^/assets/[a-zA-Z0-9._-]+\.css$#D' => [__DIR__, 'text/css'],
    '#^/public/uploads/[a-zA-Z0-9._-]+\.(?:jpe?g|png|webp)$#Di' => [$root, null],
];
foreach ($static as $pattern => $info) {
    if (preg_match($pattern, $path) && is_file($info[0] . $path)) {
        header('Content-Type: ' . ($info[1] ?: mime_content_type($info[0] . $path)));
        header('X-Content-Type-Options: nosniff');
        readfile($info[0] . $path);
        return true;
    }
}

// pages: only the files in this folder (never includes/)
$pages = ['index.php', 'login.php', 'logout.php', 'cars.php', 'car-edit.php', 'sales.php',
          'export-sales.php', 'additions.php', 'users.php', 'logs.php', 'api-docs.php'];
$page = $path === '/' ? 'index.php' : ltrim($path, '/');
if (!in_array($page, $pages, true)) {
    http_response_code(404);
    echo 'Not found';
    return true;
}
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/' . $page;
require __DIR__ . '/' . $page;
return true;
