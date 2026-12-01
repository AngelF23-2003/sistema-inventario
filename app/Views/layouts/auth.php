<!doctype html>
<html lang="es" data-bs-theme="<?= e(\App\Controllers\PreferenciasController::tema()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Iniciar sesión') ?> · <?= e((string) env('APP_NAME', 'Inventario')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth-fondo d-flex align-items-center py-5">
<main class="container">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
            <div class="text-center mb-4">
                <span class="auth-logo"><i class="bi bi-box-seam"></i></span>
                <h1 class="h4 mt-3 mb-0"><?= e((string) env('APP_NAME', 'Inventario')) ?></h1>
            </div>
            <?php require dirname(__DIR__) . '/partials/flash.php'; ?>
            <?= $content ?>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
