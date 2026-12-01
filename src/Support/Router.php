<?php
declare(strict_types=1);
namespace BahasaKita\Support;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        $this->routes[] = [
            $method,
            '#^' . preg_replace('/\{\w+\}/', '([a-zA-Z0-9_-]+)', $path) . '$#',
            $handler,
        ];
    }

    public function dispatch(): void
    {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        foreach ($this->routes as [$method, $pattern, $handler]) {
            if (
                $method === $_SERVER['REQUEST_METHOD'] &&
                preg_match($pattern, $path, $matches)
            ) {
                array_shift($matches);
                $handler(...$matches);
                return;
            }
        }
        Http::abort(
            404,
            'Halaman tidak ditemukan. Kembali ke beranda untuk melanjutkan.',
        );
    }
}
