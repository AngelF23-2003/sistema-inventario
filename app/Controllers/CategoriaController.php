<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\DAO\CategoriaDAO;
use App\Models\Categoria;

/** CRUD de categorías (RF-11). */
final class CategoriaController extends Controller
{
    private const REGLAS = ['nombre' => 'requerido|max:80', 'descripcion' => 'max:255'];

    public function index(): void
    {
        $this->view('catalogos/categorias', [
            'title' => 'Categorías',
            'porPagina' => PreferenciasController::porPagina(),
            'scripts' => ['crud.js', 'categorias.js'],
        ]);
    }

    public function listar(): void
    {
        [$pagina, $porPagina] = $this->paginacion();
        $filtros = ['q' => Request::string('q'), 'estado' => Request::string('estado')];
        $this->json((new CategoriaDAO())->listar($filtros, $pagina, $porPagina));
    }

    public function mostrar(string $id): void
    {
        $this->json($this->buscar((int) $id));
    }

    public function guardar(): void
    {
        $categoria = $this->desdePeticion();
        $dao = new CategoriaDAO();
        $categoria->id = $dao->crear($categoria);
        $this->json(['mensaje' => 'Categoría creada.', 'registro' => $categoria], 201);
    }

    public function actualizar(string $id): void
    {
        $this->buscar((int) $id);
        $categoria = $this->desdePeticion((int) $id);
        (new CategoriaDAO())->actualizar($categoria);
        $this->json(['mensaje' => 'Categoría actualizada.', 'registro' => $categoria]);
    }

    /** Activar o desactivar (RN-05: no se borran registros con historial). */
    public function estado(string $id): void
    {
        $categoria = $this->buscar((int) $id);
        $activo = Request::boolean('activo');
        (new CategoriaDAO())->cambiarEstado($categoria->id, $activo);
        $this->json(['mensaje' => $activo ? 'Categoría activada.' : 'Categoría desactivada.']);
    }

    private function desdePeticion(?int $id = null): Categoria
    {
        $datos = Request::all();
        $this->validar($datos, self::REGLAS);
        $categoria = Categoria::fromArray(['id' => $id] + $datos);

        if ((new CategoriaDAO())->existeNombre($categoria->nombre, $id)) {
            $this->json(['error' => 'Revisa los datos marcados.', 'errores' => ['nombre' => 'Ya existe una categoría con ese nombre.']], 422);
        }
        return $categoria;
    }

    private function buscar(int $id): Categoria
    {
        return (new CategoriaDAO())->find($id) ?? $this->json(['error' => 'La categoría no existe.'], 404);
    }
}
