<?php

namespace App\Models;

use App\Core\Auditoria;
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
        $nuevo = (int) $pdo->lastInsertId();
        Auditoria::registrar('crear', 'categoria', $nuevo, 'Categoría creada: ' . $datos['nombre'] . ' (' . $datos['tipo'] . ')');
        return $nuevo;
    }

    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $antes = self::buscarPorId($id);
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
        if ($antes) {
            [$txt, $a, $d] = Auditoria::diferencias($antes, ['nombre' => $datos['nombre'], 'tipo' => $datos['tipo'], 'plantilla_concepto' => $datos['plantilla_concepto'] ?: null],
                ['nombre' => 'Nombre', 'tipo' => 'Tipo', 'plantilla_concepto' => 'Plantilla de concepto']);
            if ($txt !== '') {
                Auditoria::registrar('modificar', 'categoria', $id, 'Categoría ' . $antes['nombre'] . ' — ' . $txt, $a, $d);
            }
        }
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
            $c = self::buscarPorId($id);
            $stmt = $pdo->prepare('DELETE FROM categorias_movimiento WHERE id = :id');
            $stmt->execute(['id' => $id]);
            Auditoria::registrar('eliminar', 'categoria', $id, 'Categoría eliminada: ' . ($c['nombre'] ?? '#' . $id));
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
