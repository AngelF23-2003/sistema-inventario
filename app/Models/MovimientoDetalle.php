<?php

declare(strict_types=1);

namespace App\Models;

/** Renglón de un movimiento: un producto y su cantidad. */
final class MovimientoDetalle implements \JsonSerializable
{
    public function __construct(
        public int $productoId,
        public float $cantidad,
        public float $costoUnitario = 0.0,
    ) {
    }

    public function importe(): float
    {
        return round($this->cantidad * $this->costoUnitario, 2);
    }

    public function jsonSerialize(): array
    {
        return ['producto_id' => $this->productoId, 'cantidad' => $this->cantidad, 'costo_unitario' => $this->costoUnitario];
    }
}
