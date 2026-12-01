<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Acceso a los datos de la petición: formularios, JSON (Fetch) y encabezados.
 */
final class Request
{
    private static ?array $json = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** Valor enviado por formulario, por JSON o en la URL (en ese orden). */
    public static function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? self::json()[$key] ?? $_GET[$key] ?? $default;
    }

    /** Texto recortado; cadena vacía si no llegó o no es texto. */
    public static function string(string $key): string
    {
        $value = self::input($key);
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** Todos los datos enviados (formulario o JSON). */
    public static function all(): array
    {
        return array_merge(self::json(), $_POST);
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = filter_var(self::input($key), FILTER_VALIDATE_INT);
        return $value === false ? $default : $value;
    }

    public static function boolean(string $key): bool
    {
        return filter_var(self::input($key, false), FILTER_VALIDATE_BOOLEAN);
    }

    /** ¿La petición espera JSON? (llamadas Fetch del sistema). */
    public static function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    public static function csrfToken(): ?string
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? self::json()['_token'] ?? null;
        return is_string($token) ? $token : null;
    }

    /** Ruta actual sin la carpeta del proyecto, p. ej. "/perfil". */
    public static function path(): string
    {
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $base = rtrim(base_path(), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        return '/' . trim($path, '/');
    }

    private static function json(): array
    {
        if (self::$json === null) {
            self::$json = [];
            if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
                $data = json_decode((string) file_get_contents('php://input'), true);
                self::$json = is_array($data) ? $data : [];
            }
        }
        return self::$json;
    }
}
