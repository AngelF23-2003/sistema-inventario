<?php

declare(strict_types=1);

namespace App\DAO;

/** Registro de los archivos de evidencia guardados en el FTP (RF-23). */
final class EvidenciaDAO extends BaseDAO
{
    public function deMovimiento(int $movimientoId): array
    {
        return $this->fetchAll(
            'SELECT e.id, e.nombre_original, e.ruta_ftp, e.mime, e.tamano, e.created_at, u.nombre AS usuario
             FROM evidencias e JOIN usuarios u ON u.id = e.usuario_id
             WHERE e.movimiento_id = :id ORDER BY e.created_at',
            ['id' => $movimientoId]
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM evidencias WHERE id = :id', ['id' => $id]);
    }

    public function crear(int $movimientoId, int $usuarioId, string $nombre, string $ruta, string $mime, int $tamano): int
    {
        $this->execute(
            'INSERT INTO evidencias (movimiento_id, usuario_id, nombre_original, ruta_ftp, mime, tamano)
             VALUES (:movimiento, :usuario, :nombre, :ruta, :mime, :tamano)',
            ['movimiento' => $movimientoId, 'usuario' => $usuarioId, 'nombre' => $nombre, 'ruta' => $ruta, 'mime' => $mime, 'tamano' => $tamano]
        );
        return $this->lastId();
    }

    public function eliminar(int $id): void
    {
        $this->execute('DELETE FROM evidencias WHERE id = :id', ['id' => $id]);
    }
}
