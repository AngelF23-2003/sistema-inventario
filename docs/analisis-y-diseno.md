# Análisis y diseño — Sistema de Inventario

## 1. Descripción general

Sistema web para administrar el inventario de una empresa con uno o varios almacenes. Registra los catálogos (productos, categorías y almacenes) y los movimientos que cambian las existencias: **entradas**, **salidas** y **transferencias** entre almacenes. El acceso está controlado por usuarios, roles y permisos.

**Arquitectura:** cliente-servidor con MVC en N-Capas.

| Capa | Responsabilidad | Carpeta |
|---|---|---|
| Presentación | Vistas HTML con Bootstrap y JavaScript (Fetch) | `app/Views`, `public/assets` |
| Control | Recibe la petición, valida y decide la respuesta | `app/Controllers`, `app/Middleware` |
| Negocio / Modelo | Entidades y reglas del negocio | `app/Models` |
| Acceso a datos | DAO con consultas SQL preparadas (PDO) | `app/DAO` |
| Datos | MySQL / MariaDB | `database/` |

```mermaid
flowchart LR
    N[Navegador<br/>Bootstrap + Fetch] -->|HTTP| R[public/index.php<br/>Router]
    R --> M[Middleware<br/>sesión y permisos]
    M --> C[Controlador]
    C --> MO[Modelo]
    C --> D[DAO]
    D -->|SQL preparado| BD[(MariaDB)]
    C --> V[Vista / JSON]
    C -.-> S[Servicios externos<br/>SMTP · FTP]
```

## 2. Actores

| Actor | Descripción |
|---|---|
| **Administrador** | Control total: catálogos, movimientos, usuarios, roles, archivos y reportes. |
| **Almacenista** | Registra entradas, salidas y transferencias; consulta catálogos y existencias; sube evidencias. |
| **Consulta** | Solo consulta existencias y movimientos y exporta reportes. |
| **Visitante** | Usuario sin sesión: solo puede iniciar sesión o recuperar su contraseña. |

Los roles se guardan en la base de datos, así que el Administrador puede crear roles nuevos y asignarles permisos.

## 3. Requisitos funcionales

### Autenticación y seguridad
| ID | Requisito |
|---|---|
| RF-01 | Iniciar sesión con correo y contraseña. |
| RF-02 | Opción "Recordarme" mediante una cookie segura que mantiene la sesión. |
| RF-03 | Cerrar sesión: destruye la sesión y elimina la cookie de "Recordarme". |
| RF-04 | Recuperar la contraseña: el usuario recibe por correo un enlace con un token que caduca en 60 minutos y solo se puede usar una vez. |
| RF-05 | Cambiar la contraseña desde el perfil, escribiendo la contraseña actual. |
| RF-06 | Bloquear el acceso a cualquier página o acción si el usuario no tiene el permiso correspondiente. |

### Cookies
| ID | Requisito |
|---|---|
| RF-07 | Establecer, leer, caducar y eliminar cookies desde una clase `Cookie`. Se usan para "Recordarme" y para preferencias de la interfaz (tema claro/oscuro y número de registros por página). |

### Roles y usuarios (CRUD)
| ID | Requisito |
|---|---|
| RF-08 | Crear, consultar, editar y desactivar roles. |
| RF-09 | Asignar y quitar permisos a un rol. |
| RF-10 | Crear, consultar, editar y desactivar usuarios, y asignarles un rol. |

### Catálogos (CRUD)
| ID | Requisito |
|---|---|
| RF-11 | Categorías: crear, consultar, editar y desactivar. |
| RF-12 | Almacenes: crear, consultar, editar y desactivar. |
| RF-13 | Productos: crear, consultar, editar y desactivar, con SKU único, categoría, unidad de medida, costo y stock mínimo. |
| RF-14 | Búsqueda, filtros y paginación de los listados cargados con Fetch, sin recargar la página. |

### Movimientos
| ID | Requisito |
|---|---|
| RF-15 | Registrar una **entrada** a un almacén con uno o varios productos: aumenta las existencias. |
| RF-16 | Registrar una **salida** de un almacén: disminuye las existencias. |
| RF-17 | Registrar una **transferencia** de un almacén a otro: disminuye en el origen y aumenta en el destino. |
| RF-18 | Consultar las existencias por producto y por almacén, y marcar los productos por debajo del stock mínimo. |
| RF-19 | Consultar el historial de movimientos con filtros por fecha, tipo, almacén y producto. |
| RF-20 | Cancelar un movimiento: revierte su efecto en las existencias y queda registrado como cancelado. |

### Archivos por FTP
| ID | Requisito |
|---|---|
| RF-21 | Subir, descargar y eliminar archivos de evidencia en el servidor FTP. |
| RF-22 | Crear y eliminar carpetas en el servidor FTP. |
| RF-23 | Asociar evidencias a un movimiento (por ejemplo, la foto de una factura). |

### Reportes
| ID | Requisito |
|---|---|
| RF-24 | Exportar existencias, movimientos y catálogo de productos en **Excel**, **PDF** y **CSV**, respetando los filtros aplicados en pantalla. |

## 4. Requisitos no funcionales

| ID | Requisito |
|---|---|
| RNF-01 | Contraseñas guardadas con `password_hash` (bcrypt); nunca en texto plano. |
| RNF-02 | Todas las consultas a la base de datos son preparadas (protección contra inyección SQL). |
| RNF-03 | Todo texto que se muestra en pantalla se escapa (protección contra XSS). |
| RNF-04 | Los formularios llevan un token CSRF. |
| RNF-05 | Las cookies de sesión son `HttpOnly` y `SameSite=Lax`; también `Secure` cuando el sitio usa HTTPS. |
| RNF-06 | Interfaz responsiva: se usa en computadora, tableta y celular. |
| RNF-07 | Las credenciales (base de datos, correo, FTP) viven en `.env`, que no se sube a GitHub. |
| RNF-08 | Cada movimiento se guarda en una transacción: si algo falla, no cambia ninguna existencia. |
| RNF-09 | Cada push y pull request pasa por la verificación automática de GitHub Actions. |

## 5. Reglas de negocio

| ID | Regla |
|---|---|
| RN-01 | Las existencias nunca pueden quedar negativas: una salida o transferencia se rechaza si no hay suficiente cantidad. |
| RN-02 | Una entrada solo tiene almacén **destino**; una salida solo tiene almacén **origen**; una transferencia tiene ambos y deben ser distintos. |
| RN-03 | Cada movimiento lleva un folio único: `ENT-000001`, `SAL-000001`, `TRA-000001`. |
| RN-04 | Los movimientos no se editan ni se borran; solo se cancelan (RF-20). Así queda el historial completo. |
| RN-05 | Los catálogos y usuarios no se borran si tienen historial; se **desactivan**. |
| RN-06 | Un producto, almacén o categoría desactivado no aparece al registrar movimientos nuevos. |
| RN-07 | Un usuario desactivado no puede iniciar sesión. |
| RN-08 | No se puede desactivar el último usuario con rol de Administrador. |
| RN-09 | Para evitar que dos movimientos simultáneos lean la misma existencia, las filas de `existencias` se bloquean (`SELECT … FOR UPDATE`) durante la transacción. |

## 6. Matriz de roles y permisos

Los permisos tienen la forma `modulo.accion`. ✅ = permiso asignado en los datos iniciales.

| Permiso | Administrador | Almacenista | Consulta |
|---|:-:|:-:|:-:|
| `categorias.ver` | ✅ | ✅ | ✅ |
| `categorias.crear` / `editar` / `eliminar` | ✅ | | |
| `almacenes.ver` | ✅ | ✅ | ✅ |
| `almacenes.crear` / `editar` / `eliminar` | ✅ | | |
| `productos.ver` | ✅ | ✅ | ✅ |
| `productos.crear` / `editar` | ✅ | ✅ | |
| `productos.eliminar` | ✅ | | |
| `existencias.ver` | ✅ | ✅ | ✅ |
| `movimientos.ver` | ✅ | ✅ | ✅ |
| `movimientos.entrada` / `salida` / `transferencia` | ✅ | ✅ | |
| `movimientos.cancelar` | ✅ | | |
| `reportes.exportar` | ✅ | ✅ | ✅ |
| `archivos.ver` / `subir` / `descargar` | ✅ | ✅ | |
| `archivos.eliminar`, `carpetas.crear` / `eliminar` | ✅ | | |
| `usuarios.ver` / `crear` / `editar` / `eliminar` | ✅ | | |
| `roles.ver` / `crear` / `editar` / `eliminar` | ✅ | | |

## 7. Casos de uso

```mermaid
flowchart LR
    A([Administrador])
    W([Almacenista])
    Q([Consulta])

    subgraph Sistema de Inventario
        UC1[Iniciar / cerrar sesión]
        UC2[Recuperar y cambiar contraseña]
        UC3[Administrar catálogos]
        UC4[Registrar entradas, salidas y transferencias]
        UC5[Cancelar movimiento]
        UC6[Consultar existencias y movimientos]
        UC7[Exportar reportes Excel / PDF / CSV]
        UC8[Administrar archivos y carpetas FTP]
        UC9[Administrar usuarios y roles]
    end

    A --- UC1 & UC2 & UC3 & UC4 & UC5 & UC6 & UC7 & UC8 & UC9
    W --- UC1 & UC2 & UC4 & UC6 & UC7 & UC8
    Q --- UC1 & UC2 & UC6 & UC7
```

## 8. Modelo entidad-relación

```mermaid
erDiagram
    ROLES ||--o{ USUARIOS : "tiene"
    ROLES ||--o{ ROL_PERMISO : "recibe"
    PERMISOS ||--o{ ROL_PERMISO : "se asigna"
    USUARIOS ||--o{ PASSWORD_RESETS : "solicita"
    USUARIOS ||--o{ SESIONES_RECORDADAS : "mantiene"
    USUARIOS ||--o{ MOVIMIENTOS : "registra"
    USUARIOS ||--o{ EVIDENCIAS : "sube"
    CATEGORIAS ||--o{ PRODUCTOS : "agrupa"
    PRODUCTOS ||--o{ EXISTENCIAS : "tiene"
    ALMACENES ||--o{ EXISTENCIAS : "guarda"
    ALMACENES ||--o{ MOVIMIENTOS : "origen"
    ALMACENES ||--o{ MOVIMIENTOS : "destino"
    MOVIMIENTOS ||--|{ MOVIMIENTO_DETALLE : "contiene"
    PRODUCTOS ||--o{ MOVIMIENTO_DETALLE : "aparece en"
    MOVIMIENTOS ||--o{ EVIDENCIAS : "respalda"

    ROLES {
        int id PK
        varchar nombre UK
        varchar descripcion
        bool activo
    }
    PERMISOS {
        int id PK
        varchar clave UK
        varchar modulo
        varchar descripcion
    }
    ROL_PERMISO {
        int rol_id PK, FK
        int permiso_id PK, FK
    }
    USUARIOS {
        int id PK
        int rol_id FK
        varchar nombre
        varchar correo UK
        varchar password_hash
        bool activo
        datetime ultimo_acceso
    }
    PASSWORD_RESETS {
        int id PK
        int usuario_id FK
        char token_hash UK
        datetime expira_en
        datetime usado_en
    }
    SESIONES_RECORDADAS {
        int id PK
        int usuario_id FK
        char selector UK
        char token_hash
        datetime expira_en
    }
    CATEGORIAS {
        int id PK
        varchar nombre UK
        varchar descripcion
        bool activo
    }
    ALMACENES {
        int id PK
        varchar codigo UK
        varchar nombre
        varchar ubicacion
        bool activo
    }
    PRODUCTOS {
        int id PK
        int categoria_id FK
        varchar sku UK
        varchar nombre
        varchar unidad_medida
        decimal costo
        decimal stock_minimo
        bool activo
    }
    EXISTENCIAS {
        int producto_id PK, FK
        int almacen_id PK, FK
        decimal cantidad
    }
    MOVIMIENTOS {
        int id PK
        varchar folio UK
        enum tipo
        int almacen_origen_id FK
        int almacen_destino_id FK
        int usuario_id FK
        datetime fecha
        varchar referencia
        enum estado
    }
    MOVIMIENTO_DETALLE {
        int id PK
        int movimiento_id FK
        int producto_id FK
        decimal cantidad
        decimal costo_unitario
    }
    EVIDENCIAS {
        int id PK
        int movimiento_id FK
        int usuario_id FK
        varchar nombre_original
        varchar ruta_ftp
        int tamano
    }
```

Además existen:
- `consecutivos`: guarda el último número de folio de cada tipo de movimiento (RN-03).
- `vw_existencias`: vista que une existencias, productos, categorías y almacenes, y marca los productos bajo el stock mínimo. Se usa en reportes.

El script completo está en [`database/schema.sql`](../database/schema.sql) y los datos iniciales en [`database/seed.sql`](../database/seed.sql).

## 9. Diagrama de clases (capas principales)

```mermaid
classDiagram
    class Router {
        +get(path, action)
        +post(path, action)
        +dispatch(method, uri)
    }
    class Controller {
        +view(view, data)
        #json(data, status)
        #redirect(path)
    }
    class Database {
        +connection()$ PDO
    }
    class BaseDAO {
        #PDO db
        +find(id)
        +all(filters)
    }
    class ProductoDAO
    class MovimientoDAO {
        +registrar(Movimiento)
        +cancelar(id)
    }
    class Producto
    class Movimiento
    class AuthMiddleware {
        +handle(permiso)
    }
    class Session
    class Cookie {
        +set(name, value, minutes)
        +get(name)
        +expire(name)
        +delete(name)
    }
    class MailHelper
    class FtpHelper
    class ReportHelper

    Controller <|-- ProductoController
    Controller <|-- MovimientoController
    BaseDAO <|-- ProductoDAO
    BaseDAO <|-- MovimientoDAO
    BaseDAO --> Database
    ProductoController --> ProductoDAO
    MovimientoController --> MovimientoDAO
    ProductoDAO --> Producto
    MovimientoDAO --> Movimiento
    Router --> AuthMiddleware
    AuthMiddleware --> Session
    AuthMiddleware --> Cookie
```

## 10. Flujo de un movimiento (transferencia)

```mermaid
sequenceDiagram
    actor U as Almacenista
    participant JS as Navegador (Fetch)
    participant C as MovimientoController
    participant D as MovimientoDAO
    participant BD as MariaDB

    U->>JS: Llena el formulario y pulsa Guardar
    JS->>C: POST /movimientos (JSON + token CSRF)
    C->>C: Valida sesión, permiso y datos
    C->>D: registrar(movimiento)
    D->>BD: BEGIN
    D->>BD: SELECT cantidad … FOR UPDATE (origen)
    alt Existencia suficiente
        D->>BD: INSERT movimiento y detalle
        D->>BD: UPDATE existencias (resta en origen, suma en destino)
        D->>BD: COMMIT
        C-->>JS: 201 { folio }
        JS-->>U: Mensaje de éxito
    else Existencia insuficiente
        D->>BD: ROLLBACK
        C-->>JS: 422 { error }
        JS-->>U: Muestra el error
    end
```

## 11. Plan de trabajo (issues y ramas)

Cada módulo se trabaja en su propia rama `feature/…`, se une a `develop` con un pull request y, al final, `develop` se une a `main`.

| # | Issue | Rama | Requisitos |
|---|---|---|---|
| 1 | Análisis y diseño (este documento y la base de datos) | `feature/analisis-diseno` | — |
| 2 | Autenticación, sesiones, cookies y permisos | `feature/autenticacion` | RF-01 a RF-03, RF-05 a RF-07 |
| 3 | Recuperación y cambio de contraseña por correo | `feature/recuperar-contrasena` | RF-04 |
| 4 | CRUD de categorías, almacenes y productos | `feature/catalogos` | RF-11 a RF-14 |
| 5 | Movimientos y existencias | `feature/movimientos` | RF-15 a RF-20 |
| 6 | CRUD de roles y usuarios | `feature/usuarios-roles` | RF-08 a RF-10 |
| 7 | Reportes Excel, PDF y CSV | `feature/reportes` | RF-24 |
| 8 | Archivos y carpetas por FTP | `feature/ftp` | RF-21 a RF-23 |
| 9 | Publicación en el servidor web | `feature/despliegue` | RNF-09 |

Además de las capas de la sección 1, la lógica de negocio que involucra varias tablas vive en `app/Services`
(`MovimientoService` aplica RN-01 a RN-04 y RN-09; `ReporteService` define los reportes).
