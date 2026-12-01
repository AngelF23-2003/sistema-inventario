<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\DAO\PasswordResetDAO;
use App\DAO\UsuarioDAO;
use App\Helpers\MailHelper;
use App\Helpers\PasswordHelper;

/**
 * Recuperación de contraseña por correo (RF-04).
 *
 * 1. El usuario escribe su correo y recibe un enlace con un token aleatorio.
 * 2. El token vence en RESET_MINUTES minutos y solo sirve una vez.
 * 3. Al abrir el enlace escribe su nueva contraseña.
 */
final class RecuperarPasswordController extends Controller
{
    /** Segundos mínimos entre dos correos de recuperación para el mismo usuario. */
    private const ESPERA_ENTRE_CORREOS = 60;

    /** Mensaje idéntico exista o no el correo, para no revelar qué cuentas existen. */
    private const MENSAJE_ENVIADO = 'Si el correo está registrado, en unos minutos recibirás un enlace para restablecer tu contraseña. Revisa también la carpeta de spam.';

    public function showSolicitar(): void
    {
        $this->view('auth/recuperar', ['title' => 'Recuperar contraseña'], 'layouts/auth');
    }

    public function solicitar(): void
    {
        $correo = mb_strtolower(Request::string('correo'));
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->backWithError('Escribe un correo electrónico válido.', ['correo' => $correo]);
        }

        $usuario = (new UsuarioDAO())->findByCorreo($correo);
        $resets = new PasswordResetDAO();

        if ($usuario !== null && $usuario->puedeIniciarSesion()
            && !$resets->solicitadoRecientemente($usuario->id, self::ESPERA_ENTRE_CORREOS)) {

            $minutos = (int) env('RESET_MINUTES', 60);
            $token = bin2hex(random_bytes(32));

            $resets->eliminarVencidos();
            $resets->invalidarDeUsuario($usuario->id); // solo el enlace más reciente sirve
            $resets->crear($usuario->id, hash('sha256', $token), new \DateTimeImmutable("+{$minutos} minutes"));

            try {
                MailHelper::enviar($usuario->correo, $usuario->nombre, 'Restablece tu contraseña', 'recuperar-password', [
                    'nombre' => $usuario->nombre,
                    'enlace' => base_url('restablecer/' . $token),
                    'minutos' => $minutos,
                ]);
            } catch (\RuntimeException $e) {
                $resets->invalidarDeUsuario($usuario->id);
                // En modo depuración se muestra la causa para poder corregir la configuración.
                $detalle = env('APP_DEBUG', false) ? ' ' . $e->getMessage() : '';
                $this->backWithError('No se pudo enviar el correo. Intenta más tarde.' . $detalle, ['correo' => $correo]);
            }
        }

        Session::flash('success', self::MENSAJE_ENVIADO);
        $this->redirect('/login');
    }

    public function showRestablecer(string $token): void
    {
        if ($this->buscarToken($token) === null) {
            Session::flash('danger', 'El enlace no es válido, ya se usó o ya venció. Solicita uno nuevo.');
            $this->redirect('/recuperar');
        }

        $this->view('auth/restablecer', ['title' => 'Nueva contraseña', 'token' => $token], 'layouts/auth');
    }

    public function restablecer(string $token): void
    {
        $registro = $this->buscarToken($token);
        if ($registro === null) {
            Session::flash('danger', 'El enlace no es válido, ya se usó o ya venció. Solicita uno nuevo.');
            $this->redirect('/recuperar');
        }

        $nueva = (string) Request::input('password_nueva', '');
        if ($nueva !== (string) Request::input('password_confirmacion', '')) {
            $this->backWithError('La contraseña y su confirmación no coinciden.');
        }
        $error = PasswordHelper::validar($nueva);
        if ($error !== null) {
            $this->backWithError($error);
        }

        $usuarioId = (int) $registro['usuario_id'];
        (new UsuarioDAO())->actualizarPassword($usuarioId, $nueva);
        (new PasswordResetDAO())->invalidarDeUsuario($usuarioId);
        Auth::olvidarTodosLosDispositivos($usuarioId);

        self::avisarCambio($registro['correo'], $registro['nombre']);

        Session::flash('success', 'Tu contraseña se restableció. Ya puedes iniciar sesión.');
        $this->redirect('/login');
    }

    /** Correo de aviso de seguridad. Si falla, no detiene el proceso. */
    public static function avisarCambio(string $correo, string $nombre): void
    {
        try {
            MailHelper::enviar($correo, $nombre, 'Tu contraseña cambió', 'password-cambiada', [
                'nombre' => $nombre,
                'fecha' => date('d/m/Y \a \l\a\s H:i'),
            ]);
        } catch (\RuntimeException) {
            // Ya quedó registrado en el log de errores por MailHelper.
        }
    }

    private function buscarToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return (new PasswordResetDAO())->buscarVigente(hash('sha256', $token));
    }
}
