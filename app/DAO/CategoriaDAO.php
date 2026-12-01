<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Categoria;

final class CategoriaDAO extends BaseDAO
{
    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        $where = [];
        $params = [];
        self::busqueda((string) ($filtros['q'] ?? ''), ['c.nombre', 'c.descripcion'], $where, $params);
        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'c.activo = :activo';
            $params['activo'] = (int) $filtros['estado'];
        }

        return $this->paginar(
            'SELECT c.id, c.nombre, c.descripcion, c.activo,
                    (SELECT COUNT(*) FROM productos p WHERE p.categoria_id = c.id) AS productos',
            'FROM categorias c' . self::where($where),
            $params,
            'c.nombre',
            $pagina,
            $porPagina
        );
    }

    /** Categorías activas para los selectores. */
    public function opciones(): array
    {
        return $this->fetchAll('SELECT id, nombre FROM categorias WHERE activo = 1 ORDER BY nombre');
    }

    public function find(int $id): ?Categoria
    {
        $fila = $this->fetchOne('SELECT * FROM categorias WHERE id = :id', ['id' => $id]);
        return $fila ? Categoria::fromArray($fila) : null;
    }

    public function existeNombre(string $nombre, ?int $exceptoId = null): bool
    {
        return (bool) $this->fetchValue(
            'SELECT COUNT(*) FROM categorias WHERE nombre = :nombre AND id <> :id',
            ['nombre' => $nombre, 'id' => $exceptoId ?? 0]
        );
    }

    public function crear(Categoria $c): int
    {
        $this->execute(
            'INSERT INTO categorias (nombre, descripcion) VALUES (:nombre, :descripcion)',
            ['nombre' => $c->nombre, 'descripcion' => $c->descripcion]
        );
        return $this->lastId();
    }

    public function actualizar(Categoria $c): void
    {
        $this->execute(
            'UPDATE categorias SET nombre = :nombre, descripcion = :descripcion WHERE id = :id',
            ['nombre' => $c->nombre, 'descripcion' => $c->descripcion, 'id' => $c->id]
        );
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->execute('UPDATE categorias SET activo = :activo WHERE id = :id', ['activo' => (int) $activo, 'id' => $id]);
    }
}
