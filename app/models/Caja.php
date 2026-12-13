<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

class Caja
{
    /** Listado con el nombre del banco ya incluido (para no hacer N+1 consultas en la vista) */
    public static function listarTodas(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            'SELECT c.*, b.nombre AS banco_nombre
             FROM cajas c
             LEFT JOIN bancos b ON b.id = c.banco_id
             ORDER BY c.nombre'
        );
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT c.*, b.nombre AS banco_nombre
             FROM cajas c
             LEFT JOIN bancos b ON b.id = c.banco_id
             WHERE c.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $caja = $stmt->fetch();
        return $caja ?: null;
    }

    public static function crear(array $datos): int
    {
        $pdo = Database::getConnection();
        $bancoId = $datos['tipo'] === 'banco' ? ($datos['banco_id'] ?: null) : null;

        $stmt = $pdo->prepare(
            'INSERT INTO cajas (nombre, tipo, banco_id, saldo_actual, activa)
             VALUES (:nombre, :tipo, :banco_id, :saldo_actual, 1)'
        );
        $stmt->execute([
            'nombre'       => $datos['nombre'],
            'tipo'         => $datos['tipo'],
            'banco_id'     => $bancoId,
            'saldo_actual' => $datos['saldo_actual'] !== '' ? $datos['saldo_actual'] : 0,
        ]);
        $nuevo = (int) $pdo->lastInsertId();
        Auditoria::registrar('crear', 'caja', $nuevo, 'Caja creada: ' . $datos['nombre'] . ' (saldo inicial ' . number_format((float) ($datos['saldo_actual'] !== '' ? $datos['saldo_actual'] : 0), 2, ',', '.') . ' €)');
        return $nuevo;
    }

    /**
     * Actualiza solo los datos identificativos, NUNCA el saldo:
     * el saldo debe cambiar únicamente a través de movimientos registrados,
     * para que la caja siempre cuadre con su historial.
     */
    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $bancoId = $datos['tipo'] === 'banco' ? ($datos['banco_id'] ?: null) : null;
        $antes = self::buscarPorId($id);

        $stmt = $pdo->prepare(
            'UPDATE cajas SET nombre = :nombre, tipo = :tipo, banco_id = :banco_id
             WHERE id = :id'
        );
        $stmt->execute([
            'id'       => $id,
            'nombre'   => $datos['nombre'],
            'tipo'     => $datos['tipo'],
            'banco_id' => $bancoId,
        ]);
        if ($antes) {
            [$txt, $a, $d] = Auditoria::diferencias($antes, ['nombre' => $datos['nombre'], 'tipo' => $datos['tipo'], 'banco_id' => $bancoId],
                ['nombre' => 'Nombre', 'tipo' => 'Tipo', 'banco_id' => 'Banco (id)']);
            if ($txt !== '') {
                Auditoria::registrar('modificar', 'caja', $id, 'Caja ' . $antes['nombre'] . ' — ' . $txt, $a, $d);
            }
        }
    }

    public static function cambiarEstado(int $id, bool $activa): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE cajas SET activa = :activa WHERE id = :id');
        $stmt->execute(['id' => $id, 'activa' => $activa ? 1 : 0]);
        $c = self::buscarPorId($id);
        Auditoria::registrar('estado', 'caja', $id, 'Caja ' . ($c['nombre'] ?? '#' . $id) . ($activa ? ' activada' : ' desactivada')); 
    }
}
