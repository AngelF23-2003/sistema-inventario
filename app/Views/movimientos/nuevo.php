<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Nuevo movimiento</h1>
    <a href="<?= base_url('movimientos') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<form id="form-movimiento" novalidate>
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <label class="form-label d-block">Tipo de movimiento</label>
                    <div class="btn-group w-100 mb-3" role="group" aria-label="Tipo de movimiento">
                        <?php foreach ($tipos as $clave => $texto): ?>
                            <input type="radio" class="btn-check" name="tipo" id="tipo-<?= $clave ?>" value="<?= $clave ?>" <?= $clave === $tipoInicial ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="tipo-<?= $clave ?>"><?= e($texto) ?></label>
                        <?php endforeach; ?>
                    </div>

                    <div class="mb-3" id="grupo-origen">
                        <label for="almacen_origen_id" class="form-label">Almacén origen *</label>
                        <select class="form-select" id="almacen_origen_id" name="almacen_origen_id">
                            <option value="">Selecciona…</option>
                            <?php foreach ($almacenes as $a): ?>
                                <option value="<?= (int) $a['id'] ?>"><?= e("{$a['codigo']} · {$a['nombre']}") ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3" id="grupo-destino">
                        <label for="almacen_destino_id" class="form-label">Almacén destino *</label>
                        <select class="form-select" id="almacen_destino_id" name="almacen_destino_id">
                            <option value="">Selecciona…</option>
                            <?php foreach ($almacenes as $a): ?>
                                <option value="<?= (int) $a['id'] ?>"><?= e("{$a['codigo']} · {$a['nombre']}") ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="referencia" class="form-label">Referencia</label>
                        <input class="form-control" id="referencia" name="referencia" maxlength="100" placeholder="Factura, orden de compra, vale…">
                    </div>
                    <div>
                        <label for="observaciones" class="form-label">Observaciones</label>
                        <textarea class="form-control" id="observaciones" name="observaciones" rows="3" maxlength="500"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-transparent">
                    <div class="position-relative">
                        <label for="buscar-producto" class="visually-hidden">Buscar producto</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="search" class="form-control" id="buscar-producto" placeholder="Escribe el SKU o nombre del producto para agregarlo…" autocomplete="off">
                        </div>
                        <div class="list-group position-absolute w-100 shadow z-3 d-none" id="sugerencias"></div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="tabla-renglones">
                        <thead><tr>
                            <th>Producto</th>
                            <th class="text-end col-disponible">Disponible</th>
                            <th style="width:9rem">Cantidad</th>
                            <th style="width:9rem">Costo unitario</th>
                            <th class="text-end">Importe</th>
                            <th></th>
                        </tr></thead>
                        <tbody>
                            <tr class="sin-renglones"><td colspan="6" class="text-center text-secondary py-4">Agrega productos con el buscador.</td></tr>
                        </tbody>
                        <tfoot><tr class="fw-semibold">
                            <td>Total</td><td class="col-disponible"></td>
                            <td id="total-unidades">0</td><td></td>
                            <td class="text-end" id="total-importe">$0.00</td><td></td>
                        </tr></tfoot>
                    </table>
                </div>
                <div class="card-footer bg-transparent">
                    <div class="alert alert-danger d-none mb-3" id="error-movimiento" role="alert"></div>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= base_url('movimientos') ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary" id="btn-guardar"><i class="bi bi-check2-circle"></i> Registrar movimiento</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
