<?php

declare(strict_types=1);

/**
 * Menú principal. Cada opción se muestra solo si el usuario tiene el permiso.
 * 'listo' => false marca los módulos que todavía no se construyen.
 */
return [
    ['titulo' => 'Panel', 'icono' => 'speedometer2', 'ruta' => '/', 'permiso' => null, 'listo' => true],
    [
        'titulo' => 'Inventario',
        'icono' => 'box-seam',
        'hijos' => [
            ['titulo' => 'Productos',   'ruta' => '/productos',   'permiso' => 'productos.ver',   'listo' => false],
            ['titulo' => 'Categorías',  'ruta' => '/categorias',  'permiso' => 'categorias.ver',  'listo' => false],
            ['titulo' => 'Almacenes',   'ruta' => '/almacenes',   'permiso' => 'almacenes.ver',   'listo' => false],
            ['titulo' => 'Existencias', 'ruta' => '/existencias', 'permiso' => 'existencias.ver', 'listo' => false],
        ],
    ],
    ['titulo' => 'Movimientos', 'icono' => 'arrow-left-right', 'ruta' => '/movimientos', 'permiso' => 'movimientos.ver', 'listo' => false],
    ['titulo' => 'Reportes', 'icono' => 'file-earmark-bar-graph', 'ruta' => '/reportes', 'permiso' => 'reportes.exportar', 'listo' => false],
    ['titulo' => 'Archivos', 'icono' => 'folder2-open', 'ruta' => '/archivos', 'permiso' => 'archivos.ver', 'listo' => false],
    [
        'titulo' => 'Administración',
        'icono' => 'shield-lock',
        'hijos' => [
            ['titulo' => 'Usuarios', 'ruta' => '/usuarios', 'permiso' => 'usuarios.ver', 'listo' => false],
            ['titulo' => 'Roles',    'ruta' => '/roles',    'permiso' => 'roles.ver',    'listo' => false],
        ],
    ],
];
