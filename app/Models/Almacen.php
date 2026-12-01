<?php

declare(strict_types=1);

namespace App\Models;

/** Entidad Almacén. */
final class Almacen implements \JsonSerializable
{
    public function __construct(
        public ?int $id,
        public string $codigo,
        public string $nombre,
        public ?string $ubicacion = null,
        public bool $activo = true,
    ) {
    }

    public static function fromArray(array $d): self
    {
        return new self(
            id: isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null,
            codigo: mb_strtoupper(trim((string) ($d['codigo'] ?? ''))),
            nombre: trim((string) ($d['nombre'] ?? '')),
            ubicacion: ($d['ubicacion'] ?? '') !== '' ? trim((string) $d['ubicacion']) : null,
            activo: (bool) ($d['activo'] ?? true),
        );
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id, 'codigo' => $this->codigo, 'nombre' => $this->nombre,
            'ubicacion' => $this->ubicacion, 'activo' => (int) $this->activo,
        ];
    }
}
