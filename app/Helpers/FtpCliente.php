<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Exceptions\ReglaNegocioException;

/**
 * Cliente FTP para administrar evidencias y archivos (RF-21, RF-22).
 *
 * Todas las rutas que recibe son RELATIVAS a FTP_ROOT y se validan para que
 * nadie pueda salir de esa carpeta (no se aceptan "..").
 */
final class FtpCliente
{
    /** @var \FTP\Connection */
    private $conexion;
    private string $raiz;

    public function __construct()
    {
        if (!extension_loaded('ftp')) {
            throw new ReglaNegocioException('La extensión FTP de PHP no está activa.');
        }
        $host = (string) env('FTP_HOST', '');
        $usuario = (string) env('FTP_USERNAME', '');
        if ($host === '' || $usuario === '') {
            throw new ReglaNegocioException('El servidor FTP no está configurado. Llena los datos FTP_ del archivo .env.');
        }

        $puerto = (int) env('FTP_PORT', 21);
        $conexion = env('FTP_SSL', false) ? @ftp_ssl_connect($host, $puerto, 15) : @ftp_connect($host, $puerto, 15);
        if ($conexion === false) {
            throw new ReglaNegocioException("No se pudo conectar al servidor FTP {$host}:{$puerto}. ¿Está encendido?");
        }
        if (!@ftp_login($conexion, $usuario, (string) env('FTP_PASSWORD', ''))) {
            ftp_close($conexion);
            throw new ReglaNegocioException('El servidor FTP rechazó el usuario o la contraseña.');
        }
        ftp_pasv($conexion, true);

        $this->conexion = $conexion;
        $this->raiz = '/' . trim((string) env('FTP_ROOT', '/'), '/');
    }

    public function __destruct()
    {
        if ($this->conexion) {
            @ftp_close($this->conexion);
        }
    }

    /**
     * Limpia una ruta relativa: quita barras repetidas y rechaza "." y "..".
     * Devuelve "" para la raíz o "carpeta/sub".
     */
    public static function normalizar(string $ruta): string
    {
        $partes = [];
        foreach (preg_split('#[/\\\\]+#', $ruta) ?: [] as $parte) {
            if ($parte === '') {
                continue;
            }
            if ($parte === '.' || $parte === '..' || preg_match('/[\x00-\x1F]/', $parte)) {
                throw new ReglaNegocioException('La ruta no es válida.');
            }
            $partes[] = $parte;
        }
        return implode('/', $partes);
    }

    /** Nombre seguro para archivos y carpetas: sin acentos, espacios ni símbolos raros. */
    public static function nombreSeguro(string $nombre): string
    {
        $nombre = trim($nombre);
        if (class_exists(\Transliterator::class)) {
            $nombre = (string) \Transliterator::create('Any-Latin; Latin-ASCII')?->transliterate($nombre);
        }
        $limpiar = fn (string $s): string => trim(preg_replace(['/[^A-Za-z0-9_-]+/', '/-{2,}/'], '-', $s) ?? '', '-');
        $extension = $limpiar(pathinfo($nombre, PATHINFO_EXTENSION));
        $base = $limpiar(pathinfo($nombre, PATHINFO_FILENAME));
        if ($base === '') {
            return '';
        }
        return mb_substr($base, 0, 110) . ($extension !== '' ? '.' . strtolower($extension) : '');
    }

    /** Ruta absoluta en el servidor FTP. */
    private function absoluta(string $relativa): string
    {
        $relativa = self::normalizar($relativa);
        return rtrim($this->raiz, '/') . '/' . $relativa;
    }

    /**
     * Contenido de una carpeta.
     * @return array{carpetas: list<array>, archivos: list<array>}
     */
    public function listar(string $carpeta = ''): array
    {
        $ruta = $this->absoluta($carpeta);
        $entradas = @ftp_mlsd($this->conexion, $ruta);
        if ($entradas === false) {
            $entradas = $this->listarSinMlsd($ruta);
        }

        $carpetas = [];
        $archivos = [];
        foreach ($entradas as $e) {
            $nombre = $e['name'] ?? '';
            if ($nombre === '' || $nombre === '.' || $nombre === '..' || in_array($e['type'] ?? '', ['cdir', 'pdir'], true)) {
                continue;
            }
            $fecha = isset($e['modify']) ? \DateTimeImmutable::createFromFormat('YmdHis', substr($e['modify'], 0, 14), new \DateTimeZone('UTC')) : false;
            $item = [
                'nombre' => $nombre,
                'ruta' => ltrim(self::normalizar($carpeta) . '/' . $nombre, '/'),
                'fecha' => $fecha ? $fecha->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s') : null,
            ];
            if (($e['type'] ?? '') === 'dir') {
                $carpetas[] = $item;
            } else {
                $archivos[] = $item + ['tamano' => (int) ($e['size'] ?? 0)];
            }
        }
        usort($carpetas, fn ($a, $b) => strcasecmp($a['nombre'], $b['nombre']));
        usort($archivos, fn ($a, $b) => strcasecmp($a['nombre'], $b['nombre']));
        return ['carpetas' => $carpetas, 'archivos' => $archivos];
    }

    /** Para servidores que no soportan MLSD: usa LIST y lo interpreta. */
    private function listarSinMlsd(string $ruta): array
    {
        $lineas = @ftp_rawlist($this->conexion, $ruta);
        if ($lineas === false) {
            throw new ReglaNegocioException('La carpeta no existe o no se puede leer.');
        }
        $resultado = [];
        foreach ($lineas as $linea) {
            // Formato Unix: drwxr-xr-x 1 ftp ftp 0 Jan 01 12:00 nombre
            if (preg_match('/^([dl-])\S+\s+\S+\s+\S+\s+\S+\s+(\d+)\s+\S+\s+\S+\s+\S+\s+(.+)$/', $linea, $m)) {
                $resultado[] = ['name' => $m[3], 'type' => $m[1] === 'd' ? 'dir' : 'file', 'size' => $m[2]];
            }
        }
        return $resultado;
    }

    public function existe(string $ruta): bool
    {
        return @ftp_size($this->conexion, $this->absoluta($ruta)) >= 0;
    }

    public function esCarpeta(string $ruta): bool
    {
        $actual = ftp_pwd($this->conexion);
        $ok = @ftp_chdir($this->conexion, $this->absoluta($ruta));
        if ($ok && $actual !== false) {
            @ftp_chdir($this->conexion, $actual);
        }
        return $ok;
    }

    /**
     * Sube un archivo local. Si ya existe uno con el mismo nombre, agrega (1), (2)…
     * @return string Ruta relativa con la que quedó guardado.
     */
    public function subir(string $archivoLocal, string $carpeta, string $nombre): string
    {
        $carpeta = self::normalizar($carpeta);
        $this->crearRuta($carpeta);

        $nombre = self::nombreSeguro($nombre) ?: 'archivo';
        $base = pathinfo($nombre, PATHINFO_FILENAME);
        $extension = pathinfo($nombre, PATHINFO_EXTENSION);
        $destino = ltrim("{$carpeta}/{$nombre}", '/');
        for ($i = 1; $this->existe($destino); $i++) {
            $destino = ltrim("{$carpeta}/{$base}-{$i}" . ($extension !== '' ? ".{$extension}" : ''), '/');
        }

        if (!@ftp_put($this->conexion, $this->absoluta($destino), $archivoLocal, FTP_BINARY)) {
            throw new ReglaNegocioException("No se pudo subir {$nombre} al servidor FTP.");
        }
        return $destino;
    }

    /** Descarga a un archivo temporal y devuelve su ruta local. */
    public function descargar(string $ruta): string
    {
        $temporal = tempnam(sys_get_temp_dir(), 'ftp');
        if (!@ftp_get($this->conexion, $temporal, $this->absoluta($ruta), FTP_BINARY)) {
            @unlink($temporal);
            throw new ReglaNegocioException('El archivo no existe en el servidor FTP.');
        }
        return $temporal;
    }

    public function eliminarArchivo(string $ruta): void
    {
        if (self::normalizar($ruta) === '' || !@ftp_delete($this->conexion, $this->absoluta($ruta))) {
            throw new ReglaNegocioException('No se pudo eliminar el archivo.');
        }
    }

    public function crearCarpeta(string $carpetaPadre, string $nombre): string
    {
        $nombre = self::nombreSeguro($nombre);
        if ($nombre === '') {
            throw new ReglaNegocioException('Escribe un nombre de carpeta válido.');
        }
        $ruta = ltrim(self::normalizar($carpetaPadre) . '/' . $nombre, '/');
        if ($this->esCarpeta($ruta)) {
            throw new ReglaNegocioException("Ya existe la carpeta {$nombre}.");
        }
        if (@ftp_mkdir($this->conexion, $this->absoluta($ruta)) === false) {
            throw new ReglaNegocioException('No se pudo crear la carpeta.');
        }
        return $ruta;
    }

    /** Elimina una carpeta con todo su contenido. */
    public function eliminarCarpeta(string $ruta): void
    {
        $ruta = self::normalizar($ruta);
        if ($ruta === '') {
            throw new ReglaNegocioException('No se puede eliminar la carpeta raíz.');
        }
        $contenido = $this->listar($ruta);
        foreach ($contenido['archivos'] as $archivo) {
            $this->eliminarArchivo($archivo['ruta']);
        }
        foreach ($contenido['carpetas'] as $carpeta) {
            $this->eliminarCarpeta($carpeta['ruta']);
        }
        if (!@ftp_rmdir($this->conexion, $this->absoluta($ruta))) {
            throw new ReglaNegocioException('No se pudo eliminar la carpeta.');
        }
    }

    /** Crea cada nivel de la ruta si no existe (como mkdir -p). */
    private function crearRuta(string $carpeta): void
    {
        $acumulada = '';
        foreach (array_filter(explode('/', $carpeta)) as $parte) {
            $acumulada = ltrim("{$acumulada}/{$parte}", '/');
            if (!$this->esCarpeta($acumulada) && @ftp_mkdir($this->conexion, $this->absoluta($acumulada)) === false) {
                throw new ReglaNegocioException("No se pudo crear la carpeta {$acumulada}.");
            }
        }
    }
}
