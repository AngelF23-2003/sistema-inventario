<?php
use App\Models\Movimiento;

$iconos = ['existencias' => 'boxes', 'movimientos' => 'arrow-left-right', 'productos' => 'box'];
$descripciones = [
    'existencias' => 'Cantidad y valor de cada producto por almacén.',
    'movimientos' => 'Entradas, salidas y transferencias en un periodo.',
    'productos' => 'Catálogo con costos, mínimos y existencia total.',
];
$selectAlmacen = function () use ($almacenes): void { ?>
    <select class="form-select form-select-sm" name="almacen_id" aria-label="Almacén">
        <option value="">Todos los almacenes</option>
        <?php foreach ($almacenes as $a): ?>
            <option value="<?= (int) $a['id'] ?>"><?= e("{$a['codigo']} · {$a['nombre']}") ?></option>
        <?php endforeach; ?>
    </select>
<?php };
$selectCategoria = function () use ($categorias): void { ?>
    <select class="form-select form-select-sm" name="categoria_id" aria-label="Categoría">
        <option value="">Todas las categorías</option>
        <?php foreach ($categorias as $c): ?>
            <option value="<?= (int) $c['id'] ?>"><?= e($c['nombre']) ?></option>
        <?php endforeach; ?>
    </select>
<?php };
?>
<h1 class="h3 mb-1">Reportes</h1>
<p class="text-secondary mb-4">Elige los filtros y descarga el reporte en el formato que necesites. También puedes exportar desde las pantallas de productos, existencias y movimientos.</p>

<div class="row g-4">
    <?php foreach ($reportes as $clave => $r): ?>
    <div class="col-lg-4">
        <form class="card shadow-sm border-0 h-100" onsubmit="return false">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="icono-tarjeta text-bg-primary"><i class="bi bi-<?= $iconos[$clave] ?>"></i></span>
                    <div>
                        <h2 class="h6 mb-0"><?= e($r['titulo']) ?></h2>
                        <small class="text-secondary"><?= e($descripciones[$clave]) ?></small>
                    </div>
                </div>

                <div class="vstack gap-2">
                    <input type="search" class="form-control form-control-sm" name="q" placeholder="Buscar (opcional)" aria-label="Buscar">

                    <?php if ($clave === 'existencias'): ?>
                        <?php $selectAlmacen(); $selectCategoria(); ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="bajo_minimo" value="1" id="r-bajo">
                            <label class="form-check-label small" for="r-bajo">Solo productos bajo el mínimo</label>
                        </div>
                    <?php elseif ($clave === 'movimientos'): ?>
                        <select class="form-select form-select-sm" name="tipo" aria-label="Tipo">
                            <option value="">Todos los tipos</option>
                            <?php foreach (Movimiento::TIPOS as $t => $texto): ?>
                                <option value="<?= $t ?>"><?= e($texto) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php $selectAlmacen(); ?>
                        <select class="form-select form-select-sm" name="estado" aria-label="Estado">
                            <option value="">Aplicados y cancelados</option>
                            <option value="APLICADO">Solo aplicados</option>
                            <option value="CANCELADO">Solo cancelados</option>
                        </select>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">Del</span>
                            <input type="date" class="form-control" name="desde" value="<?= date('Y-m-01') ?>" aria-label="Desde">
                            <span class="input-group-text">al</span>
                            <input type="date" class="form-control" name="hasta" value="<?= date('Y-m-d') ?>" aria-label="Hasta">
                        </div>
                    <?php else: ?>
                        <?php $selectCategoria(); ?>
                        <select class="form-select form-select-sm" name="estado" aria-label="Estado">
                            <option value="1">Solo activos</option>
                            <option value="0">Solo inactivos</option>
                            <option value="">Todos</option>
                        </select>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer bg-transparent d-flex gap-2">
                <button type="button" class="btn btn-sm btn-success flex-fill" data-exportar="<?= $clave ?>" data-formato="xlsx"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                <button type="button" class="btn btn-sm btn-danger flex-fill" data-exportar="<?= $clave ?>" data-formato="pdf"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
                <button type="button" class="btn btn-sm btn-secondary flex-fill" data-exportar="<?= $clave ?>" data-formato="csv"><i class="bi bi-filetype-csv"></i> CSV</button>
            </div>
        </form>
    </div>
    <?php endforeach; ?>
</div>
