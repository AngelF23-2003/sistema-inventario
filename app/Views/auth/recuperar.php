<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h2 class="h5 mb-1">Recuperar contraseña</h2>
        <p class="text-secondary small mb-4">Escribe el correo de tu cuenta y te enviaremos un enlace para crear una contraseña nueva.</p>

        <form method="post" action="<?= base_url('recuperar') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-4">
                <label for="correo" class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" id="correo" name="correo" value="<?= e(old('correo')) ?>"
                       autocomplete="email" required autofocus>
            </div>
            <button class="btn btn-primary w-100" type="submit">
                <i class="bi bi-envelope"></i> Enviar enlace
            </button>
        </form>
    </div>
</div>
<p class="text-center mt-3 small">
    <a href="<?= base_url('login') ?>"><i class="bi bi-arrow-left"></i> Volver a iniciar sesión</a>
</p>
