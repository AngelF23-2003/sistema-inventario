<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Response;
use App\DAO\AlmacenDAO;
use App\DAO\CategoriaDAO;
use App\Helpers\Exportador;
use App\Services\ReporteService;

/** Exportación de reportes en Excel, PDF y CSV (RF-24). */
final class ReporteController extends Controller
{
    public function index(): void
    {
        $this->view('reportes/index', [
            'title' => 'Reportes',
            'reportes' => array_filter(ReporteService::REPORTES, fn (array $r) => can($r['permiso'])),
            'almacenes' => (new AlmacenDAO())->opciones(),
            'categorias' => (new CategoriaDAO())->opciones(),
        ]);
    }

    /** GET /reportes/{reporte}/{formato}?filtros… */
    public function exportar(string $reporte, string $formato): void
    {
        $definicion = ReporteService::REPORTES[$reporte] ?? Response::error(404, 'El reporte no existe.');
        if (!in_array($formato, Exportador::FORMATOS, true)) {
            Response::error(404, 'Formato no disponible. Usa xlsx, pdf o csv.');
        }
        // Además de exportar, hay que poder ver esos datos.
        if (!Auth::can($definicion['permiso'])) {
            Response::error(403, 'No tienes permiso para ver los datos de este reporte.');
        }

        $filtros = match ($reporte) {
            'existencias' => ExistenciaController::filtros(),
            'movimientos' => MovimientoController::filtros(),
            'productos' => ProductoController::filtros(),
        };

        @set_time_limit(120);
        $datos = (new ReporteService())->generar($reporte, $filtros);
        (new Exportador($datos['titulo'], $datos['columnas'], $datos['filas'], $datos['filtros'], Auth::user()->nombre))
            ->descargar($formato, "reporte-{$reporte}");
    }
}
