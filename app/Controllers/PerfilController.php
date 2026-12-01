<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\DAO\UsuarioDAO;
use App\Helpers\PasswordHelper;

final class PerfilController extends Controller
{
    public function index(): void
    {
        $this->view('perfil/index', ['title' => 'Mi perfil', 'usuario' => Auth::user()]);
    }

    /** Cambio de contraseña (RF-05). */
    public function cambiarPassword(): void
    {
        $usuario = Auth::user();
        $actual = (string) Request::input('password_actual', '');
        $nueva = (string) Request::input('password_nueva', '');
        $confirmacion = (string) Request::input('password_confirmacion', '');

        if (!$usuario->verificarPassword($actual)) {
            $this->backWithError('La contraseña actual no es correcta.');
        }
        if ($nueva !== $confirmacion) {
            $this->backWithError('La nueva contraseña y su confirmación no coinciden.');
        }
        if ($actual === $nueva) {
            $this->backWithError('La nueva contraseña debe ser distinta de la actual.');
        }
        $error = PasswordHelper::validar($nueva);
        if ($error !== null) {
            $this->backWithError($error);
        }

        (new UsuarioDAO())->actualizarPassword($usuario->id, $nueva);

        // Por seguridad, se cierran las sesiones recordadas en otros dispositivos.
        Auth::olvidarTodosLosDispositivos($usuario->id);
        Session::regenerate();
        RecuperarPasswordController::avisarCambio($usuario->correo, $usuario->nombre);

        Session::flash('success', 'Tu contraseña se cambió correctamente.');
        $this->redirect('/perfil');
    }
}
