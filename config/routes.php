<?php

declare(strict_types=1);

use App\Controllers\AlmacenController;
use App\Controllers\ArchivoController;
use App\Controllers\EvidenciaController;
use App\Controllers\AuthController;
use App\Controllers\CategoriaController;
use App\Controllers\ProductoController;
use App\Controllers\DashboardController;
use App\Controllers\ExistenciaController;
use App\Controllers\MovimientoController;
use App\Controllers\PerfilController;
use App\Controllers\PreferenciasController;
use App\Controllers\RecuperarPasswordController;
use App\Controllers\ReporteController;
use App\Controllers\RolController;
use App\Controllers\UsuarioController;

/** @var \App\Core\Router $router */

// Middleware disponibles: 'guest', 'auth' y 'can:<permiso>'.
// Todas las rutas POST validan el token CSRF automáticamente.

// Autenticación -------------------------------------------------------
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

// Recuperación de contraseña por correo --------------------------------
$router->get('/recuperar', [RecuperarPasswordController::class, 'showSolicitar'], ['guest']);
$router->post('/recuperar', [RecuperarPasswordController::class, 'solicitar'], ['guest']);
$router->get('/restablecer/{token}', [RecuperarPasswordController::class, 'showRestablecer'], ['guest']);
$router->post('/restablecer/{token}', [RecuperarPasswordController::class, 'restablecer'], ['guest']);

// Panel ---------------------------------------------------------------
$router->get('/', [DashboardController::class, 'index'], ['auth']);
$router->get('/api/estado', [DashboardController::class, 'estado'], ['auth', 'can:usuarios.ver']);

// Perfil y contraseña -------------------------------------------------
$router->get('/perfil', [PerfilController::class, 'index'], ['auth']);
$router->post('/perfil/password', [PerfilController::class, 'cambiarPassword'], ['auth']);

// Catálogos (RF-11 a RF-14) -------------------------------------------
// "eliminar" desactiva el registro (RN-05), por eso usa el permiso *.eliminar.
// Usuarios y roles (RF-08 a RF-10) usan el mismo esquema de rutas.
foreach ([
    'categorias' => CategoriaController::class,
    'almacenes' => AlmacenController::class,
    'productos' => ProductoController::class,
    'usuarios' => UsuarioController::class,
    'roles' => RolController::class,
] as $recurso => $controlador) {
    $router->get("/{$recurso}", [$controlador, 'index'], ['auth', "can:{$recurso}.ver"]);
    $router->get("/api/{$recurso}", [$controlador, 'listar'], ['auth', "can:{$recurso}.ver"]);
    if ($recurso === 'productos') {
        // Debe declararse antes de /api/productos/{id} para que "buscar" no se tome como id.
        $router->get('/api/productos/buscar', [ProductoController::class, 'buscar'], ['auth', 'can:productos.ver']);
    }
    $router->get("/api/{$recurso}/{id}", [$controlador, 'mostrar'], ['auth', "can:{$recurso}.ver"]);
    $router->post("/api/{$recurso}", [$controlador, 'guardar'], ['auth', "can:{$recurso}.crear"]);
    $router->post("/api/{$recurso}/{id}", [$controlador, 'actualizar'], ['auth', "can:{$recurso}.editar"]);
    $router->post("/api/{$recurso}/{id}/estado", [$controlador, 'estado'], ['auth', "can:{$recurso}.eliminar"]);
}

// Existencias y movimientos (RF-15 a RF-20) ---------------------------
$router->get('/existencias', [ExistenciaController::class, 'index'], ['auth', 'can:existencias.ver']);
$router->get('/api/existencias', [ExistenciaController::class, 'listar'], ['auth', 'can:existencias.ver']);

$router->get('/movimientos', [MovimientoController::class, 'index'], ['auth', 'can:movimientos.ver']);
$router->get('/movimientos/nuevo', [MovimientoController::class, 'nuevo'], ['auth']); // valida el permiso por tipo
$router->get('/api/movimientos', [MovimientoController::class, 'listar'], ['auth', 'can:movimientos.ver']);
$router->get('/api/movimientos/{id}', [MovimientoController::class, 'mostrar'], ['auth', 'can:movimientos.ver']);
$router->post('/api/movimientos', [MovimientoController::class, 'guardar'], ['auth']); // valida el permiso por tipo
$router->post('/api/movimientos/{id}/cancelar', [MovimientoController::class, 'cancelar'], ['auth', 'can:movimientos.cancelar']);

// Archivos por FTP (RF-21, RF-22) --------------------------------------
$router->get('/archivos', [ArchivoController::class, 'index'], ['auth', 'can:archivos.ver']);
$router->get('/api/archivos', [ArchivoController::class, 'listar'], ['auth', 'can:archivos.ver']);
$router->get('/archivos/descargar', [ArchivoController::class, 'descargar'], ['auth', 'can:archivos.descargar']);
$router->post('/api/archivos/subir', [ArchivoController::class, 'subir'], ['auth', 'can:archivos.subir']);
$router->post('/api/archivos/eliminar', [ArchivoController::class, 'eliminar'], ['auth', 'can:archivos.eliminar']);
$router->post('/api/archivos/carpeta', [ArchivoController::class, 'crearCarpeta'], ['auth', 'can:carpetas.crear']);
$router->post('/api/archivos/carpeta/eliminar', [ArchivoController::class, 'eliminarCarpeta'], ['auth', 'can:carpetas.eliminar']);

// Evidencias de movimientos (RF-23)
$router->get('/api/movimientos/{id}/evidencias', [EvidenciaController::class, 'listar'], ['auth', 'can:movimientos.ver']);
$router->post('/api/movimientos/{id}/evidencias', [EvidenciaController::class, 'subir'], ['auth', 'can:archivos.subir']);
$router->get('/evidencias/{id}/descargar', [EvidenciaController::class, 'descargar'], ['auth', 'can:archivos.descargar']);
$router->post('/api/evidencias/{id}/eliminar', [EvidenciaController::class, 'eliminar'], ['auth', 'can:archivos.eliminar']);

// Reportes (RF-24) -----------------------------------------------------
$router->get('/reportes', [ReporteController::class, 'index'], ['auth', 'can:reportes.exportar']);
$router->get('/reportes/{reporte}/{formato}', [ReporteController::class, 'exportar'], ['auth', 'can:reportes.exportar']);

// Preferencias y cookies ---------------------------------------------
$router->get('/preferencias', [PreferenciasController::class, 'index'], ['auth']);
$router->post('/preferencias', [PreferenciasController::class, 'guardar'], ['auth']);
$router->get('/api/cookies', [PreferenciasController::class, 'listar'], ['auth']);
$router->post('/api/cookies', [PreferenciasController::class, 'crear'], ['auth']);
$router->post('/api/cookies/{nombre}/caducar', [PreferenciasController::class, 'caducar'], ['auth']);
$router->post('/api/cookies/{nombre}/eliminar', [PreferenciasController::class, 'eliminar'], ['auth']);
