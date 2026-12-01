<?php

declare(strict_types=1);

namespace App\DAO;

use App\Core\Database;
use PDO;

/**
 * Clase base de los DAO: atajos para ejecutar consultas preparadas.
 */
abstract class BaseDAO
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $fila = $stmt->fetch();
        return $fila === false ? null : $fila;
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function fetchValue(string $sql, array $params = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /**
     * Consulta paginada.
     * @param string $select  Columnas, p. ej. "SELECT p.id, p.nombre"
     * @param string $desde   FROM, JOIN y WHERE (sin ORDER BY)
     * @param string $orden   Expresión ORDER BY fija (nunca viene del usuario)
     * @return array{datos: list<array>, total: int, pagina: int, por_pagina: int, paginas: int}
     */
    protected function paginar(string $select, string $desde, array $params, string $orden, int $pagina, int $porPagina): array
    {
        $total = (int) $this->fetchValue("SELECT COUNT(*) {$desde}", $params);
        $paginas = max(1, (int) ceil($total / max(1, $porPagina)));
        $pagina = min(max(1, $pagina), $paginas);
        $offset = ($pagina - 1) * $porPagina;

        // LIMIT y OFFSET son enteros ya validados, por eso se pueden escribir directamente.
        $datos = $this->fetchAll("{$select} {$desde} ORDER BY {$orden} LIMIT {$porPagina} OFFSET {$offset}", $params);

        return ['datos' => $datos, 'total' => $total, 'pagina' => $pagina, 'por_pagina' => $porPagina, 'paginas' => $paginas];
    }

    /** Ejecuta INSERT/UPDATE/DELETE y devuelve las filas afectadas. */
    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    protected function lastId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    /** Ejecuta $trabajo dentro de una transacción: si algo falla, se deshace todo (RNF-08). */
    public function transaccion(callable $trabajo): mixed
    {
        $this->db->beginTransaction();
        try {
            $resultado = $trabajo();
            $this->db->commit();
            return $resultado;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Agrega a $where una búsqueda LIKE sobre varias columnas. */
    protected static function busqueda(string $texto, array $columnas, array &$where, array &$params): void
    {
        $texto = trim($texto);
        if ($texto === '') {
            return;
        }
        $condiciones = [];
        foreach ($columnas as $i => $columna) {
            $condiciones[] = "{$columna} LIKE :q{$i}";
            $params["q{$i}"] = '%' . addcslashes($texto, '%_\\') . '%';
        }
        $where[] = '(' . implode(' OR ', $condiciones) . ')';
    }

    protected static function where(array $where): string
    {
        return $where ? ' WHERE ' . implode(' AND ', $where) : '';
    }
}
