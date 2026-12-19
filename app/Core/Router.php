<?php
namespace App\Core;

/** Routes: add('GET', '/path/{id}', [Controller::class, 'method'], ['auth']). */
final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, array $handler, array $middleware = []): void
    {
        $regex = '~^' . preg_replace('~\{(\w+)\}~', '(?<$1>[^/]+)', $path) . '$~';
        $this->routes[] = [$method, $regex, $handler, $middleware];
    }

    public function get(string $path, array $handler, array $mw = []): void
    {
        $this->add('GET', $path, $handler, $mw);
    }

    public function post(string $path, array $handler, array $mw = []): void
    {
        $this->add('POST', $path, $handler, $mw);
    }

    public function dispatch(string $method, string $path): void
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $allowed = false;
        foreach ($this->routes as [$m, $regex, $handler, $middleware]) {
            if (!preg_match($regex, $path, $match)) {
                continue;
            }
            if ($m !== $method) {
                $allowed = true;
                continue;
            }
            foreach ($middleware as $mw) {
                Middleware::run($mw);
            }
            if ($method === 'POST') {
                Csrf::check();
            }
            [$class, $action] = $handler;
            $args = array_values(array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY));
            $result = (new $class())->$action(...$args);
            if (is_string($result)) {
                echo $result;
            }
            return;
        }
        throw new HttpException($allowed ? 405 : 404, $allowed ? 'Method not allowed.' : 'Page not found.');
    }
}
