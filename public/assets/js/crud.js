/**
 * Componente reutilizable para los listados con Fetch:
 * búsqueda y filtros, paginación, formulario en ventana modal (crear/editar)
 * y activar/desactivar registros.
 *
 * Espera en la página:
 *   form#filtros          campos de búsqueda/filtro
 *   table#tabla tbody     donde se dibujan las filas
 *   #info-paginacion      texto "Mostrando X a Y de Z"
 *   ul#paginacion         botones de página
 *   .modal#modal-form     ventana con un form#form-registro (opcional)
 */
class Crud {
    /**
     * @param {object} cfg
     * @param {string} cfg.recurso       Ruta del API, p. ej. "api/categorias"
     * @param {function} cfg.fila        (registro) => HTML de la fila <tr>
     * @param {number} cfg.columnas      Número de columnas (para mensajes)
     * @param {string} [cfg.nombre]      "categoría", para el título "Editar categoría"
     * @param {string} [cfg.tituloNuevo] "Nueva categoría"
     * @param {function} [cfg.alEditar]  (registro, form) => void, para campos especiales
     * @param {function} [cfg.alCargar]  (respuesta) => void, después de cada carga del listado
     * @param {function} [cfg.serializar] (form) => objeto a enviar (p. ej. con listas de casillas)
     * @param {function} [cfg.alError]    (error) => void, si el servidor rechaza el formulario
     */
    constructor(cfg) {
        this.cfg = cfg;
        this.pagina = 1;
        this.tbody = document.querySelector('#tabla tbody');
        this.filtros = document.getElementById('filtros');
        this.info = document.getElementById('info-paginacion');
        this.nav = document.getElementById('paginacion');
        this.modalEl = document.getElementById('modal-form');
        this.form = document.getElementById('form-registro');
        this.modal = this.modalEl ? new bootstrap.Modal(this.modalEl) : null;
        this.porPagina = document.getElementById('tabla')?.dataset.porPagina || 10;

        this.filtros?.addEventListener('input', debounce(() => this.cargar(1)));
        this.filtros?.addEventListener('submit', (e) => { e.preventDefault(); this.cargar(1); });
        this.nav?.addEventListener('click', (e) => {
            const boton = e.target.closest('[data-pagina]');
            if (boton) { e.preventDefault(); this.cargar(Number(boton.dataset.pagina)); }
        });
        this.tbody.addEventListener('click', (e) => this.accion(e));
        document.querySelectorAll('[data-accion="nuevo"]').forEach(b => b.addEventListener('click', () => this.abrir()));
        this.form?.addEventListener('submit', (e) => this.guardar(e));

        this.cargar(1);
    }

    /** Valores actuales de los filtros. */
    valoresFiltros() {
        return this.filtros ? Object.fromEntries(new FormData(this.filtros)) : {};
    }

    async cargar(pagina = this.pagina) {
        this.pagina = pagina;
        this.tbody.innerHTML = `<tr><td colspan="${this.cfg.columnas}" class="text-center text-secondary py-4">
            <span class="spinner-border spinner-border-sm"></span> Cargando…</td></tr>`;
        try {
            const consulta = parametros({ ...this.valoresFiltros(), pagina, por_pagina: this.porPagina });
            const r = await api(`${this.cfg.recurso}?${consulta}`);
            this.pagina = r.pagina;
            this.tbody.innerHTML = r.datos.length
                ? r.datos.map(d => this.cfg.fila(d)).join('')
                : `<tr><td colspan="${this.cfg.columnas}" class="text-center text-secondary py-4">No hay registros que coincidan.</td></tr>`;
            this.dibujarPaginacion(r);
            this.cfg.alCargar?.(r);
        } catch (error) {
            this.tbody.innerHTML = `<tr><td colspan="${this.cfg.columnas}" class="text-danger">${escapeHtml(error.message)}</td></tr>`;
        }
    }

    dibujarPaginacion({ pagina, paginas, total, por_pagina }) {
        const desde = total ? (pagina - 1) * por_pagina + 1 : 0;
        const hasta = Math.min(pagina * por_pagina, total);
        if (this.info) this.info.textContent = `Mostrando ${desde} a ${hasta} de ${total}`;
        if (!this.nav) return;

        const boton = (n, texto, deshabilitado = false, activo = false) =>
            `<li class="page-item ${deshabilitado ? 'disabled' : ''} ${activo ? 'active' : ''}">
                <a class="page-link" href="#" data-pagina="${n}">${texto}</a></li>`;

        let html = boton(pagina - 1, '&laquo;', pagina <= 1);
        const inicio = Math.max(1, pagina - 2), fin = Math.min(paginas, pagina + 2);
        for (let n = inicio; n <= fin; n++) html += boton(n, n, false, n === pagina);
        html += boton(pagina + 1, '&raquo;', pagina >= paginas);
        this.nav.innerHTML = html;
    }

    async accion(e) {
        const boton = e.target.closest('[data-accion]');
        if (!boton) return;
        const id = boton.dataset.id;

        if (boton.dataset.accion === 'editar') {
            try {
                const registro = await api(`${this.cfg.recurso}/${id}`);
                this.abrir(registro);
            } catch (error) { notificar(error.message, 'danger'); }
        }

        if (boton.dataset.accion === 'estado') {
            const activar = boton.dataset.activo !== '1';
            const verbo = activar ? 'activar' : 'desactivar';
            if (!confirm(`¿Seguro que deseas ${verbo} este registro?`)) return;
            try {
                const r = await api(`${this.cfg.recurso}/${id}/estado`, { method: 'POST', body: { activo: activar } });
                notificar(r.mensaje);
                this.cargar();
            } catch (error) { notificar(error.message, 'danger'); }
        }
    }

    /** Abre la ventana del formulario vacía (nuevo) o con los datos del registro (editar). */
    abrir(registro = null) {
        if (!this.form) return;
        this.form.reset();
        mostrarErrores(this.form);
        this.form.elements.id.value = registro?.id ?? '';
        if (registro) {
            Object.entries(registro).forEach(([campo, valor]) => {
                const input = this.form.elements[campo];
                // Las listas de casillas (RadioNodeList) se llenan en cfg.alEditar.
                if (input && !(input instanceof RadioNodeList) && input.type !== 'checkbox' && campo !== 'id') {
                    input.value = valor ?? '';
                }
            });
        }
        this.modalEl.querySelector('.modal-title').textContent = registro
            ? `Editar ${this.cfg.nombre ?? 'registro'}`
            : (this.cfg.tituloNuevo ?? 'Nuevo registro');
        this.cfg.alEditar?.(registro, this.form);
        this.modal.show();
    }

    async guardar(e) {
        e.preventDefault();
        const datos = this.cfg.serializar ? this.cfg.serializar(this.form) : Object.fromEntries(new FormData(this.form));
        const id = datos.id;
        delete datos.id;
        const boton = this.form.querySelector('[type="submit"]');
        boton.disabled = true;
        try {
            const r = await api(id ? `${this.cfg.recurso}/${id}` : this.cfg.recurso, { method: 'POST', body: datos });
            this.modal.hide();
            notificar(r.mensaje);
            this.cargar(id ? this.pagina : 1);
        } catch (error) {
            mostrarErrores(this.form, error.datos?.errores);
            this.cfg.alError?.(error);
            notificar(error.message, 'danger');
        } finally {
            boton.disabled = false;
        }
    }
}

/** Botones de acción estándar de una fila. */
function botonesFila(registro, { editar = false, estado = false } = {}) {
    let html = '';
    if (editar) {
        html += `<button class="btn btn-outline-primary" data-accion="editar" data-id="${registro.id}" title="Editar"><i class="bi bi-pencil"></i></button>`;
    }
    if (estado) {
        const activo = Number(registro.activo) === 1;
        html += `<button class="btn btn-outline-${activo ? 'danger' : 'success'}" data-accion="estado" data-id="${registro.id}"
                    data-activo="${activo ? 1 : 0}" title="${activo ? 'Desactivar' : 'Activar'}">
                    <i class="bi bi-${activo ? 'slash-circle' : 'check-circle'}"></i></button>`;
    }
    return html ? `<div class="btn-group btn-group-sm">${html}</div>` : '';
}
