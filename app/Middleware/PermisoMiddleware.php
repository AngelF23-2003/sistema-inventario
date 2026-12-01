<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Response;

/**
 * Control de acceso por permisos (RF-06).
 * Uso en las rutas: ['auth', 'can:productos.ver']
 */
final class PermisoMiddleware implements Middleware
{
    public function handle(?string $parametro = null): void
    {
        if ($parametro === null || !Auth::can($parametro)) {
            Response::error(403, 'No tienes permiso para realizar esta acción.');
        }
    }
}
