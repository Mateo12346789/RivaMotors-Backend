<?php
date_default_timezone_set('UTC');
require 'app/autoloader.php';

// the part of the URL after the project folder and index.php:
// /BackendTeam/index.php/api/v1/cars.json → /api/v1/cars.json
// shortcut: assumes the project folder is inside the web root, true for MAMP and php -S
$folder = substr(__DIR__, strlen(rtrim($_SERVER['DOCUMENT_ROOT'], '/')));
$path = substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen($folder));
$path = preg_replace('#^/index\.php#', '', $path) ?: '/';

// any error nobody caught ends up here: send a JSON error instead of a PHP error page
set_exception_handler(function ($e) {
    if ($e instanceof PDOException && $e->getCode() == '23000') { // MySQL: duplicate value or row still used by another table
        (new Controller())->fail('conflict', 'This conflicts with existing data (duplicate value, or the record is still in use).', 409);
    }
    error_log($e); // goes to /Applications/MAMP/logs/php_error.log
    (new Controller())->fail('server_error', 'Something went wrong on the server.', 500);
});

Controller::headers();
$router = new Router();

// anyone: the endpoints from the frontend team's API documentation
$router->get('/', 'Controller', 'info');
$router->get('/api/v1/index.json', 'Controller', 'info');
$router->get('/api/v1/cars.json', 'CarController', 'index');
$router->get('/api/v1/cars/{slug}.json', 'CarController', 'show');
$router->get('/api/v1/cars/{slug}/additions.json', 'CarController', 'additions');
$router->get('/api/v1/cars/{slug}/finance.json', 'CarController', 'finance');
$router->get('/api/v1/additions.json', 'AdditionController', 'index');
$router->get('/api/v1/filters.json', 'CarController', 'filters');

// accounts: everyone logs in here and gets a token
$router->post('/api/v1/register', 'AuthController', 'register');
$router->post('/api/v1/login', 'AuthController', 'login');
$router->post('/api/v1/logout', 'AuthController', 'logout');

// buyers (logged in)
$router->post('/api/v1/sales', 'SaleController', 'create');
$router->get('/api/v1/sales.json', 'SaleController', 'index');
$router->get('/api/v1/sales/{order}.json', 'SaleController', 'show');
$router->get('/api/v1/favorites.json', 'FavoriteController', 'index');
$router->post('/api/v1/favorites/{slug}', 'FavoriteController', 'add');
$router->post('/api/v1/favorites/{slug}/delete', 'FavoriteController', 'remove');

// salesmen and admins
$router->post('/api/v1/sales/{order}/complete', 'SaleController', 'complete');
$router->post('/api/v1/sales/{order}/cancel', 'SaleController', 'cancel');
$router->post('/api/v1/cars', 'CarController', 'create');
$router->post('/api/v1/cars/{id}/update', 'CarController', 'update');
$router->post('/api/v1/cars/{id}/delete', 'CarController', 'delete');
$router->post('/api/v1/cars/{id}/additions', 'CarController', 'setAdditions');
$router->get('/api/v1/cars/{id}/images.json', 'CarImageController', 'index');
$router->post('/api/v1/cars/{id}/images', 'CarImageController', 'upload');
$router->post('/api/v1/images/{id}/delete', 'CarImageController', 'delete');

// admins
$router->get('/api/v1/additions/all.json', 'AdditionController', 'all');
$router->post('/api/v1/additions', 'AdditionController', 'create');
$router->post('/api/v1/additions/{id}/update', 'AdditionController', 'update');
$router->get('/api/v1/users.json', 'UserController', 'index');
$router->post('/api/v1/users', 'UserController', 'create');
$router->post('/api/v1/users/{id}/role', 'UserController', 'changeRole');
$router->post('/api/v1/users/{id}/delete', 'UserController', 'delete');

$router->dispatch($_SERVER['REQUEST_METHOD'], $path);
