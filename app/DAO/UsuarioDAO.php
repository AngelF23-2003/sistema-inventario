<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Usuario;

final class UsuarioDAO extends BaseDAO
{
    private const SELECT = '
        SELECT u.id, u.rol_id, u.nombre, u.correo, u.password_hash, u.activo, u.ultimo_acceso,
               r.nombre AS rol_nombre, r.activo AS rol_activo
        FROM usuarios u
        JOIN roles r ON r.id = u.rol_id';

    public function findById(int $id): ?Usuario
    {
        $fila = $this->fetchOne(self::SELECT . ' WHERE u.id = :id', ['id' => $id]);
        return $fila ? Usuario::fromArray($fila) : null;
    }

    public function findByCorreo(string $correo): ?Usuario
    {
        $fila = $this->fetchOne(self::SELECT . ' WHERE u.correo = :correo', ['correo' => mb_strtolower($correo)]);
        return $fila ? Usuario::fromArray($fila) : null;
    }

    /** @return list<string> Claves de permiso del rol, p. ej. ["productos.ver", ...] */
    public function permisosDeRol(int $rolId): array
    {
        $filas = $this->fetchAll(
            'SELECT p.clave
             FROM rol_permiso rp
             JOIN permisos p ON p.id = rp.permiso_id
             JOIN roles r ON r.id = rp.rol_id
             WHERE rp.rol_id = :rol AND r.activo = 1',
            ['rol' => $rolId]
        );
        return array_column($filas, 'clave');
    }

    // --- Administración de usuarios (RF-10) ---------------------------------

    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        $where = [];
        $params = [];
        self::busqueda((string) ($filtros['q'] ?? ''), ['u.nombre', 'u.correo'], $where, $params);
        if (($filtros['rol_id'] ?? '') !== '') {
            $where[] = 'u.rol_id = :rol';
            $params['rol'] = (int) $filtros['rol_id'];
        }
        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'u.activo = :activo';
            $params['activo'] = (int) $filtros['estado'];
        }
        return $this->paginar(
            'SELECT u.id, u.nombre, u.correo, u.rol_id, r.nombre AS rol, u.activo, u.ultimo_acceso, u.created_at',
            'FROM usuarios u JOIN roles r ON r.id = u.rol_id' . self::where($where),
            $params,
            'u.nombre',
            $pagina,
            $porPagina
        );
    }

    /** Datos del usuario para el formulario (sin la contraseña). */
    public function datos(int $id): ?array
    {
        return $this->fetchOne('SELECT id, nombre, correo, rol_id, activo FROM usuarios WHERE id = :id', ['id' => $id]);
    }

    public function existeCorreo(string $correo, ?int $exceptoId = null): bool
    {
        return (bool) $this->fetchValue(
            'SELECT COUNT(*) FROM usuarios WHERE correo = :correo AND id <> :id',
            ['correo' => mb_strtolower($correo), 'id' => $exceptoId ?? 0]
        );
    }

    /** Administradores activos, sin contar a $exceptoId (RN-08). */
    public function administradoresActivos(?int $exceptoId = null): int
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM usuarios WHERE rol_id = :rol AND activo = 1 AND id <> :id',
            ['rol' => \App\Models\Rol::ADMINISTRADOR, 'id' => $exceptoId ?? 0]
        );
    }

    public function crear(string $nombre, string $correo, int $rolId, string $password): int
    {
        $this->execute(
            'INSERT INTO usuarios (rol_id, nombre, correo, password_hash) VALUES (:rol, :nombre, :correo, :hash)',
            ['rol' => $rolId, 'nombre' => $nombre, 'correo' => mb_strtolower($correo), 'hash' => password_hash($password, PASSWORD_DEFAULT)]
        );
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $correo, int $rolId): void
    {
        $this->execute(
            'UPDATE usuarios SET nombre = :nombre, correo = :correo, rol_id = :rol WHERE id = :id',
            ['nombre' => $nombre, 'correo' => mb_strtolower($correo), 'rol' => $rolId, 'id' => $id]
        );
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->execute('UPDATE usuarios SET activo = :activo WHERE id = :id', ['activo' => (int) $activo, 'id' => $id]);
    }

    public function registrarAcceso(int $id): void
    {
        $this->execute('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id', ['id' => $id]);
    }

    public function actualizarPassword(int $id, string $password): void
    {
        $this->execute(
            'UPDATE usuarios SET password_hash = :hash WHERE id = :id',
            ['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]
        );
    }
}
