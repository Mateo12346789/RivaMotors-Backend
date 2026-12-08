<?php
date_default_timezone_set('UTC');

require 'app/model/Model.php';
require 'app/controller/Controller.php';
require 'app/model/UserModel.php';
require 'app/model/CarModel.php';
require 'app/model/AdditionModel.php';
require 'app/model/FavoriteModel.php';
require 'app/model/SaleModel.php';
require 'app/controller/AuthController.php';
require 'app/controller/AdminController.php';
require 'app/controller/SalesmanController.php';
require 'app/controller/UserController.php';
require 'app/controller/GuestController.php';
require 'app/controller/CarController.php';
require 'app/controller/AdditionController.php';
require 'app/controller/FavoriteController.php';
require 'app/controller/SaleController.php';
require 'app/controller/ApiController.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$apiPath = preg_match('#/api/v1(?:/|$)#', $path, $match, PREG_OFFSET_CAPTURE)
    ? substr($path, $match[0][1]) : null;

// any error nobody caught ends up here: log it and send a JSON error instead of a PHP error page
set_exception_handler(function ($e) use ($apiPath) {
    if ($apiPath !== null) {
        error_log($e);
        (new ApiController())->fail('server_error', 'Something went wrong on the server.', 500);
    }
    if ($e instanceof PDOException && $e->getCode() == '23000') { // MySQL: duplicate value or row still used by another table
        (new Controller())->error('This conflicts with existing data (duplicate value, or the record is still in use)', 409);
    }
    error_log($e); // goes to /Applications/MAMP/logs/php_error.log
    (new Controller())->error('Something went wrong on the server', 500);
});

if ($apiPath !== null) {
    (new ApiController())->dispatch($apiPath);
    exit;
}

session_start();

/**
 * list of every page that exists, if login page requested
 * run login() method inside AuthController
 * third value = request method the route needs (routes that change data only accept POST)
 */
$routes = [
    'login'    => ['AuthController', 'login'], // list of every page that exists
    'logout'   => ['AuthController', 'logout'],
    'admin'    => ['AdminController', 'dashboard'],
    'salesman' => ['SalesmanController', 'dashboard'],
    'user'     => ['UserController', 'dashboard'],
    'guest' => ['GuestController', 'dashboard'],
    'register' => ['AuthController', 'register'],

    // JSON routes
    'cars'             => ['CarController', 'index'],
    'car'              => ['CarController', 'show'],
    'car/create'       => ['CarController', 'create', 'POST'],
    'car/update'       => ['CarController', 'update', 'POST'],
    'car/delete'       => ['CarController', 'delete', 'POST'],
    'car/image/upload' => ['CarController', 'uploadImage', 'POST'],
    'car/image/delete' => ['CarController', 'deleteImage', 'POST'],
    'car/additions'    => ['CarController', 'setAdditions', 'POST'],

    'additions'        => ['AdditionController', 'index'],
    'addition/create'  => ['AdditionController', 'create', 'POST'],
    'addition/update'  => ['AdditionController', 'update', 'POST'],

    'favorites'        => ['FavoriteController', 'index'],
    'favorite/add'     => ['FavoriteController', 'add', 'POST'],
    'favorite/remove'  => ['FavoriteController', 'remove', 'POST'],

    'sales'            => ['SaleController', 'index'],
    'sale'             => ['SaleController', 'show'],
    'sale/create'      => ['SaleController', 'create', 'POST'],
    'sale/complete'    => ['SaleController', 'complete', 'POST'],
    'sale/cancel'      => ['SaleController', 'cancel', 'POST'],

    'users'            => ['AdminController', 'users'],
    'user/create'      => ['AdminController', 'createUser', 'POST'],
    'user/role'        => ['AdminController', 'changeRole', 'POST'],
    'user/delete'      => ['AdminController', 'deleteUser', 'POST'],
];

$route = $_GET['route'] ?? 'login'; // page that user requested

if (!isset($routes[$route])) { // page not found
    (new Controller())->error('Page not found', 404);
}

if (isset($routes[$route][2]) && $_SERVER['REQUEST_METHOD'] !== $routes[$route][2]) {
    (new Controller())->error('This route only accepts ' . $routes[$route][2] . ' requests', 405);
}

// checks if requested page is in the list
$controller = new $routes[$route][0]();
$method = $routes[$route][1];
$controller->$method();
