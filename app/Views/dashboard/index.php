<?php
$tarjetas = [
    ['permiso' => 'productos.ver',   'titulo' => 'Productos activos',   'valor' => $totales['productos'] ?? 0,       'icono' => 'box',              'color' => 'primary'],
    ['permiso' => 'categorias.ver',  'titulo' => 'Categorías',          'valor' => $totales['categorias'] ?? 0,      'icono' => 'tags',             'color' => 'info'],
    ['permiso' => 'almacenes.ver',   'titulo' => 'Almacenes',           'valor' => $totales['almacenes'] ?? 0,       'icono' => 'building',         'color' => 'secondary'],
    ['permiso' => 'existencias.ver', 'titulo' => 'Bajo stock mínimo',   'valor' => $totales['bajo_minimo'] ?? 0,     'icono' => 'exclamation-triangle', 'color' => 'warning'],
    ['permiso' => 'movimientos.ver', 'titulo' => 'Movimientos de hoy',  'valor' => $totales['movimientos_hoy'] ?? 0, 'icono' => 'arrow-left-right', 'color' => 'success'],
    ['permiso' => 'usuarios.ver',    'titulo' => 'Usuarios activos',    'valor' => $totales['usuarios'] ?? 0,        'icono' => 'people',           'color' => 'dark'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 mb-0">Panel</h1>
        <p class="text-secondary mb-0">Hola, <?= e(auth()->nombre) ?>. Este es el resumen del inventario.</p>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($tarjetas as $t): ?>
        <?php if (!can($t['permiso'])) continue; ?>
        <div class="col-sm-6 col-xl-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="icono-tarjeta text-bg-<?= $t['color'] ?>"><i class="bi bi-<?= $t['icono'] ?>"></i></span>
                    <div>
                        <div class="text-secondary small"><?= e($t['titulo']) ?></div>
                        <div class="fs-3 fw-semibold"><?= number_format((int) $t['valor']) ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
