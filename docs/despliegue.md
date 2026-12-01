# Publicar el sistema en un servidor web

Guía para subir el sistema a un hosting con PHP y MySQL, de modo que funcione desde internet.

## 1. Requisitos del hosting

| Requisito | Para qué |
|---|---|
| PHP 8.2 o superior | El sistema usa funciones modernas de PHP |
| Extensiones `pdo_mysql`, `mbstring`, `gd`, `zip`, `intl`, `ftp`, `fileinfo`, `openssl` | Base de datos, reportes, archivos y correo |
| MySQL 8 o MariaDB 10.6+ | Base de datos |
| Acceso FTP | Para subir el sistema y para el módulo de archivos |
| `mod_rewrite` y archivos `.htaccess` | Las direcciones amigables (`/productos`, `/movimientos`…) |
| Salida a SMTP (puerto 587) | Correos de recuperación de contraseña |

Antes de elegir un hosting gratuito, revisa en su documentación que permita conexiones SMTP y FTP salientes; algunos las bloquean. Si bloquea el SMTP, usa `MAIL_MAILER=log` para la demostración.

## 2. Preparar el paquete

En tu computadora, dentro de la carpeta del proyecto:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\empaquetar.ps1
```

Se crea `dist\sistema-inventario-AAAAMMDD-HHMM.zip`, con las librerías incluidas y sin `.env` ni `.git`.

## 3. Crear la base de datos en el hosting

1. En el panel del hosting crea una base de datos y un usuario (anota el nombre del servidor, la base, el usuario y la contraseña).
2. Abre **phpMyAdmin** del hosting, selecciona la base y en **Importar** sube, en este orden:
   1. `database/schema.sql`
   2. `database/seed.sql`
   3. `database/demo.sql` (opcional, datos de ejemplo)

## 4. Subir los archivos

1. Abre **FileZilla Client** y conéctate con los datos FTP del hosting.
2. Descomprime el `.zip` en tu computadora y sube **todo su contenido** a la carpeta pública del hosting (normalmente `htdocs` o `public_html`).
   - Si el sistema queda en la raíz del dominio, `APP_URL` será `https://tudominio.com`.
   - Si queda en una subcarpeta, `APP_URL` será `https://tudominio.com/subcarpeta`.
3. El archivo `.htaccess` de la raíz manda todo a `public/`, así que `app/`, `vendor/` y `.env` no se pueden abrir desde el navegador.

## 5. Configurar `.env` en el servidor

Crea un archivo `.env` en la raíz del sistema en el hosting (puedes copiar `.env.example`) con:

```
APP_URL=https://tudominio.com
APP_DEBUG=false
DB_HOST=…        (servidor MySQL que da el hosting)
DB_DATABASE=…
DB_USERNAME=…
DB_PASSWORD=…
MAIL_…           (los mismos datos de Gmail que usas en local)
FTP_HOST=…       (servidor FTP del hosting)
FTP_USERNAME=…
FTP_PASSWORD=…
FTP_ROOT=/evidencias-inventario   (una carpeta FUERA de la carpeta pública, si el hosting lo permite)
```

**Importante:** `APP_DEBUG=false` en producción para no mostrar detalles de errores a los visitantes.

## 6. Probar

1. Abre `APP_URL` en el navegador e inicia sesión con el administrador (`admin@inventario.local` / `Admin123*`).
2. **Cambia la contraseña del administrador de inmediato** desde *Mi perfil*.
3. Revisa: catálogos, un movimiento de prueba, un reporte, subir un archivo y "¿Olvidaste tu contraseña?".

## 7. Actualizar después de cambios

1. Fusiona los cambios en `main` en GitHub (con pull request y verificación en verde).
2. En tu computadora: `git pull` y vuelve a ejecutar `scripts\empaquetar.ps1`.
3. Sube por FTP solo las carpetas que cambiaron (`app`, `config`, `public`, `vendor`). No sobrescribas el `.env` del servidor.
4. Si hubo cambios en la base de datos, aplícalos en phpMyAdmin.
