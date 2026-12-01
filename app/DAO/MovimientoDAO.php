<?php

declare(strict_types=1);

namespace App\DAO;

use App\Models\Movimiento;
use App\Models\MovimientoDetalle;

final class MovimientoDAO extends BaseDAO
{
    private const SELECT = "SELECT m.id, m.folio, m.tipo, m.estado, m.fecha, m.referencia, m.observaciones,
                m.almacen_origen_id, m.almacen_destino_id, m.cancelado_en,
                ao.codigo AS origen_codigo, ao.nombre AS origen,
                ad.codigo AS destino_codigo, ad.nombre AS destino,
                u.nombre AS usuario, uc.nombre AS cancelado_por,
                (SELECT COUNT(*) FROM movimiento_detalle d WHERE d.movimiento_id = m.id) AS renglones,
                (SELECT COALESCE(SUM(d.cantidad), 0) FROM movimiento_detalle d WHERE d.movimiento_id = m.id) AS unidades,
                (SELECT COALESCE(SUM(d.cantidad * d.costo_unitario), 0) FROM movimiento_detalle d WHERE d.movimiento_id = m.id) AS importe";

    private const DESDE = 'FROM movimientos m
             LEFT JOIN almacenes ao ON ao.id = m.almacen_origen_id
             LEFT JOIN almacenes ad ON ad.id = m.almacen_destino_id
             JOIN usuarios u ON u.id = m.usuario_id
             LEFT JOIN usuarios uc ON uc.id = m.cancelado_por';

    /** @return array{0: string, 1: array} */
    private function filtrar(array $f): array
    {
        $where = [];
        $params = [];
        self::busqueda((string) ($f['q'] ?? ''), ['m.folio', 'm.referencia', 'm.observaciones'], $where, $params);
        if (in_array($f['tipo'] ?? '', array_keys(Movimiento::TIPOS), true)) {
            $where[] = 'm.tipo = :tipo';
            $params['tipo'] = $f['tipo'];
        }
        if (in_array($f['estado'] ?? '', ['APLICADO', 'CANCELADO'], true)) {
            $where[] = 'm.estado = :estado';
            $params['estado'] = $f['estado'];
        }
        if (($f['almacen_id'] ?? '') !== '') {
            $where[] = '(m.almacen_origen_id = :alm1 OR m.almacen_destino_id = :alm2)';
            $params['alm1'] = $params['alm2'] = (int) $f['almacen_id'];
        }
        if (($f['producto_id'] ?? '') !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM movimiento_detalle d WHERE d.movimiento_id = m.id AND d.producto_id = :producto)';
            $params['producto'] = (int) $f['producto_id'];
        }
        if (self::fechaValida($f['desde'] ?? '')) {
            $where[] = 'm.fecha >= :desde';
            $params['desde'] = $f['desde'] . ' 00:00:00';
        }
        if (self::fechaValida($f['hasta'] ?? '')) {
            $where[] = 'm.fecha <= :hasta';
            $params['hasta'] = $f['hasta'] . ' 23:59:59';
        }
        return [self::DESDE . self::where($where), $params];
    }

    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        [$desde, $params] = $this->filtrar($filtros);
        return $this->paginar(self::SELECT, $desde, $params, 'm.fecha DESC, m.id DESC', $pagina, $porPagina);
    }

    public function todos(array $filtros): array
    {
        [$desde, $params] = $this->filtrar($filtros);
        return $this->fetchAll(self::SELECT . " {$desde} ORDER BY m.fecha DESC, m.id DESC", $params);
    }

    /** Movimiento con su detalle para la ventana "Ver". */
    public function detalle(int $id): ?array
    {
        $movimiento = $this->fetchOne(self::SELECT . ' ' . self::DESDE . ' WHERE m.id = :id', ['id' => $id]);
        if ($movimiento === null) {
            return null;
        }
        $movimiento['detalle'] = $this->fetchAll(
            'SELECT d.producto_id, p.sku, p.nombre, p.unidad_medida, d.cantidad, d.costo_unitario,
                    ROUND(d.cantidad * d.costo_unitario, 2) AS importe
             FROM movimiento_detalle d JOIN productos p ON p.id = d.producto_id
             WHERE d.movimiento_id = :id ORDER BY p.nombre',
            ['id' => $id]
        );
        return $movimiento;
    }

    /** Últimos movimientos para el panel. */
    public function recientes(int $limite = 5): array
    {
        return $this->fetchAll(self::SELECT . ' ' . self::DESDE . " ORDER BY m.fecha DESC, m.id DESC LIMIT {$limite}");
    }

    /** Siguiente folio (RN-03). Bloquea el consecutivo hasta el fin de la transacción. */
    public function siguienteFolio(string $tipo): string
    {
        $fila = $this->fetchOne('SELECT prefijo, ultimo FROM consecutivos WHERE tipo = :tipo FOR UPDATE', ['tipo' => $tipo]);
        if ($fila === null) {
            throw new \RuntimeException("No hay consecutivo configurado para {$tipo}.");
        }
        $numero = (int) $fila['ultimo'] + 1;
        $this->execute('UPDATE consecutivos SET ultimo = :n WHERE tipo = :tipo', ['n' => $numero, 'tipo' => $tipo]);
        return sprintf('%s-%06d', $fila['prefijo'], $numero);
    }

    public function insertar(Movimiento $m): int
    {
        $this->execute(
            'INSERT INTO movimientos (folio, tipo, almacen_origen_id, almacen_destino_id, usuario_id, referencia, observaciones)
             VALUES (:folio, :tipo, :origen, :destino, :usuario, :referencia, :observaciones)',
            [
                'folio' => $m->folio, 'tipo' => $m->tipo, 'origen' => $m->almacenOrigenId, 'destino' => $m->almacenDestinoId,
                'usuario' => $m->usuarioId, 'referencia' => $m->referencia, 'observaciones' => $m->observaciones,
            ]
        );
        return $this->lastId();
    }

    public function insertarDetalle(int $movimientoId, MovimientoDetalle $d): void
    {
        $this->execute(
            'INSERT INTO movimiento_detalle (movimiento_id, producto_id, cantidad, costo_unitario)
             VALUES (:movimiento, :producto, :cantidad, :costo)',
            ['movimiento' => $movimientoId, 'producto' => $d->productoId, 'cantidad' => $d->cantidad, 'costo' => $d->costoUnitario]
        );
    }

    /** Carga el movimiento bloqueándolo (para cancelarlo sin carreras). */
    public function bloquear(int $id): ?Movimiento
    {
        $fila = $this->fetchOne('SELECT * FROM movimientos WHERE id = :id FOR UPDATE', ['id' => $id]);
        if ($fila === null) {
            return null;
        }
        $detalle = array_map(
            fn (array $d) => new MovimientoDetalle((int) $d['producto_id'], (float) $d['cantidad'], (float) $d['costo_unitario']),
            $this->fetchAll('SELECT producto_id, cantidad, costo_unitario FROM movimiento_detalle WHERE movimiento_id = :id ORDER BY producto_id', ['id' => $id])
        );
        return new Movimiento(
            tipo: $fila['tipo'],
            almacenOrigenId: $fila['almacen_origen_id'] !== null ? (int) $fila['almacen_origen_id'] : null,
            almacenDestinoId: $fila['almacen_destino_id'] !== null ? (int) $fila['almacen_destino_id'] : null,
            usuarioId: (int) $fila['usuario_id'],
            detalle: $detalle,
            referencia: $fila['referencia'],
            observaciones: $fila['observaciones'],
            id: (int) $fila['id'],
            folio: $fila['folio'],
            estado: $fila['estado'],
        );
    }

    public function marcarCancelado(int $id, int $usuarioId): void
    {
        $this->execute(
            "UPDATE movimientos SET estado = 'CANCELADO', cancelado_por = :usuario, cancelado_en = NOW() WHERE id = :id",
            ['usuario' => $usuarioId, 'id' => $id]
        );
    }

    private static function fechaValida(string $fecha): bool
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        return $d !== false && $d->format('Y-m-d') === $fecha;
    }
}
