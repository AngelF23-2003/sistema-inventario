# Sistema de Inventario

Sistema web de gestión de inventario y movimientos operativos (entradas, salidas y transferencias) con arquitectura cliente-servidor MVC / N-Capas.

## Tecnologías

- PHP 8.2+ con POO, enrutamiento, DAO y consultas preparadas (PDO)
- MySQL / MariaDB
- Bootstrap 5 y Fetch API
- PHPMailer (correo), PhpSpreadsheet (Excel), Dompdf (PDF), phpdotenv (variables de entorno)

## Estructura

```
app/
  Core/         Router, Controller base y conexión a la base de datos
  Controllers/  Reciben la petición y deciden qué responder
  Models/       Clases de las entidades (Producto, Usuario, ...)
  DAO/          Acceso a datos con consultas SQL preparadas
  Helpers/      Funciones de apoyo
  Middleware/   Autenticación y permisos
  Views/        Plantillas HTML
config/         Rutas y configuración
database/       Script SQL de la base de datos
docs/           Análisis y diseño
public/         Único punto de entrada (index.php) y archivos estáticos
storage/        Logs y archivos temporales
```

## Documentación

- [Análisis y diseño](docs/analisis-y-diseno.md): requisitos, roles y permisos, modelo entidad-relación y diagramas.
- [Instalar en otra computadora](docs/instalacion.md)

## Instalación rápida (XAMPP)

Con Apache y MySQL encendidos:

```powershell
cd C:\xampp\htdocs
git clone https://github.com/AngelF23-2003/sistema-inventario.git
cd sistema-inventario
powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -ConDemo
```

Después abre http://localhost/sistema-inventario. Usuario inicial: `admin@inventario.local` / `Admin123*` (cámbiala al entrar).

## Flujo de trabajo en Git

- `main`: versión estable, solo recibe cambios por pull request.
- `develop`: integración de funcionalidades.
- `feature/<nombre>`: una rama por funcionalidad, se une a `develop` con pull request.
- Cada pull request ejecuta la verificación automática (GitHub Actions).
