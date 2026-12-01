<?php

declare(strict_types=1);

namespace App\DAO;

/**
 * Tokens de la cookie "Recordarme".
 * En la base de datos solo se guarda el hash del validador, nunca el valor real.
 */
final class SesionRecordadaDAO extends BaseDAO
{
    public function crear(int $usuarioId, string $selector, string $tokenHash, \DateTimeImmutable $expira): void
    {
        $this->execute(
            'INSERT INTO sesiones_recordadas (usuario_id, selector, token_hash, expira_en)
             VALUES (:usuario, :selector, :hash, :expira)',
            [
                'usuario' => $usuarioId,
                'selector' => $selector,
                'hash' => $tokenHash,
                'expira' => $expira->format('Y-m-d H:i:s'),
            ]
        );
    }

    public function buscarVigente(string $selector): ?array
    {
        return $this->fetchOne(
            'SELECT id, usuario_id, token_hash FROM sesiones_recordadas
             WHERE selector = :selector AND expira_en > NOW()',
            ['selector' => $selector]
        );
    }

    public function eliminar(string $selector): void
    {
        $this->execute('DELETE FROM sesiones_recordadas WHERE selector = :selector', ['selector' => $selector]);
    }

    /** Cierra la sesión recordada en todos los dispositivos del usuario. */
    public function eliminarDeUsuario(int $usuarioId): void
    {
        $this->execute('DELETE FROM sesiones_recordadas WHERE usuario_id = :id', ['id' => $usuarioId]);
    }

    public function eliminarVencidas(): void
    {
        $this->execute('DELETE FROM sesiones_recordadas WHERE expira_en <= NOW()');
    }
}
