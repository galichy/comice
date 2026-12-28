<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;
use PDO;

/**
 * Forma de pago de un recibo: su importe repartido en plazos, cada uno con vencimiento,
 * forma de pago y caja/banco. Cobrar un plazo crea su propia entrada en Movimientos;
 * el recibo pasa a «cobrado» cuando están cobrados todos.
 */
class ReciboPlazo
{
    public const FORMAS = [
        'efectivo'      => 'Efectivo',
        'transferencia' => 'Transferencia',
        'bizum'         => 'Bizum',
        'tarjeta'       => 'Tarjeta',
        'cheque'        => 'Cheque',
        'otro'          => 'Otro',
    ];
    public const MAXIMO = 24;

    private static ?bool $disponible = null;

    /** False mientras no se haya aplicado la migración 018: el resto de la aplicación sigue funcionando. */
    public static function disponible(): bool
    {
        if (self::$disponible === null) {
            try {
                Database::getConnection()->query('SELECT 1 FROM recibo_plazos LIMIT 0');
                self::$disponible = true;
            } catch (\PDOException $e) {
                self::$disponible = false;
            }
        }
        return self::$disponible;
    }

    /** Expresión SQL con lo ya cobrado en plazos del recibo con alias $alias. */
    public static function sqlCobrado(string $alias = 'r'): string
    {
        return self::disponible()
            ? "(SELECT COALESCE(SUM(p.importe), 0) FROM recibo_plazos p WHERE p.recibo_id = $alias.id AND p.fecha_cobro IS NOT NULL)"
            : '0';
    }

    /** Columnas resumen de los plazos para el SELECT de recibos. */
    public static function sqlColumnas(string $alias = 'r'): string
    {
        if (!self::disponible()) {
            return '0 AS plazos_cobrado, 0 AS n_plazos, 0 AS n_plazos_cobrados, NULL AS prox_vencimiento';
        }
        $de = "FROM recibo_plazos p WHERE p.recibo_id = $alias.id";
        return self::sqlCobrado($alias) . " AS plazos_cobrado, (SELECT COUNT(*) $de) AS n_plazos,
            (SELECT COUNT(*) $de AND p.fecha_cobro IS NOT NULL) AS n_plazos_cobrados,
            (SELECT MIN(p.vencimiento) $de AND p.fecha_cobro IS NULL) AS prox_vencimiento";
    }

    public static function deRecibo(int $reciboId): array
    {
        if (!self::disponible()) {
            return [];
        }
        $st = Database::getConnection()->prepare(
            'SELECT p.*, c.nombre AS caja_nombre FROM recibo_plazos p JOIN cajas c ON c.id = p.caja_id
             WHERE p.recibo_id = :r ORDER BY p.vencimiento, p.id'
        );
        $st->execute(['r' => $reciboId]);
        return $st->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        if (!self::disponible()) {
            return null;
        }
        $st = Database::getConnection()->prepare('SELECT * FROM recibo_plazos WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    private static function eur(int $centimos): string
    {
        return number_format($centimos / 100, 2, ',', '.') . ' €';
    }

    public static function centimos($importe): int
    {
        return (int) round((float) $importe * 100);
    }

    /** Motivo por el que no se puede tocar la forma de pago de este recibo, o null si se puede. */
    public static function impedimento(array $r): ?string
    {
        if (!in_array($r['estado'], Recibo::COBRABLES, true)) {
            return 'El recibo está ' . mb_strtolower(Recibo::ESTADOS[$r['estado']] ?? $r['estado']) . ': su forma de pago ya no se puede cambiar.';
        }
        if (!empty($r['remesa_id'])) {
            $rem = Remesa::buscar((int) $r['remesa_id']);
            if ($rem && $rem['estado'] === 'generada') {
                return 'El recibo viaja en la remesa ' . $rem['referencia'] . ', pendiente de cerrar. Ciérrala o anúlala antes de repartirlo en plazos.';
            }
        }
        return null;
    }

    /**
     * Sustituye los plazos pendientes por los indicados y cobra los que vengan marcados. Todo o nada.
     * Los plazos ya cobrados no se tocan; pendientes + cobrados deben sumar el importe del recibo.
     * @param array $plazos [['vencimiento','centimos','forma','caja_id','fecha_cobro'(null = pendiente)], ...]
     * @return int plazos cobrados en esta operación
     * @throws \DomainException con un mensaje para el usuario si los datos no cuadran
     */
    public static function guardar(int $reciboId, array $plazos, int $usuarioId): int
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            // El bloqueo del recibo serializa dos guardados simultáneos (doble clic, dos personas)
            $pdo->prepare('SELECT id FROM recibos WHERE id = :id FOR UPDATE')->execute(['id' => $reciboId]);
            $r = Recibo::buscarPorId($reciboId);
            if (!$r) {
                throw new \DomainException('El recibo no existe.');
            }
            if ($motivo = self::impedimento($r)) {
                throw new \DomainException($motivo);
            }
            $total = self::centimos($r['importe']);
            $cobrado = self::centimos($r['plazos_cobrado']);
            $suma = array_sum(array_column($plazos, 'centimos'));
            if (!$plazos || $suma + $cobrado !== $total) {
                throw new \DomainException('Los plazos suman ' . self::eur($suma) . ' y deben sumar ' . self::eur($total - $cobrado) . '.');
            }
            if (count($plazos) + (int) $r['n_plazos_cobrados'] > self::MAXIMO) {
                throw new \DomainException('Un recibo admite como máximo ' . self::MAXIMO . ' plazos.');
            }

            $pdo->prepare('DELETE FROM recibo_plazos WHERE recibo_id = :r AND fecha_cobro IS NULL')->execute(['r' => $reciboId]);
            $ins = $pdo->prepare(
                'INSERT INTO recibo_plazos (recibo_id, vencimiento, importe, forma_pago, caja_id, creado_por)
                 VALUES (:r, :v, :i, :f, :c, :u)'
            );
            $porCobrar = [];
            foreach ($plazos as $p) {
                $ins->execute(['r' => $reciboId, 'v' => $p['vencimiento'], 'i' => number_format($p['centimos'] / 100, 2, '.', ''),
                    'f' => $p['forma'], 'c' => $p['caja_id'], 'u' => $usuarioId]);
                if ($p['fecha_cobro'] !== null) {
                    $porCobrar[(int) $pdo->lastInsertId()] = $p['fecha_cobro'];
                }
            }
            // Numeración por orden de vencimiento
            $todos = self::deRecibo($reciboId);
            $num = $pdo->prepare('UPDATE recibo_plazos SET orden = :o WHERE id = :id');
            foreach ($todos as $i => $p) {
                $num->execute(['o' => $i + 1, 'id' => $p['id']]);
            }
            Auditoria::registrar('modificar', 'recibo', $reciboId, 'Forma de pago del recibo ' . $r['numero'] . ': '
                . implode('; ', array_map(fn($p) => date('d/m/Y', strtotime($p['vencimiento'])) . ' ' . self::eur(self::centimos($p['importe']))
                    . ' ' . (self::FORMAS[$p['forma_pago']] ?? $p['forma_pago']) . ' (' . $p['caja_nombre'] . ')', $todos)));

            foreach ($todos as $i => $p) {
                if (isset($porCobrar[(int) $p['id']])) {
                    self::cobrar($pdo, $r, $p, $i + 1, count($todos), $porCobrar[(int) $p['id']], $usuarioId);
                }
            }
            self::cerrarSiCompleto($pdo, $r, count($todos));
            $pdo->commit();
            return count($porCobrar);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Si ya no quedan plazos pendientes, el recibo pasa a cobrado. */
    private static function cerrarSiCompleto(PDO $pdo, array $r, int $nPlazos): void
    {
        $st = $pdo->prepare('SELECT SUM(fecha_cobro IS NULL) AS pendientes, MAX(fecha_cobro) AS ultima FROM recibo_plazos WHERE recibo_id = :r');
        $st->execute(['r' => (int) $r['id']]);
        $fin = $st->fetch();
        if ((int) $fin['pendientes'] === 0) {
            $pdo->prepare("UPDATE recibos SET estado = 'cobrado', fecha_cobro = :f WHERE id = :id")
                ->execute(['f' => $fin['ultima'], 'id' => (int) $r['id']]);
            Auditoria::registrar('cobrar', 'recibo', (int) $r['id'], 'Recibo ' . $r['numero'] . ' cobrado por completo (' . $nPlazos . ' plazos)');
        }
    }

    /**
     * Cobra de una vez los plazos indicados, cada uno en su caja o banco. Todo o nada.
     * Los que ya estén cobrados o cuyo recibo ya no sea cobrable se ignoran.
     * @return array ['n' => plazos cobrados, 'centimos' => importe]
     * @throws \DomainException si alguno va a una caja inactiva
     */
    public static function cobrarVarios(array $ids, string $fecha, int $usuarioId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids || !self::disponible()) {
            return ['n' => 0, 'centimos' => 0];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $pdo = Database::getConnection();
        $st = $pdo->prepare("SELECT DISTINCT recibo_id FROM recibo_plazos WHERE id IN ($marcas)");
        $st->execute($ids);
        $recibos = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        if (!$recibos) {
            return ['n' => 0, 'centimos' => 0];
        }
        $elegidos = array_flip($ids);
        $n = $centimos = 0;
        $pdo->beginTransaction();
        try {
            // Todos los recibos se bloquean antes de la primera lectura: así ningún plazo se cobra dos veces
            $pdo->query('SELECT id FROM recibos WHERE id IN (' . implode(',', $recibos) . ') ORDER BY id FOR UPDATE')->fetchAll();
            $activas = array_flip($pdo->query('SELECT id FROM cajas WHERE activa = 1')->fetchAll(PDO::FETCH_COLUMN));
            foreach ($recibos as $reciboId) {
                $r = Recibo::buscarPorId($reciboId);
                if (!$r || self::impedimento($r)) {
                    continue;
                }
                $todos = self::deRecibo($reciboId);
                foreach ($todos as $i => $p) {
                    if (!isset($elegidos[(int) $p['id']]) || $p['fecha_cobro'] !== null) {
                        continue;
                    }
                    if (!isset($activas[$p['caja_id']])) {
                        throw new \DomainException('No se ha cobrado nada: el recibo ' . $r['numero'] . ' va a «' . $p['caja_nombre']
                            . '», que está inactiva. Cámbiala en su forma de pago.');
                    }
                    self::cobrar($pdo, $r, $p, $i + 1, count($todos), $fecha, $usuarioId);
                    $n++;
                    $centimos += self::centimos($p['importe']);
                }
                self::cerrarSiCompleto($pdo, $r, count($todos));
            }
            if ($n > 0) {
                Auditoria::registrar('cobrar', 'recibo', null, 'Cobro en lote desde Vencimientos: ' . $n . ' plazos por ' . self::eur($centimos) . ' (' . $fecha . ')');
            }
            $pdo->commit();
            return ['n' => $n, 'centimos' => $centimos];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function cobrar(PDO $pdo, array $r, array $p, int $n, int $de, string $fecha, int $usuarioId): void
    {
        $cat = $pdo->query("SELECT id FROM categorias_movimiento WHERE nombre = 'Cuota socio' AND tipo = 'entrada' LIMIT 1")->fetchColumn();
        $movId = Movimiento::crear([
            'caja_id'      => (int) $p['caja_id'],
            'tipo'         => 'entrada',
            'categoria_id' => $cat ?: null,
            'socio_id'     => $r['socio_id'],
            'concepto'     => mb_substr('Recibo ' . $r['numero'] . ($de > 1 ? " · plazo $n/$de" : '') . ' · ' . (self::FORMAS[$p['forma_pago']] ?? $p['forma_pago'])
                . ' · ' . ($r['concepto'] ?: $r['periodo']) . ' · ' . $r['socio_apellidos'] . ', ' . $r['socio_nombre'], 0, 255),
            'importe'      => $p['importe'],
            'fecha'        => $fecha,
        ], $usuarioId);
        $pdo->prepare('UPDATE recibo_plazos SET fecha_cobro = :f, movimiento_id = :m WHERE id = :id')
            ->execute(['f' => $fecha, 'm' => $movId, 'id' => $p['id']]);
    }

    /** Llamado al borrar un movimiento: si era el cobro de un plazo, el plazo (y el recibo) vuelven a estar pendientes. */
    public static function liberarMovimiento(PDO $pdo, int $movimientoId): void
    {
        if (!self::disponible()) {
            return;
        }
        $st = $pdo->prepare('SELECT id, recibo_id FROM recibo_plazos WHERE movimiento_id = :m');
        $st->execute(['m' => $movimientoId]);
        foreach ($st->fetchAll() as $p) {
            $pdo->prepare('UPDATE recibo_plazos SET movimiento_id = NULL, fecha_cobro = NULL WHERE id = :id')->execute(['id' => $p['id']]);
            $pdo->prepare("UPDATE recibos SET fecha_cobro = NULL, estado = IF(fecha_envio IS NULL, 'pendiente', 'enviado')
                           WHERE id = :id AND estado = 'cobrado'")->execute(['id' => $p['recibo_id']]);
        }
    }

    /** Deshace el cobro de un plazo borrando su movimiento (se revierte el saldo). */
    public static function deshacer(array $plazo): bool
    {
        if (!$plazo['movimiento_id']) {
            return false;
        }
        Movimiento::eliminar((int) $plazo['movimiento_id']);
        Auditoria::registrar('estado', 'recibo', (int) $plazo['recibo_id'], 'Cobro deshecho de un plazo de ' . self::eur(self::centimos($plazo['importe'])));
        return true;
    }

    /** Quita el reparto (solo si no hay ningún plazo cobrado): el recibo vuelve a cobrarse de una vez. */
    public static function quitar(int $reciboId): bool
    {
        $r = Recibo::buscarPorId($reciboId);
        if (!$r || !(int) $r['n_plazos'] || self::impedimento($r)) {
            return false;
        }
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT id FROM recibos WHERE id = :id FOR UPDATE')->execute(['id' => $reciboId]);
            $st = $pdo->prepare('SELECT COUNT(*) FROM recibo_plazos WHERE recibo_id = :r AND fecha_cobro IS NOT NULL FOR UPDATE');
            $st->execute(['r' => $reciboId]);
            $libre = (int) $st->fetchColumn() === 0;
            if ($libre) {
                $pdo->prepare('DELETE FROM recibo_plazos WHERE recibo_id = :r')->execute(['r' => $reciboId]);
                Auditoria::registrar('modificar', 'recibo', $reciboId, 'Reparto en plazos eliminado del recibo ' . $r['numero']);
            }
            $pdo->commit();
            return $libre;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
