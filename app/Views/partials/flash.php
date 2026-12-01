<?php
$iconos = ['success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'x-circle', 'info' => 'info-circle'];
foreach ($iconos as $tipo => $icono):
    $mensaje = \App\Core\Session::pull($tipo);
    if (!is_string($mensaje) || $mensaje === '') {
        continue;
    }
?>
<div class="alert alert-<?= $tipo ?> alert-dismissible fade show d-flex gap-2" role="alert">
    <i class="bi bi-<?= $icono ?>"></i>
    <div><?= e($mensaje) ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
</div>
<?php endforeach; ?>
