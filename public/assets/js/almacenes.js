(() => {
    const tabla = document.getElementById('tabla').dataset;
    new Crud({
        recurso: 'api/almacenes',
        nombre: 'almacén',
        tituloNuevo: 'Nuevo almacén',
        columnas: 7,
        fila: (a) => `<tr>
            <td><code>${escapeHtml(a.codigo)}</code></td>
            <td class="fw-semibold">${escapeHtml(a.nombre)}</td>
            <td class="d-none d-lg-table-cell text-secondary">${escapeHtml(a.ubicacion ?? '')}</td>
            <td class="text-end">${formato.numero(a.productos, 0)}</td>
            <td class="text-end">${formato.dinero(a.valor)}</td>
            <td>${insigniaEstado(a.activo)}</td>
            <td class="text-end">${botonesFila(a, { editar: tabla.editar === '1', estado: tabla.estado === '1' })}</td>
        </tr>`,
    });
})();
