<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Existencias</h1>
    <?php if (can('reportes.exportar')) { $reporte = 'existencias'; require dirname(__DIR__) . '/partials/exportar.php'; } ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-4">
        <div class="card shadow-sm border-0"><div class="card-body py-3">
            <div class="text-secondary small">Productos</div><div class="fs-4 fw-semibold" id="resumen-productos">—</div>
        </div></div>
    </div>
    <div class="col-sm-4">
        <div class="card shadow-sm border-0"><div class="card-body py-3">
            <div class="text-secondary small">Unidades</div><div class="fs-4 fw-semibold" id="resumen-unidades">—</div>
        </div></div>
    </div>
    <div class="col-sm-4">
        <div class="card shadow-sm border-0"><div class="card-body py-3">
            <div class="text-secondary small">Valor del inventario</div><div class="fs-4 fw-semibold" id="resumen-valor">—</div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-transparent">
        <form class="row g-2 align-items-center" id="filtros" role="search" data-reporte="existencias">
            <div class="col-lg-4 col-md-6">
                <input type="search" class="form-control" name="q" placeholder="Buscar por SKU o nombre…" aria-label="Buscar">
            </div>
            <div class="col-lg-3 col-md-6">
                <select class="form-select" name="almacen_id" aria-label="Almacén">
                    <option value="">Todos los almacenes</option>
                    <?php foreach ($almacenes as $a): ?>
                        <option value="<?= (int) $a['id'] ?>"><?= e("{$a['codigo']} · {$a['nombre']}") ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3 col-md-6">
                <select class="form-select" name="categoria_id" aria-label="Categoría">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="bajo_minimo" name="bajo_minimo" value="1">
                    <label class="form-check-label" for="bajo_minimo">Solo bajo mínimo</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="incluir_cero" name="incluir_cero" value="1">
                    <label class="form-check-label" for="incluir_cero">Incluir en cero</label>
                </div>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla" data-por-pagina="<?= (int) $porPagina ?>">
            <thead><tr>
                <th>SKU</th><th>Producto</th><th class="d-none d-md-table-cell">Categoría</th><th>Almacén</th>
                <th class="text-end">Cantidad</th><th class="text-end d-none d-lg-table-cell">Total producto</th>
                <th class="text-end d-none d-lg-table-cell">Mínimo</th><th class="text-end">Valor</th>
            </tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <?php require dirname(__DIR__) . '/partials/listado-pie.php'; ?>
</div>
