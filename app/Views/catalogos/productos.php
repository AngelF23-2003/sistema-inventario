<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Productos</h1>
    <div class="d-flex gap-2">
        <?php if (can('reportes.exportar')) { $reporte = 'productos'; require dirname(__DIR__) . '/partials/exportar.php'; } ?>
        <?php if (can('productos.crear')): ?>
            <button class="btn btn-primary" data-accion="nuevo"><i class="bi bi-plus-lg"></i> Nuevo producto</button>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-transparent">
        <form class="row g-2" id="filtros" role="search" data-reporte="productos">
            <div class="col-md-6">
                <input type="search" class="form-control" name="q" placeholder="Buscar por SKU, nombre o descripción…" aria-label="Buscar">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="categoria_id" aria-label="Categoría">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><?php require dirname(__DIR__) . '/partials/filtro-estado.php'; ?></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla" data-por-pagina="<?= (int) $porPagina ?>"
               data-editar="<?= can('productos.editar') ? 1 : 0 ?>" data-estado="<?= can('productos.eliminar') ? 1 : 0 ?>">
            <thead><tr>
                <th>SKU</th><th>Nombre</th><th class="d-none d-md-table-cell">Categoría</th>
                <th class="text-end d-none d-lg-table-cell">Costo</th><th class="text-end">Existencia</th>
                <th class="text-end d-none d-lg-table-cell">Mínimo</th><th>Estado</th><th class="text-end">Acciones</th>
            </tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <?php require dirname(__DIR__) . '/partials/listado-pie.php'; ?>
</div>

<div class="modal fade" id="modal-form" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="form-registro" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="titulo-modal">Producto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="row g-3">
                    <div class="col-sm-4">
                        <label for="f-sku" class="form-label">SKU *</label>
                        <input class="form-control text-uppercase" id="f-sku" name="sku" maxlength="40" placeholder="PAP-010" required>
                    </div>
                    <div class="col-sm-8">
                        <label for="f-nombre" class="form-label">Nombre *</label>
                        <input class="form-control" id="f-nombre" name="nombre" maxlength="150" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="f-categoria" class="form-label">Categoría *</label>
                        <select class="form-select" id="f-categoria" name="categoria_id" required>
                            <option value="">Selecciona…</option>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= e($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label for="f-unidad" class="form-label">Unidad de medida *</label>
                        <select class="form-select" id="f-unidad" name="unidad_medida" required>
                            <?php foreach ($unidades as $clave => $texto): ?>
                                <option value="<?= e($clave) ?>"><?= e("{$texto} ({$clave})") ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label for="f-costo" class="form-label">Costo unitario *</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" id="f-costo" name="costo" min="0" step="0.01" value="0" required>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label for="f-minimo" class="form-label">Stock mínimo *</label>
                        <input type="number" class="form-control" id="f-minimo" name="stock_minimo" min="0" step="0.01" value="0" required>
                    </div>
                    <div class="col-12">
                        <label for="f-descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="f-descripcion" name="descripcion" rows="3" maxlength="2000"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>
