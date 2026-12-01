<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Entidad Usuario.
 */
final class Usuario
{
    public function __construct(
        public readonly int $id,
        public readonly int $rolId,
        public readonly string $rolNombre,
        public readonly string $nombre,
        public readonly string $correo,
        private readonly string $passwordHash,
        public readonly bool $activo,
        public readonly bool $rolActivo,
        public readonly ?string $ultimoAcceso = null,
    ) {
    }

    /** Crea el objeto a partir de una fila de la base de datos. */
    public static function fromArray(array $fila): self
    {
        return new self(
            id: (int) $fila['id'],
            rolId: (int) $fila['rol_id'],
            rolNombre: (string) ($fila['rol_nombre'] ?? ''),
            nombre: (string) $fila['nombre'],
            correo: (string) $fila['correo'],
            passwordHash: (string) $fila['password_hash'],
            activo: (bool) $fila['activo'],
            rolActivo: (bool) ($fila['rol_activo'] ?? true),
            ultimoAcceso: $fila['ultimo_acceso'] ?? null,
        );
    }

    /** Solo puede entrar si el usuario y su rol están activos (RN-07). */
    public function puedeIniciarSesion(): bool
    {
        return $this->activo && $this->rolActivo;
    }

    public function verificarPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    public function passwordNecesitaRehash(): bool
    {
        return password_needs_rehash($this->passwordHash, PASSWORD_DEFAULT);
    }

    /** Iniciales para el avatar del menú, p. ej. "Ana López" → "AL". */
    public function iniciales(): string
    {
        $partes = preg_split('/\s+/', trim($this->nombre)) ?: [];
        $letras = array_map(fn (string $p) => mb_substr($p, 0, 1), array_slice($partes, 0, 2));
        return mb_strtoupper(implode('', $letras));
    }
}
