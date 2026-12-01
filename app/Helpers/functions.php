<?php

declare(strict_types=1);

/**
 * Helpers globales del sistema.
 * Funciones pequeñas y reutilizables que se usan en vistas y controladores.
 */

if (!function_exists('env')) {
    /** Lee una variable de entorno (.env) con valor por defecto. */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($value === false || $value === null) {
            return $default;
        }
        return match (strtolower((string) $value)) {
            'true' => true,
            'false' => false,
            'null' => null,
            default => $value,
        };
    }
}

if (!function_exists('e')) {
    /** Escapa texto para imprimirlo de forma segura en HTML (evita XSS). */
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('base_url')) {
    /** Construye una URL absoluta a partir de APP_URL. */
    function base_url(string $path = ''): string
    {
        return rtrim((string) env('APP_URL', ''), '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('base_path')) {
    /** Carpeta del proyecto dentro del dominio, p. ej. "/sistema-inventario/". */
    function base_path(): string
    {
        $path = (string) parse_url((string) env('APP_URL', ''), PHP_URL_PATH);
        return rtrim($path, '/') . '/';
    }
}

if (!function_exists('is_https')) {
    function is_https(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \App\Core\Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    /** Campo oculto con el token CSRF para los formularios. */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('old')) {
    /** Valor que el usuario escribió antes de que el formulario se rechazara. */
    function old(string $key, string $default = ''): string
    {
        $old = $GLOBALS['_old_input'] ??= \App\Core\Session::pull('old', []);
        $value = $old[$key] ?? $default;
        return is_scalar($value) ? (string) $value : $default;
    }
}

if (!function_exists('auth')) {
    /** Usuario con sesión iniciada, o null. */
    function auth(): ?\App\Models\Usuario
    {
        return \App\Core\Auth::user();
    }
}

if (!function_exists('can')) {
    /** ¿El usuario actual tiene el permiso indicado? */
    function can(string $permiso): bool
    {
        return \App\Core\Auth::can($permiso);
    }
}

if (!function_exists('asset')) {
    /** URL de un archivo dentro de public/assets. */
    function asset(string $path): string
    {
        return base_url('assets/' . ltrim($path, '/'));
    }
}
