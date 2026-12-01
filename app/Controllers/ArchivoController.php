<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ReglaNegocioException;
use App\Helpers\ArchivoSubido;
use App\Helpers\FtpCliente;

/**
 * Administración remota de archivos y carpetas por FTP (RF-21, RF-22):
 * subir, descargar y eliminar archivos; crear y eliminar carpetas.
 */
final class ArchivoController extends Controller
{
    public function index(): void
    {
        $this->view('archivos/index', [
            'title' => 'Archivos',
            'maximoMb' => (int) env('FTP_MAX_MB', 10),
            'extensiones' => array_keys(ArchivoSubido::PERMITIDOS),
            'scripts' => ['archivos.js'],
        ]);
    }

    public function listar(): void
    {
        $this->conFtp(function (FtpCliente $ftp): void {
            $ruta = FtpCliente::normalizar(Request::string('ruta'));
            $this->json(['ruta' => $ruta, 'migas' => self::migas($ruta)] + $ftp->listar($ruta));
        });
    }

    public function subir(): void
    {
        $this->conFtp(function (FtpCliente $ftp): void {
            $carpeta = FtpCliente::normalizar(Request::string('ruta'));
            $subidos = [];
            foreach (ArchivoSubido::desdeCampo('archivos') as $archivo) {
                $subidos[] = $ftp->subir($archivo->temporal, $carpeta, $archivo->nombre);
            }
            $this->json(['mensaje' => count($subidos) === 1 ? 'Archivo subido.' : count($subidos) . ' archivos subidos.', 'rutas' => $subidos], 201);
        });
    }

    public function descargar(): void
    {
        $this->conFtp(function (FtpCliente $ftp): void {
            $ruta = FtpCliente::normalizar(Request::string('ruta'));
            self::enviarArchivo($ftp->descargar($ruta), basename($ruta));
        });
    }

    public function eliminar(): void
    {
        $this->conFtp(function (FtpCliente $ftp): void {
            $ruta = FtpCliente::normalizar(Request::string('ruta'));
            if (str_starts_with($ruta . '/', 'evidencias/')) {
                throw new ReglaNegocioException('Las evidencias se eliminan desde el detalle de su movimiento.');
            }
            $ftp->eliminarArchivo($ruta);
            $this->json(['mensaje' => 'Archivo eliminado.']);
        });
    }

    public function crearCarpeta(): void
    {
        $this->conFtp(function (FtpCliente $ftp): void {
            $ruta = $ftp->crearCarpeta(Request::string('ruta'), Request::string('nombre'));
            $this->json(['mensaje' => 'Carpeta creada.', 'ruta' => $ruta], 201);
        });
    }

    public function eliminarCarpeta(): void
    {
        $this->conFtp(function (FtpCliente $ftp): void {
            $ruta = FtpCliente::normalizar(Request::string('ruta'));
            if ($ruta === 'evidencias' || str_starts_with($ruta, 'evidencias/')) {
                throw new ReglaNegocioException('La carpeta de evidencias de los movimientos no se puede eliminar desde aquí.');
            }
            $ftp->eliminarCarpeta($ruta);
            $this->json(['mensaje' => 'Carpeta eliminada.']);
        });
    }

    /** Ejecuta la operación y convierte los errores del FTP en respuestas claras. */
    private function conFtp(callable $operacion): void
    {
        try {
            $operacion(new FtpCliente());
        } catch (ReglaNegocioException $e) {
            if (Request::wantsJson()) {
                $this->json(['error' => $e->getMessage()], 422);
            }
            Response::error(422, $e->getMessage());
        }
    }

    /** Envía un archivo temporal como descarga y lo borra. */
    public static function enviarArchivo(string $temporal, string $nombre): never
    {
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($temporal) ?: 'application/octet-stream';
        $seguro = str_replace(['"', "\r", "\n"], '', $nombre);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($temporal));
        header('Content-Disposition: attachment; filename="' . $seguro . '"; filename*=UTF-8\'\'' . rawurlencode($nombre));
        header('Cache-Control: no-store');
        readfile($temporal);
        @unlink($temporal);
        exit;
    }

    /** @return list<array{nombre: string, ruta: string}> */
    private static function migas(string $ruta): array
    {
        $migas = [];
        $acumulada = '';
        foreach (array_filter(explode('/', $ruta)) as $parte) {
            $acumulada = ltrim("{$acumulada}/{$parte}", '/');
            $migas[] = ['nombre' => $parte, 'ruta' => $acumulada];
        }
        return $migas;
    }
}
