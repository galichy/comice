<?php

namespace App\Models;

use App\Core\Database;
use PDOException;

class Categoria
{
    public static function listarTodas(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM categorias_movimiento ORDER BY tipo, nombre');
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM categorias_movimiento WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $cat = $stmt->fetch();
        return $cat ?: null;
    }

    public static function crear(array $datos): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO categorias_movimiento (nombre, tipo, plantilla_concepto)
             VALUES (:nombre, :tipo, :plantilla_concepto)'
        );
        $stmt->execute([
            'nombre'             => $datos['nombre'],
            'tipo'               => $datos['tipo'],
            'plantilla_concepto' => $datos['plantilla_concepto'] ?: null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE categorias_movimiento SET nombre = :nombre, tipo = :tipo, plantilla_concepto = :plantilla_concepto
             WHERE id = :id'
        );
        $stmt->execute([
            'id'                 => $id,
            'nombre'             => $datos['nombre'],
            'tipo'               => $datos['tipo'],
            'plantilla_concepto' => $datos['plantilla_concepto'] ?: null,
        ]);
    }

    public static function tieneMovimientosAsociados(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM movimientos WHERE categoria_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function eliminar(int $id): bool
    {
        $pdo = Database::getConnection();
        try {
            $stmt = $pdo->prepare('DELETE FROM categorias_movimiento WHERE id = :id');
            $stmt->execute(['id' => $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
