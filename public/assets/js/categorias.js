(() => {
    const tabla = document.getElementById('tabla').dataset;
    new Crud({
        recurso: 'api/categorias',
        nombre: 'categoría',
        tituloNuevo: 'Nueva categoría',
        columnas: 5,
        fila: (c) => `<tr>
            <td class="fw-semibold">${escapeHtml(c.nombre)}</td>
            <td class="d-none d-md-table-cell text-secondary">${escapeHtml(c.descripcion ?? '')}</td>
            <td class="text-end">${formato.numero(c.productos, 0)}</td>
            <td>${insigniaEstado(c.activo)}</td>
            <td class="text-end">${botonesFila(c, { editar: tabla.editar === '1', estado: tabla.estado === '1' })}</td>
        </tr>`,
    });
})();
