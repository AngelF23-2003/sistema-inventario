<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\PermisoMiddleware;

/**
 * Enrutador: relaciona una URL y un método HTTP con un controlador,
 * aplicando antes los middleware de la ruta.
 *
 * Uso en config/routes.php:
 *   $router->get('/productos', [ProductoController::class, 'index'], ['auth', 'can:productos.ver']);
 *   $router->post('/productos/{id}/eliminar', [ProductoController::class, 'destroy'], ['auth', 'can:productos.eliminar']);
 *
 * Todas las peticiones POST se validan contra el token CSRF.
 */
final class Router
{
    private const MIDDLEWARE = [
        'auth' => AuthMiddleware::class,
        'guest' => GuestMiddleware::class,
        'can' => PermisoMiddleware::class,
    ];

    /** @var array<string, array<string, array{action: array{0: class-string, 1: string}, middleware: list<string>}>> */
    private array $routes = [];

    public function get(string $path, array $action, array $middleware = []): void
    {
        $this->add('GET', $path, $action, $middleware);
    }

    public function post(string $path, array $action, array $middleware = []): void
    {
        $this->add('POST', $path, $action, $middleware);
    }

    private function add(string $method, string $path, array $action, array $middleware): void
    {
        $this->routes[$method][$this->normalize($path)] = ['action' => $action, 'middleware' => $middleware];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $path = $this->normalize($path);

        foreach ($this->routes[$method] ?? [] as $route => $definicion) {
            $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $route) . '$#';
            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }

            if ($method === 'POST' && !Csrf::validate(Request::csrfToken())) {
                $this->csrfInvalido();
            }

            foreach ($definicion['middleware'] as $middleware) {
                [$nombre, $parametro] = array_pad(explode(':', $middleware, 2), 2, null);
                $clase = self::MIDDLEWARE[$nombre] ?? throw new \LogicException("Middleware desconocido: {$nombre}");
                (new $clase())->handle($parametro);
            }

            [$class, $action] = $definicion['action'];
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            (new $class())->$action(...$params);
            return;
        }

        Response::error(404, 'La página que buscas no existe.');
    }

    private function csrfInvalido(): never
    {
        if (Request::wantsJson()) {
            // 403 y no 419: Apache convierte los códigos no estándar en 500.
            Response::json(['error' => 'La página expiró. Recárgala e intenta de nuevo.'], 403);
        }
        Session::flash('danger', 'La página expiró. Intenta de nuevo.');
        Response::back();
    }

    private function normalize(string $path): string
    {
        return '/' . trim($path, '/');
    }
}
