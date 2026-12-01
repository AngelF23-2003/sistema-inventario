<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Enrutador: relaciona una URL y un método HTTP con un controlador.
 *
 * Uso en config/routes.php:
 *   $router->get('/productos', [ProductoController::class, 'index']);
 *   $router->post('/productos/{id}/eliminar', [ProductoController::class, 'destroy']);
 */
final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [];

    public function get(string $path, array $action): void
    {
        $this->add('GET', $path, $action);
    }

    public function post(string $path, array $action): void
    {
        $this->add('POST', $path, $action);
    }

    private function add(string $method, string $path, array $action): void
    {
        $this->routes[$method][$this->normalize($path)] = $action;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->normalize($this->stripBasePath((string) parse_url($uri, PHP_URL_PATH)));

        foreach ($this->routes[strtoupper($method)] ?? [] as $route => [$class, $action]) {
            $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $route) . '$#';
            if (preg_match($pattern, $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                (new $class())->$action(...$params);
                return;
            }
        }

        http_response_code(404);
        (new Controller())->view('errors/404', ['title' => 'Página no encontrada']);
    }

    /** Quita la carpeta del proyecto (p. ej. /sistema-inventario) de la URL. */
    private function stripBasePath(string $path): string
    {
        $base = rtrim((string) parse_url((string) env('APP_URL', ''), PHP_URL_PATH), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        return $path;
    }

    private function normalize(string $path): string
    {
        return '/' . trim($path, '/');
    }
}
