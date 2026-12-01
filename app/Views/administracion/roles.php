<?php
$modulos = [
    'categorias' => 'Categorías', 'almacenes' => 'Almacenes', 'productos' => 'Productos', 'existencias' => 'Existencias',
    'movimientos' => 'Movimientos', 'reportes' => 'Reportes', 'archivos' => 'Archivos FTP',
    'usuarios' => 'Usuarios', 'roles' => 'Roles',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Roles y permisos</h1>
    <?php if (can('roles.crear')): ?>
        <button class="btn btn-primary" data-accion="nuevo"><i class="bi bi-plus-lg"></i> Nuevo rol</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-transparent">
        <form class="row g-2" id="filtros" role="search">
            <div class="col-md-8">
                <input type="search" class="form-control" name="q" placeholder="Buscar rol…" aria-label="Buscar">
            </div>
            <div class="col-md-4"><?php require dirname(__DIR__) . '/partials/filtro-estado.php'; ?></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla" data-por-pagina="<?= (int) $porPagina ?>"
               data-editar="<?= can('roles.editar') ? 1 : 0 ?>" data-estado="<?= can('roles.eliminar') ? 1 : 0 ?>">
            <thead><tr><th>Rol</th><th class="d-none d-md-table-cell">Descripción</th><th class="text-end">Usuarios</th><th class="text-end">Permisos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <?php require dirname(__DIR__) . '/partials/listado-pie.php'; ?>
</div>

<div class="modal fade" id="modal-form" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form class="modal-content" id="form-registro" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="titulo-modal">Rol</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="f-nombre" class="form-label">Nombre *</label>
                        <input class="form-control" id="f-nombre" name="nombre" maxlength="50" required>
                    </div>
                    <div class="col-md-8">
                        <label for="f-descripcion" class="form-label">Descripción</label>
                        <input class="form-control" id="f-descripcion" name="descripcion" maxlength="255">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold">Permisos</span>
                    <div class="btn-group btn-group-sm" id="acciones-permisos">
                        <button type="button" class="btn btn-outline-secondary" data-marcar="1">Marcar todos</button>
                        <button type="button" class="btn btn-outline-secondary" data-marcar="0">Quitar todos</button>
                    </div>
                </div>
                <div class="alert alert-info py-2 small d-none" id="aviso-admin">
                    El rol Administrador conserva siempre todos los permisos para que nadie pierda el acceso al sistema.
                </div>
                <div class="text-danger small mb-2 d-none" id="error-permisos"></div>

                <div class="row g-3" id="lista-permisos">
                    <?php foreach ($permisos as $modulo => $lista): ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="border rounded p-2 h-100">
                                <div class="form-check border-bottom pb-1 mb-1">
                                    <input class="form-check-input" type="checkbox" id="modulo-<?= e($modulo) ?>" data-modulo="<?= e($modulo) ?>">
                                    <label class="form-check-label fw-semibold" for="modulo-<?= e($modulo) ?>"><?= e($modulos[$modulo] ?? ucfirst($modulo)) ?></label>
                                </div>
                                <?php foreach ($lista as $p): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permisos" value="<?= (int) $p['id'] ?>"
                                               id="permiso-<?= (int) $p['id'] ?>" data-de="<?= e($modulo) ?>">
                                        <label class="form-check-label small" for="permiso-<?= (int) $p['id'] ?>" title="<?= e($p['clave']) ?>"><?= e($p['descripcion']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>
