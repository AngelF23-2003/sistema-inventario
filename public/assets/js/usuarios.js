(() => {
    const tabla = document.getElementById('tabla').dataset;
    let yo = null;

    new Crud({
        recurso: 'api/usuarios',
        nombre: 'usuario',
        tituloNuevo: 'Nuevo usuario',
        columnas: 6,
        alCargar: (r) => { yo = r.yo; },
        fila: (u) => `<tr>
            <td class="fw-semibold">${escapeHtml(u.nombre)} ${Number(u.id) === yo ? '<span class="badge text-bg-info">Tú</span>' : ''}</td>
            <td class="d-none d-md-table-cell">${escapeHtml(u.correo)}</td>
            <td>${escapeHtml(u.rol)}</td>
            <td class="d-none d-lg-table-cell text-nowrap">${formato.fecha(u.ultimo_acceso)}</td>
            <td>${insigniaEstado(u.activo)}</td>
            <td class="text-end">${botonesFila(u, { editar: tabla.editar === '1', estado: tabla.estado === '1' && Number(u.id) !== yo })}</td>
        </tr>`,
        // La contraseña es obligatoria solo al crear.
        alEditar: (registro) => {
            document.getElementById('password-requerida').classList.toggle('d-none', !!registro);
            document.getElementById('ayuda-editar').classList.toggle('d-none', !registro);
        },
    });
})();
