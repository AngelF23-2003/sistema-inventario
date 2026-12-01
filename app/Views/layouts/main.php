<?php
use App\Controllers\PreferenciasController;

try {
    $usuario = auth();
} catch (\Throwable) {
    $usuario = null; // p. ej. la base de datos está apagada: se muestra la página de error sin menú
}
$menu = require BASE_PATH . '/config/menu.php';
$rutaActual = \App\Core\Request::path();

/** ¿El usuario puede ver la opción del menú? */
$visible = fn (array $op): bool => ($op['permiso'] ?? null) === null || can($op['permiso']);
?>
<!doctype html>
<html lang="es" data-bs-theme="<?= e(PreferenciasController::tema()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Inicio') ?> · <?= e((string) env('APP_NAME', 'Inventario')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand-lg bg-dark" data-bs-theme="dark">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand fw-semibold" href="<?= base_url() ?>">
            <i class="bi bi-box-seam"></i> <?= e((string) env('APP_NAME', 'Inventario')) ?>
        </a>

        <?php if ($usuario): ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-principal"
                aria-controls="menu-principal" aria-expanded="false" aria-label="Abrir menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menu-principal">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu as $op): ?>
                    <?php if (isset($op['hijos'])): ?>
                        <?php $hijos = array_filter($op['hijos'], $visible); ?>
                        <?php if ($hijos): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-<?= e($op['icono']) ?>"></i> <?= e($op['titulo']) ?>
                            </a>
                            <ul class="dropdown-menu">
                                <?php foreach ($hijos as $hijo): ?>
                                <li>
                                    <?php if ($hijo['listo']): ?>
                                        <a class="dropdown-item" href="<?= base_url($hijo['ruta']) ?>"><?= e($hijo['titulo']) ?></a>
                                    <?php else: ?>
                                        <span class="dropdown-item disabled"><?= e($hijo['titulo']) ?> <small class="badge text-bg-secondary">Próximamente</small></span>
                                    <?php endif; ?>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                        <?php endif; ?>
                    <?php elseif ($visible($op)): ?>
                        <li class="nav-item">
                            <?php if ($op['listo']): ?>
                                <a class="nav-link <?= $rutaActual === $op['ruta'] ? 'active' : '' ?>" href="<?= base_url($op['ruta']) ?>">
                                    <i class="bi bi-<?= e($op['icono']) ?>"></i> <?= e($op['titulo']) ?>
                                </a>
                            <?php else: ?>
                                <span class="nav-link disabled" title="Próximamente">
                                    <i class="bi bi-<?= e($op['icono']) ?>"></i> <?= e($op['titulo']) ?>
                                </span>
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>

            <div class="dropdown">
                <button class="btn btn-dark d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar"><?= e($usuario->iniciales()) ?></span>
                    <span class="text-start lh-sm">
                        <span class="d-block small"><?= e($usuario->nombre) ?></span>
                        <span class="d-block text-white-50" style="font-size:.75rem"><?= e($usuario->rolNombre) ?></span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= base_url('perfil') ?>"><i class="bi bi-person"></i> Mi perfil</a></li>
                    <li><a class="dropdown-item" href="<?= base_url('preferencias') ?>"><i class="bi bi-sliders"></i> Preferencias y cookies</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="<?= base_url('logout') ?>">
                            <?= csrf_field() ?>
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</nav>

<main class="container-fluid px-lg-4 py-4">
    <?php require dirname(__DIR__) . '/partials/flash.php'; ?>
    <?= $content ?>
</main>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toasts"></div>

<script>window.APP_URL = <?= json_encode(rtrim(base_url(), '/')) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach ($scripts ?? [] as $script): ?>
<script src="<?= asset('js/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
