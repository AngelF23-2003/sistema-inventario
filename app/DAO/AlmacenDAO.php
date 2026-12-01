<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Almacen;

final class AlmacenDAO extends BaseDAO
{
    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        $where = [];
        $params = [];
        self::busqueda((string) ($filtros['q'] ?? ''), ['a.codigo', 'a.nombre', 'a.ubicacion'], $where, $params);
        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'a.activo = :activo';
            $params['activo'] = (int) $filtros['estado'];
        }

        return $this->paginar(
            'SELECT a.id, a.codigo, a.nombre, a.ubicacion, a.activo,
                    (SELECT COUNT(*) FROM existencias e WHERE e.almacen_id = a.id AND e.cantidad > 0) AS productos,
                    (SELECT COALESCE(SUM(e.cantidad * p.costo), 0) FROM existencias e
                       JOIN productos p ON p.id = e.producto_id WHERE e.almacen_id = a.id) AS valor',
            'FROM almacenes a' . self::where($where),
            $params,
            'a.codigo',
            $pagina,
            $porPagina
        );
    }

    /** Almacenes activos para los selectores. */
    public function opciones(): array
    {
        return $this->fetchAll('SELECT id, codigo, nombre FROM almacenes WHERE activo = 1 ORDER BY codigo');
    }

    public function find(int $id): ?Almacen
    {
        $fila = $this->fetchOne('SELECT * FROM almacenes WHERE id = :id', ['id' => $id]);
        return $fila ? Almacen::fromArray($fila) : null;
    }

    public function existeCodigo(string $codigo, ?int $exceptoId = null): bool
    {
        return (bool) $this->fetchValue(
            'SELECT COUNT(*) FROM almacenes WHERE codigo = :codigo AND id <> :id',
            ['codigo' => $codigo, 'id' => $exceptoId ?? 0]
        );
    }

    /** Unidades guardadas en el almacén (no se puede desactivar si tiene existencias). */
    public function existenciaTotal(int $id): float
    {
        return (float) $this->fetchValue('SELECT COALESCE(SUM(cantidad), 0) FROM existencias WHERE almacen_id = :id', ['id' => $id]);
    }

    public function crear(Almacen $a): int
    {
        $this->execute(
            'INSERT INTO almacenes (codigo, nombre, ubicacion) VALUES (:codigo, :nombre, :ubicacion)',
            ['codigo' => $a->codigo, 'nombre' => $a->nombre, 'ubicacion' => $a->ubicacion]
        );
        return $this->lastId();
    }

    public function actualizar(Almacen $a): void
    {
        $this->execute(
            'UPDATE almacenes SET codigo = :codigo, nombre = :nombre, ubicacion = :ubicacion WHERE id = :id',
            ['codigo' => $a->codigo, 'nombre' => $a->nombre, 'ubicacion' => $a->ubicacion, 'id' => $a->id]
        );
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->execute('UPDATE almacenes SET activo = :activo WHERE id = :id', ['activo' => (int) $activo, 'id' => $id]);
    }
}
