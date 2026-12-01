<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Response;

/** Solo para visitantes sin sesión (p. ej. la página de login). */
final class GuestMiddleware implements Middleware
{
    public function handle(?string $parametro = null): void
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
    }
}
