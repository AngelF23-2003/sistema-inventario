<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Producto;

final class ProductoDAO extends BaseDAO
{
    private const SELECT = 'SELECT p.id, p.sku, p.nombre, p.descripcion, p.unidad_medida, p.costo, p.stock_minimo,
                p.activo, p.categoria_id, c.nombre AS categoria,
                (SELECT COALESCE(SUM(e.cantidad), 0) FROM existencias e WHERE e.producto_id = p.id) AS existencia';

    /** @return array{0: string, 1: array} FROM/WHERE y parámetros según los filtros. */
    private function filtrar(array $filtros): array
    {
        $where = [];
        $params = [];
        self::busqueda((string) ($filtros['q'] ?? ''), ['p.sku', 'p.nombre', 'p.descripcion'], $where, $params);
        if (($filtros['categoria_id'] ?? '') !== '') {
            $where[] = 'p.categoria_id = :categoria';
            $params['categoria'] = (int) $filtros['categoria_id'];
        }
        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'p.activo = :activo';
            $params['activo'] = (int) $filtros['estado'];
        }
        return ['FROM productos p JOIN categorias c ON c.id = p.categoria_id' . self::where($where), $params];
    }

    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        [$desde, $params] = $this->filtrar($filtros);
        return $this->paginar(self::SELECT, $desde, $params, 'p.nombre', $pagina, $porPagina);
    }

    /** Todos los registros (para reportes). */
    public function todos(array $filtros): array
    {
        [$desde, $params] = $this->filtrar($filtros);
        return $this->fetchAll(self::SELECT . " {$desde} ORDER BY p.nombre", $params);
    }

    /**
     * Búsqueda rápida de productos activos para el formulario de movimientos.
     * Si se indica un almacén, incluye la existencia en ese almacén.
     */
    public function buscarActivos(string $q, ?int $almacenId, int $limite = 15): array
    {
        $where = ['p.activo = 1', 'c.activo = 1'];
        $params = ['almacen' => $almacenId ?? 0];
        self::busqueda($q, ['p.sku', 'p.nombre'], $where, $params);
        return $this->fetchAll(
            'SELECT p.id, p.sku, p.nombre, p.unidad_medida, p.costo,
                    COALESCE((SELECT e.cantidad FROM existencias e WHERE e.producto_id = p.id AND e.almacen_id = :almacen), 0) AS disponible
             FROM productos p JOIN categorias c ON c.id = p.categoria_id' . self::where($where) .
            " ORDER BY p.nombre LIMIT {$limite}",
            $params
        );
    }

    public function find(int $id): ?Producto
    {
        $fila = $this->fetchOne('SELECT * FROM productos WHERE id = :id', ['id' => $id]);
        return $fila ? Producto::fromArray($fila) : null;
    }

    public function existeSku(string $sku, ?int $exceptoId = null): bool
    {
        return (bool) $this->fetchValue(
            'SELECT COUNT(*) FROM productos WHERE sku = :sku AND id <> :id',
            ['sku' => $sku, 'id' => $exceptoId ?? 0]
        );
    }

    public function crear(Producto $p): int
    {
        $this->execute(
            'INSERT INTO productos (categoria_id, sku, nombre, descripcion, unidad_medida, costo, stock_minimo)
             VALUES (:categoria, :sku, :nombre, :descripcion, :unidad, :costo, :minimo)',
            $this->parametros($p)
        );
        return $this->lastId();
    }

    public function actualizar(Producto $p): void
    {
        $this->execute(
            'UPDATE productos SET categoria_id = :categoria, sku = :sku, nombre = :nombre, descripcion = :descripcion,
                    unidad_medida = :unidad, costo = :costo, stock_minimo = :minimo
             WHERE id = :id',
            $this->parametros($p) + ['id' => $p->id]
        );
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->execute('UPDATE productos SET activo = :activo WHERE id = :id', ['activo' => (int) $activo, 'id' => $id]);
    }

    private function parametros(Producto $p): array
    {
        return [
            'categoria' => $p->categoriaId, 'sku' => $p->sku, 'nombre' => $p->nombre, 'descripcion' => $p->descripcion,
            'unidad' => $p->unidadMedida, 'costo' => $p->costo, 'minimo' => $p->stockMinimo,
        ];
    }
}
