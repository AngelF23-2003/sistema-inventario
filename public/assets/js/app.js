// Utilidades de JavaScript compartidas por todas las páginas.

const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Petición Fetch al sistema. Envía y recibe JSON e incluye el token CSRF.
 * Si el servidor responde con error, lanza una excepción con su mensaje.
 */
async function api(ruta, opciones = {}) {
    const { body, ...resto } = opciones;
    const respuesta = await fetch(`${window.APP_URL}/${ruta.replace(/^\//, '')}`, {
        ...resto,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
            ...(resto.headers || {}),
        },
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    const datos = await respuesta.json().catch(() => ({}));

    if (respuesta.status === 401) {
        window.location.href = `${window.APP_URL}/login`;
    }
    if (!respuesta.ok) {
        throw new Error(datos.error || `Error ${respuesta.status}`);
    }
    return datos;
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
