(() => {
    const tabla = document.getElementById('tabla').dataset;
    new Crud({
        recurso: 'api/productos',
        nombre: 'producto',
        tituloNuevo: 'Nuevo producto',
        columnas: 8,
        fila: (p) => {
            const bajo = Number(p.existencia) < Number(p.stock_minimo);
            return `<tr>
                <td><code>${escapeHtml(p.sku)}</code></td>
                <td class="fw-semibold">${escapeHtml(p.nombre)}</td>
                <td class="d-none d-md-table-cell">${escapeHtml(p.categoria)}</td>
                <td class="text-end d-none d-lg-table-cell">${formato.dinero(p.costo)}</td>
                <td class="text-end ${bajo ? 'text-danger fw-semibold' : ''}" ${bajo ? 'title="Por debajo del stock mínimo"' : ''}>
                    ${bajo ? '<i class="bi bi-exclamation-triangle"></i> ' : ''}${formato.numero(p.existencia)} <small class="text-secondary">${escapeHtml(p.unidad_medida)}</small>
                </td>
                <td class="text-end d-none d-lg-table-cell">${formato.numero(p.stock_minimo)}</td>
                <td>${insigniaEstado(p.activo)}</td>
                <td class="text-end">${botonesFila(p, { editar: tabla.editar === '1', estado: tabla.estado === '1' })}</td>
            </tr>`;
        },
    });
})();
