<?php
/**
 * @var string $nombre
 * @var string $enlace
 * @var int $minutos
 */
ob_start();
?>
<p style="margin:0 0 16px;">Hola, <strong><?= e($nombre) ?></strong>:</p>
<p style="margin:0 0 16px;">Recibimos una solicitud para restablecer la contraseña de tu cuenta. Para crear una nueva, pulsa el botón:</p>
<p style="margin:24px 0;text-align:center;">
    <a href="<?= e($enlace) ?>" style="display:inline-block;background:#0d6efd;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:8px;font-weight:600;">Restablecer contraseña</a>
</p>
<p style="margin:0 0 16px;">El enlace vence en <strong><?= (int) $minutos ?> minutos</strong> y solo se puede usar una vez.</p>
<p style="margin:0 0 16px;color:#6c757d;font-size:13px;">Si el botón no funciona, copia esta dirección en tu navegador:<br><a href="<?= e($enlace) ?>" style="color:#0d6efd;word-break:break-all;"><?= e($enlace) ?></a></p>
<p style="margin:0;color:#6c757d;font-size:13px;">Si tú no pediste este cambio, ignora este mensaje: tu contraseña actual sigue funcionando.</p>
<?php
$cuerpo = (string) ob_get_clean();
require __DIR__ . '/layout.php';
