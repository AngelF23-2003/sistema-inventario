<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Almacenes</h1>
    <?php if (can('almacenes.crear')): ?>
        <button class="btn btn-primary" data-accion="nuevo"><i class="bi bi-plus-lg"></i> Nuevo almacén</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-transparent">
        <form class="row g-2" id="filtros" role="search">
            <div class="col-md-8">
                <input type="search" class="form-control" name="q" placeholder="Buscar por código, nombre o ubicación…" aria-label="Buscar">
            </div>
            <div class="col-md-4"><?php require dirname(__DIR__) . '/partials/filtro-estado.php'; ?></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla" data-por-pagina="<?= (int) $porPagina ?>"
               data-editar="<?= can('almacenes.editar') ? 1 : 0 ?>" data-estado="<?= can('almacenes.eliminar') ? 1 : 0 ?>">
            <thead><tr><th>Código</th><th>Nombre</th><th class="d-none d-lg-table-cell">Ubicación</th><th class="text-end">Productos</th><th class="text-end">Valor</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <?php require dirname(__DIR__) . '/partials/listado-pie.php'; ?>
</div>

<div class="modal fade" id="modal-form" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="form-registro" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="titulo-modal">Almacén</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="row g-3">
                    <div class="col-sm-4">
                        <label for="f-codigo" class="form-label">Código *</label>
                        <input class="form-control text-uppercase" id="f-codigo" name="codigo" maxlength="20" placeholder="ALM-01" required>
                    </div>
                    <div class="col-sm-8">
                        <label for="f-nombre" class="form-label">Nombre *</label>
                        <input class="form-control" id="f-nombre" name="nombre" maxlength="100" required>
                    </div>
                    <div class="col-12">
                        <label for="f-ubicacion" class="form-label">Ubicación</label>
                        <input class="form-control" id="f-ubicacion" name="ubicacion" maxlength="255">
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
