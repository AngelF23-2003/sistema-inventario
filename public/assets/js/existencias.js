(() => {
    new Crud({
        recurso: 'api/existencias',
        columnas: 8,
        fila: (e) => {
            const bajo = Number(e.total_producto) < Number(e.stock_minimo);
            return `<tr>
                <td><code>${escapeHtml(e.sku)}</code></td>
                <td class="fw-semibold">${escapeHtml(e.producto)}</td>
                <td class="d-none d-md-table-cell">${escapeHtml(e.categoria)}</td>
                <td><code>${escapeHtml(e.almacen_codigo)}</code> <span class="d-none d-xl-inline">${escapeHtml(e.almacen)}</span></td>
                <td class="text-end">${formato.numero(e.cantidad)} <small class="text-secondary">${escapeHtml(e.unidad_medida)}</small></td>
                <td class="text-end d-none d-lg-table-cell ${bajo ? 'text-danger fw-semibold' : ''}">
                    ${bajo ? '<i class="bi bi-exclamation-triangle" title="Por debajo del stock mínimo"></i> ' : ''}${formato.numero(e.total_producto)}</td>
                <td class="text-end d-none d-lg-table-cell">${formato.numero(e.stock_minimo)}</td>
                <td class="text-end">${formato.dinero(e.valor)}</td>
            </tr>`;
        },
        // Tarjetas de resumen con los totales del filtro actual.
        alCargar: (r) => {
            document.getElementById('resumen-productos').textContent = formato.numero(r.resumen.productos, 0);
            document.getElementById('resumen-unidades').textContent = formato.numero(r.resumen.unidades);
            document.getElementById('resumen-valor').textContent = formato.dinero(r.resumen.valor);
        },
    });
})();
