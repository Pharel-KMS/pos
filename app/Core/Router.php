<?php
namespace SmartPOS\Core;

final class Router
{
    private array $routes = [];
    public function get(string $path, callable|array $handler): void { $this->routes[] = ['GET', $path, $handler]; }
    public function post(string $path, callable|array $handler): void { $this->routes[] = ['POST', $path, $handler]; }
    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $route = $_GET['route'] ?? '/';
        $route = '/' . trim((string)$route, '/');
        if ($route === '//') $route = '/';
        foreach ($this->routes as [$m, $path, $handler]) {
            if ($m !== $method) continue;
            $pattern = preg_replace('#\\\{([A-Za-z_][A-Za-z0-9_]*)\\\}#', '(?P<$1>[^/]+)', preg_quote($path, '#'));
            if (!preg_match('#^' . $pattern . '$#', $route, $matches)) continue;
            $params = [];
            foreach ($matches as $k => $v) if (is_string($k)) $params[] = $v;
            if (is_array($handler)) {
                [$class, $fn] = $handler;
                (new $class())->{$fn}(...$params);
            } else {
                $handler(...$params);
            }
            return;
        }
        http_response_code(404);
        view('layouts/error', ['title' => 'Page not found', 'message' => 'That page is not available.']);
    }
}
