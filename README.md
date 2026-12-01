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

## Instalación local (XAMPP)

1. Clonar el repositorio dentro de `C:\xampp\htdocs\`.
2. Ejecutar `composer install`.
3. Copiar `.env.example` como `.env` y llenar los valores.
4. Crear la base de datos `sistema_inventario` e importar `database/schema.sql`.
5. Abrir http://localhost/sistema-inventario

## Flujo de trabajo en Git

- `main`: versión estable, solo recibe cambios por pull request.
- `develop`: integración de funcionalidades.
- `feature/<nombre>`: una rama por funcionalidad, se une a `develop` con pull request.
- Cada pull request ejecuta la verificación automática (GitHub Actions).
