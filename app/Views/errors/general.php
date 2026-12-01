<div class="text-center py-5">
    <h1 class="display-4"><?= (int) ($status ?? 500) ?></h1>
    <p class="text-secondary"><?= e($mensaje ?? 'Ocurrió un error inesperado.') ?></p>
    <a href="<?= base_url() ?>" class="btn btn-primary">Volver al inicio</a>
</div>
