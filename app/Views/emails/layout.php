<?php
/**
 * Marco común de los correos. Usa tablas y estilos en línea porque
 * muchos clientes de correo (Gmail, Outlook) ignoran el CSS externo.
 * @var string $asunto
 * @var string $cuerpo HTML del contenido.
 */
$app = e((string) env('APP_NAME', 'Sistema de Inventario'));
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($asunto) ?></title></head>
<body style="margin:0;padding:0;background:#f1f3f5;font-family:Segoe UI,Arial,sans-serif;color:#212529;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f3f5;padding:24px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr><td style="background:#0d6efd;color:#ffffff;padding:20px 28px;font-size:18px;font-weight:600;">&#128230; <?= $app ?></td></tr>
            <tr><td style="padding:28px;font-size:15px;line-height:1.6;"><?= $cuerpo ?></td></tr>
            <tr><td style="padding:16px 28px;background:#f8f9fa;color:#6c757d;font-size:12px;">
                Este es un mensaje automático de <?= $app ?>. No respondas a este correo.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
