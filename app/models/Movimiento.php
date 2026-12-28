<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;
use PDO;
use Exception;

class Movimiento
{
    /**
     * Listado con nombre de caja, categoría y socio ya incluidos.
     * $filtros puede llevar: caja_id, tipo (entrada/salida).
     */
    public static function listarTodos(array $filtros = []): array
    {
        $pdo = Database::getConnection();

        $sql = 'SELECT m.*, c.nombre AS caja_nombre, cat.nombre AS categoria_nombre,
                       s.nombre AS socio_nombre, s.apellidos AS socio_apellidos,
                       u.nombre AS usuario_nombre
                FROM movimientos m
                JOIN cajas c ON c.id = m.caja_id
                LEFT JOIN categorias_movimiento cat ON cat.id = m.categoria_id
                LEFT JOIN socios s ON s.id = m.socio_id
                JOIN usuarios u ON u.id = m.usuario_id
                WHERE 1=1';
        $params = [];

        if (!empty($filtros['caja_id'])) {
            $sql .= ' AND m.caja_id = :caja_id';
            $params['caja_id'] = $filtros['caja_id'];
        }
        if (!empty($filtros['tipo'])) {
            $sql .= ' AND m.tipo = :tipo';
            $params['tipo'] = $filtros['tipo'];
        }

        $d = (($filtros['dir'] ?? '') === 'asc') ? 'ASC' : 'DESC';
        $orden = match ($filtros['orden'] ?? '') {
            'caja'      => "c.nombre $d, m.fecha DESC, m.id DESC",
            'tipo'      => "m.tipo $d, m.fecha DESC, m.id DESC",
            'categoria' => "cat.nombre $d, m.fecha DESC, m.id DESC",
            'concepto'  => "m.concepto $d, m.id DESC",
            'socio'     => "s.apellidos IS NULL, s.apellidos $d, s.nombre $d, m.id DESC",
            'importe'   => "m.importe $d, m.id DESC",
            'usuario'   => "u.nombre $d, m.fecha DESC, m.id DESC",
            'fecha'     => "m.fecha $d, m.id $d",
            default     => 'm.fecha DESC, m.id DESC',
        };
        $sql .= ' ORDER BY ' . $orden;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM movimientos WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $mov = $stmt->fetch();
        return $mov ?: null;
    }

    /**
     * Crea el movimiento Y actualiza el saldo de la caja en la misma
     * transacción, para que nunca queden desincronizados aunque algo falle
     * a mitad de camino.
     */
    public static function crear(array $datos, int $usuarioId): int
    {
        $pdo = Database::getConnection();
        // Si el llamador ya abrió una transacción (p. ej. cobro de recibos) se une a ella
        $propia = !$pdo->inTransaction();
        if ($propia) {
            $pdo->beginTransaction();
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO movimientos
                    (caja_id, tipo, categoria_id, socio_id, concepto, importe, fecha, justificante_path, usuario_id)
                 VALUES
                    (:caja_id, :tipo, :categoria_id, :socio_id, :concepto, :importe, :fecha, :justificante_path, :usuario_id)'
            );
            $stmt->execute([
                'caja_id'           => $datos['caja_id'],
                'tipo'              => $datos['tipo'],
                'categoria_id'      => $datos['categoria_id'] ?: null,
                'socio_id'          => $datos['socio_id'] ?: null,
                'concepto'          => $datos['concepto'],
                'importe'           => $datos['importe'],
                'fecha'             => $datos['fecha'],
                'justificante_path' => $datos['justificante_path'] ?? null,
                'usuario_id'        => $usuarioId,
            ]);
            $id = (int) $pdo->lastInsertId();

            self::aplicarAlSaldo($pdo, $datos['caja_id'], $datos['tipo'], (float) $datos['importe']);
            Auditoria::registrar('crear', 'movimiento', $id,
                ($datos['tipo'] === 'entrada' ? 'Entrada' : 'Salida') . ' de ' . number_format((float) $datos['importe'], 2, ',', '.') . ' € · ' . $datos['concepto']
                . ' · caja nº ' . $datos['caja_id'] . ' · ' . $datos['fecha'],
                null, ['tipo' => $datos['tipo'], 'importe' => $datos['importe'], 'concepto' => $datos['concepto'], 'caja_id' => $datos['caja_id'], 'fecha' => $datos['fecha']]);

            if ($propia) {
                $pdo->commit();
            }
            return $id;
        } catch (Exception $e) {
            if ($propia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Elimina un movimiento revirtiendo su efecto sobre el saldo de la caja
     * (si era una entrada, se resta; si era una salida, se suma de vuelta).
     */
    public static function eliminar(int $id): void
    {
        $pdo = Database::getConnection();
        $propia = !$pdo->inTransaction();
        if ($propia) {
            $pdo->beginTransaction();
        }

        try {
            $mov = self::buscarPorId($id);
            if (!$mov) {
                if ($propia) {
                    $pdo->rollBack();
                }
                return;
            }

            // Si el movimiento era el cobro de un recibo, el recibo vuelve a estar pendiente de cobro
            $pdo->prepare(
                "UPDATE recibos SET movimiento_id = NULL, fecha_cobro = NULL,
                        estado = IF(fecha_envio IS NULL, 'pendiente', 'enviado')
                 WHERE movimiento_id = :id"
            )->execute(['id' => $id]);
            ReciboPlazo::liberarMovimiento($pdo, $id);

            // Efecto inverso al que tuvo al crearse
            $tipoInverso = $mov['tipo'] === 'entrada' ? 'salida' : 'entrada';
            self::aplicarAlSaldo($pdo, $mov['caja_id'], $tipoInverso, (float) $mov['importe']);

            $stmt = $pdo->prepare('DELETE FROM movimientos WHERE id = :id');
            $stmt->execute(['id' => $id]);
            Auditoria::registrar('eliminar', 'movimiento', $id,
                'Movimiento eliminado: ' . ($mov['tipo'] === 'entrada' ? 'entrada' : 'salida') . ' de ' . number_format((float) $mov['importe'], 2, ',', '.') . ' € · ' . $mov['concepto']
                . ' · ' . $mov['fecha'] . ' (saldo de la caja revertido)',
                ['tipo' => $mov['tipo'], 'importe' => $mov['importe'], 'concepto' => $mov['concepto'], 'caja_id' => $mov['caja_id'], 'fecha' => $mov['fecha']], null);

            if ($propia) {
                $pdo->commit();
            }

            // Borrar el archivo físico del justificante, si tenía uno (fuera de la transacción,
            // ya que no afecta a la integridad de la base de datos)
            if (!empty($mov['justificante_path'])) {
                $rutaCompleta = __DIR__ . '/../../storage/justificantes/' . $mov['justificante_path'];
                if (file_exists($rutaCompleta)) {
                    @unlink($rutaCompleta);
                }
            }
        } catch (Exception $e) {
            if ($propia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function aplicarAlSaldo(PDO $pdo, int $cajaId, string $tipo, float $importe): void
    {
        $operador = $tipo === 'entrada' ? '+' : '-';
        $stmt = $pdo->prepare(
            "UPDATE cajas SET saldo_actual = saldo_actual {$operador} :importe WHERE id = :caja_id"
        );
        $stmt->execute(['importe' => $importe, 'caja_id' => $cajaId]);
    }
}
