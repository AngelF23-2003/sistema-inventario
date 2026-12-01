// Utilidades de JavaScript compartidas por todas las páginas.

/** Petición Fetch que devuelve JSON. */
async function api(path, options = {}) {
    const response = await fetch(`${window.APP_URL}/${path.replace(/^\//, '')}`, {
        headers: { 'Accept': 'application/json', ...(options.headers || {}) },
        ...options,
    });
    if (!response.ok) {
        throw new Error(`Error ${response.status}`);
    }
    return response.json();
}

// Página de inicio: muestra el estado de PHP, MySQL y las extensiones.
document.addEventListener('DOMContentLoaded', async () => {
    const list = document.getElementById('status-list');
    if (!list) return;

    const item = (ok, text) =>
        `<li class="list-group-item d-flex justify-content-between">
            <span>${text}</span>
            <span class="badge text-bg-${ok ? 'success' : 'danger'}">${ok ? 'OK' : 'Falla'}</span>
        </li>`;

    try {
        const data = await api('api/status');
        const db = data.database.ok
            ? `MySQL / MariaDB ${data.database.version}`
            : `MySQL: ${data.database.error}`;
        list.innerHTML =
            item(true, `PHP ${data.php}`) +
            item(data.database.ok, db) +
            data.extensions.map(ext => item(ext.ok, `Extensión ${ext.name}`)).join('');
    } catch (error) {
        list.innerHTML = item(false, `No se pudo consultar el estado (${error.message})`);
    }
});
