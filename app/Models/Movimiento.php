<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Entidad Movimiento: entrada, salida o transferencia de productos.
 */
final class Movimiento implements \JsonSerializable
{
    public const ENTRADA = 'ENTRADA';
    public const SALIDA = 'SALIDA';
    public const TRANSFERENCIA = 'TRANSFERENCIA';
    public const TIPOS = [self::ENTRADA => 'Entrada', self::SALIDA => 'Salida', self::TRANSFERENCIA => 'Transferencia'];

    /** @param list<MovimientoDetalle> $detalle */
    public function __construct(
        public string $tipo,
        public ?int $almacenOrigenId,
        public ?int $almacenDestinoId,
        public int $usuarioId,
        public array $detalle = [],
        public ?string $referencia = null,
        public ?string $observaciones = null,
        public ?int $id = null,
        public ?string $folio = null,
        public string $estado = 'APLICADO',
    ) {
    }

    /** Permiso necesario para registrar este tipo, p. ej. "movimientos.entrada". */
    public static function permiso(string $tipo): string
    {
        return 'movimientos.' . strtolower($tipo);
    }

    /** ¿Saca mercancía de un almacén? */
    public function tieneOrigen(): bool
    {
        return $this->tipo !== self::ENTRADA;
    }

    /** ¿Mete mercancía a un almacén? */
    public function tieneDestino(): bool
    {
        return $this->tipo !== self::SALIDA;
    }

    public function totalUnidades(): float
    {
        return array_sum(array_map(fn (MovimientoDetalle $d) => $d->cantidad, $this->detalle));
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id, 'folio' => $this->folio, 'tipo' => $this->tipo, 'estado' => $this->estado,
            'almacen_origen_id' => $this->almacenOrigenId, 'almacen_destino_id' => $this->almacenDestinoId,
            'referencia' => $this->referencia, 'observaciones' => $this->observaciones,
            'detalle' => $this->detalle,
        ];
    }
}
