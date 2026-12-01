<?php

declare(strict_types=1);

namespace App\Core;

use App\DAO\SesionRecordadaDAO;
use App\DAO\UsuarioDAO;
use App\Models\Usuario;

/**
 * Autenticación: inicio y cierre de sesión, "Recordarme" y permisos.
 *
 * Cookie "Recordarme" = selector:validador
 *   - selector: identifica la fila en sesiones_recordadas (público).
 *   - validador: secreto; en la base de datos solo se guarda su hash SHA-256.
 * Cada vez que se usa, se reemplaza por uno nuevo (rotación).
 */
final class Auth
{
    public const COOKIE_RECORDAR = 'recordarme';

    private static ?Usuario $usuario = null;
    private static bool $cargado = false;
    /** @var list<string>|null */
    private static ?array $permisos = null;

    /**
     * Comprueba correo y contraseña.
     * Devuelve el usuario si son correctos, o null si no lo son.
     */
    public static function attempt(string $correo, string $password): ?Usuario
    {
        $dao = new UsuarioDAO();
        $usuario = $dao->findByCorreo($correo);

        if ($usuario === null || !$usuario->verificarPassword($password)) {
            return null;
        }
        if ($usuario->passwordNecesitaRehash()) {
            $dao->actualizarPassword($usuario->id, $password);
        }
        return $usuario;
    }

    public static function login(Usuario $usuario, bool $recordar = false): void
    {
        Session::regenerate();
        Session::set('usuario_id', $usuario->id);
        (new UsuarioDAO())->registrarAcceso($usuario->id);

        if ($recordar) {
            self::crearTokenRecordar($usuario->id);
        }

        self::$usuario = $usuario;
        self::$cargado = true;
        self::$permisos = null;
    }

    public static function logout(): void
    {
        self::olvidarDispositivo();
        Session::destroy();
        self::$usuario = null;
        self::$cargado = true;
        self::$permisos = null;
    }

    /** Usuario con sesión iniciada (o recordado por cookie), o null. */
    public static function user(): ?Usuario
    {
        if (self::$cargado) {
            return self::$usuario;
        }
        self::$cargado = true;

        $id = Session::get('usuario_id');
        $usuario = is_int($id) ? (new UsuarioDAO())->findById($id) : self::usuarioRecordado();

        // Si lo desactivaron mientras tenía la sesión abierta, se le saca del sistema.
        if ($usuario !== null && !$usuario->puedeIniciarSesion()) {
            self::logout();
            Session::start();
            Session::flash('danger', 'Tu cuenta está desactivada.');
            return null;
        }

        return self::$usuario = $usuario;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function can(string $permiso): bool
    {
        $usuario = self::user();
        if ($usuario === null) {
            return false;
        }
        self::$permisos ??= (new UsuarioDAO())->permisosDeRol($usuario->rolId);
        return in_array($permiso, self::$permisos, true);
    }

    /** Borra el token "Recordarme" de este navegador (cookie y base de datos). */
    public static function olvidarDispositivo(): void
    {
        [$selector] = self::leerCookieRecordar();
        if ($selector !== null) {
            (new SesionRecordadaDAO())->eliminar($selector);
        }
        Cookie::delete(self::COOKIE_RECORDAR);
    }

    /** Cierra la sesión recordada en todos los dispositivos (p. ej. al cambiar la contraseña). */
    public static function olvidarTodosLosDispositivos(int $usuarioId): void
    {
        (new SesionRecordadaDAO())->eliminarDeUsuario($usuarioId);
        Cookie::delete(self::COOKIE_RECORDAR);
    }

    private static function crearTokenRecordar(int $usuarioId): void
    {
        $dias = (int) env('REMEMBER_DAYS', 30);
        $selector = bin2hex(random_bytes(12));
        $validador = bin2hex(random_bytes(32));

        $dao = new SesionRecordadaDAO();
        $dao->eliminarVencidas();
        $dao->crear($usuarioId, $selector, hash('sha256', $validador), new \DateTimeImmutable("+{$dias} days"));

        Cookie::set(self::COOKIE_RECORDAR, $selector . ':' . $validador, $dias * 24 * 60);
    }

    private static function usuarioRecordado(): ?Usuario
    {
        [$selector, $validador] = self::leerCookieRecordar();
        if ($selector === null) {
            return null;
        }

        $dao = new SesionRecordadaDAO();
        $fila = $dao->buscarVigente($selector);
        if ($fila === null || !hash_equals($fila['token_hash'], hash('sha256', $validador))) {
            // Token inválido o vencido: se borra para no volver a intentarlo.
            $dao->eliminar($selector);
            Cookie::delete(self::COOKIE_RECORDAR);
            return null;
        }

        $usuario = (new UsuarioDAO())->findById((int) $fila['usuario_id']);
        if ($usuario === null || !$usuario->puedeIniciarSesion()) {
            $dao->eliminar($selector);
            Cookie::delete(self::COOKIE_RECORDAR);
            return null;
        }

        // Rotación: el token usado se reemplaza por uno nuevo.
        $dao->eliminar($selector);
        self::login($usuario, recordar: true);
        return $usuario;
    }

    /** @return array{0: ?string, 1: ?string} */
    private static function leerCookieRecordar(): array
    {
        $valor = Cookie::get(self::COOKIE_RECORDAR);
        if ($valor === null || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $valor, $m)) {
            return [null, null];
        }
        return [$m[1], $m[2]];
    }
}
