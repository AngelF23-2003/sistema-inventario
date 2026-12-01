-- =====================================================================
-- Sistema de Inventario — estructura de la base de datos
-- Motor: MySQL 8 / MariaDB 10.6 o superior
-- Uso:   mysql -u root sistema_inventario < database/schema.sql
-- ATENCIÓN: borra y vuelve a crear todas las tablas.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS evidencias;
DROP TABLE IF EXISTS movimiento_detalle;
DROP TABLE IF EXISTS movimientos;
DROP TABLE IF EXISTS consecutivos;
DROP TABLE IF EXISTS existencias;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS almacenes;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS sesiones_recordadas;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS rol_permiso;
DROP TABLE IF EXISTS permisos;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Seguridad: roles, permisos y usuarios
-- ---------------------------------------------------------------------

CREATE TABLE roles (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(50)  NOT NULL,
    descripcion  VARCHAR(255) NULL,
    activo       TINYINT(1)   NOT NULL DEFAULT 1,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permisos (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave        VARCHAR(60)  NOT NULL COMMENT 'modulo.accion, p. ej. productos.crear',
    modulo       VARCHAR(30)  NOT NULL,
    descripcion  VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_permisos_clave (clave),
    KEY ix_permisos_modulo (modulo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rol_permiso (
    rol_id      INT UNSIGNED NOT NULL,
    permiso_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (rol_id, permiso_id),
    CONSTRAINT fk_rol_permiso_rol     FOREIGN KEY (rol_id)     REFERENCES roles (id)    ON DELETE CASCADE,
    CONSTRAINT fk_rol_permiso_permiso FOREIGN KEY (permiso_id) REFERENCES permisos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rol_id         INT UNSIGNED NOT NULL,
    nombre         VARCHAR(100) NOT NULL,
    correo         VARCHAR(150) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    activo         TINYINT(1)   NOT NULL DEFAULT 1,
    ultimo_acceso  DATETIME     NULL,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_correo (correo),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tokens para "olvidé mi contraseña" (se guarda el hash, nunca el token).
CREATE TABLE password_resets (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED NOT NULL,
    token_hash  CHAR(64)     NOT NULL COMMENT 'SHA-256 del token enviado por correo',
    expira_en   DATETIME     NOT NULL,
    usado_en    DATETIME     NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_resets_token (token_hash),
    CONSTRAINT fk_password_resets_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cookie "Recordarme": selector público + hash del validador.
CREATE TABLE sesiones_recordadas (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED NOT NULL,
    selector    CHAR(24)     NOT NULL,
    token_hash  CHAR(64)     NOT NULL,
    expira_en   DATETIME     NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sesiones_recordadas_selector (selector),
    CONSTRAINT fk_sesiones_recordadas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Catálogos
-- ---------------------------------------------------------------------

CREATE TABLE categorias (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(80)  NOT NULL,
    descripcion  VARCHAR(255) NULL,
    activo       TINYINT(1)   NOT NULL DEFAULT 1,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE almacenes (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo      VARCHAR(20)  NOT NULL,
    nombre      VARCHAR(100) NOT NULL,
    ubicacion   VARCHAR(255) NULL,
    activo      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_almacenes_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE productos (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    categoria_id   INT UNSIGNED  NOT NULL,
    sku            VARCHAR(40)   NOT NULL,
    nombre         VARCHAR(150)  NOT NULL,
    descripcion    TEXT          NULL,
    unidad_medida  VARCHAR(20)   NOT NULL DEFAULT 'PZA',
    costo          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    stock_minimo   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    activo         TINYINT(1)    NOT NULL DEFAULT 1,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_productos_sku (sku),
    KEY ix_productos_nombre (nombre),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id),
    CONSTRAINT ck_productos_costo  CHECK (costo >= 0),
    CONSTRAINT ck_productos_minimo CHECK (stock_minimo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Inventario
-- ---------------------------------------------------------------------

-- Cantidad actual de cada producto en cada almacén (RN-01: nunca negativa).
CREATE TABLE existencias (
    producto_id  INT UNSIGNED  NOT NULL,
    almacen_id   INT UNSIGNED  NOT NULL,
    cantidad     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    updated_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (producto_id, almacen_id),
    KEY ix_existencias_almacen (almacen_id),
    CONSTRAINT fk_existencias_producto FOREIGN KEY (producto_id) REFERENCES productos (id),
    CONSTRAINT fk_existencias_almacen  FOREIGN KEY (almacen_id)  REFERENCES almacenes (id),
    CONSTRAINT ck_existencias_cantidad CHECK (cantidad >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Último número usado por cada tipo de folio (RN-03).
CREATE TABLE consecutivos (
    tipo    ENUM('ENTRADA','SALIDA','TRANSFERENCIA') NOT NULL,
    prefijo CHAR(3)      NOT NULL,
    ultimo  INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimientos (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    folio               VARCHAR(20)  NOT NULL,
    tipo                ENUM('ENTRADA','SALIDA','TRANSFERENCIA') NOT NULL,
    almacen_origen_id   INT UNSIGNED NULL,
    almacen_destino_id  INT UNSIGNED NULL,
    usuario_id          INT UNSIGNED NOT NULL,
    fecha               DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    referencia          VARCHAR(100) NULL COMMENT 'Factura, orden de compra, etc.',
    observaciones       VARCHAR(500) NULL,
    estado              ENUM('APLICADO','CANCELADO') NOT NULL DEFAULT 'APLICADO',
    cancelado_por       INT UNSIGNED NULL,
    cancelado_en        DATETIME     NULL,
    created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_movimientos_folio (folio),
    KEY ix_movimientos_fecha (fecha),
    KEY ix_movimientos_tipo_estado (tipo, estado),
    CONSTRAINT fk_movimientos_origen     FOREIGN KEY (almacen_origen_id)  REFERENCES almacenes (id),
    CONSTRAINT fk_movimientos_destino    FOREIGN KEY (almacen_destino_id) REFERENCES almacenes (id),
    CONSTRAINT fk_movimientos_usuario    FOREIGN KEY (usuario_id)         REFERENCES usuarios (id),
    CONSTRAINT fk_movimientos_cancelador FOREIGN KEY (cancelado_por)      REFERENCES usuarios (id),
    -- RN-02: qué almacenes lleva cada tipo de movimiento.
    CONSTRAINT ck_movimientos_almacenes CHECK (
        (tipo = 'ENTRADA'       AND almacen_origen_id IS NULL     AND almacen_destino_id IS NOT NULL) OR
        (tipo = 'SALIDA'        AND almacen_origen_id IS NOT NULL AND almacen_destino_id IS NULL) OR
        (tipo = 'TRANSFERENCIA' AND almacen_origen_id IS NOT NULL AND almacen_destino_id IS NOT NULL
                                AND almacen_origen_id <> almacen_destino_id)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimiento_detalle (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    movimiento_id   INT UNSIGNED  NOT NULL,
    producto_id     INT UNSIGNED  NOT NULL,
    cantidad        DECIMAL(12,2) NOT NULL,
    costo_unitario  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    UNIQUE KEY uq_detalle_movimiento_producto (movimiento_id, producto_id),
    KEY ix_detalle_producto (producto_id),
    CONSTRAINT fk_detalle_movimiento FOREIGN KEY (movimiento_id) REFERENCES movimientos (id) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto   FOREIGN KEY (producto_id)   REFERENCES productos (id),
    CONSTRAINT ck_detalle_cantidad CHECK (cantidad > 0),
    CONSTRAINT ck_detalle_costo    CHECK (costo_unitario >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Archivos guardados en el servidor FTP.
CREATE TABLE evidencias (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    movimiento_id    INT UNSIGNED NULL,
    usuario_id       INT UNSIGNED NOT NULL,
    nombre_original  VARCHAR(255) NOT NULL,
    ruta_ftp         VARCHAR(500) NOT NULL,
    mime             VARCHAR(100) NULL,
    tamano           INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'bytes',
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_evidencias_movimiento (movimiento_id),
    CONSTRAINT fk_evidencias_movimiento FOREIGN KEY (movimiento_id) REFERENCES movimientos (id) ON DELETE SET NULL,
    CONSTRAINT fk_evidencias_usuario    FOREIGN KEY (usuario_id)    REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Vista de apoyo para reportes y alertas de stock mínimo
-- ---------------------------------------------------------------------

CREATE OR REPLACE VIEW vw_existencias AS
SELECT
    p.id            AS producto_id,
    p.sku,
    p.nombre        AS producto,
    c.nombre        AS categoria,
    a.id            AS almacen_id,
    a.codigo        AS almacen_codigo,
    a.nombre        AS almacen,
    e.cantidad,
    p.unidad_medida,
    p.stock_minimo,
    p.costo,
    e.cantidad * p.costo           AS valor,
    (e.cantidad < p.stock_minimo)  AS bajo_minimo
FROM existencias e
JOIN productos  p ON p.id = e.producto_id
JOIN categorias c ON c.id = p.categoria_id
JOIN almacenes  a ON a.id = e.almacen_id;
