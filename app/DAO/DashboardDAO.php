<?php

declare(strict_types=1);

namespace App\DAO;

/** Datos para el panel principal. */
final class DashboardDAO extends BaseDAO
{
    private const TOTAL_PRODUCTO = '(SELECT COALESCE(SUM(e.cantidad), 0) FROM existencias e WHERE e.producto_id = p.id)';

    public function totales(): array
    {
        return $this->fetchOne(
            'SELECT
                (SELECT COUNT(*) FROM productos  WHERE activo = 1) AS productos,
                (SELECT COUNT(*) FROM categorias WHERE activo = 1) AS categorias,
                (SELECT COUNT(*) FROM almacenes  WHERE activo = 1) AS almacenes,
                (SELECT COUNT(*) FROM usuarios   WHERE activo = 1) AS usuarios,
                (SELECT COUNT(*) FROM productos p WHERE p.activo = 1 AND ' . self::TOTAL_PRODUCTO . ' < p.stock_minimo) AS bajo_minimo,
                (SELECT COALESCE(SUM(e.cantidad * p.costo), 0) FROM existencias e JOIN productos p ON p.id = e.producto_id) AS valor_inventario,
                (SELECT COUNT(*) FROM movimientos
                  WHERE estado = \'APLICADO\' AND fecha >= CURDATE()) AS movimientos_hoy'
        ) ?? [];
    }

    /** Productos activos por debajo del stock mínimo (RF-18). */
    public function bajoMinimo(int $limite = 8): array
    {
        return $this->fetchAll(
            'SELECT p.id, p.sku, p.nombre, p.unidad_medida, p.stock_minimo, ' . self::TOTAL_PRODUCTO . ' AS existencia
             FROM productos p
             WHERE p.activo = 1 AND ' . self::TOTAL_PRODUCTO . " < p.stock_minimo
             ORDER BY (p.stock_minimo - existencia) DESC, p.nombre
             LIMIT {$limite}"
        );
    }
}
