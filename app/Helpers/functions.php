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

if (!function_exists('asset')) {
    /** URL de un archivo dentro de public/assets. */
    function asset(string $path): string
    {
        return base_url('assets/' . ltrim($path, '/'));
    }
}
