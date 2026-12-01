-- =====================================================================
-- Datos iniciales obligatorios: roles, permisos, consecutivos y el
-- usuario Administrador.
-- Uso: mysql -u root sistema_inventario < database/seed.sql
--
-- Usuario inicial (CAMBIA la contraseña al entrar por primera vez):
--   correo:     admin@inventario.local
--   contraseña: Admin123*
-- =====================================================================

SET NAMES utf8mb4;

-- Roles ---------------------------------------------------------------
INSERT INTO roles (id, nombre, descripcion) VALUES
    (1, 'Administrador', 'Control total del sistema'),
    (2, 'Almacenista',   'Registra movimientos y consulta inventario'),
    (3, 'Consulta',      'Solo consulta y exporta reportes');

-- Permisos (modulo.accion) ------------------------------------------
INSERT INTO permisos (clave, modulo, descripcion) VALUES
    ('categorias.ver',            'categorias',  'Ver categorías'),
    ('categorias.crear',          'categorias',  'Crear categorías'),
    ('categorias.editar',         'categorias',  'Editar categorías'),
    ('categorias.eliminar',       'categorias',  'Desactivar categorías'),
    ('almacenes.ver',             'almacenes',   'Ver almacenes'),
    ('almacenes.crear',           'almacenes',   'Crear almacenes'),
    ('almacenes.editar',          'almacenes',   'Editar almacenes'),
    ('almacenes.eliminar',        'almacenes',   'Desactivar almacenes'),
    ('productos.ver',             'productos',   'Ver productos'),
    ('productos.crear',           'productos',   'Crear productos'),
    ('productos.editar',          'productos',   'Editar productos'),
    ('productos.eliminar',        'productos',   'Desactivar productos'),
    ('existencias.ver',           'existencias', 'Ver existencias'),
    ('movimientos.ver',           'movimientos', 'Ver movimientos'),
    ('movimientos.entrada',       'movimientos', 'Registrar entradas'),
    ('movimientos.salida',        'movimientos', 'Registrar salidas'),
    ('movimientos.transferencia', 'movimientos', 'Registrar transferencias'),
    ('movimientos.cancelar',      'movimientos', 'Cancelar movimientos'),
    ('reportes.exportar',         'reportes',    'Exportar reportes en Excel, PDF y CSV'),
    ('archivos.ver',              'archivos',    'Ver archivos del FTP'),
    ('archivos.subir',            'archivos',    'Subir archivos al FTP'),
    ('archivos.descargar',        'archivos',    'Descargar archivos del FTP'),
    ('archivos.eliminar',         'archivos',    'Eliminar archivos del FTP'),
    ('carpetas.crear',            'archivos',    'Crear carpetas en el FTP'),
    ('carpetas.eliminar',         'archivos',    'Eliminar carpetas del FTP'),
    ('usuarios.ver',              'usuarios',    'Ver usuarios'),
    ('usuarios.crear',            'usuarios',    'Crear usuarios'),
    ('usuarios.editar',           'usuarios',    'Editar usuarios'),
    ('usuarios.eliminar',         'usuarios',    'Desactivar usuarios'),
    ('roles.ver',                 'roles',       'Ver roles'),
    ('roles.crear',               'roles',       'Crear roles'),
    ('roles.editar',              'roles',       'Editar roles y sus permisos'),
    ('roles.eliminar',            'roles',       'Desactivar roles');

-- Administrador: todos los permisos.
INSERT INTO rol_permiso (rol_id, permiso_id)
SELECT 1, id FROM permisos;

-- Almacenista
INSERT INTO rol_permiso (rol_id, permiso_id)
SELECT 2, id FROM permisos WHERE clave IN (
    'categorias.ver', 'almacenes.ver',
    'productos.ver', 'productos.crear', 'productos.editar',
    'existencias.ver',
    'movimientos.ver', 'movimientos.entrada', 'movimientos.salida', 'movimientos.transferencia',
    'reportes.exportar',
    'archivos.ver', 'archivos.subir', 'archivos.descargar'
);

-- Consulta
INSERT INTO rol_permiso (rol_id, permiso_id)
SELECT 3, id FROM permisos WHERE clave IN (
    'categorias.ver', 'almacenes.ver', 'productos.ver',
    'existencias.ver', 'movimientos.ver', 'reportes.exportar'
);

-- Folios ---------------------------------------------------------------
INSERT INTO consecutivos (tipo, prefijo, ultimo) VALUES
    ('ENTRADA',       'ENT', 0),
    ('SALIDA',        'SAL', 0),
    ('TRANSFERENCIA', 'TRA', 0);

-- Usuario Administrador (contraseña inicial: Admin123*) ---------------
INSERT INTO usuarios (rol_id, nombre, correo, password_hash) VALUES
    (1, 'Administrador', 'admin@inventario.local',
     '$2y$12$f1FaMI8yW3mbzRXG.cuJJO6cmP0NAdd3Co6zOszAeyIyy09haqUny');
