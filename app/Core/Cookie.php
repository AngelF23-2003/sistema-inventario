<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Gestión de cookies: establecer, leer, caducar y eliminar.
 *
 * Todas las cookies del sistema llevan el prefijo "inv_" y quedan limitadas
 * a la carpeta del proyecto, con HttpOnly y SameSite=Lax por defecto.
 */
final class Cookie
{
    public const PREFIJO = 'inv_';

    /**
     * Establece una cookie.
     * @param int $minutos 0 = cookie de sesión (se borra al cerrar el navegador).
     */
    public static function set(string $nombre, string $valor, int $minutos = 0, bool $httpOnly = true): bool
    {
        $ok = setcookie(self::PREFIJO . $nombre, $valor, [
            'expires' => $minutos > 0 ? time() + $minutos * 60 : 0,
            'path' => base_path(),
            'secure' => is_https(),
            'httponly' => $httpOnly,
            'samesite' => 'Lax',
        ]);
        if ($ok) {
            $_COOKIE[self::PREFIJO . $nombre] = $valor;
        }
        return $ok;
    }

    /** Lee una cookie; devuelve $default si no existe. */
    public static function get(string $nombre, ?string $default = null): ?string
    {
        $valor = $_COOKIE[self::PREFIJO . $nombre] ?? null;
        return is_string($valor) ? $valor : $default;
    }

    public static function has(string $nombre): bool
    {
        return self::get($nombre) !== null;
    }

    /**
     * Caduca una cookie: conserva su valor pero le asigna una nueva fecha de
     * vencimiento, contada a partir de ahora.
     */
    public static function expire(string $nombre, int $minutos, bool $httpOnly = true): bool
    {
        $valor = self::get($nombre);
        if ($valor === null) {
            return false;
        }
        return self::set($nombre, $valor, max(1, $minutos), $httpOnly);
    }

    /** Elimina una cookie de inmediato (le pone una fecha de vencimiento pasada). */
    public static function delete(string $nombre): void
    {
        setcookie(self::PREFIJO . $nombre, '', [
            'expires' => time() - 3600,
            'path' => base_path(),
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[self::PREFIJO . $nombre]);
    }

    /** @return array<string, string> Cookies del sistema, sin el prefijo. */
    public static function all(): array
    {
        $resultado = [];
        foreach ($_COOKIE as $nombre => $valor) {
            if (is_string($valor) && str_starts_with((string) $nombre, self::PREFIJO)) {
                $resultado[substr((string) $nombre, strlen(self::PREFIJO))] = $valor;
            }
        }
        ksort($resultado);
        return $resultado;
    }
}
