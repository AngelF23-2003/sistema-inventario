<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/** Solo deja pasar a usuarios con sesión iniciada. */
final class AuthMiddleware implements Middleware
{
    public function handle(?string $parametro = null): void
    {
        if (Auth::check()) {
            return;
        }

        if (Request::wantsJson()) {
            Response::json(['error' => 'Tu sesión terminó. Vuelve a iniciar sesión.'], 401);
        }

        // Recuerda a dónde quería ir para mandarlo ahí después del login.
        if (Request::method() === 'GET') {
            Session::set('url_deseada', Request::path());
        }
        Response::redirect('/login');
    }
}
