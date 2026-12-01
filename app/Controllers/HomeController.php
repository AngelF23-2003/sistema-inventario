<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

final class HomeController extends Controller
{
    public function index(): void
    {
        $this->view('home/index', ['title' => 'Inicio']);
    }

    /** Endpoint de prueba para Fetch: confirma que PHP y MySQL responden. */
    public function status(): void
    {
        try {
            $version = Database::connection()->query('SELECT VERSION()')->fetchColumn();
            $db = ['ok' => true, 'version' => $version];
        } catch (\PDOException $e) {
            $db = ['ok' => false, 'error' => 'No se pudo conectar a la base de datos.'];
        }

        $this->json([
            'php' => PHP_VERSION,
            'database' => $db,
            'extensions' => array_map(
                fn (string $ext) => ['name' => $ext, 'ok' => extension_loaded($ext)],
                ['pdo_mysql', 'ftp', 'gd', 'zip', 'intl', 'mbstring', 'openssl']
            ),
        ]);
    }
}
