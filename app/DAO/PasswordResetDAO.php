<?php

declare(strict_types=1);

namespace App\DAO;

/**
 * Tokens de recuperación de contraseña (RF-04).
 * Solo se guarda el hash SHA-256 del token; el token real viaja únicamente en el correo.
 */
final class PasswordResetDAO extends BaseDAO
{
    public function crear(int $usuarioId, string $tokenHash, \DateTimeImmutable $expira): void
    {
        $this->execute(
            'INSERT INTO password_resets (usuario_id, token_hash, expira_en) VALUES (:usuario, :hash, :expira)',
            ['usuario' => $usuarioId, 'hash' => $tokenHash, 'expira' => $expira->format('Y-m-d H:i:s')]
        );
    }

    /** Token sin usar y sin vencer, con los datos del usuario dueño. */
    public function buscarVigente(string $tokenHash): ?array
    {
        return $this->fetchOne(
            'SELECT pr.id, pr.usuario_id, u.nombre, u.correo
             FROM password_resets pr
             JOIN usuarios u ON u.id = pr.usuario_id
             WHERE pr.token_hash = :hash
               AND pr.usado_en IS NULL
               AND pr.expira_en > NOW()
               AND u.activo = 1',
            ['hash' => $tokenHash]
        );
    }

    /** ¿Se pidió un enlace hace menos de $segundos? (evita enviar correos en ráfaga). */
    public function solicitadoRecientemente(int $usuarioId, int $segundos): bool
    {
        return (bool) $this->fetchValue(
            'SELECT COUNT(*) FROM password_resets
             WHERE usuario_id = :usuario AND created_at > (NOW() - INTERVAL :segundos SECOND)',
            ['usuario' => $usuarioId, 'segundos' => $segundos]
        );
    }

    /** Invalida todos los enlaces pendientes del usuario (al pedir uno nuevo o al usarlo). */
    public function invalidarDeUsuario(int $usuarioId): void
    {
        $this->execute(
            'UPDATE password_resets SET usado_en = NOW() WHERE usuario_id = :usuario AND usado_en IS NULL',
            ['usuario' => $usuarioId]
        );
    }

    public function eliminarVencidos(): void
    {
        $this->execute('DELETE FROM password_resets WHERE expira_en < (NOW() - INTERVAL 7 DAY)');
    }
}
