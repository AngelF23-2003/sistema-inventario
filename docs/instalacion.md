# Instalar el sistema en otra computadora

Guía paso a paso para pasar el proyecto a otra computadora con Windows (por ejemplo, la laptop de la presentación). Sigue los pasos en orden; cada uno termina con una comprobación para saber que quedó bien antes de pasar al siguiente.

Tiempo aproximado: 45 minutos, casi todo en descargas. **Necesitas internet** para instalar.

## Lo que viaja por GitHub y lo que no

| Viaja con `git clone` | **No** viaja (hay que llevarlo o crearlo en cada computadora) |
|---|---|
| Todo el código | `vendor/`: se reinstala con `composer install` (lo hace el script) |
| Estructura de la base de datos (`database/schema.sql`) | `.env`: contraseñas de correo y FTP (cópialo en una USB, paso 4) |
| Datos iniciales y de ejemplo (`seed.sql`, `demo.sql`, `scripts/movimientos-demo.php`) | Los **datos** capturados en la base de datos (opcional, [apartado final](#llevar-los-datos-capturados)) |
| Documentación | Los archivos subidos al servidor FTP |

## Antes de empezar: en la computadora de escritorio

Copia a una USB el archivo `C:\xampp\htdocs\sistema-inventario\.env`. Tiene la contraseña de aplicación de Gmail y la del FTP, así que **no lo subas a GitHub ni lo mandes por correo**; bórralo de la USB al terminar.

> En el Explorador de Windows puede verse solo como `.env` o como un archivo "ENV". Si no lo ves, activa *Vista → Elementos ocultos*.

## 1. Instalar XAMPP

1. Descarga XAMPP para Windows con PHP 8.2 o superior desde https://www.apachefriends.org (en la de escritorio se usó la 8.5).
2. Instálalo en la carpeta que propone, `C:\xampp`. En los componentes deja marcados al menos **Apache, MySQL, PHP y phpMyAdmin**.
3. Si Windows pregunta por el Firewall para Apache o MySQL, elige **Permitir** (redes privadas).
4. Abre `C:\xampp\php\php.ini` con el Bloc de notas o VS Code, busca estas tres líneas y **quita el `;`** que tienen al inicio. Guarda el archivo.

   ```
   ;extension=gd      →  extension=gd
   ;extension=intl    →  extension=intl
   ;extension=zip     →  extension=zip
   ```

5. Abre el **XAMPP Control Panel** y pulsa **Start** en **Apache** y en **MySQL**.

**Comprobación:** ambos se ponen en verde y http://localhost abre la página de bienvenida de XAMPP.

## 2. Instalar Composer y Git

1. **Composer:** descarga `Composer-Setup.exe` de https://getcomposer.org/download. Cuando pregunte por PHP, elige `C:\xampp\php\php.exe`. No marques *Developer mode*.
2. **Git para Windows:** descarga de https://git-scm.com/download/win y acepta las opciones que propone.
3. **Cierra y vuelve a abrir PowerShell** para que reconozca los programas nuevos.

**Comprobación:** en PowerShell, estos dos comandos muestran un número de versión:

```powershell
composer --version
git --version
```

## 3. Descargar e instalar el proyecto

Con Apache y MySQL encendidos, ejecuta en PowerShell, una línea a la vez:

```powershell
cd C:\xampp\htdocs
git clone https://github.com/AngelF23-2003/sistema-inventario.git
cd sistema-inventario
powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -ConDemo
```

El script instala las librerías, crea el `.env` y la base de datos con los datos iniciales. Con `-ConDemo` agrega además los datos de ejemplo:

- 4 categorías, 3 almacenes (Central, Norte y Sur) y 9 productos;
- 11 movimientos repartidos en los 12 días anteriores a la instalación: 5 entradas, 4 salidas y 2 transferencias. Una de las entradas aparece **cancelada**, y 5 productos quedan **por debajo del mínimo** en algún almacén, para que se vean las alertas.

Los movimientos se registran con las mismas reglas que la pantalla: folios consecutivos y existencias que nunca quedan negativas. Quita `-ConDemo` si quieres empezar sin datos de ejemplo.

**Comprobación:** el script muestra los folios `ENT-000001` a `SAL-000004`, termina con `==> Listo`, y http://localhost/sistema-inventario muestra la pantalla de inicio de sesión.

## 4. Poner el `.env` con tus contraseñas

1. Copia el `.env` de la USB a `C:\xampp\htdocs\sistema-inventario` y acepta **reemplazar** el que creó el script.
2. Ábrelo y revisa:
   - `APP_URL=http://localhost/sistema-inventario`. Cámbialo solo si la carpeta tiene otro nombre.
   - `MAIL_…`: ya trae la cuenta de Gmail y su contraseña de aplicación. Funciona igual en cualquier computadora.
   - `FTP_USERNAME`, `FTP_PASSWORD` y `FTP_SSL=true`: deben coincidir con el usuario que crearás en el paso 5.

Si no tienes el `.env` de la otra computadora, llena a mano el que creó el script: la contraseña de aplicación de Gmail se genera en https://myaccount.google.com/apppasswords (16 letras, sin espacios).

## 5. Configurar FileZilla Server (módulo de archivos)

1. Descarga **FileZilla Server** de https://filezilla-project.org/download.php?type=server e instálalo con las opciones que propone. Durante la instalación pide una contraseña para la administración; anótala, porque la necesitarás en el punto 3.
2. Crea la carpeta `C:\ftp-inventario`.
3. Abre **Administer FileZilla Server** y conéctate: host `localhost`, puerto `14148` y la contraseña del punto 1.
4. Ve a **Server → Configure → Rights management → Users**, pulsa **Add** y escribe el **mismo nombre de usuario** que tiene `FTP_USERNAME` en el `.env` (en la de escritorio es `new user`).
5. En **Credentials** elige *Require a password to log in* y escribe la **misma contraseña** que `FTP_PASSWORD`.
6. En **Mount points**, pulsa **Add**:
   - *Virtual path*: `/`
   - *Native path*: `C:\ftp-inventario`
   - *Access*: **Read + Write**, y marca **Modify structure** (permite crear y borrar carpetas).
7. Pulsa **Apply** y luego **OK**.

FileZilla Server exige conexión cifrada (TLS) por defecto. Por eso el `.env` debe tener `FTP_SSL=true`.

**Comprobación:** en el sistema, entra a **Archivos** y crea una carpeta de prueba; debe aparecer dentro de `C:\ftp-inventario`.

## 6. Primer inicio de sesión

Si instalaste con el script (sin llevar datos), entra con:

- Correo: `admin@inventario.local`
- Contraseña: `Admin123*`

Después:

1. En **Administración → Usuarios**, edita al administrador y cambia su correo por el de Gmail. Así la recuperación de contraseña le llega a un buzón real.
2. Cambia la contraseña en **Mi perfil**.

Si llevaste tus datos (apartado final), entra con tu correo y tu contraseña de siempre.

## 7. Prueba general

Haz este recorrido para confirmar que todo funciona antes de la presentación:

1. Registra una **entrada** de productos y revisa que aumente la **existencia**.
2. Registra una **salida** y una **transferencia** entre almacenes.
3. Sube un PDF como **evidencia** de un movimiento y descárgalo.
4. Descarga un **reporte** en Excel, PDF y CSV.
5. Cierra sesión y usa **¿Olvidaste tu contraseña?**: el correo debe llegar a Gmail.
6. En **Preferencias y cookies**, cambia el tema y revisa las cookies.

## El día de la presentación

- Enciende **Apache** y **MySQL** en el XAMPP Control Panel. FileZilla Server arranca solo con Windows.
- **Conéctate a internet.** Los estilos de la página (Bootstrap) se cargan de internet, y el envío de correos usa Gmail. Sin internet, la página se ve sin diseño y los correos no salen.
- Abre http://localhost/sistema-inventario.

## Si algo falla

| Problema | Solución |
|---|---|
| Apache no arranca (*port 80 in use*) | Otro programa usa el puerto 80 (Skype, IIS u otro servidor). Ciérralo, o en XAMPP *Config → Apache (httpd.conf)* cambia `Listen 80` por `Listen 8080` y usa `http://localhost:8080/...` también en `APP_URL`. |
| MySQL no arranca (*port 3306 in use*) | Ya hay otro MySQL instalado en la laptop. Detén su servicio en *Servicios* de Windows o desinstálalo. |
| `composer` o `git` *no se reconoce como comando* | Cierra y abre PowerShell. Si sigue, reinicia la laptop. |
| Composer dice *requires ext-gd*, *ext-zip* o *ext-intl* | Falta quitar el `;` de esa línea en `php.ini` (paso 1.4). Guarda y vuelve a ejecutar el script. |
| El script dice *No hay conexión con MySQL* | Enciende MySQL en el XAMPP Control Panel. |
| *Error al conectar con la base de datos* en la página | MySQL está apagado o el `.env` tiene otro `DB_DATABASE`. |
| La página se ve sin diseño | No hay internet (ver *El día de la presentación*). |
| *Archivos* muestra un error de conexión o de inicio de sesión FTP | Revisa que `FTP_USERNAME` y `FTP_PASSWORD` coincidan con FileZilla y que `FTP_SSL=true`. |
| No llega el correo de recuperación | Revisa `MAIL_PASSWORD` (16 letras, sin espacios) y la carpeta de spam. Mientras tanto, con `MAIL_MAILER=log` los correos se guardan en `storage/logs/correos`. |
| Instalé sin `-ConDemo` y ahora quiero los datos de ejemplo | Reinstala con la fila siguiente. Si ya tienes los productos de ejemplo pero ningún movimiento, basta con `C:\xampp\php\php.exe scripts\movimientos-demo.php`. |
| Quiero empezar la base de datos de cero | `powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -ConDemo -Reinstalar` (**borra** todos los datos). |

## Llevar los datos capturados

Opcional: sirve para que la laptop tenga los mismos productos, movimientos y usuarios (incluida tu contraseña) que la computadora de escritorio.

En la computadora de origen, exporta la base de datos:

```powershell
cd C:\xampp\htdocs\sistema-inventario
C:\xampp\mysql\bin\mysqldump.exe -h 127.0.0.1 -u root --default-character-set=utf8mb4 --result-file=respaldo.sql sistema_inventario
```

Copia `respaldo.sql` a la carpeta `C:\xampp\htdocs\sistema-inventario` de la laptop. Ahí ejecuta el paso 3 **sin** `-ConDemo` y después importa el respaldo encima:

```powershell
cd C:\xampp\htdocs\sistema-inventario
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root --default-character-set=utf8mb4 sistema_inventario -e "source respaldo.sql"
```

Al terminar, borra `respaldo.sql` de las dos computadoras y de la USB: contiene los correos de los usuarios.

Las evidencias de los movimientos viven en el servidor FTP. Para llevarlas, copia también el contenido de `C:\ftp-inventario` a la misma carpeta de la laptop.

## Actualizar la laptop con los últimos cambios

```powershell
cd C:\xampp\htdocs\sistema-inventario
git pull
composer install
```
