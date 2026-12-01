<?php

declare(strict_types=1);

namespace App\DAO;

/**
 * Existencias por producto y almacén.
 * Los métodos bloquear/sumar/restar se usan dentro de la transacción de un movimiento.
 */
final class ExistenciaDAO extends BaseDAO
{
    /**
     * Lee la cantidad y BLOQUEA la fila hasta que termine la transacción (RN-09),
     * para que dos movimientos simultáneos no usen la misma existencia.
     */
    public function bloquear(int $productoId, int $almacenId): float
    {
        $cantidad = $this->fetchValue(
            'SELECT cantidad FROM existencias WHERE producto_id = :p AND almacen_id = :a FOR UPDATE',
            ['p' => $productoId, 'a' => $almacenId]
        );
        return $cantidad === false ? 0.0 : (float) $cantidad;
    }

    public function sumar(int $productoId, int $almacenId, float $cantidad): void
    {
        $this->execute(
            'INSERT INTO existencias (producto_id, almacen_id, cantidad) VALUES (:p, :a, :c)
             ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)',
            ['p' => $productoId, 'a' => $almacenId, 'c' => $cantidad]
        );
    }

    public function restar(int $productoId, int $almacenId, float $cantidad): void
    {
        $this->execute(
            'UPDATE existencias SET cantidad = cantidad - :c WHERE producto_id = :p AND almacen_id = :a',
            ['c' => $cantidad, 'p' => $productoId, 'a' => $almacenId]
        );
    }

    /** @return array{0: string, 1: array} */
    private function filtrar(array $f): array
    {
        $where = ['p.activo = 1'];
        $params = [];
        self::busqueda((string) ($f['q'] ?? ''), ['p.sku', 'p.nombre'], $where, $params);
        if (($f['almacen_id'] ?? '') !== '') {
            $where[] = 'e.almacen_id = :almacen';
            $params['almacen'] = (int) $f['almacen_id'];
        }
        if (($f['categoria_id'] ?? '') !== '') {
            $where[] = 'p.categoria_id = :categoria';
            $params['categoria'] = (int) $f['categoria_id'];
        }
        if (empty($f['incluir_cero'])) {
            $where[] = 'e.cantidad > 0';
        }
        if (!empty($f['bajo_minimo'])) {
            $where[] = '(SELECT COALESCE(SUM(x.cantidad), 0) FROM existencias x WHERE x.producto_id = p.id) < p.stock_minimo';
        }
        return [
            'FROM existencias e
             JOIN productos p  ON p.id = e.producto_id
             JOIN categorias c ON c.id = p.categoria_id
             JOIN almacenes a  ON a.id = e.almacen_id' . self::where($where),
            $params,
        ];
    }

    private const SELECT = 'SELECT p.id AS producto_id, p.sku, p.nombre AS producto, c.nombre AS categoria,
                a.id AS almacen_id, a.codigo AS almacen_codigo, a.nombre AS almacen,
                e.cantidad, p.unidad_medida, p.stock_minimo, p.costo, ROUND(e.cantidad * p.costo, 2) AS valor,
                (SELECT COALESCE(SUM(x.cantidad), 0) FROM existencias x WHERE x.producto_id = p.id) AS total_producto';

    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        [$desde, $params] = $this->filtrar($filtros);
        $resultado = $this->paginar(self::SELECT, $desde, $params, 'p.nombre, a.codigo', $pagina, $porPagina);
        $resultado['resumen'] = $this->fetchOne(
            "SELECT COUNT(DISTINCT p.id) AS productos, COALESCE(SUM(e.cantidad), 0) AS unidades,
                    COALESCE(SUM(e.cantidad * p.costo), 0) AS valor {$desde}",
            $params
        );
        return $resultado;
    }

    public function todos(array $filtros): array
    {
        [$desde, $params] = $this->filtrar($filtros);
        return $this->fetchAll(self::SELECT . " {$desde} ORDER BY p.nombre, a.codigo", $params);
    }
}
