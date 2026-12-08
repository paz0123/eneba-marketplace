<?php
declare(strict_types=1);

namespace App;

/**
 * Minimal router: "/api/products/{slug}" -> regex, captures become handler arguments.
 */
final class Router
{
    /** @var array<int, array{string, string, callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler];
    }

    /** Returns whatever the handler returns (it becomes the JSON body). */
    public function dispatch(Request $req): mixed
    {
        $pathMatched = false;
        foreach ($this->routes as [$method, $regex, $handler]) {
            if (preg_match($regex, $req->path, $m)) {
                $pathMatched = true;
                if ($method === $req->method) {
                    $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                    return $handler($req, $params);
                }
            }
        }
        throw $pathMatched
            ? new HttpException(405, 'Method not allowed')
            : new HttpException(404, 'Not found');
    }
}
