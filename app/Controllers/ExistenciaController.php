<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\DAO\AlmacenDAO;
use App\DAO\CategoriaDAO;
use App\DAO\ExistenciaDAO;

/** Consulta de existencias por producto y almacén (RF-18). */
final class ExistenciaController extends Controller
{
    public function index(): void
    {
        $this->view('existencias/index', [
            'title' => 'Existencias',
            'porPagina' => PreferenciasController::porPagina(),
            'almacenes' => (new AlmacenDAO())->opciones(),
            'categorias' => (new CategoriaDAO())->opciones(),
            'scripts' => ['crud.js', 'existencias.js'],
        ]);
    }

    public function listar(): void
    {
        [$pagina, $porPagina] = $this->paginacion();
        $this->json((new ExistenciaDAO())->listar(self::filtros(), $pagina, $porPagina));
    }

    public static function filtros(): array
    {
        return [
            'q' => Request::string('q'),
            'almacen_id' => Request::string('almacen_id'),
            'categoria_id' => Request::string('categoria_id'),
            'bajo_minimo' => Request::boolean('bajo_minimo'),
            'incluir_cero' => Request::boolean('incluir_cero'),
        ];
    }
}
