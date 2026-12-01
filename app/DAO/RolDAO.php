<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Rol;

final class RolDAO extends BaseDAO
{
    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        $where = [];
        $params = [];
        self::busqueda((string) ($filtros['q'] ?? ''), ['r.nombre', 'r.descripcion'], $where, $params);
        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'r.activo = :activo';
            $params['activo'] = (int) $filtros['estado'];
        }
        return $this->paginar(
            'SELECT r.id, r.nombre, r.descripcion, r.activo,
                    (SELECT COUNT(*) FROM usuarios u WHERE u.rol_id = r.id AND u.activo = 1) AS usuarios,
                    (SELECT COUNT(*) FROM rol_permiso rp WHERE rp.rol_id = r.id) AS permisos',
            'FROM roles r' . self::where($where),
            $params,
            'r.id',
            $pagina,
            $porPagina
        );
    }

    /** Roles activos para el selector del formulario de usuarios. */
    public function opciones(): array
    {
        return $this->fetchAll('SELECT id, nombre FROM roles WHERE activo = 1 ORDER BY nombre');
    }

    public function find(int $id): ?Rol
    {
        $fila = $this->fetchOne('SELECT * FROM roles WHERE id = :id', ['id' => $id]);
        if ($fila === null) {
            return null;
        }
        $fila['permisos'] = array_column(
            $this->fetchAll('SELECT permiso_id FROM rol_permiso WHERE rol_id = :id', ['id' => $id]),
            'permiso_id'
        );
        return Rol::fromArray($fila);
    }

    /** Todos los permisos agrupados por módulo, para las casillas del formulario. */
    public function permisosPorModulo(): array
    {
        $grupos = [];
        foreach ($this->fetchAll('SELECT id, clave, modulo, descripcion FROM permisos ORDER BY modulo, id') as $p) {
            $grupos[$p['modulo']][] = $p;
        }
        return $grupos;
    }

    /** @return list<int> */
    public function idsPermisos(): array
    {
        return array_map('intval', array_column($this->fetchAll('SELECT id FROM permisos'), 'id'));
    }

    public function existeNombre(string $nombre, ?int $exceptoId = null): bool
    {
        return (bool) $this->fetchValue(
            'SELECT COUNT(*) FROM roles WHERE nombre = :nombre AND id <> :id',
            ['nombre' => $nombre, 'id' => $exceptoId ?? 0]
        );
    }

    public function usuariosActivos(int $id): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM usuarios WHERE rol_id = :id AND activo = 1', ['id' => $id]);
    }

    public function crear(Rol $rol): int
    {
        return $this->transaccion(function () use ($rol): int {
            $this->execute(
                'INSERT INTO roles (nombre, descripcion) VALUES (:nombre, :descripcion)',
                ['nombre' => $rol->nombre, 'descripcion' => $rol->descripcion]
            );
            $rol->id = $this->lastId();
            $this->guardarPermisos($rol);
            return $rol->id;
        });
    }

    public function actualizar(Rol $rol, bool $conPermisos = true): void
    {
        $this->transaccion(function () use ($rol, $conPermisos): void {
            $this->execute(
                'UPDATE roles SET nombre = :nombre, descripcion = :descripcion WHERE id = :id',
                ['nombre' => $rol->nombre, 'descripcion' => $rol->descripcion, 'id' => $rol->id]
            );
            if ($conPermisos) {
                $this->execute('DELETE FROM rol_permiso WHERE rol_id = :id', ['id' => $rol->id]);
                $this->guardarPermisos($rol);
            }
        });
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->execute('UPDATE roles SET activo = :activo WHERE id = :id', ['activo' => (int) $activo, 'id' => $id]);
    }

    private function guardarPermisos(Rol $rol): void
    {
        foreach ($rol->permisos as $permisoId) {
            $this->execute(
                'INSERT INTO rol_permiso (rol_id, permiso_id) VALUES (:rol, :permiso)',
                ['rol' => $rol->id, 'permiso' => $permisoId]
            );
        }
    }
}
