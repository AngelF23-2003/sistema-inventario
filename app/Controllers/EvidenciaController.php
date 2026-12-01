<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Response;
use App\DAO\EvidenciaDAO;
use App\DAO\MovimientoDAO;
use App\Exceptions\ReglaNegocioException;
use App\Helpers\ArchivoSubido;
use App\Helpers\FtpCliente;

/**
 * Evidencias de los movimientos (RF-23): fotos de facturas, vales, etc.
 * Los archivos se guardan en el FTP en evidencias/<folio>/ y se registran en la tabla evidencias.
 */
final class EvidenciaController extends Controller
{
    public function listar(string $id): void
    {
        $this->movimiento((int) $id);
        $this->json(['evidencias' => (new EvidenciaDAO())->deMovimiento((int) $id)]);
    }

    public function subir(string $id): void
    {
        $movimiento = $this->movimiento((int) $id);
        try {
            $archivos = ArchivoSubido::desdeCampo('archivos');
            $ftp = new FtpCliente();
            $dao = new EvidenciaDAO();
            foreach ($archivos as $archivo) {
                $ruta = $ftp->subir($archivo->temporal, 'evidencias/' . $movimiento['folio'], $archivo->nombre);
                $dao->crear((int) $id, Auth::user()->id, $archivo->nombre, $ruta, $archivo->mime, $archivo->tamano);
            }
        } catch (ReglaNegocioException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        }
        $this->json(['mensaje' => count($archivos) === 1 ? 'Evidencia guardada.' : count($archivos) . ' evidencias guardadas.'], 201);
    }

    public function descargar(string $id): void
    {
        $evidencia = (new EvidenciaDAO())->find((int) $id) ?? Response::error(404, 'La evidencia no existe.');
        try {
            $temporal = (new FtpCliente())->descargar($evidencia['ruta_ftp']);
        } catch (ReglaNegocioException $e) {
            Response::error(422, $e->getMessage());
        }
        ArchivoController::enviarArchivo($temporal, $evidencia['nombre_original']);
    }

    public function eliminar(string $id): void
    {
        $dao = new EvidenciaDAO();
        $evidencia = $dao->find((int) $id) ?? $this->json(['error' => 'La evidencia no existe.'], 404);
        try {
            $ftp = new FtpCliente();
            if ($ftp->existe($evidencia['ruta_ftp'])) {
                $ftp->eliminarArchivo($evidencia['ruta_ftp']);
            }
        } catch (ReglaNegocioException $e) {
            $this->json(['error' => $e->getMessage()], 422);
        }
        $dao->eliminar((int) $id);
        $this->json(['mensaje' => 'Evidencia eliminada.']);
    }

    private function movimiento(int $id): array
    {
        return (new MovimientoDAO())->detalle($id) ?? $this->json(['error' => 'El movimiento no existe.'], 404);
    }
}
