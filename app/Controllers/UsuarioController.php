<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\DAO\RolDAO;
use App\DAO\SesionRecordadaDAO;
use App\DAO\UsuarioDAO;
use App\Helpers\PasswordHelper;
use App\Models\Rol;

/** CRUD de usuarios (RF-10). */
final class UsuarioController extends Controller
{
    public function index(): void
    {
        $this->view('administracion/usuarios', [
            'title' => 'Usuarios',
            'porPagina' => PreferenciasController::porPagina(),
            'roles' => (new RolDAO())->opciones(),
            'scripts' => ['crud.js', 'usuarios.js'],
        ]);
    }

    public function listar(): void
    {
        [$pagina, $porPagina] = $this->paginacion();
        $filtros = ['q' => Request::string('q'), 'rol_id' => Request::string('rol_id'), 'estado' => Request::string('estado')];
        $resultado = (new UsuarioDAO())->listar($filtros, $pagina, $porPagina);
        $resultado['yo'] = Auth::user()->id;
        $this->json($resultado);
    }

    public function mostrar(string $id): void
    {
        $this->json((new UsuarioDAO())->datos((int) $id) ?? $this->json(['error' => 'El usuario no existe.'], 404));
    }

    public function guardar(): void
    {
        $datos = $this->validarDatos(null);
        $id = (new UsuarioDAO())->crear($datos['nombre'], $datos['correo'], $datos['rol_id'], $datos['password']);
        $this->json(['mensaje' => 'Usuario creado.', 'id' => $id], 201);
    }

    public function actualizar(string $id): void
    {
        $id = (int) $id;
        $actual = (new UsuarioDAO())->datos($id) ?? $this->json(['error' => 'El usuario no existe.'], 404);
        $datos = $this->validarDatos($id);
        $dao = new UsuarioDAO();

        // RN-08: no dejar el sistema sin administradores activos.
        $eraAdmin = (int) $actual['rol_id'] === Rol::ADMINISTRADOR && (bool) $actual['activo'];
        if ($eraAdmin && $datos['rol_id'] !== Rol::ADMINISTRADOR && $dao->administradoresActivos($id) === 0) {
            $this->json(['error' => 'Revisa los datos marcados.', 'errores' => ['rol_id' => 'Es el único administrador activo: no se le puede cambiar el rol.']], 422);
        }

        $dao->actualizar($id, $datos['nombre'], $datos['correo'], $datos['rol_id']);
        if ($datos['password'] !== '') {
            $dao->actualizarPassword($id, $datos['password']);
            (new SesionRecordadaDAO())->eliminarDeUsuario($id);
        }
        $this->json(['mensaje' => 'Usuario actualizado.']);
    }

    public function estado(string $id): void
    {
        $id = (int) $id;
        $usuario = (new UsuarioDAO())->datos($id) ?? $this->json(['error' => 'El usuario no existe.'], 404);
        $activo = Request::boolean('activo');
        $dao = new UsuarioDAO();

        if (!$activo) {
            if ($id === Auth::user()->id) {
                $this->json(['error' => 'No puedes desactivar tu propia cuenta.'], 422);
            }
            if ((int) $usuario['rol_id'] === Rol::ADMINISTRADOR && $dao->administradoresActivos($id) === 0) {
                $this->json(['error' => 'No se puede desactivar al último administrador activo.'], 422);
            }
            // Cierra sus sesiones recordadas; su sesión abierta se cierra en su siguiente clic (RN-07).
            (new SesionRecordadaDAO())->eliminarDeUsuario($id);
        }

        $dao->cambiarEstado($id, $activo);
        $this->json(['mensaje' => $activo ? 'Usuario activado.' : 'Usuario desactivado.']);
    }

    /** @return array{nombre: string, correo: string, rol_id: int, password: string} */
    private function validarDatos(?int $id): array
    {
        $datos = Request::all();
        $this->validar($datos, [
            'nombre' => 'requerido|max:100',
            'correo' => 'requerido|email|max:150',
            'rol_id' => 'requerido|entero',
            'password' => $id === null ? 'requerido' : 'texto',
        ]);

        $correo = mb_strtolower(trim((string) $datos['correo']));
        $rolId = (int) $datos['rol_id'];
        $password = (string) ($datos['password'] ?? '');

        $errores = [];
        if ((new UsuarioDAO())->existeCorreo($correo, $id)) {
            $errores['correo'] = 'Ya existe un usuario con ese correo.';
        }
        $rol = (new RolDAO())->find($rolId);
        if ($rol === null || !$rol->activo) {
            $errores['rol_id'] = 'Selecciona un rol activo.';
        }
        if ($password !== '' && ($error = PasswordHelper::validar($password)) !== null) {
            $errores['password'] = $error;
        }
        if ($password !== '' && $password !== (string) ($datos['password_confirmacion'] ?? '')) {
            $errores['password_confirmacion'] = 'Las contraseñas no coinciden.';
        }
        if ($errores) {
            $this->json(['error' => 'Revisa los datos marcados.', 'errores' => $errores], 422);
        }

        return ['nombre' => trim((string) $datos['nombre']), 'correo' => $correo, 'rol_id' => $rolId, 'password' => $password];
    }
}
