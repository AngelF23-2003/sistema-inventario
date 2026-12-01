<?php

declare(strict_types=1);

namespace App\Models;

/** Entidad Categoría de productos. */
final class Categoria implements \JsonSerializable
{
    public function __construct(
        public ?int $id,
        public string $nombre,
        public ?string $descripcion = null,
        public bool $activo = true,
    ) {
    }

    public static function fromArray(array $d): self
    {
        return new self(
            id: isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null,
            nombre: trim((string) ($d['nombre'] ?? '')),
            descripcion: ($d['descripcion'] ?? '') !== '' ? trim((string) $d['descripcion']) : null,
            activo: (bool) ($d['activo'] ?? true),
        );
    }

    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'nombre' => $this->nombre, 'descripcion' => $this->descripcion, 'activo' => (int) $this->activo];
    }
}
