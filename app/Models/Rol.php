<?php

declare(strict_types=1);

namespace App\Models;

/** Entidad Rol: agrupa permisos que se asignan a los usuarios. */
final class Rol implements \JsonSerializable
{
    /** El rol Administrador (id 1) conserva siempre todos los permisos. */
    public const ADMINISTRADOR = 1;

    /** @param list<int> $permisos Ids de permisos asignados. */
    public function __construct(
        public ?int $id,
        public string $nombre,
        public ?string $descripcion = null,
        public bool $activo = true,
        public array $permisos = [],
    ) {
    }

    public static function fromArray(array $d): self
    {
        return new self(
            id: isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null,
            nombre: trim((string) ($d['nombre'] ?? '')),
            descripcion: ($d['descripcion'] ?? '') !== '' ? trim((string) $d['descripcion']) : null,
            activo: (bool) ($d['activo'] ?? true),
            permisos: array_values(array_unique(array_map('intval', (array) ($d['permisos'] ?? [])))),
        );
    }

    public function esAdministrador(): bool
    {
        return $this->id === self::ADMINISTRADOR;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id, 'nombre' => $this->nombre, 'descripcion' => $this->descripcion,
            'activo' => (int) $this->activo, 'permisos' => $this->permisos,
        ];
    }
}
