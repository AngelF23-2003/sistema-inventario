<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\DAO\DashboardDAO;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $dao = new DashboardDAO();
        $this->view('dashboard/index', [
            'title' => 'Panel',
            'totales' => $dao->totales(),
            'bajoMinimo' => can('existencias.ver') ? $dao->bajoMinimo() : [],
            'recientes' => can('movimientos.ver') ? (new \App\DAO\MovimientoDAO())->recientes(6) : [],
        ]);
    }

    /** Estado del servidor (útil al instalar en otra computadora). Solo administradores. */
    public function estado(): void
    {
        try {
            $version = Database::connection()->query('SELECT VERSION()')->fetchColumn();
            $db = ['ok' => true, 'version' => $version];
        } catch (\PDOException) {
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
