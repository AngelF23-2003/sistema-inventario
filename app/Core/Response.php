<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Respuestas que terminan la petición: JSON, redirecciones y páginas de error.
 */
final class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . base_url($path));
        exit;
    }

    /** Regresa a la página anterior (o al inicio si no se conoce). */
    public static function back(): never
    {
        $anterior = $_SERVER['HTTP_REFERER'] ?? '';
        if ($anterior !== '' && str_starts_with($anterior, base_url())) {
            header('Location: ' . $anterior);
            exit;
        }
        self::redirect('/');
    }

    /** Página de error (HTML) o mensaje JSON, según lo que espere el cliente. */
    public static function error(int $status, string $mensaje): never
    {
        http_response_code($status);
        if (Request::wantsJson()) {
            self::json(['error' => $mensaje], $status);
        }
        $vista = in_array($status, [403, 404], true) ? "errors/{$status}" : 'errors/general';
        (new Controller())->view($vista, ['title' => "Error {$status}", 'status' => $status, 'mensaje' => $mensaje]);
        exit;
    }
}
