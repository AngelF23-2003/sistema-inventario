<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\PerfilController;
use App\Controllers\PreferenciasController;
use App\Controllers\RecuperarPasswordController;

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

// Preferencias y cookies ---------------------------------------------
$router->get('/preferencias', [PreferenciasController::class, 'index'], ['auth']);
$router->post('/preferencias', [PreferenciasController::class, 'guardar'], ['auth']);
$router->get('/api/cookies', [PreferenciasController::class, 'listar'], ['auth']);
$router->post('/api/cookies', [PreferenciasController::class, 'crear'], ['auth']);
$router->post('/api/cookies/{nombre}/caducar', [PreferenciasController::class, 'caducar'], ['auth']);
$router->post('/api/cookies/{nombre}/eliminar', [PreferenciasController::class, 'eliminar'], ['auth']);
