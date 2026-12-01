<?php /** Botón para exportar el listado actual con los filtros de la pantalla. @var string $reporte */ ?>
<div class="dropdown">
    <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-download"></i> Exportar
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><button type="button" class="dropdown-item" data-exportar="<?= e($reporte) ?>" data-formato="xlsx"><i class="bi bi-file-earmark-excel text-success"></i> Excel (.xlsx)</button></li>
        <li><button type="button" class="dropdown-item" data-exportar="<?= e($reporte) ?>" data-formato="pdf"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</button></li>
        <li><button type="button" class="dropdown-item" data-exportar="<?= e($reporte) ?>" data-formato="csv"><i class="bi bi-filetype-csv"></i> CSV</button></li>
    </ul>
</div>
