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
