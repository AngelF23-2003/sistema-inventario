// Utilidades de JavaScript compartidas por todas las páginas.

const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Petición Fetch al sistema. Envía y recibe JSON e incluye el token CSRF.
 * Si el servidor responde con error, lanza una excepción con su mensaje.
 */
async function api(ruta, opciones = {}) {
    const { body, ...resto } = opciones;
    // FormData (archivos) se envía tal cual; lo demás, como JSON.
    const esFormulario = body instanceof FormData;
    const respuesta = await fetch(`${window.APP_URL}/${ruta.replace(/^\//, '')}`, {
        ...resto,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            ...(body !== undefined && !esFormulario ? { 'Content-Type': 'application/json' } : {}),
            ...(resto.headers || {}),
        },
        body: body === undefined ? undefined : (esFormulario ? body : JSON.stringify(body)),
    });

    const datos = await respuesta.json().catch(() => ({}));

    if (respuesta.status === 401) {
        window.location.href = `${window.APP_URL}/login`;
    }
    if (!respuesta.ok) {
        const error = new Error(datos.error || `Error ${respuesta.status}`);
        error.datos = datos;
        error.status = respuesta.status;
        throw error;
    }
    return datos;
}

/** Convierte un objeto en parámetros de URL, omitiendo los vacíos. */
function parametros(objeto) {
    const p = new URLSearchParams();
    Object.entries(objeto).forEach(([k, v]) => { if (v !== '' && v !== null && v !== undefined) p.append(k, v); });
    return p.toString();
}

/** Formatos numéricos para México. */
const formato = {
    numero: (n, dec = 2) => Number(n ?? 0).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: dec }),
    dinero: (n) => Number(n ?? 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' }),
    fecha: (s) => s ? new Date(s.replace(' ', 'T')).toLocaleString('es-MX', { dateStyle: 'short', timeStyle: 'short' }) : '—',
    bytes: (n) => {
        n = Number(n ?? 0);
        if (n < 1024) return `${n} B`;
        if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} KB`;
        return `${(n / 1024 / 1024).toFixed(1)} MB`;
    },
};

/** Icono de Bootstrap según la extensión del archivo. */
function iconoArchivo(nombre) {
    const ext = String(nombre).split('.').pop().toLowerCase();
    const iconos = { pdf: 'file-earmark-pdf text-danger', xlsx: 'file-earmark-excel text-success', xls: 'file-earmark-excel text-success',
        csv: 'filetype-csv', docx: 'file-earmark-word text-primary', doc: 'file-earmark-word text-primary', zip: 'file-earmark-zip',
        jpg: 'file-earmark-image text-info', jpeg: 'file-earmark-image text-info', png: 'file-earmark-image text-info',
        gif: 'file-earmark-image text-info', webp: 'file-earmark-image text-info', txt: 'file-earmark-text' };
    return iconos[ext] ?? 'file-earmark';
}

/** Insignia de estado activo / inactivo. */
function insigniaEstado(activo) {
    return Number(activo)
        ? '<span class="badge text-bg-success-subtle text-success-emphasis">Activo</span>'
        : '<span class="badge text-bg-secondary">Inactivo</span>';
}

/** Muestra los errores de validación debajo de cada campo del formulario. */
function mostrarErrores(form, errores = {}) {
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    Object.entries(errores).forEach(([campo, mensaje]) => {
        const input = form.elements[campo];
        if (!input) return;
        input.classList.add('is-invalid');
        let feedback = input.parentElement.querySelector('.invalid-feedback');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            input.parentElement.appendChild(feedback);
        }
        feedback.textContent = mensaje;
    });
}

/**
 * Botones "Exportar": descargan el reporte con los mismos filtros que hay en pantalla.
 * Usan el formulario más cercano o, si no hay, el form#filtros de la página.
 */
document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-exportar]');
    if (!boton) return;
    const form = boton.closest('form') ?? document.getElementById('filtros');
    const filtros = form ? Object.fromEntries(new FormData(form)) : {};
    const url = `${window.APP_URL}/reportes/${boton.dataset.exportar}/${boton.dataset.formato}?${parametros(filtros)}`;
    window.location.href = url;
});

/** Retrasa la ejecución mientras el usuario sigue escribiendo. */
function debounce(fn, ms = 300) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

/** Muestra un aviso flotante (toast) de Bootstrap. */
function notificar(mensaje, tipo = 'success') {
    const contenedor = document.getElementById('toasts');
    if (!contenedor) return alert(mensaje);

    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-bg-${tipo} border-0`;
    toast.setAttribute('role', 'status');
    toast.innerHTML = `<div class="d-flex">
        <div class="toast-body">${escapeHtml(mensaje)}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
    </div>`;
    contenedor.appendChild(toast);
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
    new bootstrap.Toast(toast, { delay: 3500 }).show();
}

/** Escapa texto antes de insertarlo como HTML (evita XSS). */
function escapeHtml(texto) {
    const div = document.createElement('div');
    div.textContent = String(texto ?? '');
    return div.innerHTML;
}
