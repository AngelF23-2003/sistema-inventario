<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Archivos</h1>
    <div class="d-flex flex-wrap gap-2">
        <?php if (can('carpetas.crear')): ?>
            <button class="btn btn-outline-primary" id="btn-carpeta"><i class="bi bi-folder-plus"></i> Nueva carpeta</button>
        <?php endif; ?>
        <?php if (can('archivos.subir')): ?>
            <label class="btn btn-primary mb-0">
                <i class="bi bi-upload"></i> Subir archivos
                <input type="file" id="input-archivos" multiple hidden accept=".<?= e(implode(',.', $extensiones)) ?>">
            </label>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm border-0" id="explorador"
     data-eliminar="<?= can('archivos.eliminar') ? 1 : 0 ?>" data-eliminar-carpeta="<?= can('carpetas.eliminar') ? 1 : 0 ?>"
     data-descargar="<?= can('archivos.descargar') ? 1 : 0 ?>" data-subir="<?= can('archivos.subir') ? 1 : 0 ?>">
    <div class="card-header bg-transparent">
        <nav aria-label="Ruta actual"><ol class="breadcrumb mb-0" id="migas"></ol></nav>
    </div>
    <div class="zona-soltar" id="zona-soltar">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Nombre</th><th class="text-end d-none d-sm-table-cell">Tamaño</th><th class="d-none d-md-table-cell">Modificado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody id="lista-archivos"><tr><td colspan="4" class="text-center text-secondary py-4">Cargando…</td></tr></tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-transparent small text-secondary">
        Puedes arrastrar archivos aquí. Máximo <?= (int) $maximoMb ?> MB por archivo. Tipos permitidos: <?= e(implode(', ', $extensiones)) ?>.
        La carpeta <code>evidencias</code> guarda los archivos de los movimientos.
    </div>
</div>
