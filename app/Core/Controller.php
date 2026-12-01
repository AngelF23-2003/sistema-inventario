<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Controlador base. Todos los controladores heredan de esta clase.
 */
class Controller
{
    /** Muestra una vista dentro de un layout. */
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
    protected function json(mixed $data, int $status = 200): never
    {
        Response::json($data, $status);
    }

    protected function redirect(string $path): never
    {
        Response::redirect($path);
    }

    /** Regresa al formulario con un mensaje de error y lo que el usuario escribió. */
    protected function backWithError(string $mensaje, array $old = []): never
    {
        Session::flash('danger', $mensaje);
        Session::flash('old', $old);
        Response::back();
    }
}
