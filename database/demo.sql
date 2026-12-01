-- =====================================================================
-- Datos de ejemplo (opcional) para probar y presentar el sistema.
-- Las existencias se generan después registrando entradas en el sistema.
-- Uso: mysql -u root sistema_inventario < database/demo.sql
-- =====================================================================

SET NAMES utf8mb4;

INSERT INTO categorias (nombre, descripcion) VALUES
    ('Papelería',   'Hojas, cuadernos, plumas y artículos de oficina'),
    ('Limpieza',    'Productos de limpieza e higiene'),
    ('Electrónica', 'Accesorios y equipo electrónico'),
    ('Herramientas','Herramientas manuales y de taller');

INSERT INTO almacenes (codigo, nombre, ubicacion) VALUES
    ('ALM-CEN', 'Almacén Central',  'Edificio principal, planta baja'),
    ('ALM-NOR', 'Almacén Norte',    'Sucursal norte'),
    ('ALM-SUR', 'Almacén Sur',      'Sucursal sur');

INSERT INTO productos (categoria_id, sku, nombre, unidad_medida, costo, stock_minimo)
SELECT c.id, p.sku, p.nombre, p.unidad, p.costo, p.minimo
FROM (
    SELECT 'Papelería'    AS categoria, 'PAP-001' AS sku, 'Hojas blancas tamaño carta (paquete 500)' AS nombre, 'PAQ' AS unidad,  95.00 AS costo, 10 AS minimo UNION ALL
    SELECT 'Papelería',    'PAP-002', 'Pluma tinta azul',                    'PZA',   6.50, 50 UNION ALL
    SELECT 'Papelería',    'PAP-003', 'Cuaderno profesional 100 hojas',      'PZA',  38.00, 20 UNION ALL
    SELECT 'Limpieza',     'LIM-001', 'Cloro 1 litro',                       'PZA',  22.00, 15 UNION ALL
    SELECT 'Limpieza',     'LIM-002', 'Jabón líquido para manos 500 ml',     'PZA',  35.00, 10 UNION ALL
    SELECT 'Electrónica',  'ELE-001', 'Mouse inalámbrico',                   'PZA', 180.00,  5 UNION ALL
    SELECT 'Electrónica',  'ELE-002', 'Cable HDMI 2 metros',                 'PZA',  95.00,  8 UNION ALL
    SELECT 'Herramientas', 'HER-001', 'Desarmador de cruz',                  'PZA',  45.00,  6 UNION ALL
    SELECT 'Herramientas', 'HER-002', 'Cinta métrica 5 metros',              'PZA',  70.00,  4
) AS p
JOIN categorias c ON c.nombre = p.categoria;
