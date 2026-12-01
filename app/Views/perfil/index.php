<?php /** @var \App\Models\Usuario $usuario */ ?>
<h1 class="h3 mb-4">Mi perfil</h1>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar avatar-lg"><?= e($usuario->iniciales()) ?></span>
                    <div>
                        <div class="fs-5 fw-semibold"><?= e($usuario->nombre) ?></div>
                        <div class="text-secondary"><?= e($usuario->correo) ?></div>
                    </div>
                </div>
                <dl class="row mb-0">
                    <dt class="col-5 text-secondary fw-normal">Rol</dt>
                    <dd class="col-7"><?= e($usuario->rolNombre) ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Último acceso</dt>
                    <dd class="col-7 mb-0"><?= $usuario->ultimoAcceso ? e(date('d/m/Y H:i', strtotime($usuario->ultimoAcceso))) : '—' ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-transparent fw-semibold">Cambiar contraseña</div>
            <div class="card-body">
                <form method="post" action="<?= base_url('perfil/password') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="password_actual" class="form-label">Contraseña actual</label>
                        <input type="password" class="form-control" id="password_actual" name="password_actual" autocomplete="current-password" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password_nueva" class="form-label">Nueva contraseña</label>
                            <input type="password" class="form-control" id="password_nueva" name="password_nueva" autocomplete="new-password"
                                   minlength="<?= \App\Helpers\PasswordHelper::MINIMO ?>" required aria-describedby="ayuda-password">
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmacion" class="form-label">Confirmar nueva contraseña</label>
                            <input type="password" class="form-control" id="password_confirmacion" name="password_confirmacion" autocomplete="new-password" required>
                        </div>
                    </div>
                    <p class="form-text" id="ayuda-password">
                        Mínimo <?= \App\Helpers\PasswordHelper::MINIMO ?> caracteres, con letras y números.
                        Al cambiarla se cerrarán las sesiones recordadas en otros equipos.
                    </p>
                    <button class="btn btn-primary"><i class="bi bi-key"></i> Guardar contraseña</button>
                </form>
            </div>
        </div>
    </div>
</div>
