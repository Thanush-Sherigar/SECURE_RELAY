<?php
// core/Router.php

class Router {
    protected $routes = [];

    public function get($uri, $controller) {
        $this->routes['GET'][$uri] = $controller;
    }

    public function post($uri, $controller) {
        $this->routes['POST'][$uri] = $controller;
    }

    public function dispatch($uri, $method) {
        $uri = parse_url($uri, PHP_URL_PATH);
        if (array_key_exists($uri, $this->routes[$method])) {
            $controller = $this->routes[$method][$uri];
            $this->callAction($controller);
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Endpoint not found"]);
        }
    }

    protected function callAction($controller) {
        // Expected format: 'ControllerName@methodName'
        list($class, $method) = explode('@', $controller);
        
        // Autoloading (manual for this simple prototype if no composer)
        // In a real scenario, we'd use composer psr-4.
        // For now, we assume classes are require'd in index.php or autoloaded via a simple spl_autoload_register
        
        if (class_exists($class)) {
            $instance = new $class();
            if (method_exists($instance, $method)) {
                $instance->$method();
            } else {
                throw new Exception("Method $method not found in controller $class");
            }
        } else {
             throw new Exception("Controller $class not found");
        }
    }
}
