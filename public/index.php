<?php

declare(strict_types=1);

/**
 * Front controller: toda petición entra por aquí.
 */

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

date_default_timezone_set((string) env('APP_TIMEZONE', 'America/Mexico_City'));

$debug = (bool) env('APP_DEBUG', false);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
error_reporting(E_ALL);

// Encabezados de seguridad básicos.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

try {
    Session::start();

    $router = new Router();
    require BASE_PATH . '/config/routes.php';

    $router->dispatch(Request::method(), Request::path());
} catch (Throwable $e) {
    error_log((string) $e);
    Response::error(500, $debug ? $e->getMessage() : 'Ocurrió un error inesperado. Intenta más tarde.');
}
