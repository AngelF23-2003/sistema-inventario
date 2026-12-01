<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h2 class="h5 mb-1">Iniciar sesión</h2>
        <p class="text-secondary small mb-4">Escribe tus datos para entrar al sistema.</p>

        <form method="post" action="<?= base_url('login') ?>" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="correo" class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" id="correo" name="correo" value="<?= e(old('correo')) ?>"
                       autocomplete="username" required autofocus>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="password" name="password"
                           autocomplete="current-password" required>
                    <button class="btn btn-outline-secondary" type="button" id="ver-password" aria-label="Mostrar contraseña">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" id="recordar" name="recordar" value="1">
                    <label class="form-check-label" for="recordar">Recordarme</label>
                </div>
                <a href="<?= base_url('recuperar') ?>" class="small">¿Olvidaste tu contraseña?</a>
            </div>

            <button class="btn btn-primary w-100" type="submit">
                <i class="bi bi-box-arrow-in-right"></i> Entrar
            </button>
        </form>
    </div>
</div>

<script>
document.getElementById('ver-password').addEventListener('click', function () {
    const campo = document.getElementById('password');
    const visible = campo.type === 'text';
    campo.type = visible ? 'password' : 'text';
    this.innerHTML = visible ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
});
</script>
