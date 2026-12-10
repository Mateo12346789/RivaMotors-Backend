<?php
/**
 * Finds the controller method for a request, like the Router from our course project.
 *
 * The course router builds the controller from the URL itself (/event/details/3 → EventController::details).
 * This one has a list of routes instead, because the API documentation fixes the URLs,
 * for example /api/v1/cars/{slug}/finance.json.
 *
 * A {name} in a route becomes an argument of the method:
 * '/api/v1/cars/{id}/update' with the URL /api/v1/cars/5/update calls CarController::update($id) with $id = '5'.
 */
final class Router{
    // what each {name} in a route may be
    const PARTS = [
        'id' => '[0-9]+',                 // 5
        'slug' => '[a-z0-9-]+',           // volkswagen-golf-2022
        'order' => 'RM-[0-9]{4}-[0-9]+',  // RM-2026-00014
    ];

    private $routes = [];

    public function get($path, $controller, $action){
        $this->routes[] = ['GET', $path, $controller, $action];
    }

    public function post($path, $controller, $action){
        $this->routes[] = ['POST', $path, $controller, $action];
    }

    public function dispatch($method, $path){
        $allowed = []; // methods of the routes that have this path, for the 405 answer
        foreach ($this->routes as [$routeMethod, $routePath, $controller, $action]) {
            $params = $this->match($routePath, $path);
            if ($params === null) {
                continue;
            }
            if ($routeMethod !== $method) {
                $allowed[] = $routeMethod;
                continue;
            }
            (new $controller())->$action(...$params);
            return;
        }

        if (!$allowed) {
            (new Controller())->fail('not_found', 'API endpoint not found.', 404);
        }
        header('Allow: ' . implode(', ', $allowed) . ', OPTIONS');
        if ($method === 'OPTIONS') { // the browser asks first what it may send (CORS preflight)
            http_response_code(204);
            return;
        }
        (new Controller())->fail('method_not_allowed', 'Use ' . implode(' or ', $allowed) . ' for this endpoint.', 405);
    }

    // '/api/v1/cars/{id}/update' and '/api/v1/cars/5/update' give ['id' => '5']; null when the path doesn't fit
    private function match($routePath, $path){
        $pattern = preg_quote($routePath, '#');
        foreach (self::PARTS as $name => $part) {
            $pattern = str_replace('\{' . $name . '\}', '(?<' . $name . '>' . $part . ')', $pattern);
        }
        if (!preg_match('#^' . $pattern . '$#', $path, $matches)) {
            return null;
        }
        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY); // keep only the named parts
    }
}
