// Listado de movimientos con detalle y cancelación.
const TIPOS_MOVIMIENTO = {
    ENTRADA: { texto: 'Entrada', color: 'success', icono: 'box-arrow-in-down' },
    SALIDA: { texto: 'Salida', color: 'danger', icono: 'box-arrow-up' },
    TRANSFERENCIA: { texto: 'Transferencia', color: 'primary', icono: 'arrow-left-right' },
};

function insigniaTipo(tipo) {
    const t = TIPOS_MOVIMIENTO[tipo];
    return `<span class="badge text-bg-${t.color}"><i class="bi bi-${t.icono}"></i> ${t.texto}</span>`;
}

function insigniaEstadoMovimiento(estado) {
    return estado === 'APLICADO'
        ? '<span class="badge text-bg-success-subtle text-success-emphasis">Aplicado</span>'
        : '<span class="badge text-bg-secondary">Cancelado</span>';
}

function rutaAlmacenes(m) {
    const origen = m.origen_codigo ? `<code>${escapeHtml(m.origen_codigo)}</code>` : '';
    const destino = m.destino_codigo ? `<code>${escapeHtml(m.destino_codigo)}</code>` : '';
    if (m.tipo === 'TRANSFERENCIA') return `${origen} <i class="bi bi-arrow-right"></i> ${destino}`;
    return origen || destino;
}

(() => {
    const crud = new Crud({
        recurso: 'api/movimientos',
        columnas: 9,
        fila: (m) => `<tr class="${m.estado === 'CANCELADO' ? 'text-decoration-line-through opacity-50' : ''}">
            <td class="fw-semibold"><code>${escapeHtml(m.folio)}</code></td>
            <td class="text-nowrap">${formato.fecha(m.fecha)}</td>
            <td>${insigniaTipo(m.tipo)}</td>
            <td class="text-nowrap">${rutaAlmacenes(m)}</td>
            <td class="text-end">${formato.numero(m.unidades)}</td>
            <td class="text-end d-none d-lg-table-cell">${formato.dinero(m.importe)}</td>
            <td class="d-none d-md-table-cell">${escapeHtml(m.usuario)}</td>
            <td>${insigniaEstadoMovimiento(m.estado)}</td>
            <td class="text-end"><button class="btn btn-sm btn-outline-secondary" data-ver="${m.id}" title="Ver detalle"><i class="bi bi-eye"></i></button></td>
        </tr>`,
    });

    const modalEl = document.getElementById('modal-detalle');
    const modal = new bootstrap.Modal(modalEl);
    const cuerpo = document.getElementById('detalle-cuerpo');
    const btnCancelar = document.getElementById('btn-cancelar');
    let actual = null;

    document.querySelector('#tabla tbody').addEventListener('click', async (e) => {
        const boton = e.target.closest('[data-ver]');
        if (!boton) return;
        try {
            actual = await api(`api/movimientos/${boton.dataset.ver}`);
            mostrar(actual);
            modal.show();
        } catch (error) { notificar(error.message, 'danger'); }
    });

    function mostrar(m) {
        modalEl.querySelector('.modal-title').innerHTML = `${insigniaTipo(m.tipo)} <code class="ms-2">${escapeHtml(m.folio)}</code>`;
        const filas = m.detalle.map(d => `<tr>
            <td><code>${escapeHtml(d.sku)}</code></td><td>${escapeHtml(d.nombre)}</td>
            <td class="text-end">${formato.numero(d.cantidad)} <small class="text-secondary">${escapeHtml(d.unidad_medida)}</small></td>
            <td class="text-end">${formato.dinero(d.costo_unitario)}</td><td class="text-end">${formato.dinero(d.importe)}</td>
        </tr>`).join('');

        cuerpo.innerHTML = `
            <dl class="row small mb-3">
                <dt class="col-sm-3 text-secondary fw-normal">Fecha</dt><dd class="col-sm-9">${formato.fecha(m.fecha)}</dd>
                ${m.origen ? `<dt class="col-sm-3 text-secondary fw-normal">Origen</dt><dd class="col-sm-9">${escapeHtml(m.origen_codigo)} · ${escapeHtml(m.origen)}</dd>` : ''}
                ${m.destino ? `<dt class="col-sm-3 text-secondary fw-normal">Destino</dt><dd class="col-sm-9">${escapeHtml(m.destino_codigo)} · ${escapeHtml(m.destino)}</dd>` : ''}
                <dt class="col-sm-3 text-secondary fw-normal">Registró</dt><dd class="col-sm-9">${escapeHtml(m.usuario)}</dd>
                ${m.referencia ? `<dt class="col-sm-3 text-secondary fw-normal">Referencia</dt><dd class="col-sm-9">${escapeHtml(m.referencia)}</dd>` : ''}
                ${m.observaciones ? `<dt class="col-sm-3 text-secondary fw-normal">Observaciones</dt><dd class="col-sm-9">${escapeHtml(m.observaciones)}</dd>` : ''}
                <dt class="col-sm-3 text-secondary fw-normal">Estado</dt><dd class="col-sm-9">${insigniaEstadoMovimiento(m.estado)}
                    ${m.estado === 'CANCELADO' ? `<small class="text-secondary">por ${escapeHtml(m.cancelado_por ?? '')} el ${formato.fecha(m.cancelado_en)}</small>` : ''}</dd>
            </dl>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>SKU</th><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Costo</th><th class="text-end">Importe</th></tr></thead>
                    <tbody>${filas}</tbody>
                    <tfoot><tr class="fw-semibold"><td colspan="2">Total</td><td class="text-end">${formato.numero(m.unidades)}</td><td></td><td class="text-end">${formato.dinero(m.importe)}</td></tr></tfoot>
                </table>
            </div>
            <div id="evidencias"></div>`;

        btnCancelar?.classList.toggle('d-none', m.estado !== 'APLICADO');
        document.dispatchEvent(new CustomEvent('movimiento:mostrado', { detail: m }));
    }

    btnCancelar?.addEventListener('click', async () => {
        if (!actual) return;
        if (!confirm(`¿Cancelar el movimiento ${actual.folio}? Las existencias se revertirán y no se puede deshacer.`)) return;
        try {
            const r = await api(`api/movimientos/${actual.id}/cancelar`, { method: 'POST', body: {} });
            notificar(r.mensaje);
            modal.hide();
            crud.cargar();
        } catch (error) { notificar(error.message, 'danger'); }
    });
})();
