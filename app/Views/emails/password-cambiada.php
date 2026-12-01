<?php
/**
 * Aviso de seguridad cuando la contraseña cambia.
 * @var string $nombre
 * @var string $fecha
 */
ob_start();
?>
<p style="margin:0 0 16px;">Hola, <strong><?= e($nombre) ?></strong>:</p>
<p style="margin:0 0 16px;">La contraseña de tu cuenta se cambió el <strong><?= e($fecha) ?></strong>.</p>
<p style="margin:0;color:#6c757d;font-size:13px;">Si no fuiste tú, avisa de inmediato al administrador del sistema.</p>
<?php
$cuerpo = (string) ob_get_clean();
require __DIR__ . '/layout.php';
