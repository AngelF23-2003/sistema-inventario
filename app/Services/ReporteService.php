<?php

declare(strict_types=1);

namespace App\Services;

use App\DAO\AlmacenDAO;
use App\DAO\CategoriaDAO;
use App\DAO\ExistenciaDAO;
use App\DAO\MovimientoDAO;
use App\DAO\ProductoDAO;
use App\Models\Movimiento;

/**
 * Definición de los reportes dinámicos (RF-24): qué datos, qué columnas
 * y qué permiso necesita cada uno. Los filtros son los mismos de la pantalla.
 */
final class ReporteService
{
    public const REPORTES = [
        'existencias' => ['titulo' => 'Reporte de existencias', 'permiso' => 'existencias.ver'],
        'movimientos' => ['titulo' => 'Reporte de movimientos', 'permiso' => 'movimientos.ver'],
        'productos' => ['titulo' => 'Catálogo de productos', 'permiso' => 'productos.ver'],
    ];

    /** @return array{titulo: string, columnas: list<array>, filas: list<array>, filtros: list<string>} */
    public function generar(string $reporte, array $filtros): array
    {
        return match ($reporte) {
            'existencias' => $this->existencias($filtros),
            'movimientos' => $this->movimientos($filtros),
            'productos' => $this->productos($filtros),
        };
    }

    private function existencias(array $f): array
    {
        return [
            'titulo' => self::REPORTES['existencias']['titulo'],
            'columnas' => [
                ['campo' => 'sku', 'titulo' => 'SKU'],
                ['campo' => 'producto', 'titulo' => 'Producto'],
                ['campo' => 'categoria', 'titulo' => 'Categoría'],
                ['campo' => 'almacen_codigo', 'titulo' => 'Almacén'],
                ['campo' => 'cantidad', 'titulo' => 'Cantidad', 'tipo' => 'numero', 'total' => true],
                ['campo' => 'unidad_medida', 'titulo' => 'Unidad'],
                ['campo' => 'total_producto', 'titulo' => 'Total producto', 'tipo' => 'numero'],
                ['campo' => 'stock_minimo', 'titulo' => 'Mínimo', 'tipo' => 'numero'],
                ['campo' => 'costo', 'titulo' => 'Costo', 'tipo' => 'dinero'],
                ['campo' => 'valor', 'titulo' => 'Valor', 'tipo' => 'dinero', 'total' => true],
            ],
            'filas' => (new ExistenciaDAO())->todos($f),
            'filtros' => array_filter([
                self::texto($f, 'q', 'Búsqueda'),
                self::almacen($f['almacen_id'] ?? ''),
                self::categoria($f['categoria_id'] ?? ''),
                !empty($f['bajo_minimo']) ? 'Solo bajo el mínimo' : null,
                !empty($f['incluir_cero']) ? 'Incluye existencias en cero' : null,
            ]),
        ];
    }

    private function movimientos(array $f): array
    {
        $filas = array_map(function (array $m): array {
            $m['tipo_texto'] = Movimiento::TIPOS[$m['tipo']] ?? $m['tipo'];
            $m['estado_texto'] = $m['estado'] === 'APLICADO' ? 'Aplicado' : 'Cancelado';
            return $m;
        }, (new MovimientoDAO())->todos($f));

        return [
            'titulo' => self::REPORTES['movimientos']['titulo'],
            'columnas' => [
                ['campo' => 'folio', 'titulo' => 'Folio'],
                ['campo' => 'fecha', 'titulo' => 'Fecha', 'tipo' => 'fecha'],
                ['campo' => 'tipo_texto', 'titulo' => 'Tipo'],
                ['campo' => 'origen_codigo', 'titulo' => 'Origen'],
                ['campo' => 'destino_codigo', 'titulo' => 'Destino'],
                ['campo' => 'referencia', 'titulo' => 'Referencia'],
                ['campo' => 'unidades', 'titulo' => 'Unidades', 'tipo' => 'numero', 'total' => true],
                ['campo' => 'importe', 'titulo' => 'Importe', 'tipo' => 'dinero', 'total' => true],
                ['campo' => 'usuario', 'titulo' => 'Registró'],
                ['campo' => 'estado_texto', 'titulo' => 'Estado'],
            ],
            'filas' => $filas,
            'filtros' => array_filter([
                self::texto($f, 'q', 'Búsqueda'),
                isset(Movimiento::TIPOS[$f['tipo'] ?? '']) ? 'Tipo: ' . Movimiento::TIPOS[$f['tipo']] : null,
                in_array($f['estado'] ?? '', ['APLICADO', 'CANCELADO'], true) ? 'Estado: ' . mb_strtolower($f['estado']) : null,
                self::almacen($f['almacen_id'] ?? ''),
                ($f['desde'] ?? '') !== '' ? 'Desde: ' . $f['desde'] : null,
                ($f['hasta'] ?? '') !== '' ? 'Hasta: ' . $f['hasta'] : null,
            ]),
        ];
    }

    private function productos(array $f): array
    {
        $filas = array_map(function (array $p): array {
            $p['estado_texto'] = $p['activo'] ? 'Activo' : 'Inactivo';
            return $p;
        }, (new ProductoDAO())->todos($f));

        return [
            'titulo' => self::REPORTES['productos']['titulo'],
            'columnas' => [
                ['campo' => 'sku', 'titulo' => 'SKU'],
                ['campo' => 'nombre', 'titulo' => 'Nombre'],
                ['campo' => 'categoria', 'titulo' => 'Categoría'],
                ['campo' => 'unidad_medida', 'titulo' => 'Unidad'],
                ['campo' => 'costo', 'titulo' => 'Costo', 'tipo' => 'dinero'],
                ['campo' => 'stock_minimo', 'titulo' => 'Mínimo', 'tipo' => 'numero'],
                ['campo' => 'existencia', 'titulo' => 'Existencia', 'tipo' => 'numero', 'total' => true],
                ['campo' => 'estado_texto', 'titulo' => 'Estado'],
            ],
            'filas' => $filas,
            'filtros' => array_filter([
                self::texto($f, 'q', 'Búsqueda'),
                self::categoria($f['categoria_id'] ?? ''),
                match ($f['estado'] ?? '') { '1' => 'Solo activos', '0' => 'Solo inactivos', default => null },
            ]),
        ];
    }

    private static function texto(array $f, string $campo, string $etiqueta): ?string
    {
        return ($f[$campo] ?? '') !== '' ? "{$etiqueta}: \"{$f[$campo]}\"" : null;
    }

    private static function almacen(string $id): ?string
    {
        $almacen = $id !== '' ? (new AlmacenDAO())->find((int) $id) : null;
        return $almacen ? "Almacén: {$almacen->codigo} {$almacen->nombre}" : null;
    }

    private static function categoria(string $id): ?string
    {
        $categoria = $id !== '' ? (new CategoriaDAO())->find((int) $id) : null;
        return $categoria ? "Categoría: {$categoria->nombre}" : null;
    }
}
