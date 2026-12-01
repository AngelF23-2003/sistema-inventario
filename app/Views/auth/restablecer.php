<?php use App\Helpers\PasswordHelper; ?>
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h2 class="h5 mb-1">Crea tu nueva contraseña</h2>
        <p class="text-secondary small mb-4">
            Mínimo <?= PasswordHelper::MINIMO ?> caracteres, con letras y números.
        </p>

        <form method="post" action="<?= base_url('restablecer/' . e($token)) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="password_nueva" class="form-label">Nueva contraseña</label>
                <input type="password" class="form-control" id="password_nueva" name="password_nueva"
                       autocomplete="new-password" minlength="<?= PasswordHelper::MINIMO ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label for="password_confirmacion" class="form-label">Confirmar contraseña</label>
                <input type="password" class="form-control" id="password_confirmacion" name="password_confirmacion"
                       autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">
                <i class="bi bi-key"></i> Guardar contraseña
            </button>
        </form>
    </div>
</div>
