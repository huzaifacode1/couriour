<?php
declare(strict_types=1);

namespace Core;

class Router {
    private array $routes = [];

    /**
     * Registers a route with HTTP method, path, and callback
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param string $path Route path with optional params e.g. /admin/login
     * @param callable|string $handler Controller@method string or callable
     */
    public function register(string $method, string $path, $handler): void {
        $method = strtoupper($method);
        $this->routes[$method][$path] = $handler;
    }

    /**
     * Dispatch the current request to the matched route handler
     */
    public function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Strip query string (?...)
        $uri = strtok($uri, '?');

        $method = strtoupper($method);

        if (!isset($this->routes[$method])) {
            $this->sendNotFound();
            return;
        }

        foreach ($this->routes[$method] as $route => $handler) {
            $routePattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_-]*)\}#', '(?P<$1>[^/]+)', $route);
            $routePattern = '#^' . $routePattern . '$#';

            if (preg_match($routePattern, $uri, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                $this->invokeHandler($handler, $params);
                return;
            }
        }
        $this->sendNotFound();
    }

    /**
     * Invoke a route handler with parameters
     * @param callable|string $handler
     * @param array $params
     */
    private function invokeHandler($handler, array $params): void {
        try {
            if (is_callable($handler)) {
                call_user_func_array($handler, $params);
                return;
            }

            if (is_string($handler)) {
                // Format: ControllerClass@method
                [$class, $method] = explode('@', $handler);
                if (!class_exists($class)) {
                    $this->sendServerError("Controller class $class not found");
                    return;
                }

                $controller = new $class();
                if (!method_exists($controller, $method)) {
                    $this->sendServerError("Method $method not found in controller $class");
                    return;
                }

                call_user_func_array([$controller, $method], $params);
                return;
            }

            $this->sendServerError('Invalid route handler');
        } catch (\Throwable $e) {
            $this->sendServerError('Internal Server Error: ' . $e->getMessage());
        }
    }

    private function sendNotFound(): void {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Route not found']);
    }

    private function sendServerError(string $message): void {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
    }
}
