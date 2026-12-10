<?php
// CORS: lets a website on any other domain call the API from the browser (Access-Control-Allow-Origin: *)
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'Accept', 'Authorization'],
    'exposed_headers' => ['Location', 'X-Request-ID'],
    'max_age' => 0,
    'supports_credentials' => false,
];
