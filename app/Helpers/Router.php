<?php

namespace App\Helpers;

class Router
{
    private array $routes = [];
    private array $middleware = [];

    public function get(string $path, $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, $handler, array $middleware = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, $handler, array $middleware = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, $handler, array $middleware): void
    {
        $pattern = preg_replace('/\/:([^\/]+)/', '/(?P<$1>[^/]+)', $path);
        $this->routes[] = compact('method', 'path', 'pattern', 'handler', 'middleware');
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = strtok($uri, '?');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            $pattern = '#^' . $route['pattern'] . '$#';
            if (!preg_match($pattern, $uri, $matches)) continue;

            // Extract named params
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            // Run middleware
            foreach ($route['middleware'] as $mw) {
                $mwClass = "App\\Middleware\\{$mw}";
                (new $mwClass())->handle();
            }

            // Dispatch handler
            if (is_callable($route['handler'])) {
                call_user_func($route['handler'], $params);
            } elseif (is_string($route['handler'])) {
                [$class, $method_name] = explode('@', $route['handler']);
                $fqcn = "App\\Controllers\\{$class}";
                (new $fqcn())->$method_name($params);
            }
            return;
        }

        http_response_code(404);
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            json_response(['error' => 'Not found'], 404);
        } else {
            view('errors.404');
        }
    }
}
