<?php
/**
 * Plantilla HTML que Dompdf convierte en PDF.
 * @var string $titulo @var string $subtitulo @var string $app
 * @var list<array> $columnas @var list<array> $filas @var array $totales @var bool $recortado
 */
use App\Helpers\Exportador;

$numericas = ['numero', 'dinero', 'entero'];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 70px 30px 45px 30px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5px; color: #212529; }
    header { position: fixed; top: -55px; left: 0; right: 0; border-bottom: 2px solid #0d6efd; padding-bottom: 4px; }
    header .app { color: #0d6efd; font-weight: bold; font-size: 10px; }
    header h1 { margin: 2px 0 0; font-size: 14px; }
    .sub { color: #6c757d; margin: 0 0 8px; font-size: 8px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #0d6efd; color: #fff; text-align: left; padding: 4px; font-size: 8px; }
    td { padding: 3px 4px; border-bottom: 1px solid #dee2e6; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .num { text-align: right; white-space: nowrap; }
    tfoot td { font-weight: bold; border-top: 2px solid #212529; background: #fff; }
    .aviso { color: #b02a37; margin-top: 6px; }
</style>
</head>
<body>
<header>
    <div class="app"><?= e($app) ?></div>
    <h1><?= e($titulo) ?></h1>
</header>

<p class="sub"><?= e($subtitulo) ?></p>

<table>
    <thead>
    <tr>
        <?php foreach ($columnas as $c): ?>
            <th class="<?= in_array($c['tipo'] ?? 'texto', $numericas, true) ? 'num' : '' ?>"><?= e($c['titulo']) ?></th>
        <?php endforeach; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($filas as $fila): ?>
        <tr>
            <?php foreach ($columnas as $c): $tipo = $c['tipo'] ?? 'texto'; ?>
                <td class="<?= in_array($tipo, $numericas, true) ? 'num' : '' ?>"><?= e(Exportador::formatear($fila[$c['campo']] ?? null, $tipo)) ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (!$filas): ?>
        <tr><td colspan="<?= count($columnas) ?>">No hay registros con los filtros seleccionados.</td></tr>
    <?php endif; ?>
    </tbody>
    <?php if ($totales && $filas): ?>
    <tfoot>
    <tr>
        <?php foreach ($columnas as $i => $c): ?>
            <td class="num"><?= $i === 0 ? 'Total' : (isset($totales[$c['campo']]) ? e(Exportador::formatear($totales[$c['campo']], $c['tipo'] ?? 'numero')) : '') ?></td>
        <?php endforeach; ?>
    </tr>
    </tfoot>
    <?php endif; ?>
</table>

<?php if ($recortado): ?>
    <p class="aviso">El PDF muestra los primeros registros. Para el listado completo exporta a Excel o CSV.</p>
<?php endif; ?>
</body>
</html>
