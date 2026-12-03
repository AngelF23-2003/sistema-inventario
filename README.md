# Sistema de Inventario

Sistema web de gestión de inventario y movimientos operativos (entradas, salidas y transferencias) con arquitectura cliente-servidor MVC / N-Capas.

## Funcionalidades

| Módulo | Qué hace |
|---|---|
| **Autenticación** | Inicio de sesión, "Recordarme" con token rotativo, cierre por inactividad, bloqueo tras intentos fallidos, protección CSRF |
| **Contraseñas** | Cambio desde el perfil y recuperación por correo con enlace de un solo uso (PHPMailer) |
| **Cookies** | Establecer, leer, caducar y eliminar; preferencias de tema y paginación |
| **Usuarios y roles** | CRUD de usuarios y roles, permisos por módulo y acción (`productos.crear`, `movimientos.cancelar`…) |
| **Catálogos** | Productos, categorías y almacenes con búsqueda, filtros y paginación por Fetch |
| **Movimientos** | Entradas, salidas y transferencias con control de existencias, folios, transacciones y cancelación |
| **Existencias** | Consulta por producto y almacén, valor del inventario y alertas de stock mínimo |
| **Archivos FTP** | Subir, descargar y eliminar archivos; crear y eliminar carpetas; evidencias por movimiento |
| **Reportes** | Existencias, movimientos y productos en Excel, PDF y CSV con los filtros de pantalla |

## Tecnologías

- PHP 8.2+ con POO, enrutador propio, middleware, DAO con consultas preparadas (PDO) y capa de servicios
- MySQL / MariaDB
- Bootstrap 5, Bootstrap Icons y Fetch API
- PHPMailer (correo), PhpSpreadsheet (Excel), Dompdf (PDF), phpdotenv (variables de entorno)
- GitHub Actions (verificación de sintaxis, dependencias y scripts de base de datos)

## Estructura

```
app/
  Core/         Router, Controller base, Request/Response, Session, Cookie, Csrf, Auth, Database
  Controllers/  Reciben la petición y deciden qué responder
  Middleware/   auth, guest y can:<permiso>
  Services/     Reglas de negocio (movimientos, reportes)
  Models/       Entidades (Producto, Movimiento, Usuario, Rol…)
  DAO/          Acceso a datos con consultas SQL preparadas
  Helpers/      Validator, MailHelper, FtpCliente, Exportador…
  Views/        Plantillas HTML
config/         Rutas y menú
database/       schema.sql, seed.sql y demo.sql
docs/           Análisis y diseño, instalación y publicación
public/         Único punto de entrada (index.php) y archivos estáticos
scripts/        instalar.ps1, movimientos-demo.php y empaquetar.ps1
storage/        Logs y archivos temporales
```

## Documentación

- [Análisis y diseño](docs/analisis-y-diseno.md): requisitos, permisos, modelo entidad-relación y diagramas.
- [Instalar en otra computadora](docs/instalacion.md)
- [Publicar en un servidor web](docs/despliegue.md)

## Instalación rápida (XAMPP)

Con Apache y MySQL encendidos:

```powershell
cd C:\xampp\htdocs
git clone https://github.com/AngelF23-2003/sistema-inventario.git
cd sistema-inventario
powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -ConDemo
```

`-ConDemo` agrega categorías, almacenes, productos y 11 movimientos de ejemplo. Después abre http://localhost/sistema-inventario. Usuario inicial: `admin@inventario.local` / `Admin123*` (cámbiala al entrar).

## Flujo de trabajo en Git

- `main`: versión estable, solo recibe cambios por pull request.
- `develop`: integración de funcionalidades.
- `feature/<nombre>`: una rama por funcionalidad, se une a `develop` con pull request.
- Cada push y pull request ejecuta la verificación automática (GitHub Actions).
