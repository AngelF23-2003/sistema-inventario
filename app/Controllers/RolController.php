<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\DAO\RolDAO;
use App\Models\Rol;

/** CRUD de roles y asignación de permisos (RF-08, RF-09). */
final class RolController extends Controller
{
    public function index(): void
    {
        $this->view('administracion/roles', [
            'title' => 'Roles y permisos',
            'porPagina' => PreferenciasController::porPagina(),
            'permisos' => (new RolDAO())->permisosPorModulo(),
            'scripts' => ['crud.js', 'roles.js'],
        ]);
    }

    public function listar(): void
    {
        [$pagina, $porPagina] = $this->paginacion();
        $filtros = ['q' => Request::string('q'), 'estado' => Request::string('estado')];
        $this->json((new RolDAO())->listar($filtros, $pagina, $porPagina));
    }

    public function mostrar(string $id): void
    {
        $this->json($this->buscar((int) $id));
    }

    public function guardar(): void
    {
        $rol = $this->desdePeticion();
        $rol->id = (new RolDAO())->crear($rol);
        $this->json(['mensaje' => 'Rol creado.', 'registro' => $rol], 201);
    }

    public function actualizar(string $id): void
    {
        $existente = $this->buscar((int) $id);
        $rol = $this->desdePeticion($existente->id);

        // El Administrador conserva siempre todos los permisos para que nadie quede fuera del sistema.
        $conPermisos = !$existente->esAdministrador();
        (new RolDAO())->actualizar($rol, $conPermisos);

        $mensaje = $conPermisos ? 'Rol actualizado.' : 'Rol actualizado. Los permisos del Administrador no se modifican.';
        $this->json(['mensaje' => $mensaje]);
    }

    public function estado(string $id): void
    {
        $rol = $this->buscar((int) $id);
        $activo = Request::boolean('activo');
        $dao = new RolDAO();

        if (!$activo) {
            if ($rol->esAdministrador()) {
                $this->json(['error' => 'El rol Administrador no se puede desactivar.'], 422);
            }
            $usuarios = $dao->usuariosActivos($rol->id);
            if ($usuarios > 0) {
                $this->json(['error' => "No se puede desactivar: {$usuarios} usuario(s) activo(s) tienen este rol. Asígnales otro rol primero."], 422);
            }
        }

        $dao->cambiarEstado($rol->id, $activo);
        $this->json(['mensaje' => $activo ? 'Rol activado.' : 'Rol desactivado.']);
    }

    private function desdePeticion(?int $id = null): Rol
    {
        $datos = Request::all();
        $this->validar($datos, ['nombre' => 'requerido|max:50', 'descripcion' => 'max:255']);
        $rol = Rol::fromArray(['id' => $id] + $datos);

        $dao = new RolDAO();
        $validos = $dao->idsPermisos();
        $rol->permisos = array_values(array_intersect($rol->permisos, $validos));

        $errores = [];
        if ($dao->existeNombre($rol->nombre, $id)) {
            $errores['nombre'] = 'Ya existe un rol con ese nombre.';
        }
        if ($rol->permisos === [] && $id !== Rol::ADMINISTRADOR) {
            $errores['permisos'] = 'Selecciona al menos un permiso.';
        }
        if ($errores) {
            $this->json(['error' => 'Revisa los datos marcados.', 'errores' => $errores], 422);
        }
        return $rol;
    }

    private function buscar(int $id): Rol
    {
        return (new RolDAO())->find($id) ?? $this->json(['error' => 'El rol no existe.'], 404);
    }
}
