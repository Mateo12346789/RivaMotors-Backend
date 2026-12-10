<?php
// loads a class the first time it is used, so index.php needs no require for every file:
// new CarModel() → app/model/CarModel.php, new Router() → app/router/Router.php
spl_autoload_register(function ($className) {
    foreach (['router', 'model', 'controller'] as $directory) {
        $file = __DIR__ . '/' . $directory . '/' . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
