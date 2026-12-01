<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;

final class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;
    private const BLOQUEO_SEGUNDOS = 60;

    public function showLogin(): void
    {
        $this->view('auth/login', ['title' => 'Iniciar sesión'], 'layouts/auth');
    }

    public function login(): void
    {
        $correo = mb_strtolower(Request::string('correo'));
        $password = (string) Request::input('password', '');
        $recordar = Request::boolean('recordar');

        $bloqueo = (int) Session::get('login_bloqueado_hasta', 0);
        if ($bloqueo > time()) {
            $this->backWithError(
                'Demasiados intentos fallidos. Espera ' . ($bloqueo - time()) . ' segundos.',
                ['correo' => $correo]
            );
        }

        if ($correo === '' || $password === '') {
            $this->backWithError('Escribe tu correo y tu contraseña.', ['correo' => $correo]);
        }

        $usuario = Auth::attempt($correo, $password);

        if ($usuario === null) {
            $intentos = (int) Session::get('login_intentos', 0) + 1;
            Session::set('login_intentos', $intentos);
            if ($intentos >= self::MAX_INTENTOS) {
                Session::set('login_bloqueado_hasta', time() + self::BLOQUEO_SEGUNDOS);
                Session::set('login_intentos', 0);
            }
            // Mensaje genérico: no revela si el correo existe.
            $this->backWithError('Correo o contraseña incorrectos.', ['correo' => $correo]);
        }

        if (!$usuario->puedeIniciarSesion()) {
            $this->backWithError('Tu cuenta está desactivada. Contacta al administrador.', ['correo' => $correo]);
        }

        Session::forget('login_intentos');
        Session::forget('login_bloqueado_hasta');

        $destino = Session::get('url_deseada', '/');
        Session::forget('url_deseada');

        Auth::login($usuario, $recordar);
        Session::flash('success', "Bienvenido, {$usuario->nombre}.");
        $this->redirect(is_string($destino) ? $destino : '/');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::start();
        Session::flash('success', 'Cerraste sesión correctamente.');
        $this->redirect('/login');
    }
}
