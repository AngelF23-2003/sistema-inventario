<?php use App\Models\Movimiento; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Movimientos</h1>
    <div class="d-flex gap-2">
        <?php if (can('reportes.exportar')) { $reporte = 'movimientos'; require dirname(__DIR__) . '/partials/exportar.php'; } ?>
        <?php if ($tiposPermitidos): ?>
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-plus-lg"></i> Nuevo movimiento
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <?php foreach ($tiposPermitidos as $clave => $texto): ?>
                    <li><a class="dropdown-item" href="<?= base_url('movimientos/nuevo?tipo=' . $clave) ?>"><?= e($texto) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-transparent">
        <form class="row g-2" id="filtros" role="search" data-reporte="movimientos">
            <div class="col-lg-3 col-md-6">
                <input type="search" class="form-control" name="q" placeholder="Folio, referencia u observaciones…" aria-label="Buscar">
            </div>
            <div class="col-lg-2 col-md-6">
                <select class="form-select" name="tipo" aria-label="Tipo">
                    <option value="">Todos los tipos</option>
                    <?php foreach (Movimiento::TIPOS as $clave => $texto): ?>
                        <option value="<?= $clave ?>"><?= e($texto) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <select class="form-select" name="almacen_id" aria-label="Almacén">
                    <option value="">Todos los almacenes</option>
                    <?php foreach ($almacenes as $a): ?>
                        <option value="<?= (int) $a['id'] ?>"><?= e("{$a['codigo']} · {$a['nombre']}") ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <select class="form-select" name="estado" aria-label="Estado">
                    <option value="">Todos los estados</option>
                    <option value="APLICADO">Aplicados</option>
                    <option value="CANCELADO">Cancelados</option>
                </select>
            </div>
            <div class="col-lg-3 col-md-4">
                <div class="input-group">
                    <input type="date" class="form-control" name="desde" aria-label="Desde">
                    <input type="date" class="form-control" name="hasta" aria-label="Hasta">
                </div>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla" data-por-pagina="<?= (int) $porPagina ?>">
            <thead><tr>
                <th>Folio</th><th>Fecha</th><th>Tipo</th><th>Almacenes</th>
                <th class="text-end">Unidades</th><th class="text-end d-none d-lg-table-cell">Importe</th>
                <th class="d-none d-md-table-cell">Usuario</th><th>Estado</th><th class="text-end">Ver</th>
            </tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <?php require dirname(__DIR__) . '/partials/listado-pie.php'; ?>
</div>

<!-- Detalle del movimiento -->
<div class="modal fade" id="modal-detalle" tabindex="-1" aria-labelledby="titulo-detalle" aria-hidden="true"
     data-subir="<?= can('archivos.subir') ? 1 : 0 ?>" data-descargar="<?= can('archivos.descargar') ? 1 : 0 ?>" data-eliminar="<?= can('archivos.eliminar') ? 1 : 0 ?>">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="titulo-detalle">Movimiento</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="detalle-cuerpo"></div>
            <div class="modal-footer">
                <?php if (can('movimientos.cancelar')): ?>
                    <button type="button" class="btn btn-outline-danger me-auto d-none" id="btn-cancelar">
                        <i class="bi bi-x-octagon"></i> Cancelar movimiento
                    </button>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
