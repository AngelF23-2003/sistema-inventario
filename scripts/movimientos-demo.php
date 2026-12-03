<?php

declare(strict_types=1);

/**
 * Registra movimientos de ejemplo (entradas, salidas, transferencias y uno cancelado)
 * sobre los catálogos de database/demo.sql, para presentar el sistema con datos.
 *
 * Usa MovimientoService, así que aplica las mismas reglas que la pantalla:
 * folios consecutivos, existencias que nunca quedan negativas y cancelación con reversa.
 * Las fechas se reparten en los últimos 12 días para que los reportes y el tablero se vean reales.
 *
 * Uso:   php scripts/movimientos-demo.php [--base=nombre_de_la_base]
 * No hace nada si la base ya tiene movimientos.
 */

use App\Core\Database;
use App\Exceptions\ReglaNegocioException;
use App\Services\MovimientoService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--base=')) {
        $_ENV['DB_DATABASE'] = substr($arg, 7);
    }
}
date_default_timezone_set((string) env('APP_TIMEZONE', 'America/Mexico_City'));

$pdo = Database::connection();

if ((int) $pdo->query('SELECT COUNT(*) FROM movimientos')->fetchColumn() > 0) {
    echo "La base ya tiene movimientos; no se agregan los de ejemplo.\n";
    exit(0);
}

$usuarioId = (int) $pdo->query('SELECT id FROM usuarios WHERE rol_id = 1 AND activo = 1 ORDER BY id LIMIT 1')->fetchColumn();
$productos = $pdo->query('SELECT sku, id FROM productos')->fetchAll(PDO::FETCH_KEY_PAIR);
$almacenes = $pdo->query('SELECT codigo, id FROM almacenes')->fetchAll(PDO::FETCH_KEY_PAIR);

$faltan = array_diff(['ALM-CEN', 'ALM-NOR', 'ALM-SUR'], array_keys($almacenes));
if ($usuarioId === 0 || $faltan || count($productos) < 9) {
    fwrite(STDERR, "Faltan los datos de ejemplo (demo.sql) o el administrador. Instala con -ConDemo.\n");
    exit(1);
}

/** [días atrás, hora, tipo, origen, destino, referencia, observaciones, [sku => cantidad], cancelar a los N minutos] */
$plan = [
    [12, '09:10', 'ENTRADA', null, 'ALM-CEN', 'FAC-A-1021', 'Compra inicial al proveedor',
        ['PAP-001' => 40, 'PAP-002' => 300, 'PAP-003' => 120, 'LIM-001' => 80, 'LIM-002' => 50,
         'ELE-001' => 25, 'ELE-002' => 30, 'HER-001' => 20, 'HER-002' => 15]],
    [11, '10:30', 'ENTRADA', null, 'ALM-NOR', 'FAC-B-0457', 'Compra directa de la sucursal norte',
        ['PAP-001' => 10, 'PAP-002' => 100, 'LIM-001' => 30, 'LIM-002' => 20]],
    [11, '12:05', 'ENTRADA', null, 'ALM-SUR', 'FAC-C-0098', 'Compra directa de la sucursal sur',
        ['PAP-003' => 25, 'ELE-001' => 6, 'HER-001' => 8]],
    [9, '11:20', 'TRANSFERENCIA', 'ALM-CEN', 'ALM-NOR', 'REQ-NOR-014', 'Reabastecimiento de la sucursal norte',
        ['ELE-001' => 8, 'ELE-002' => 10, 'HER-002' => 5]],
    [8, '13:45', 'SALIDA', 'ALM-CEN', null, 'VALE-0031', 'Material para oficinas administrativas',
        ['PAP-001' => 12, 'PAP-002' => 80, 'PAP-003' => 30]],
    [7, '09:05', 'SALIDA', 'ALM-NOR', null, 'VALE-0032', 'Consumo de limpieza de la semana',
        ['LIM-001' => 22, 'LIM-002' => 12]],
    [6, '16:10', 'ENTRADA', null, 'ALM-CEN', 'FAC-A-1035', 'Se capturaron 200 piezas en lugar de 20; se canceló',
        ['HER-001' => 200], 15],
    [5, '10:40', 'TRANSFERENCIA', 'ALM-CEN', 'ALM-SUR', 'REQ-SUR-007', 'Reabastecimiento de la sucursal sur',
        ['PAP-001' => 8, 'PAP-002' => 60, 'LIM-001' => 15]],
    [3, '12:30', 'SALIDA', 'ALM-SUR', null, 'VALE-0040', 'Entrega al área de sistemas',
        ['ELE-001' => 4, 'HER-001' => 3]],
    [2, '09:30', 'ENTRADA', null, 'ALM-CEN', 'FAC-A-1042', 'Reposición de hojas y plumas',
        ['PAP-001' => 20, 'PAP-002' => 150]],
    [1, '15:20', 'SALIDA', 'ALM-CEN', null, 'VALE-0045', 'Material para el taller de mantenimiento',
        ['ELE-002' => 6, 'HER-002' => 4, 'LIM-002' => 5]],
];

$servicio = new MovimientoService();
$fecha = $pdo->prepare('UPDATE movimientos SET fecha = :fecha WHERE id = :id');
$canceladoEn = $pdo->prepare('UPDATE movimientos SET cancelado_en = :fecha WHERE id = :id');

try {
    foreach ($plan as $paso) {
        [$dias, $hora, $tipo, $origen, $destino, $referencia, $observaciones, $renglones] = $paso;
        $cancelarEn = $paso[8] ?? null;
        $detalle = [];
        foreach ($renglones as $sku => $cantidad) {
            $detalle[] = ['producto_id' => $productos[$sku], 'cantidad' => $cantidad];
        }

        $movimiento = $servicio->registrar($servicio->construir([
            'tipo' => $tipo,
            'almacen_origen_id' => $origen ? $almacenes[$origen] : null,
            'almacen_destino_id' => $destino ? $almacenes[$destino] : null,
            'referencia' => $referencia,
            'observaciones' => $observaciones,
            'detalle' => $detalle,
        ], $usuarioId));

        $cuando = (new DateTimeImmutable('today'))->modify("-{$dias} days {$hora}");
        $fecha->execute(['fecha' => $cuando->format('Y-m-d H:i:s'), 'id' => $movimiento->id]);
        $estado = '';

        if ($cancelarEn !== null) {
            $servicio->cancelar($movimiento->id, $usuarioId);
            $canceladoEn->execute([
                'fecha' => $cuando->modify("+{$cancelarEn} minutes")->format('Y-m-d H:i:s'),
                'id' => $movimiento->id,
            ]);
            $estado = ' (cancelado)';
        }

        printf("%s  %s  %s%s\n", $movimiento->folio, $cuando->format('d/m/Y H:i'), $observaciones, $estado);
    }
} catch (ReglaNegocioException $e) {
    fwrite(STDERR, 'No se pudo registrar un movimiento de ejemplo: ' . $e->getMessage() . "\n");
    exit(1);
}

echo count($plan) . " movimientos de ejemplo registrados.\n";
