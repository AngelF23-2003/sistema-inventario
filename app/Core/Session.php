<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Manejo de la sesión de PHP: arranque seguro, caducidad por inactividad
 * y mensajes "flash" (se muestran una sola vez después de redirigir).
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name((string) env('SESSION_NAME', 'inventario_sesion'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => base_path(),
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Cierra la sesión si el usuario estuvo inactivo más de SESSION_LIFETIME minutos.
        $limite = (int) env('SESSION_LIFETIME', 30) * 60;
        $ultima = $_SESSION['_ultima_actividad'] ?? null;
        if (isset($_SESSION['usuario_id']) && is_int($ultima) && time() - $ultima > $limite) {
            self::destroy();
            session_start();
            session_regenerate_id(true);
            self::flash('warning', 'Tu sesión se cerró por inactividad. Vuelve a iniciar sesión.');
        }
        $_SESSION['_ultima_actividad'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Cambia el identificador de sesión (se llama al iniciar sesión para evitar fijación de sesión). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Guarda un mensaje para la siguiente petición. */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /** Lee y borra un mensaje flash. */
    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $p['path'],
                'secure' => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'],
            ]);
        }
        session_destroy();
    }
}
