<?php

declare(strict_types=1);

namespace App\Models;

/** Entidad Producto. */
final class Producto implements \JsonSerializable
{
    public const UNIDADES = ['PZA' => 'Pieza', 'PAQ' => 'Paquete', 'CAJA' => 'Caja', 'KG' => 'Kilogramo', 'LT' => 'Litro', 'M' => 'Metro'];

    public function __construct(
        public ?int $id,
        public int $categoriaId,
        public string $sku,
        public string $nombre,
        public ?string $descripcion = null,
        public string $unidadMedida = 'PZA',
        public float $costo = 0.0,
        public float $stockMinimo = 0.0,
        public bool $activo = true,
    ) {
    }

    public static function fromArray(array $d): self
    {
        return new self(
            id: isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null,
            categoriaId: (int) ($d['categoria_id'] ?? 0),
            sku: mb_strtoupper(trim((string) ($d['sku'] ?? ''))),
            nombre: trim((string) ($d['nombre'] ?? '')),
            descripcion: ($d['descripcion'] ?? '') !== '' ? trim((string) $d['descripcion']) : null,
            unidadMedida: (string) ($d['unidad_medida'] ?? 'PZA'),
            costo: (float) ($d['costo'] ?? 0),
            stockMinimo: (float) ($d['stock_minimo'] ?? 0),
            activo: (bool) ($d['activo'] ?? true),
        );
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id, 'categoria_id' => $this->categoriaId, 'sku' => $this->sku, 'nombre' => $this->nombre,
            'descripcion' => $this->descripcion, 'unidad_medida' => $this->unidadMedida, 'costo' => $this->costo,
            'stock_minimo' => $this->stockMinimo, 'activo' => (int) $this->activo,
        ];
    }
}
