<?php

namespace ApexTrade\Core;

use Throwable;

class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler, bool $auth = false, bool $admin = false): void
    {
        $this->add('GET', $path, $handler, $auth, $admin);
    }

    public function post(string $path, callable|array $handler, bool $auth = false, bool $admin = false): void
    {
        $this->add('POST', $path, $handler, $auth, $admin);
    }

    public function put(string $path, callable|array $handler, bool $auth = false, bool $admin = false): void
    {
        $this->add('PUT', $path, $handler, $auth, $admin);
    }

    public function delete(string $path, callable|array $handler, bool $auth = false, bool $admin = false): void
    {
        $this->add('DELETE', $path, $handler, $auth, $admin);
    }

    public function dispatch(Request $request): void
    {
        try {
            foreach ($this->routes as $route) {
                if ($route['method'] !== $request->method) {
                    continue;
                }

                $matches = [];
                if (!preg_match($route['pattern'], $request->path, $matches)) {
                    continue;
                }

                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                if ($route['auth']) {
                    $request->user = Auth::userFromRequest($request);
                    if (!$request->user) {
                        Response::error('Unauthenticated', 401);
                        return;
                    }
                }

                if ($route['admin'] && !(bool) ($request->user['is_admin'] ?? false)) {
                    Response::error('Admin access required', 403);
                    return;
                }

                $this->call($route['handler'], $request, $params);
                return;
            }

            Response::error('Route not found', 404);
        } catch (Throwable $e) {
            if (config_value('app.debug', false)) {
                Response::json(['error' => ['message' => $e->getMessage(), 'code' => 500]], 500);
                return;
            }
            Response::error('Server error', 500);
        }
    }

    private function add(string $method, string $path, callable|array $handler, bool $auth, bool $admin): void
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', '/' . trim($path, '/'));
        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
            'auth' => $auth,
            'admin' => $admin,
        ];
    }

    private function call(callable|array $handler, Request $request, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            $controller->$method($request, ...array_values($params));
            return;
        }

        $handler($request, ...array_values($params));
    }
}

