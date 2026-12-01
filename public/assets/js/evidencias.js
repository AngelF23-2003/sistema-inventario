// Evidencias (archivos en el FTP) dentro del detalle de un movimiento.
(() => {
    const permisos = document.getElementById('modal-detalle').dataset;

    document.addEventListener('movimiento:mostrado', (e) => cargar(e.detail));

    async function cargar(movimiento) {
        const caja = document.getElementById('evidencias');
        if (!caja) return;
        caja.innerHTML = '<h3 class="h6 mt-3">Evidencias</h3><div class="text-secondary small">Cargando…</div>';
        try {
            const { evidencias } = await api(`api/movimientos/${movimiento.id}/evidencias`);
            dibujar(caja, movimiento, evidencias);
        } catch (error) {
            caja.innerHTML = `<h3 class="h6 mt-3">Evidencias</h3><div class="text-danger small">${escapeHtml(error.message)}</div>`;
        }
    }

    function dibujar(caja, movimiento, evidencias) {
        const filas = evidencias.map(ev => `<li class="list-group-item d-flex justify-content-between align-items-center">
            <span><i class="bi bi-${iconoArchivo(ev.nombre_original)}"></i> ${escapeHtml(ev.nombre_original)}
                <small class="text-secondary">· ${formato.bytes(ev.tamano)} · ${escapeHtml(ev.usuario)}</small></span>
            <span class="btn-group btn-group-sm">
                ${permisos.descargar === '1' ? `<a class="btn btn-outline-secondary" href="${window.APP_URL}/evidencias/${ev.id}/descargar" title="Descargar"><i class="bi bi-download"></i></a>` : ''}
                ${permisos.eliminar === '1' ? `<button type="button" class="btn btn-outline-danger" data-borrar-evidencia="${ev.id}" title="Eliminar"><i class="bi bi-trash"></i></button>` : ''}
            </span>
        </li>`).join('');

        caja.innerHTML = `
            <h3 class="h6 mt-3">Evidencias</h3>
            <ul class="list-group mb-2">${filas || '<li class="list-group-item text-secondary small">Sin evidencias.</li>'}</ul>
            ${permisos.subir === '1' ? `<label class="btn btn-sm btn-outline-primary mb-0"><i class="bi bi-paperclip"></i> Adjuntar archivo
                <input type="file" hidden multiple data-subir-evidencia></label>` : ''}`;

        caja.querySelector('[data-subir-evidencia]')?.addEventListener('change', async (e) => {
            const datos = new FormData();
            [...e.target.files].forEach(a => datos.append('archivos[]', a));
            await accion(`api/movimientos/${movimiento.id}/evidencias`, datos, movimiento);
        });
        caja.querySelectorAll('[data-borrar-evidencia]').forEach(b => b.addEventListener('click', async () => {
            if (confirm('¿Eliminar esta evidencia? Se borrará también del servidor FTP.')) {
                await accion(`api/evidencias/${b.dataset.borrarEvidencia}/eliminar`, {}, movimiento);
            }
        }));
    }

    async function accion(ruta, cuerpo, movimiento) {
        try {
            const r = await api(ruta, { method: 'POST', body: cuerpo });
            notificar(r.mensaje);
        } catch (error) { notificar(error.message, 'danger'); }
        cargar(movimiento);
    }
})();
