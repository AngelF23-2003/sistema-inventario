<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Exceptions\ReglaNegocioException;

/**
 * Validación de archivos recibidos por formulario ($_FILES):
 * extensión permitida, tipo real del contenido y tamaño máximo.
 */
final class ArchivoSubido
{
    /** Extensión => tipos MIME aceptados. */
    public const PERMITIDOS = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'gif' => ['image/gif'], 'webp' => ['image/webp'],
        'txt' => ['text/plain'], 'csv' => ['text/plain', 'text/csv', 'application/csv'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls' => ['application/vnd.ms-excel', 'application/octet-stream', 'application/CDFV2'],
        'doc' => ['application/msword', 'application/octet-stream', 'application/CDFV2'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
    ];

    public function __construct(
        public readonly string $nombre,
        public readonly string $temporal,
        public readonly int $tamano,
        public readonly string $mime,
    ) {
    }

    public static function maximoBytes(): int
    {
        return (int) env('FTP_MAX_MB', 10) * 1024 * 1024;
    }

    /**
     * Toma los archivos de un campo (acepta uno o varios: name="archivos[]").
     * @return list<self>
     * @throws ReglaNegocioException
     */
    public static function desdeCampo(string $campo): array
    {
        $f = $_FILES[$campo] ?? null;
        if (!is_array($f) || !isset($f['name'])) {
            throw new ReglaNegocioException('Selecciona al menos un archivo.');
        }

        // Normaliza el formato de $_FILES cuando vienen varios archivos.
        $lista = [];
        foreach ((array) $f['name'] as $i => $nombre) {
            $lista[] = [
                'name' => $nombre,
                'tmp_name' => ((array) $f['tmp_name'])[$i] ?? '',
                'size' => ((array) $f['size'])[$i] ?? 0,
                'error' => ((array) $f['error'])[$i] ?? UPLOAD_ERR_NO_FILE,
            ];
        }

        $archivos = [];
        foreach ($lista as $a) {
            $archivos[] = self::validar($a);
        }
        if ($archivos === []) {
            throw new ReglaNegocioException('Selecciona al menos un archivo.');
        }
        return $archivos;
    }

    private static function validar(array $a): self
    {
        $nombre = (string) $a['name'];
        $error = (int) $a['error'];
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new ReglaNegocioException("{$nombre}: el archivo es demasiado grande.");
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $a['tmp_name'])) {
            throw new ReglaNegocioException("{$nombre}: no se recibió correctamente.");
        }
        $tamano = (int) $a['size'];
        if ($tamano > self::maximoBytes()) {
            throw new ReglaNegocioException(sprintf('%s: pesa más de %d MB.', $nombre, env('FTP_MAX_MB', 10)));
        }

        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        if (!isset(self::PERMITIDOS[$extension])) {
            throw new ReglaNegocioException("{$nombre}: tipo de archivo no permitido. Usa " . implode(', ', array_keys(self::PERMITIDOS)) . '.');
        }

        // Se revisa el contenido real, no solo la extensión.
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $a['tmp_name']);
        if (!in_array($mime, self::PERMITIDOS[$extension], true)) {
            throw new ReglaNegocioException("{$nombre}: el contenido no corresponde a un archivo .{$extension}.");
        }

        return new self($nombre, (string) $a['tmp_name'], $tamano, $mime);
    }
}
