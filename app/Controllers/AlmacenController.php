<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\DAO\AlmacenDAO;
use App\Models\Almacen;

/** CRUD de almacenes (RF-12). */
final class AlmacenController extends Controller
{
    private const REGLAS = [
        'codigo' => 'requerido|max:20|regex:/^[A-Za-z0-9-]+$/',
        'nombre' => 'requerido|max:100',
        'ubicacion' => 'max:255',
    ];

    public function index(): void
    {
        $this->view('catalogos/almacenes', [
            'title' => 'Almacenes',
            'porPagina' => PreferenciasController::porPagina(),
            'scripts' => ['crud.js', 'almacenes.js'],
        ]);
    }

    public function listar(): void
    {
        [$pagina, $porPagina] = $this->paginacion();
        $filtros = ['q' => Request::string('q'), 'estado' => Request::string('estado')];
        $this->json((new AlmacenDAO())->listar($filtros, $pagina, $porPagina));
    }

    public function mostrar(string $id): void
    {
        $this->json($this->buscar((int) $id));
    }

    public function guardar(): void
    {
        $almacen = $this->desdePeticion();
        $almacen->id = (new AlmacenDAO())->crear($almacen);
        $this->json(['mensaje' => 'Almacén creado.', 'registro' => $almacen], 201);
    }

    public function actualizar(string $id): void
    {
        $this->buscar((int) $id);
        $almacen = $this->desdePeticion((int) $id);
        (new AlmacenDAO())->actualizar($almacen);
        $this->json(['mensaje' => 'Almacén actualizado.', 'registro' => $almacen]);
    }

    public function estado(string $id): void
    {
        $almacen = $this->buscar((int) $id);
        $activo = Request::boolean('activo');
        $dao = new AlmacenDAO();

        if (!$activo && $dao->existenciaTotal($almacen->id) > 0) {
            $this->json(['error' => 'No se puede desactivar: el almacén todavía tiene existencias. Transfiérelas o dales salida primero.'], 422);
        }

        $dao->cambiarEstado($almacen->id, $activo);
        $this->json(['mensaje' => $activo ? 'Almacén activado.' : 'Almacén desactivado.']);
    }

    private function desdePeticion(?int $id = null): Almacen
    {
        $datos = Request::all();
        $this->validar($datos, self::REGLAS);
        $almacen = Almacen::fromArray(['id' => $id] + $datos);

        if ((new AlmacenDAO())->existeCodigo($almacen->codigo, $id)) {
            $this->json(['error' => 'Revisa los datos marcados.', 'errores' => ['codigo' => 'Ya existe un almacén con ese código.']], 422);
        }
        return $almacen;
    }

    private function buscar(int $id): Almacen
    {
        return (new AlmacenDAO())->find($id) ?? $this->json(['error' => 'El almacén no existe.'], 404);
    }
}
