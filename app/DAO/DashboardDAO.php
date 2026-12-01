<?php

declare(strict_types=1);

namespace App\DAO;

/** Totales para las tarjetas del panel principal. */
final class DashboardDAO extends BaseDAO
{
    public function totales(): array
    {
        return $this->fetchOne(
            'SELECT
                (SELECT COUNT(*) FROM productos  WHERE activo = 1) AS productos,
                (SELECT COUNT(*) FROM categorias WHERE activo = 1) AS categorias,
                (SELECT COUNT(*) FROM almacenes  WHERE activo = 1) AS almacenes,
                (SELECT COUNT(*) FROM usuarios   WHERE activo = 1) AS usuarios,
                (SELECT COUNT(*) FROM vw_existencias WHERE bajo_minimo = 1) AS bajo_minimo,
                (SELECT COUNT(*) FROM movimientos
                  WHERE estado = \'APLICADO\' AND fecha >= CURDATE()) AS movimientos_hoy'
        ) ?? [];
    }
}
