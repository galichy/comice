<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;
use PDOException;

class Banco
{
    public static function listarTodos(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM bancos ORDER BY nombre');
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM bancos WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $banco = $stmt->fetch();
        return $banco ?: null;
    }

    public static function crear(array $datos): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO bancos (nombre, iban_comunidad, observaciones)
             VALUES (:nombre, :iban_comunidad, :observaciones)'
        );
        $stmt->execute([
            'nombre'         => $datos['nombre'],
            'iban_comunidad' => $datos['iban_comunidad'] ?: null,
            'observaciones'  => $datos['observaciones'] ?: null,
        ]);
        $nuevo = (int) $pdo->lastInsertId();
        Auditoria::registrar('crear', 'banco', $nuevo, 'Banco creado: ' . $datos['nombre']);
        return $nuevo;
    }

    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $antes = self::buscarPorId($id);
        $stmt = $pdo->prepare(
            'UPDATE bancos SET nombre = :nombre, iban_comunidad = :iban_comunidad, observaciones = :observaciones
             WHERE id = :id'
        );
        $stmt->execute([
            'id'             => $id,
            'nombre'         => $datos['nombre'],
            'iban_comunidad' => $datos['iban_comunidad'] ?: null,
            'observaciones'  => $datos['observaciones'] ?: null,
        ]);
        if ($antes) {
            [$txt, $a, $d] = Auditoria::diferencias($antes, ['nombre' => $datos['nombre'], 'iban_comunidad' => $datos['iban_comunidad'] ?: null, 'observaciones' => $datos['observaciones'] ?: null],
                ['nombre' => 'Nombre', 'iban_comunidad' => 'IBAN de la comunidad', 'observaciones' => 'Observaciones']);
            if ($txt !== '') {
                Auditoria::registrar('modificar', 'banco', $id, 'Banco ' . $antes['nombre'] . ' — ' . $txt, $a, $d);
            }
        }
    }

    /**
     * Devuelve true si se pudo borrar. Devuelve false si no se pudo porque
     * hay cajas que dependen de este banco (evita romper la integridad
     * en vez de dejar que MySQL lance un error poco claro al usuario).
     */
    public static function eliminar(int $id): bool
    {
        $pdo = Database::getConnection();
        try {
            $b = self::buscarPorId($id);
            $stmt = $pdo->prepare('DELETE FROM bancos WHERE id = :id');
            $stmt->execute(['id' => $id]);
            Auditoria::registrar('eliminar', 'banco', $id, 'Banco eliminado: ' . ($b['nombre'] ?? '#' . $id));
            return true;
        } catch (PDOException $e) {
            // Error 1451 = no se puede borrar por restricción de clave foránea
            return false;
        }
    }

    public static function tieneCajasAsociadas(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM cajas WHERE banco_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
