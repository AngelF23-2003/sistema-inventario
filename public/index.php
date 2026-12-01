<?php

declare(strict_types=1);

/**
 * Front controller: toda petición entra por aquí.
 */

use App\Core\Router;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

date_default_timezone_set((string) env('APP_TIMEZONE', 'America/Mexico_City'));

$debug = (bool) env('APP_DEBUG', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

$router = new Router();
require BASE_PATH . '/config/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
