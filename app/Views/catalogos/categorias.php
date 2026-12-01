<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Categorías</h1>
    <?php if (can('categorias.crear')): ?>
        <button class="btn btn-primary" data-accion="nuevo"><i class="bi bi-plus-lg"></i> Nueva categoría</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-transparent">
        <form class="row g-2" id="filtros" role="search">
            <div class="col-md-8">
                <input type="search" class="form-control" name="q" placeholder="Buscar por nombre o descripción…" aria-label="Buscar">
            </div>
            <div class="col-md-4"><?php require dirname(__DIR__) . '/partials/filtro-estado.php'; ?></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla" data-por-pagina="<?= (int) $porPagina ?>"
               data-editar="<?= can('categorias.editar') ? 1 : 0 ?>" data-estado="<?= can('categorias.eliminar') ? 1 : 0 ?>">
            <thead><tr><th>Nombre</th><th class="d-none d-md-table-cell">Descripción</th><th class="text-end">Productos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <?php require dirname(__DIR__) . '/partials/listado-pie.php'; ?>
</div>

<div class="modal fade" id="modal-form" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="form-registro" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="titulo-modal">Categoría</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="mb-3">
                    <label for="f-nombre" class="form-label">Nombre *</label>
                    <input class="form-control" id="f-nombre" name="nombre" maxlength="80" required>
                </div>
                <div>
                    <label for="f-descripcion" class="form-label">Descripción</label>
                    <textarea class="form-control" id="f-descripcion" name="descripcion" rows="3" maxlength="255"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>
