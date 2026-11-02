<?php
session_start();

require 'app/model/Model.php';
require 'app/controller/Controller.php';
require 'app/model/UserModel.php';
require 'app/controller/AuthController.php';
require 'app/controller/AdminController.php';
require 'app/controller/SalesmanController.php';
require 'app/controller/UserController.php';
require 'app/controller/GuestController.php';
/**
 * list of every page that exists, if login page requested
 * run login() method inside AuthController
 */
$routes = [
    'login'    => ['AuthController', 'login'], // list of every page that exists
    'logout'   => ['AuthController', 'logout'],
    'admin'    => ['AdminController', 'dashboard'],
    'salesman' => ['SalesmanController', 'dashboard'],
    'user'     => ['UserController', 'dashboard'],
    'guest' => ['GuestController', 'dashboard'],
    'register' => ['AuthController', 'register'],
];

$route = $_GET['route'] ?? 'login'; // page that user requested 

if (!isset($routes[$route])) { // page not found
    exit('Page not found');
}

// checks if requested page is in the list
$controller = new $routes[$route][0]();
$method = $routes[$route][1];
$controller->$method();