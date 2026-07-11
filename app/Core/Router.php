<?php

namespace App\Core;

class Router
{
    protected $routes = [];

    private function addRoute($route, $controller, $action, $method)
    {
        $this->routes[$method][$route] = ['controller' => $controller, 'action' => $action];
    }

    public function get($route, $controller, $action)
    {
        $this->addRoute($route, $controller, $action, 'GET');
    }

    public function post($route, $controller, $action)
    {
        $this->addRoute($route, $controller, $action, 'POST');
    }

    public function dispatch($uri)
    {
        $scriptName = dirname($_SERVER['SCRIPT_NAME']); // /APOE/modular-poe/public
        // Ensure replacement matches correctly
        if ($scriptName !== '/' && $scriptName !== '\\') {
            $uri = str_replace($scriptName, '', $uri);
        }
        $uri = '/' . trim($uri, '/');

        $method = $_SERVER['REQUEST_METHOD'];

        if ($method === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!$token || $token !== ($_SESSION['csrf_token'] ?? '')) {
                http_response_code(403);
                die("CSRF Token Verification Failed.");
            }
        }

        if (strpos($uri, '?') !== false) {
            $uri = substr($uri, 0, strpos($uri, '?'));
        }

        if (!isset($this->routes[$method])) {
            echo "404 Not Found";
            return;
        }

        foreach ($this->routes[$method] as $route => $val) {
            // Convert route to regex: /user/{id} -> /user/([a-zA-Z0-9_-]+)
            $pattern = "@^" . preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([a-zA-Z0-9_-]+)', $route) . "$@D";

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // Remove full match

                // Instantiate Controller (core or modular namespaced)
                $controllerClass = $val['controller'];
                if (strpos($controllerClass, '\\') === false) {
                    $controllerClass = "App\\Controllers\\" . $controllerClass;
                }

                if (class_exists($controllerClass)) {
                    $controller = new $controllerClass();
                    call_user_func_array([$controller, $val['action']], $matches);
                    return;
                } else {
                    die("Controller class not found: " . $controllerClass);
                }
            }
        }

        echo "404 Not Found";
    }
}
