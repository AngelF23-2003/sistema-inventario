<?php

declare(strict_types=1);

namespace App\Helpers;

/** Reglas de las contraseñas, compartidas por el cambio y la recuperación. */
final class PasswordHelper
{
    public const MINIMO = 8;

    /** Devuelve el mensaje de error, o null si la contraseña es válida. */
    public static function validar(string $password): ?string
    {
        if (mb_strlen($password) < self::MINIMO) {
            return 'La contraseña debe tener al menos ' . self::MINIMO . ' caracteres.';
        }
        if (!preg_match('/[A-Za-zÁÉÍÓÚÑáéíóúñ]/u', $password) || !preg_match('/\d/', $password)) {
            return 'La contraseña debe incluir letras y números.';
        }
        return null;
    }
}
