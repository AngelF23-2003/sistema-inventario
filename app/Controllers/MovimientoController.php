<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\DAO\AlmacenDAO;
use App\DAO\MovimientoDAO;
use App\Exceptions\ReglaNegocioException;
use App\Models\Movimiento;
use App\Services\MovimientoService;

/** Entradas, salidas y transferencias (RF-15 a RF-20). */
final class MovimientoController extends Controller
{
    public function index(): void
    {
        $this->view('movimientos/index', [
            'title' => 'Movimientos',
            'porPagina' => PreferenciasController::porPagina(),
            'almacenes' => (new AlmacenDAO())->opciones(),
            'tiposPermitidos' => self::tiposPermitidos(),
            'scripts' => ['crud.js', 'evidencias.js', 'movimientos.js'],
        ]);
    }

    public function listar(): void
    {
        [$pagina, $porPagina] = $this->paginacion();
        $this->json((new MovimientoDAO())->listar(self::filtros(), $pagina, $porPagina));
    }

    public static function filtros(): array
    {
        return [
            'q' => Request::string('q'),
            'tipo' => Request::string('tipo'),
            'estado' => Request::string('estado'),
            'almacen_id' => Request::string('almacen_id'),
            'producto_id' => Request::string('producto_id'),
            'desde' => Request::string('desde'),
            'hasta' => Request::string('hasta'),
        ];
    }

    public function mostrar(string $id): void
    {
        $movimiento = (new MovimientoDAO())->detalle((int) $id) ?? $this->json(['error' => 'El movimiento no existe.'], 404);
        $this->json($movimiento);
    }

    /** Formulario para registrar un movimiento. */
    public function nuevo(): void
    {
        $tipos = self::tiposPermitidos();
        if ($tipos === []) {
            Response::error(403, 'No tienes permiso para registrar movimientos.');
        }
        $tipo = Request::string('tipo');

        $this->view('movimientos/nuevo', [
            'title' => 'Nuevo movimiento',
            'tipos' => $tipos,
            'tipoInicial' => array_key_exists($tipo, $tipos) ? $tipo : array_key_first($tipos),
            'almacenes' => (new AlmacenDAO())->opciones(),
            'scripts' => ['movimiento-nuevo.js'],
        ]);
    }

    public function guardar(): void
    {
        $datos = Request::all();
        $tipo = (string) ($datos['tipo'] ?? '');

        // Cada tipo tiene su propio permiso.
        if (array_key_exists($tipo, Movimiento::TIPOS) && !Auth::can(Movimiento::permiso($tipo))) {
            $this->json(['error' => 'No tienes permiso para registrar este tipo de movimiento.'], 403);
        }

        $servicio = new MovimientoService();
        try {
            $movimiento = $servicio->registrar($servicio->construir($datos, Auth::user()->id));
        } catch (ReglaNegocioException $e) {
            $this->json(['error' => $e->getMessage(), 'errores' => $e->errores], 422);
        }

        $mensaje = sprintf('%s %s registrada: %s unidades.', Movimiento::TIPOS[$movimiento->tipo], $movimiento->folio,
            rtrim(rtrim(number_format($movimiento->totalUnidades(), 2), '0'), '.'));
        Session::flash('success', $mensaje);
        $this->json(['mensaje' => $mensaje, 'id' => $movimiento->id, 'folio' => $movimiento->folio], 201);
    }

    public function cancelar(string $id): void
    {
        try {
            $movimiento = (new MovimientoService())->cancelar((int) $id, Auth::user()->id);
        } catch (ReglaNegocioException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        }
        $this->json(['mensaje' => "Movimiento {$movimiento->folio} cancelado. Las existencias se revirtieron."]);
    }

    /** @return array<string, string> Tipos que el usuario puede registrar. */
    public static function tiposPermitidos(): array
    {
        return array_filter(Movimiento::TIPOS, fn (string $tipo) => Auth::can(Movimiento::permiso($tipo)), ARRAY_FILTER_USE_KEY);
    }
}
