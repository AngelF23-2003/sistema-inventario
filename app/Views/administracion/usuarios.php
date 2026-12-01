<?php use App\Helpers\PasswordHelper; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Usuarios</h1>
    <?php if (can('usuarios.crear')): ?>
        <button class="btn btn-primary" data-accion="nuevo"><i class="bi bi-person-plus"></i> Nuevo usuario</button>
    <?php endif; ?>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-transparent">
        <form class="row g-2" id="filtros" role="search">
            <div class="col-md-6">
                <input type="search" class="form-control" name="q" placeholder="Buscar por nombre o correo…" aria-label="Buscar">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="rol_id" aria-label="Rol">
                    <option value="">Todos los roles</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int) $r['id'] ?>"><?= e($r['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><?php require dirname(__DIR__) . '/partials/filtro-estado.php'; ?></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla" data-por-pagina="<?= (int) $porPagina ?>"
               data-editar="<?= can('usuarios.editar') ? 1 : 0 ?>" data-estado="<?= can('usuarios.eliminar') ? 1 : 0 ?>">
            <thead><tr><th>Nombre</th><th class="d-none d-md-table-cell">Correo</th><th>Rol</th><th class="d-none d-lg-table-cell">Último acceso</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <?php require dirname(__DIR__) . '/partials/listado-pie.php'; ?>
</div>

<div class="modal fade" id="modal-form" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="form-registro" novalidate autocomplete="off">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="titulo-modal">Usuario</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="mb-3">
                    <label for="f-nombre" class="form-label">Nombre completo *</label>
                    <input class="form-control" id="f-nombre" name="nombre" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label for="f-correo" class="form-label">Correo electrónico *</label>
                    <input type="email" class="form-control" id="f-correo" name="correo" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label for="f-rol" class="form-label">Rol *</label>
                    <select class="form-select" id="f-rol" name="rol_id" required>
                        <option value="">Selecciona…</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"><?= e($r['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="f-password" class="form-label">Contraseña <span id="password-requerida">*</span></label>
                        <input type="password" class="form-control" id="f-password" name="password" autocomplete="new-password">
                    </div>
                    <div class="col-sm-6">
                        <label for="f-password2" class="form-label">Confirmar contraseña</label>
                        <input type="password" class="form-control" id="f-password2" name="password_confirmacion" autocomplete="new-password">
                    </div>
                </div>
                <p class="form-text mb-0" id="ayuda-password">
                    Mínimo <?= PasswordHelper::MINIMO ?> caracteres, con letras y números.
                    <span id="ayuda-editar">Déjala vacía para conservar la actual.</span>
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>
