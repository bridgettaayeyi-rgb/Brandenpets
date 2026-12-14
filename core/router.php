<?php

class Router
{
    private $routes = [];

    // Register a route
    public function add($page, $controller, $method, $httpMethod = 'GET')
    {
        $httpMethod = strtoupper($httpMethod);

        $this->routes[$page][$httpMethod] = [
            'controller' => $controller,
            'method' => $method
        ];
    }

    // Register a GET route
    public function get($page, $controller, $method)
    {
        $this->add($page, $controller, $method, 'GET');
    }

    // Register a POST route
    public function post($page, $controller, $method)
    {
        $this->add($page, $controller, $method, 'POST');
    }

    // Process the incoming request
    public function dispatch()
    {
        $page = $_GET['page'] ?? 'home';
        $httpMethod = $_SERVER['REQUEST_METHOD'];

        if (!is_string($page) || !isset($this->routes[$page])) {
            http_response_code(404);
            requestError('Page not found.', 404);
        }

        if (!isset($this->routes[$page][$httpMethod])) {
            http_response_code(405);

            header(
                'Allow: ' . implode(', ', array_keys($this->routes[$page]))
            );

            requestError('Method not allowed.', 405);
        }

        $route = $this->routes[$page][$httpMethod];

        $controllerName = $route['controller'];
        $methodName = $route['method'];

        if (!class_exists($controllerName)) {
            throw new RuntimeException('Controller not available.');
        }

        $controller = new $controllerName();

        if (!is_callable([$controller, $methodName])) {
            throw new RuntimeException('Controller method not available.');
        }

        $controller->$methodName();
    }
}
