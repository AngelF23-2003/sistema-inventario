<?php

declare(strict_types=1);

namespace App\Helpers;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envío de correos con PHPMailer.
 *
 * MAIL_MAILER=smtp  envía por el servidor SMTP del .env (p. ej. Gmail).
 * MAIL_MAILER=log   no envía nada: guarda el correo como archivo .html en
 *                   storage/logs/correos (útil para pruebas o sin internet).
 */
final class MailHelper
{
    /**
     * @param string $vista Plantilla dentro de app/Views/emails (sin .php).
     * @throws \RuntimeException si el correo no se pudo enviar.
     */
    public static function enviar(string $para, string $nombre, string $asunto, string $vista, array $datos = []): void
    {
        $html = self::render($vista, $datos + ['asunto' => $asunto]);
        $texto = self::textoPlano($html);

        if (env('MAIL_MAILER', 'smtp') === 'log') {
            self::guardarEnArchivo($para, $asunto, $html);
            return;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->setLanguage('es');
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->isSMTP();
            $mail->Host = (string) env('MAIL_HOST', 'smtp.gmail.com');
            $mail->Port = (int) env('MAIL_PORT', 587);
            $mail->SMTPAuth = true;
            $mail->Username = (string) env('MAIL_USERNAME', '');
            $mail->Password = (string) env('MAIL_PASSWORD', '');
            $mail->SMTPSecure = $mail->Port === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Timeout = 15;

            $mail->setFrom(
                (string) env('MAIL_FROM_ADDRESS', $mail->Username),
                (string) env('MAIL_FROM_NAME', (string) env('APP_NAME', 'Sistema de Inventario'))
            );
            $mail->addAddress($para, $nombre);
            $mail->isHTML(true);
            $mail->Subject = $asunto;
            $mail->Body = $html;
            $mail->AltBody = $texto;

            $mail->send();
        } catch (MailException $e) {
            error_log('Error al enviar correo: ' . $mail->ErrorInfo);
            throw new \RuntimeException('No se pudo enviar el correo: ' . $mail->ErrorInfo, 0, $e);
        }
    }

    private static function render(string $vista, array $datos): string
    {
        $archivo = dirname(__DIR__) . '/Views/emails/' . $vista . '.php';
        extract($datos, EXTR_SKIP);
        ob_start();
        require $archivo;
        return (string) ob_get_clean();
    }

    private static function textoPlano(string $html): string
    {
        $html = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2: $1', $html) ?? $html;
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        return trim((string) preg_replace("/\n\s*\n+/", "\n\n", $texto));
    }

    private static function guardarEnArchivo(string $para, string $asunto, string $html): void
    {
        $carpeta = BASE_PATH . '/storage/logs/correos';
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0775, true);
        }
        $archivo = $carpeta . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.html';
        $cabecera = '<!-- Para: ' . htmlspecialchars($para) . ' | Asunto: ' . htmlspecialchars($asunto) . " -->\n";
        file_put_contents($archivo, $cabecera . $html);
    }
}
