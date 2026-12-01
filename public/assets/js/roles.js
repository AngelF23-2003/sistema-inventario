(() => {
    const tabla = document.getElementById('tabla').dataset;
    const ADMINISTRADOR = 1;
    const lista = document.getElementById('lista-permisos');
    const casillas = () => lista.querySelectorAll('input[name="permisos"]');

    /** Marca la casilla del módulo si todos sus permisos están marcados. */
    function actualizarModulos() {
        lista.querySelectorAll('[data-modulo]').forEach(m => {
            const hijos = lista.querySelectorAll(`[data-de="${m.dataset.modulo}"]`);
            const marcados = [...hijos].filter(h => h.checked).length;
            m.checked = marcados === hijos.length;
            m.indeterminate = marcados > 0 && marcados < hijos.length;
        });
    }

    lista.addEventListener('change', (e) => {
        if (e.target.dataset.modulo) {
            lista.querySelectorAll(`[data-de="${e.target.dataset.modulo}"]`).forEach(h => { h.checked = e.target.checked; });
        }
        actualizarModulos();
    });

    document.getElementById('acciones-permisos').addEventListener('click', (e) => {
        const boton = e.target.closest('[data-marcar]');
        if (!boton) return;
        casillas().forEach(c => { c.checked = boton.dataset.marcar === '1'; });
        actualizarModulos();
    });

    new Crud({
        recurso: 'api/roles',
        nombre: 'rol',
        tituloNuevo: 'Nuevo rol',
        columnas: 6,
        fila: (r) => `<tr>
            <td class="fw-semibold">${escapeHtml(r.nombre)}</td>
            <td class="d-none d-md-table-cell text-secondary">${escapeHtml(r.descripcion ?? '')}</td>
            <td class="text-end">${formato.numero(r.usuarios, 0)}</td>
            <td class="text-end">${formato.numero(r.permisos, 0)}</td>
            <td>${insigniaEstado(r.activo)}</td>
            <td class="text-end">${botonesFila(r, { editar: tabla.editar === '1', estado: tabla.estado === '1' && Number(r.id) !== ADMINISTRADOR })}</td>
        </tr>`,
        alEditar: (registro) => {
            const permisos = new Set((registro?.permisos ?? []).map(Number));
            const esAdmin = Number(registro?.id) === ADMINISTRADOR;
            casillas().forEach(c => { c.checked = permisos.has(Number(c.value)); c.disabled = esAdmin; });
            lista.querySelectorAll('[data-modulo]').forEach(m => { m.disabled = esAdmin; });
            document.getElementById('aviso-admin').classList.toggle('d-none', !esAdmin);
            document.getElementById('acciones-permisos').classList.toggle('d-none', esAdmin);
            document.getElementById('error-permisos').classList.add('d-none');
            actualizarModulos();
        },
        serializar: (form) => ({
            id: form.elements.id.value,
            nombre: form.elements.nombre.value,
            descripcion: form.elements.descripcion.value,
            permisos: [...casillas()].filter(c => c.checked).map(c => Number(c.value)),
        }),
        // "Selecciona al menos un permiso" no corresponde a un solo campo: se muestra arriba de la lista.
        alError: (error) => {
            const el = document.getElementById('error-permisos');
            const mensaje = error.datos?.errores?.permisos;
            el.textContent = mensaje ?? '';
            el.classList.toggle('d-none', !mensaje);
        },
    });
})();
