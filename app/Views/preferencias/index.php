<?php use App\Controllers\PreferenciasController; ?>
<h1 class="h3 mb-4">Preferencias y cookies</h1>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent fw-semibold">Preferencias de la interfaz</div>
            <div class="card-body">
                <p class="text-secondary small">Se guardan en cookies durante un año.</p>
                <form method="post" action="<?= base_url('preferencias') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="tema" class="form-label">Tema</label>
                        <select class="form-select" id="tema" name="tema">
                            <?php foreach (PreferenciasController::TEMAS as $valor => $texto): ?>
                                <option value="<?= $valor ?>" <?= $valor === $temaActual ? 'selected' : '' ?>><?= $texto ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="por_pagina" class="form-label">Registros por página</label>
                        <select class="form-select" id="por_pagina" name="por_pagina">
                            <?php foreach (PreferenciasController::POR_PAGINA as $n): ?>
                                <option value="<?= $n ?>" <?= $n === $porPaginaActual ? 'selected' : '' ?>><?= $n ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Cookies del sistema</span>
                <button class="btn btn-sm btn-outline-secondary" id="recargar-cookies"><i class="bi bi-arrow-clockwise"></i> Leer de nuevo</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr><th>Nombre</th><th>Valor</th><th class="d-none d-md-table-cell">Para qué sirve</th><th class="text-end">Acciones</th></tr>
                    </thead>
                    <tbody id="tabla-cookies">
                    <tr><td colspan="4" class="text-secondary">Cargando…</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-transparent">
                <form class="row g-2 align-items-end" id="form-cookie">
                    <div class="col-sm-4">
                        <label for="cookie-nombre" class="form-label small">Nombre</label>
                        <input class="form-control form-control-sm" id="cookie-nombre" name="nombre" placeholder="mi_cookie" pattern="[a-z0-9_]{1,30}" required>
                    </div>
                    <div class="col-sm-4">
                        <label for="cookie-valor" class="form-label small">Valor</label>
                        <input class="form-control form-control-sm" id="cookie-valor" name="valor" maxlength="200" required>
                    </div>
                    <div class="col-sm-2">
                        <label for="cookie-minutos" class="form-label small">Minutos</label>
                        <input type="number" class="form-control form-control-sm" id="cookie-minutos" name="minutos" min="0" value="5" title="0 = hasta cerrar el navegador">
                    </div>
                    <div class="col-sm-2 d-grid">
                        <button class="btn btn-sm btn-success"><i class="bi bi-plus-lg"></i> Establecer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Ventana para caducar una cookie -->
<div class="modal fade" id="modal-caducar" tabindex="-1" aria-labelledby="titulo-caducar" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form class="modal-content" id="form-caducar">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="titulo-caducar">Caducar cookie</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary mb-2">La cookie <strong id="caducar-nombre"></strong> vencerá dentro de:</p>
                <div class="input-group">
                    <input type="number" class="form-control" id="caducar-minutos" min="1" value="1" required>
                    <span class="input-group-text">minutos</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-warning">Caducar</button>
            </div>
        </form>
    </div>
</div>
