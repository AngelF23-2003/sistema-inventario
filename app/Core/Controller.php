<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Controlador base. Todos los controladores heredan de esta clase.
 */
class Controller
{
    /** Muestra una vista dentro del layout principal. */
    public function view(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        $file = dirname(__DIR__) . '/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("La vista {$view} no existe.");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();

        require dirname(__DIR__) . '/Views/' . $layout . '.php';
    }

    /** Respuesta JSON para las peticiones Fetch/AJAX. */
    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . base_url($path));
        exit;
    }
}
