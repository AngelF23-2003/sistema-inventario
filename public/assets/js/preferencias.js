// Panel de cookies: leer, establecer, caducar y eliminar mediante Fetch.
(() => {
    const tabla = document.getElementById('tabla-cookies');
    const formCookie = document.getElementById('form-cookie');
    const modal = new bootstrap.Modal(document.getElementById('modal-caducar'));
    const formCaducar = document.getElementById('form-caducar');
    let cookieACaducar = null;

    async function cargar() {
        try {
            const { cookies } = await api('api/cookies');
            tabla.innerHTML = cookies.map(fila).join('');
        } catch (error) {
            tabla.innerHTML = `<tr><td colspan="4" class="text-danger">${escapeHtml(error.message)}</td></tr>`;
        }
    }

    function fila(c) {
        const acciones = c.protegida
            ? '<span class="badge text-bg-secondary">Protegida</span>'
            : `<div class="btn-group btn-group-sm">
                   <button class="btn btn-outline-warning" data-caducar="${escapeHtml(c.nombre)}" title="Caducar"><i class="bi bi-hourglass-split"></i></button>
                   <button class="btn btn-outline-danger" data-eliminar="${escapeHtml(c.nombre)}" title="Eliminar"><i class="bi bi-trash"></i></button>
               </div>`;
        return `<tr>
            <td><code>${escapeHtml(c.nombre)}</code></td>
            <td class="text-break">${escapeHtml(c.valor)}</td>
            <td class="d-none d-md-table-cell small text-secondary">${escapeHtml(c.descripcion)}</td>
            <td class="text-end">${acciones}</td>
        </tr>`;
    }

    tabla.addEventListener('click', async (event) => {
        const caducar = event.target.closest('[data-caducar]');
        const eliminar = event.target.closest('[data-eliminar]');

        if (caducar) {
            cookieACaducar = caducar.dataset.caducar;
            document.getElementById('caducar-nombre').textContent = cookieACaducar;
            modal.show();
        }

        if (eliminar) {
            const nombre = eliminar.dataset.eliminar;
            if (!confirm(`¿Eliminar la cookie «${nombre}»?`)) return;
            await accion(`api/cookies/${encodeURIComponent(nombre)}/eliminar`, {});
        }
    });

    formCaducar.addEventListener('submit', async (event) => {
        event.preventDefault();
        const minutos = Number(document.getElementById('caducar-minutos').value);
        modal.hide();
        await accion(`api/cookies/${encodeURIComponent(cookieACaducar)}/caducar`, { minutos });
    });

    formCookie.addEventListener('submit', async (event) => {
        event.preventDefault();
        const datos = Object.fromEntries(new FormData(formCookie));
        datos.minutos = Number(datos.minutos || 0);
        if (await accion('api/cookies', datos)) formCookie.reset();
    });

    document.getElementById('recargar-cookies').addEventListener('click', cargar);

    async function accion(ruta, datos) {
        try {
            const respuesta = await api(ruta, { method: 'POST', body: datos });
            notificar(respuesta.mensaje, 'success');
            await cargar();
            return true;
        } catch (error) {
            notificar(error.message, 'danger');
            return false;
        }
    }

    cargar();
})();
