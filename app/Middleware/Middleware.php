<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Filtro que se ejecuta antes del controlador.
 * Si la petición no debe continuar, el middleware responde y termina.
 */
interface Middleware
{
    public function handle(?string $parametro = null): void;
}
