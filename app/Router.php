<?php

namespace App;

/**
 * Minimal front-controller router.
 * Routes are matched in registration order; supports {param} segments.
 */
class Router
{
    private array $routes = [];
    /** @var callable[] */
    private array $globalMiddleware = [];

    public function addGlobalMiddleware(callable $middleware): void
    {
        $this->globalMiddleware[] = $middleware;
    }

    public function get(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, callable $handler, array $middleware): void
    {
        $this->routes[] = compact('method', 'path', 'handler', 'middleware');
    }

    public function dispatch(string $method, string $uri): void
    {
        // Support method override for PUT/DELETE from HTML forms
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper($_POST['_method']);
            if (in_array($override, ['PUT', 'DELETE'], true)) {
                $method = $override;
            }
        }

        $path = parse_url($uri, PHP_URL_PATH);
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            $params = $this->match($route['path'], $path);
            if ($params === null) {
                continue;
            }

            try {
                foreach ($this->globalMiddleware as $mw) {
                    $mw();
                }
                foreach ($route['middleware'] as $mw) {
                    $mw();
                }
                ($route['handler'])($params);
            } catch (\Throwable $e) {
                error_log('[Router] ' . $e->getMessage());
                http_response_code(500);
                echo 'An unexpected error occurred.';
            }
            return;
        }

        http_response_code(404);
        $notFoundView = __DIR__ . '/views/errors/404.php';
        if (is_file($notFoundView)) {
            require $notFoundView;
        } else {
            echo '404 Not Found';
        }
    }

    private function match(string $routePath, string $requestPath): ?array
    {
        $routeParts = explode('/', trim($routePath, '/'));
        $reqParts   = explode('/', trim($requestPath, '/'));

        if (count($routeParts) !== count($reqParts)) {
            return null;
        }

        $params = [];
        foreach ($routeParts as $i => $part) {
            if (preg_match('/^\{(\w+)\}$/', $part, $m)) {
                $params[$m[1]] = $reqParts[$i];
            } elseif ($part !== $reqParts[$i]) {
                return null;
            }
        }
        return $params;
    }
}
