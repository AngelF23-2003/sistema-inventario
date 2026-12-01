<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Se lanza cuando una operación viola una regla de negocio
 * (p. ej. existencia insuficiente). El mensaje se muestra al usuario.
 */
final class ReglaNegocioException extends \RuntimeException
{
    /** @param array<string, string> $errores Errores por campo, opcional. */
    public function __construct(string $mensaje, public readonly array $errores = [])
    {
        parent::__construct($mensaje);
    }
}
