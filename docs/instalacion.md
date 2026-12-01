# Instalar el sistema en otra computadora

Guía para pasar el proyecto a otra computadora con Windows (por ejemplo, la laptop de la presentación).

## Lo que viaja por GitHub y lo que no

| Viaja con `git clone` | **No** viaja (hay que crearlo en cada computadora) |
|---|---|
| Todo el código | `vendor/`: se reinstala con `composer install` |
| Estructura de la base de datos (`database/schema.sql`) | `.env`: contraseñas de correo y FTP |
| Datos iniciales y de ejemplo (`seed.sql`, `demo.sql`) | Los **datos** que capturaste en la base de datos (productos, movimientos…) |
| Documentación | Los archivos subidos al servidor FTP |

Si quieres llevarte también los datos que capturaste, consulta el apartado [Llevar los datos capturados](#llevar-los-datos-capturados).

## 1. Programas que hay que instalar

1. **XAMPP** con PHP 8.2 o superior: https://www.apachefriends.org (marca Apache, MySQL, PHP y phpMyAdmin).
2. **Composer**: https://getcomposer.org/download (durante la instalación elige `C:\xampp\php\php.exe`).
3. **Git para Windows**: https://git-scm.com/download/win
4. **FileZilla Server** (solo para la parte de FTP): https://filezilla-project.org/download.php?type=server

Después, en `C:\xampp\php\php.ini` quita el `;` del inicio de estas líneas y reinicia Apache:

```
extension=gd
extension=intl
extension=zip
```

## 2. Descargar e instalar el proyecto

Enciende **Apache** y **MySQL** en el XAMPP Control Panel y ejecuta en PowerShell:

```powershell
cd C:\xampp\htdocs
git clone https://github.com/AngelF23-2003/sistema-inventario.git
cd sistema-inventario
powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -ConDemo
```

El script instala las librerías, crea el `.env` y la base de datos con los datos iniciales. Quita `-ConDemo` si no quieres los productos de ejemplo.

## 3. Configurar `.env`

Abre `.env` y llena los datos de correo (`MAIL_…`) y del servidor FTP (`FTP_…`). Si la carpeta del proyecto no se llama `sistema-inventario`, cambia también `APP_URL`.

## 4. Configurar FileZilla Server

1. Abre **FileZilla Server Administration** y conéctate (host `localhost`, puerto `14148`).
2. En **Server → Configure → Users**, crea un usuario con contraseña.
3. En **Mount points**, asigna una carpeta, por ejemplo `C:\ftp-inventario` (créala antes), con permiso de lectura y escritura.
4. Pon ese usuario y contraseña en `FTP_USERNAME` y `FTP_PASSWORD` del `.env`.
5. FileZilla Server exige conexión cifrada (TLS) por defecto. Si al entrar a *Archivos* aparece un error de conexión, revisa que el `.env` tenga `FTP_SSL=true`.

## 5. Probar

Abre http://localhost/sistema-inventario. Usuario inicial: `admin@inventario.local` / `Admin123*` (cámbiala al entrar).

## Llevar los datos capturados

En la computadora de origen, exporta la base de datos:

```powershell
C:\xampp\mysql\bin\mysqldump.exe -h 127.0.0.1 -u root --default-character-set=utf8mb4 sistema_inventario > respaldo.sql
```

Copia `respaldo.sql` a la otra computadora (USB o nube) y ahí impórtalo en lugar de ejecutar los pasos de la base de datos:

```powershell
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS sistema_inventario CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
Get-Content respaldo.sql -Raw -Encoding UTF8 | C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root --default-character-set=utf8mb4 sistema_inventario
```

## Actualizar la laptop con los últimos cambios

```powershell
cd C:\xampp\htdocs\sistema-inventario
git pull
composer install
```
