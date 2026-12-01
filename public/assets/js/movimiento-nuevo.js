// Formulario para registrar entradas, salidas y transferencias.
(() => {
    const form = document.getElementById('form-movimiento');
    const origen = document.getElementById('almacen_origen_id');
    const destino = document.getElementById('almacen_destino_id');
    const buscador = document.getElementById('buscar-producto');
    const sugerencias = document.getElementById('sugerencias');
    const tbody = document.querySelector('#tabla-renglones tbody');
    const alerta = document.getElementById('error-movimiento');
    const btnGuardar = document.getElementById('btn-guardar');

    /** @type {Array<{producto_id:number, sku:string, nombre:string, unidad:string, disponible:number, cantidad:string, costo:string}>} */
    let renglones = [];
    let resultados = []; // última búsqueda de productos

    const tipo = () => form.elements.tipo.value;
    const usaOrigen = () => tipo() !== 'ENTRADA';
    const usaDestino = () => tipo() !== 'SALIDA';

    function actualizarTipo() {
        document.getElementById('grupo-origen').classList.toggle('d-none', !usaOrigen());
        document.getElementById('grupo-destino').classList.toggle('d-none', !usaDestino());
        document.querySelectorAll('.col-disponible').forEach(el => el.classList.toggle('d-none', !usaOrigen()));
        dibujar();
        refrescarDisponibles();
    }

    // --- Búsqueda de productos ------------------------------------------
    buscador.addEventListener('input', debounce(async () => {
        const q = buscador.value.trim();
        if (q.length < 1) { ocultarSugerencias(); return; }
        try {
            const productos = await api(`api/productos/buscar?${parametros({ q, almacen_id: usaOrigen() ? origen.value : '' })}`);
            resultados = productos;
            sugerencias.innerHTML = productos.length
                ? productos.map((p, i) => `<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between"
                        data-resultado="${i}">
                        <span><code>${escapeHtml(p.sku)}</code> ${escapeHtml(p.nombre)}</span>
                        ${usaOrigen() && origen.value ? `<small class="text-secondary">Disp.: ${formato.numero(p.disponible)}</small>` : ''}
                    </button>`).join('')
                : '<div class="list-group-item text-secondary">Sin resultados</div>';
            sugerencias.classList.remove('d-none');
        } catch (error) { notificar(error.message, 'danger'); }
    }, 250));

    sugerencias.addEventListener('click', (e) => {
        const boton = e.target.closest('[data-resultado]');
        if (!boton) return;
        agregar(resultados[Number(boton.dataset.resultado)]);
        buscador.value = '';
        ocultarSugerencias();
        buscador.focus();
    });

    document.addEventListener('click', (e) => { if (!e.target.closest('.position-relative')) ocultarSugerencias(); });
    function ocultarSugerencias() { sugerencias.classList.add('d-none'); sugerencias.innerHTML = ''; }

    function agregar(p) {
        const existente = renglones.find(r => r.producto_id === Number(p.id));
        if (existente) {
            existente.cantidad = String(Number(existente.cantidad || 0) + 1);
        } else {
            renglones.push({
                producto_id: Number(p.id), sku: p.sku, nombre: p.nombre, unidad: p.unidad_medida,
                disponible: Number(p.disponible), cantidad: '1', costo: String(p.costo),
            });
        }
        dibujar();
    }

    // --- Tabla de renglones ---------------------------------------------
    function dibujar() {
        if (!renglones.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-4">Agrega productos con el buscador.</td></tr>';
        } else {
            tbody.innerHTML = renglones.map((r, i) => {
                const excede = usaOrigen() && origen.value && Number(r.cantidad) > r.disponible;
                return `<tr>
                    <td><code>${escapeHtml(r.sku)}</code> ${escapeHtml(r.nombre)}</td>
                    <td class="text-end col-disponible ${usaOrigen() ? '' : 'd-none'} ${excede ? 'text-danger fw-semibold' : ''}">
                        ${origen.value ? formato.numero(r.disponible) : '—'}</td>
                    <td><div class="input-group input-group-sm">
                        <input type="number" class="form-control ${excede ? 'is-invalid' : ''}" min="0.01" step="0.01" value="${escapeHtml(r.cantidad)}" data-campo="cantidad" data-i="${i}" aria-label="Cantidad de ${escapeHtml(r.sku)}">
                        <span class="input-group-text">${escapeHtml(r.unidad)}</span></div></td>
                    <td><input type="number" class="form-control form-control-sm" min="0" step="0.01" value="${escapeHtml(r.costo)}" data-campo="costo" data-i="${i}"
                        ${tipo() === 'ENTRADA' ? '' : 'disabled title="En salidas y transferencias se usa el costo actual del producto"'} aria-label="Costo de ${escapeHtml(r.sku)}"></td>
                    <td class="text-end">${formato.dinero(Number(r.cantidad) * Number(r.costo))}</td>
                    <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-quitar="${i}" title="Quitar"><i class="bi bi-x-lg"></i></button></td>
                </tr>`;
            }).join('');
        }
        totales();
    }

    function totales() {
        const unidades = renglones.reduce((s, r) => s + Number(r.cantidad || 0), 0);
        const importe = renglones.reduce((s, r) => s + Number(r.cantidad || 0) * Number(r.costo || 0), 0);
        document.getElementById('total-unidades').textContent = formato.numero(unidades);
        document.getElementById('total-importe').textContent = formato.dinero(importe);
    }

    tbody.addEventListener('input', (e) => {
        const input = e.target.closest('[data-campo]');
        if (!input) return;
        renglones[input.dataset.i][input.dataset.campo] = input.value;
        totales();
    });
    tbody.addEventListener('change', (e) => { if (e.target.closest('[data-campo]')) dibujar(); });
    tbody.addEventListener('click', (e) => {
        const boton = e.target.closest('[data-quitar]');
        if (!boton) return;
        renglones.splice(Number(boton.dataset.quitar), 1);
        dibujar();
    });

    /** Al cambiar el almacén origen, actualiza lo disponible de cada producto. */
    async function refrescarDisponibles() {
        if (!usaOrigen() || !origen.value || !renglones.length) { dibujar(); return; }
        await Promise.all(renglones.map(async (r) => {
            const lista = await api(`api/productos/buscar?${parametros({ q: r.sku, almacen_id: origen.value })}`);
            r.disponible = Number(lista.find(p => Number(p.id) === r.producto_id)?.disponible ?? 0);
        }));
        dibujar();
    }

    form.elements.tipo.forEach?.(radio => radio.addEventListener('change', actualizarTipo));
    if (!form.elements.tipo.forEach) form.elements.tipo.addEventListener('change', actualizarTipo);
    origen.addEventListener('change', refrescarDisponibles);

    // --- Guardar --------------------------------------------------------
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alerta.classList.add('d-none');
        mostrarErrores(form);

        const datos = {
            tipo: tipo(),
            almacen_origen_id: usaOrigen() ? origen.value : '',
            almacen_destino_id: usaDestino() ? destino.value : '',
            referencia: form.elements.referencia.value,
            observaciones: form.elements.observaciones.value,
            detalle: renglones.map(r => ({ producto_id: r.producto_id, cantidad: r.cantidad, costo_unitario: r.costo })),
        };

        btnGuardar.disabled = true;
        try {
            await api('api/movimientos', { method: 'POST', body: datos });
            window.location.href = `${window.APP_URL}/movimientos`;
        } catch (error) {
            alerta.textContent = error.message;
            alerta.classList.remove('d-none');
            mostrarErrores(form, error.datos?.errores);
            btnGuardar.disabled = false;
        }
    });

    actualizarTipo();
})();
