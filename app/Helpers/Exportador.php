<?php

declare(strict_types=1);

namespace App\Helpers;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Exporta una tabla de datos a Excel (.xlsx), PDF o CSV y la envía como descarga.
 *
 * Cada columna se define como ['campo' => 'sku', 'titulo' => 'SKU', 'tipo' => 'texto|numero|dinero|fecha|entero'].
 */
final class Exportador
{
    public const FORMATOS = ['xlsx', 'pdf', 'csv'];
    private const LIMITE_PDF = 3000;

    /**
     * @param list<array{campo: string, titulo: string, tipo?: string}> $columnas
     * @param list<array> $filas
     * @param list<string> $filtros Descripción de los filtros aplicados.
     */
    public function __construct(
        private readonly string $titulo,
        private readonly array $columnas,
        private readonly array $filas,
        private readonly array $filtros = [],
        private readonly ?string $usuario = null,
    ) {
    }

    public function descargar(string $formato, string $nombreBase): never
    {
        $archivo = $nombreBase . '-' . date('Ymd-His') . '.' . $formato;
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Content-Disposition: attachment; filename="' . $archivo . '"');

        match ($formato) {
            'xlsx' => $this->xlsx(),
            'pdf' => $this->pdf(),
            'csv' => $this->csv(),
        };
        exit;
    }

    private function csv(): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF"); // BOM: Excel reconoce los acentos
        fputcsv($salida, array_column($this->columnas, 'titulo'), ',', '"', '');
        foreach ($this->filas as $fila) {
            $valores = [];
            foreach ($this->columnas as $c) {
                $valores[] = $fila[$c['campo']] ?? '';
            }
            fputcsv($salida, $valores, ',', '"', '');
        }
        fclose($salida);
    }

    private function xlsx(): void
    {
        $libro = new Spreadsheet();
        $libro->getProperties()->setCreator((string) env('APP_NAME', 'Sistema de Inventario'))->setTitle($this->titulo);
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle(mb_substr($this->titulo, 0, 31));
        $totalColumnas = count($this->columnas);
        $ultimaLetra = self::letra($totalColumnas);

        // Encabezado del reporte
        $hoja->setCellValue('A1', $this->titulo);
        $hoja->mergeCells("A1:{$ultimaLetra}1");
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $hoja->setCellValue('A2', $this->subtitulo());
        $hoja->mergeCells("A2:{$ultimaLetra}2");
        $hoja->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('6C757D');

        // Títulos de columna
        $filaTitulos = 4;
        foreach ($this->columnas as $i => $c) {
            $hoja->setCellValue(self::letra($i + 1) . $filaTitulos, $c['titulo']);
        }
        $estiloTitulos = $hoja->getStyle("A{$filaTitulos}:{$ultimaLetra}{$filaTitulos}");
        $estiloTitulos->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $estiloTitulos->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0D6EFD');
        $estiloTitulos->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        // Datos
        $r = $filaTitulos + 1;
        foreach ($this->filas as $fila) {
            foreach ($this->columnas as $i => $c) {
                $valor = $fila[$c['campo']] ?? null;
                $celda = self::letra($i + 1) . $r;
                $tipo = $c['tipo'] ?? 'texto';
                if (in_array($tipo, ['numero', 'dinero', 'entero'], true) && is_numeric($valor)) {
                    $hoja->setCellValue($celda, (float) $valor);
                } elseif ($tipo === 'fecha' && $valor) {
                    $hoja->setCellValue($celda, \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime((string) $valor)));
                } else {
                    $hoja->setCellValueExplicit($celda, (string) ($valor ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
            $r++;
        }
        $ultimaFila = max($filaTitulos, $r - 1);

        // Formatos y totales
        foreach ($this->columnas as $i => $c) {
            $letra = self::letra($i + 1);
            $rango = "{$letra}" . ($filaTitulos + 1) . ":{$letra}{$ultimaFila}";
            $formato = match ($c['tipo'] ?? 'texto') {
                'dinero' => '"$"#,##0.00',
                'numero' => '#,##0.##',
                'entero' => '#,##0',
                'fecha' => 'dd/mm/yyyy hh:mm',
                default => null,
            };
            if ($formato !== null) {
                $hoja->getStyle($rango)->getNumberFormat()->setFormatCode($formato);
            }
            if (!empty($c['total']) && $this->filas) {
                $hoja->setCellValue("{$letra}{$r}", "=SUM({$rango})");
                $hoja->getStyle("{$letra}{$r}")->getNumberFormat()->setFormatCode($formato ?? '#,##0.##');
            }
            $hoja->getColumnDimension($letra)->setAutoSize(true);
        }
        if (array_filter($this->columnas, fn ($c) => !empty($c['total'])) && $this->filas) {
            $hoja->setCellValue("A{$r}", 'Total');
            $hoja->getStyle("A{$r}:{$ultimaLetra}{$r}")->getFont()->setBold(true);
            $hoja->getStyle("A{$r}:{$ultimaLetra}{$r}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);
        }

        $hoja->setAutoFilter("A{$filaTitulos}:{$ultimaLetra}{$ultimaFila}");
        $hoja->freezePane('A' . ($filaTitulos + 1));

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        (new Xlsx($libro))->save('php://output');
    }

    private function pdf(): void
    {
        $filas = array_slice($this->filas, 0, self::LIMITE_PDF);
        $recortado = count($this->filas) > self::LIMITE_PDF;
        $columnas = $this->columnas;
        $titulo = $this->titulo;
        $subtitulo = $this->subtitulo();
        $app = (string) env('APP_NAME', 'Sistema de Inventario');
        $totales = [];
        foreach ($columnas as $c) {
            if (!empty($c['total'])) {
                $totales[$c['campo']] = array_sum(array_map(fn ($f) => (float) ($f[$c['campo']] ?? 0), $filas));
            }
        }

        ob_start();
        require dirname(__DIR__) . '/Views/reportes/pdf.php';
        $html = (string) ob_get_clean();

        $opciones = new Options();
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opciones);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('letter', count($columnas) > 6 ? 'landscape' : 'portrait');
        $pdf->render();

        // Número de página en el pie
        $canvas = $pdf->getCanvas();
        $fuente = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 110, $canvas->get_height() - 28, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fuente, 8, [0.4, 0.4, 0.4]);

        header('Content-Type: application/pdf');
        echo $pdf->output();
    }

    /** Formatea un valor para el PDF. */
    public static function formatear(mixed $valor, string $tipo): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        return match ($tipo) {
            'dinero' => '$' . number_format((float) $valor, 2),
            'numero' => rtrim(rtrim(number_format((float) $valor, 2), '0'), '.'),
            'entero' => number_format((float) $valor),
            'fecha' => date('d/m/Y H:i', strtotime((string) $valor)),
            default => (string) $valor,
        };
    }

    private function subtitulo(): string
    {
        $partes = ['Generado el ' . date('d/m/Y \a \l\a\s H:i')];
        if ($this->usuario) {
            $partes[] = 'por ' . $this->usuario;
        }
        $partes[] = count($this->filas) . ' registro(s)';
        $texto = implode(' · ', $partes);
        return $this->filtros ? $texto . ' · Filtros: ' . implode('; ', $this->filtros) : $texto;
    }

    private static function letra(int $numero): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($numero);
    }
}
