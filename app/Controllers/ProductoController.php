<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\DAO\CategoriaDAO;
use App\DAO\ProductoDAO;
use App\Models\Producto;

/** CRUD de productos (RF-13). */
final class ProductoController extends Controller
{
    public function index(): void
    {
        $this->view('catalogos/productos', [
            'title' => 'Productos',
            'porPagina' => PreferenciasController::porPagina(),
            'categorias' => (new CategoriaDAO())->opciones(),
            'unidades' => Producto::UNIDADES,
            'scripts' => ['crud.js', 'productos.js'],
        ]);
    }

    public function listar(): void
    {
        [$pagina, $porPagina] = $this->paginacion();
        $this->json((new ProductoDAO())->listar(self::filtros(), $pagina, $porPagina));
    }

    /** Filtros comunes al listado y a los reportes. */
    public static function filtros(): array
    {
        return [
            'q' => Request::string('q'),
            'categoria_id' => Request::string('categoria_id'),
            'estado' => Request::string('estado'),
        ];
    }

    /** Búsqueda rápida para el formulario de movimientos. */
    public function buscar(): void
    {
        $almacen = Request::int('almacen_id');
        $this->json((new ProductoDAO())->buscarActivos(Request::string('q'), $almacen ?: null));
    }

    public function mostrar(string $id): void
    {
        $this->json($this->encontrar((int) $id));
    }

    public function guardar(): void
    {
        $producto = $this->desdePeticion();
        $producto->id = (new ProductoDAO())->crear($producto);
        $this->json(['mensaje' => 'Producto creado.', 'registro' => $producto], 201);
    }

    public function actualizar(string $id): void
    {
        $this->encontrar((int) $id);
        $producto = $this->desdePeticion((int) $id);
        (new ProductoDAO())->actualizar($producto);
        $this->json(['mensaje' => 'Producto actualizado.', 'registro' => $producto]);
    }

    public function estado(string $id): void
    {
        $producto = $this->encontrar((int) $id);
        $activo = Request::boolean('activo');
        (new ProductoDAO())->cambiarEstado($producto->id, $activo);
        $this->json(['mensaje' => $activo ? 'Producto activado.' : 'Producto desactivado.']);
    }

    private function desdePeticion(?int $id = null): Producto
    {
        $datos = Request::all();
        $this->validar($datos, [
            'sku' => 'requerido|max:40|regex:/^[A-Za-z0-9._-]+$/',
            'nombre' => 'requerido|max:150',
            'categoria_id' => 'requerido|entero',
            'unidad_medida' => 'requerido|en:' . implode(',', array_keys(Producto::UNIDADES)),
            'costo' => 'requerido|numero|min:0|max:9999999999',
            'stock_minimo' => 'requerido|numero|min:0|max:9999999999',
            'descripcion' => 'max:2000',
        ]);
        $producto = Producto::fromArray(['id' => $id] + $datos);

        $errores = [];
        if ((new ProductoDAO())->existeSku($producto->sku, $id)) {
            $errores['sku'] = 'Ya existe un producto con ese SKU.';
        }
        $categoria = (new CategoriaDAO())->find($producto->categoriaId);
        if ($categoria === null || !$categoria->activo) {
            $errores['categoria_id'] = 'Selecciona una categoría activa.';
        }
        if ($errores) {
            $this->json(['error' => 'Revisa los datos marcados.', 'errores' => $errores], 422);
        }
        return $producto;
    }

    private function encontrar(int $id): Producto
    {
        return (new ProductoDAO())->find($id) ?? $this->json(['error' => 'El producto no existe.'], 404);
    }
}
