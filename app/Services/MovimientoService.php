<?php

declare(strict_types=1);

namespace App\Services;

use App\DAO\AlmacenDAO;
use App\DAO\ExistenciaDAO;
use App\DAO\MovimientoDAO;
use App\DAO\ProductoDAO;
use App\Exceptions\ReglaNegocioException;
use App\Models\Movimiento;
use App\Models\MovimientoDetalle;

/**
 * Capa de negocio de los movimientos de inventario.
 * Aplica las reglas RN-01 a RN-04 y RN-09 y guarda todo en una sola transacción.
 */
final class MovimientoService
{
    private const MAX_RENGLONES = 100;

    public function __construct(
        private readonly MovimientoDAO $movimientos = new MovimientoDAO(),
        private readonly ExistenciaDAO $existencias = new ExistenciaDAO(),
        private readonly ProductoDAO $productos = new ProductoDAO(),
        private readonly AlmacenDAO $almacenes = new AlmacenDAO(),
    ) {
    }

    /**
     * Convierte los datos del formulario en un Movimiento válido.
     * @throws ReglaNegocioException
     */
    public function construir(array $datos, int $usuarioId): Movimiento
    {
        $tipo = (string) ($datos['tipo'] ?? '');
        if (!array_key_exists($tipo, Movimiento::TIPOS)) {
            throw new ReglaNegocioException('Selecciona el tipo de movimiento.', ['tipo' => 'Tipo no válido.']);
        }

        $movimiento = new Movimiento(
            tipo: $tipo,
            almacenOrigenId: $tipo !== Movimiento::ENTRADA ? ((int) ($datos['almacen_origen_id'] ?? 0) ?: null) : null,
            almacenDestinoId: $tipo !== Movimiento::SALIDA ? ((int) ($datos['almacen_destino_id'] ?? 0) ?: null) : null,
            usuarioId: $usuarioId,
            referencia: self::textoOpcional($datos['referencia'] ?? null, 100),
            observaciones: self::textoOpcional($datos['observaciones'] ?? null, 500),
        );

        // RN-02: almacenes según el tipo.
        $errores = [];
        if ($movimiento->tieneOrigen()) {
            $errores += $this->validarAlmacen($movimiento->almacenOrigenId, 'almacen_origen_id', 'origen');
        }
        if ($movimiento->tieneDestino()) {
            $errores += $this->validarAlmacen($movimiento->almacenDestinoId, 'almacen_destino_id', 'destino');
        }
        if ($tipo === Movimiento::TRANSFERENCIA && $movimiento->almacenOrigenId === $movimiento->almacenDestinoId
            && $movimiento->almacenOrigenId !== null) {
            $errores['almacen_destino_id'] = 'El almacén destino debe ser distinto del origen.';
        }
        if ($errores) {
            throw new ReglaNegocioException('Revisa los almacenes seleccionados.', $errores);
        }

        $movimiento->detalle = $this->construirDetalle($datos['detalle'] ?? [], $tipo);
        return $movimiento;
    }

    /**
     * Guarda el movimiento y actualiza las existencias en una transacción.
     * @throws ReglaNegocioException si alguna existencia no alcanza (RN-01).
     */
    public function registrar(Movimiento $movimiento): Movimiento
    {
        return $this->movimientos->transaccion(function () use ($movimiento): Movimiento {
            $movimiento->folio = $this->movimientos->siguienteFolio($movimiento->tipo);
            $movimiento->id = $this->movimientos->insertar($movimiento);

            foreach ($movimiento->detalle as $renglon) {
                $this->movimientos->insertarDetalle($movimiento->id, $renglon);
                if ($movimiento->tieneOrigen()) {
                    $this->retirar($renglon->productoId, $movimiento->almacenOrigenId, $renglon->cantidad);
                }
                if ($movimiento->tieneDestino()) {
                    $this->existencias->sumar($renglon->productoId, $movimiento->almacenDestinoId, $renglon->cantidad);
                }
            }
            return $movimiento;
        });
    }

    /**
     * Cancela un movimiento revirtiendo su efecto (RF-20, RN-04).
     * Una entrada solo se puede cancelar si la mercancía sigue en el almacén.
     */
    public function cancelar(int $id, int $usuarioId): Movimiento
    {
        return $this->movimientos->transaccion(function () use ($id, $usuarioId): Movimiento {
            $movimiento = $this->movimientos->bloquear($id)
                ?? throw new ReglaNegocioException('El movimiento no existe.');
            if ($movimiento->estado === 'CANCELADO') {
                throw new ReglaNegocioException("El movimiento {$movimiento->folio} ya estaba cancelado.");
            }

            foreach ($movimiento->detalle as $renglon) {
                if ($movimiento->tieneDestino()) {
                    $this->retirar($renglon->productoId, $movimiento->almacenDestinoId, $renglon->cantidad, cancelando: true);
                }
                if ($movimiento->tieneOrigen()) {
                    $this->existencias->sumar($renglon->productoId, $movimiento->almacenOrigenId, $renglon->cantidad);
                }
            }

            $this->movimientos->marcarCancelado($movimiento->id, $usuarioId);
            $movimiento->estado = 'CANCELADO';
            return $movimiento;
        });
    }

    /** Resta existencia comprobando antes que alcance (RN-01 y RN-09). */
    private function retirar(int $productoId, int $almacenId, float $cantidad, bool $cancelando = false): void
    {
        $disponible = $this->existencias->bloquear($productoId, $almacenId);
        if ($disponible + 0.000001 < $cantidad) {
            $producto = $this->productos->find($productoId);
            $almacen = $this->almacenes->find($almacenId);
            $motivo = $cancelando
                ? 'No se puede cancelar porque esa mercancía ya salió del almacén.'
                : 'Existencia insuficiente.';
            throw new ReglaNegocioException(sprintf(
                '%s %s (%s) en %s: disponible %s, solicitado %s.',
                $motivo,
                $producto?->nombre ?? "Producto {$productoId}",
                $producto?->sku ?? '',
                $almacen?->nombre ?? "Almacén {$almacenId}",
                self::numero($disponible),
                self::numero($cantidad)
            ));
        }
        $this->existencias->restar($productoId, $almacenId, $cantidad);
    }

    /** @return list<MovimientoDetalle> ordenados por producto (evita bloqueos cruzados). */
    private function construirDetalle(mixed $renglones, string $tipo): array
    {
        if (!is_array($renglones) || $renglones === []) {
            throw new ReglaNegocioException('Agrega al menos un producto.');
        }
        if (count($renglones) > self::MAX_RENGLONES) {
            throw new ReglaNegocioException('Un movimiento puede tener como máximo ' . self::MAX_RENGLONES . ' productos.');
        }

        $detalle = [];
        foreach (array_values($renglones) as $i => $r) {
            $n = $i + 1;
            $productoId = (int) ($r['producto_id'] ?? 0);
            $cantidad = $r['cantidad'] ?? null;

            $producto = $productoId > 0 ? $this->productos->find($productoId) : null;
            if ($producto === null || !$producto->activo) {
                throw new ReglaNegocioException("Renglón {$n}: el producto no existe o está inactivo.");
            }
            if (isset($detalle[$productoId])) {
                throw new ReglaNegocioException("El producto {$producto->sku} aparece más de una vez. Suma las cantidades en un solo renglón.");
            }
            if (!is_numeric($cantidad) || (float) $cantidad <= 0 || (float) $cantidad > 9999999999) {
                throw new ReglaNegocioException("Renglón {$n} ({$producto->sku}): la cantidad debe ser mayor que cero.");
            }
            if (round((float) $cantidad, 2) != (float) $cantidad) {
                throw new ReglaNegocioException("Renglón {$n} ({$producto->sku}): usa como máximo 2 decimales.");
            }

            // En las entradas se registra el costo de compra; en lo demás, el costo actual del producto.
            $costo = $producto->costo;
            if ($tipo === Movimiento::ENTRADA && isset($r['costo_unitario']) && $r['costo_unitario'] !== '') {
                if (!is_numeric($r['costo_unitario']) || (float) $r['costo_unitario'] < 0) {
                    throw new ReglaNegocioException("Renglón {$n} ({$producto->sku}): el costo no es válido.");
                }
                $costo = round((float) $r['costo_unitario'], 2);
            }

            $detalle[$productoId] = new MovimientoDetalle($productoId, (float) $cantidad, $costo);
        }

        ksort($detalle);
        return array_values($detalle);
    }

    private function validarAlmacen(?int $id, string $campo, string $nombre): array
    {
        if ($id === null) {
            return [$campo => "Selecciona el almacén {$nombre}."];
        }
        $almacen = $this->almacenes->find($id);
        return $almacen === null || !$almacen->activo ? [$campo => "El almacén {$nombre} no existe o está inactivo."] : [];
    }

    private static function textoOpcional(mixed $valor, int $max): ?string
    {
        $texto = is_scalar($valor) ? trim((string) $valor) : '';
        if (mb_strlen($texto) > $max) {
            throw new ReglaNegocioException("El texto no puede tener más de {$max} caracteres.");
        }
        return $texto === '' ? null : $texto;
    }

    private static function numero(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ','), '0'), '.');
    }
}
