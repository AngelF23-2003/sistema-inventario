<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Protección CSRF: cada formulario y petición Fetch que modifica datos
 * debe enviar el token guardado en la sesión.
 */
final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        if (!is_string(Session::get(self::KEY))) {
            Session::set(self::KEY, bin2hex(random_bytes(32)));
        }
        return Session::get(self::KEY);
    }

    public static function validate(?string $token): bool
    {
        $guardado = Session::get(self::KEY);
        return is_string($guardado) && is_string($token) && hash_equals($guardado, $token);
    }
}
