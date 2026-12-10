<?php
// Prefer php artisan serve. Compatibility with php -S localhost:8000 router.php.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = realpath(__DIR__.'/public'.$path);
$public = realpath(__DIR__.'/public').DIRECTORY_SEPARATOR;
if ($file && str_starts_with($file, $public) && is_file($file) && pathinfo($file,PATHINFO_EXTENSION)!=='php') {
    $types=['json'=>'application/json','yaml'=>'application/yaml','css'=>'text/css','js'=>'application/javascript','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','webp'=>'image/webp','ico'=>'image/x-icon'];
    header('Content-Type: '.($types[pathinfo($file,PATHINFO_EXTENSION)]??'application/octet-stream'));
    readfile($file);return;
}
require __DIR__.'/public/index.php';
