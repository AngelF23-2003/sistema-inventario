<?php
use App\Models\Movimiento;

$tarjetas = [
    ['permiso' => 'productos.ver',   'titulo' => 'Productos activos',     'valor' => number_format((int) ($totales['productos'] ?? 0)),       'icono' => 'box',              'color' => 'primary',   'ruta' => 'productos'],
    ['permiso' => 'existencias.ver', 'titulo' => 'Valor del inventario',  'valor' => '$' . number_format((float) ($totales['valor_inventario'] ?? 0), 2), 'icono' => 'cash-stack', 'color' => 'success', 'ruta' => 'existencias'],
    ['permiso' => 'existencias.ver', 'titulo' => 'Bajo stock mínimo',     'valor' => number_format((int) ($totales['bajo_minimo'] ?? 0)),     'icono' => 'exclamation-triangle', 'color' => 'warning', 'ruta' => 'existencias'],
    ['permiso' => 'movimientos.ver', 'titulo' => 'Movimientos de hoy',    'valor' => number_format((int) ($totales['movimientos_hoy'] ?? 0)), 'icono' => 'arrow-left-right', 'color' => 'info',    'ruta' => 'movimientos'],
    ['permiso' => 'almacenes.ver',   'titulo' => 'Almacenes',             'valor' => number_format((int) ($totales['almacenes'] ?? 0)),       'icono' => 'building',         'color' => 'secondary', 'ruta' => 'almacenes'],
    ['permiso' => 'usuarios.ver',    'titulo' => 'Usuarios activos',      'valor' => number_format((int) ($totales['usuarios'] ?? 0)),        'icono' => 'people',           'color' => 'dark',      'ruta' => 'usuarios'],
];
$tiposPermitidos = \App\Controllers\MovimientoController::tiposPermitidos();
$colores = ['ENTRADA' => 'success', 'SALIDA' => 'danger', 'TRANSFERENCIA' => 'primary'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 mb-0">Panel</h1>
        <p class="text-secondary mb-0">Hola, <?= e(auth()->nombre) ?>. Este es el resumen del inventario.</p>
    </div>
    <?php if ($tiposPermitidos): ?>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($tiposPermitidos as $clave => $texto): ?>
            <a href="<?= base_url('movimientos/nuevo?tipo=' . $clave) ?>" class="btn btn-outline-<?= $colores[$clave] ?>">
                <i class="bi bi-plus-lg"></i> <?= e($texto) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($tarjetas as $t): ?>
        <?php if (!can($t['permiso'])) continue; ?>
        <div class="col-sm-6 col-xl-4">
            <a href="<?= base_url($t['ruta']) ?>" class="card shadow-sm border-0 h-100 text-decoration-none tarjeta-enlace">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="icono-tarjeta text-bg-<?= $t['color'] ?>"><i class="bi bi-<?= $t['icono'] ?>"></i></span>
                    <div>
                        <div class="text-secondary small"><?= e($t['titulo']) ?></div>
                        <div class="fs-3 fw-semibold text-body"><?= e($t['valor']) ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <?php if (can('movimientos.ver')): ?>
    <div class="col-xl-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Últimos movimientos</span>
                <a href="<?= base_url('movimientos') ?>" class="small">Ver todos</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Folio</th><th>Fecha</th><th>Tipo</th><th class="text-end">Unidades</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($recientes as $m): ?>
                        <tr>
                            <td><code><?= e($m['folio']) ?></code></td>
                            <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($m['fecha']))) ?></td>
                            <td><span class="badge text-bg-<?= $colores[$m['tipo']] ?>"><?= e(Movimiento::TIPOS[$m['tipo']]) ?></span></td>
                            <td class="text-end"><?= e(rtrim(rtrim(number_format((float) $m['unidades'], 2), '0'), '.')) ?></td>
                            <td><?= $m['estado'] === 'APLICADO' ? 'Aplicado' : '<span class="text-secondary">Cancelado</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recientes): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">Todavía no hay movimientos.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (can('existencias.ver')): ?>
    <div class="col-xl-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent fw-semibold"><i class="bi bi-exclamation-triangle text-warning"></i> Productos bajo el stock mínimo</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($bajoMinimo as $p): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><code><?= e($p['sku']) ?></code> <?= e($p['nombre']) ?></span>
                        <span class="text-nowrap small">
                            <span class="text-danger fw-semibold"><?= e(rtrim(rtrim(number_format((float) $p['existencia'], 2), '0'), '.')) ?></span>
                            / <?= e(rtrim(rtrim(number_format((float) $p['stock_minimo'], 2), '0'), '.')) ?> <?= e($p['unidad_medida']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
                <?php if (!$bajoMinimo): ?>
                    <li class="list-group-item text-center text-secondary py-4">Todo el inventario está por encima del mínimo.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>
</div>
