// Explorador de archivos del servidor FTP.
(() => {
    const permisos = document.getElementById('explorador').dataset;
    const lista = document.getElementById('lista-archivos');
    const migas = document.getElementById('migas');
    const zona = document.getElementById('zona-soltar');
    let rutaActual = new URLSearchParams(location.search).get('ruta') ?? '';

    async function cargar(ruta = rutaActual) {
        lista.innerHTML = '<tr><td colspan="4" class="text-center text-secondary py-4"><span class="spinner-border spinner-border-sm"></span> Cargando…</td></tr>';
        try {
            const r = await api(`api/archivos?${parametros({ ruta })}`);
            rutaActual = r.ruta;
            history.replaceState(null, '', r.ruta ? `?ruta=${encodeURIComponent(r.ruta)}` : location.pathname);
            dibujarMigas(r.migas);
            dibujar(r);
        } catch (error) {
            lista.innerHTML = `<tr><td colspan="4" class="text-danger py-4"><i class="bi bi-exclamation-triangle"></i> ${escapeHtml(error.message)}</td></tr>`;
        }
    }

    function dibujarMigas(lista) {
        const raiz = `<li class="breadcrumb-item"><a href="#" data-ir=""><i class="bi bi-hdd-network"></i> Servidor FTP</a></li>`;
        migas.innerHTML = raiz + lista.map((m, i) => i === lista.length - 1
            ? `<li class="breadcrumb-item active" aria-current="page">${escapeHtml(m.nombre)}</li>`
            : `<li class="breadcrumb-item"><a href="#" data-ir="${escapeHtml(m.ruta)}">${escapeHtml(m.nombre)}</a></li>`).join('');
    }

    function dibujar({ carpetas, archivos, ruta }) {
        const filas = [];
        if (ruta) {
            const padre = ruta.split('/').slice(0, -1).join('/');
            filas.push(`<tr><td colspan="4"><a href="#" data-ir="${escapeHtml(padre)}"><i class="bi bi-arrow-90deg-up"></i> ..</a></td></tr>`);
        }
        carpetas.forEach(c => filas.push(`<tr>
            <td><a href="#" data-ir="${escapeHtml(c.ruta)}" class="fw-semibold"><i class="bi bi-folder-fill text-warning"></i> ${escapeHtml(c.nombre)}</a></td>
            <td class="text-end d-none d-sm-table-cell text-secondary">—</td>
            <td class="d-none d-md-table-cell text-secondary">${formato.fecha(c.fecha)}</td>
            <td class="text-end">${permisos.eliminarCarpeta === '1'
                ? `<button class="btn btn-sm btn-outline-danger" data-borrar-carpeta="${escapeHtml(c.ruta)}" title="Eliminar carpeta"><i class="bi bi-trash"></i></button>` : ''}</td>
        </tr>`));
        archivos.forEach(a => filas.push(`<tr>
            <td><i class="bi bi-${iconoArchivo(a.nombre)}"></i> ${escapeHtml(a.nombre)}</td>
            <td class="text-end d-none d-sm-table-cell">${formato.bytes(a.tamano)}</td>
            <td class="d-none d-md-table-cell text-secondary">${formato.fecha(a.fecha)}</td>
            <td class="text-end"><div class="btn-group btn-group-sm">
                ${permisos.descargar === '1' ? `<a class="btn btn-outline-secondary" href="${window.APP_URL}/archivos/descargar?${parametros({ ruta: a.ruta })}" title="Descargar"><i class="bi bi-download"></i></a>` : ''}
                ${permisos.eliminar === '1' ? `<button class="btn btn-outline-danger" data-borrar="${escapeHtml(a.ruta)}" title="Eliminar"><i class="bi bi-trash"></i></button>` : ''}
            </div></td>
        </tr>`));
        if (!carpetas.length && !archivos.length) {
            filas.push('<tr><td colspan="4" class="text-center text-secondary py-4">Esta carpeta está vacía.</td></tr>');
        }
        lista.innerHTML = filas.join('');
    }

    document.addEventListener('click', async (e) => {
        const ir = e.target.closest('[data-ir]');
        if (ir) { e.preventDefault(); cargar(ir.dataset.ir); return; }

        const borrar = e.target.closest('[data-borrar]');
        if (borrar && confirm(`¿Eliminar el archivo «${borrar.dataset.borrar}»? No se puede deshacer.`)) {
            await accion('api/archivos/eliminar', { ruta: borrar.dataset.borrar });
        }

        const borrarCarpeta = e.target.closest('[data-borrar-carpeta]');
        if (borrarCarpeta && confirm(`¿Eliminar la carpeta «${borrarCarpeta.dataset.borrarCarpeta}» y TODO su contenido? No se puede deshacer.`)) {
            await accion('api/archivos/carpeta/eliminar', { ruta: borrarCarpeta.dataset.borrarCarpeta });
        }
    });

    document.getElementById('btn-carpeta')?.addEventListener('click', async () => {
        const nombre = prompt('Nombre de la nueva carpeta:');
        if (nombre && nombre.trim()) await accion('api/archivos/carpeta', { ruta: rutaActual, nombre: nombre.trim() });
    });

    const input = document.getElementById('input-archivos');
    input?.addEventListener('change', () => { subir(input.files); input.value = ''; });

    // Arrastrar y soltar
    if (permisos.subir === '1') {
        ['dragenter', 'dragover'].forEach(ev => zona.addEventListener(ev, (e) => { e.preventDefault(); zona.classList.add('arrastrando'); }));
        ['dragleave', 'drop'].forEach(ev => zona.addEventListener(ev, (e) => { e.preventDefault(); zona.classList.remove('arrastrando'); }));
        zona.addEventListener('drop', (e) => subir(e.dataTransfer.files));
    }

    async function subir(archivos) {
        if (!archivos?.length) return;
        const datos = new FormData();
        datos.append('ruta', rutaActual);
        [...archivos].forEach(a => datos.append('archivos[]', a));
        notificar(`Subiendo ${archivos.length} archivo(s)…`, 'info');
        await accion('api/archivos/subir', datos);
    }

    async function accion(ruta, cuerpo) {
        try {
            const r = await api(ruta, { method: 'POST', body: cuerpo });
            notificar(r.mensaje);
            await cargar();
        } catch (error) { notificar(error.message, 'danger'); }
    }

    cargar();
})();
