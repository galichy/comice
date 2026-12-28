<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;
use PDO;

/** Remesas de domiciliación: agrupan recibos que se cobran por adeudo directo SEPA. */
class Remesa
{
    public static function listar(): array
    {
        return Database::getConnection()->query(
            'SELECT r.*, b.nombre AS banco_nombre FROM remesas r JOIN bancos b ON b.id = r.banco_id ORDER BY r.id DESC'
        )->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT r.*, b.nombre AS banco_nombre, b.iban_comunidad FROM remesas r JOIN bancos b ON b.id = r.banco_id WHERE r.id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Recibos de la remesa con los datos de la domiciliación del socio. */
    public static function recibos(int $id): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT r.*, s.nombre AS socio_nombre, s.apellidos AS socio_apellidos, s.numero_socio,
                    c.iban, c.titular, c.mandato_sepa, c.fecha_firma_mandato
             FROM recibos r
             JOIN socios s ON s.id = r.socio_id
             LEFT JOIN cuentas_bancarias_socio c ON c.socio_id = s.id AND c.activa = 1
             WHERE r.remesa_id = :id ORDER BY s.apellidos, s.nombre, r.id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

    /**
     * Recibos que se pueden incluir en una remesa nueva.
     * @return array ['ok' => domiciliables, 'sin' => sin domiciliación completa o con IBAN no válido]
     */
    public static function candidatos(): array
    {
        // Los recibos repartidos en plazos no se domicilian: se cobran desde su forma de pago
        $sinPlazos = ReciboPlazo::disponible() ? 'AND NOT EXISTS (SELECT 1 FROM recibo_plazos p WHERE p.recibo_id = r.id)' : '';
        $rows = Database::getConnection()->query(
            "SELECT r.*, s.nombre AS socio_nombre, s.apellidos AS socio_apellidos, s.numero_socio,
                    c.iban, c.mandato_sepa, c.fecha_firma_mandato
             FROM recibos r
             JOIN socios s ON s.id = r.socio_id
             LEFT JOIN cuentas_bancarias_socio c ON c.socio_id = s.id AND c.activa = 1
             LEFT JOIN remesas m ON m.id = r.remesa_id
             WHERE r.estado IN ('pendiente','enviado','impagado')
               AND (r.remesa_id IS NULL OR m.estado <> 'generada')
               $sinPlazos
             ORDER BY s.apellidos, s.nombre, r.id"
        )->fetchAll();
        $ok = [];
        $sin = [];
        foreach ($rows as $r) {
            $domiciliable = $r['iban'] && $r['mandato_sepa'] && $r['fecha_firma_mandato'] && \App\Services\Sepa::ibanValido($r['iban']);
            if ($domiciliable) {
                $ok[] = $r;
            } else {
                $sin[] = $r;
            }
        }
        return ['ok' => $ok, 'sin' => $sin];
    }

    /** Crea la remesa con los recibos indicados (deben ser candidatos válidos). */
    public static function crear(int $bancoId, string $fechaCobro, array $ids, ?int $usuarioId): int
    {
        $validos = [];
        foreach (self::candidatos()['ok'] as $c) {
            $validos[(int) $c['id']] = $c;
        }
        $elegidos = [];
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if (isset($validos[$id])) {
                $elegidos[] = $validos[$id];
            }
        }
        if (!$elegidos) {
            throw new \RuntimeException('Ningún recibo válido para la remesa.');
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $anio = date('Y');
            $stmt = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(referencia, '-', -1) AS UNSIGNED)), 0) FROM remesas WHERE referencia LIKE :p FOR UPDATE");
            $stmt->execute(['p' => "REM-$anio-%"]);
            $ref = sprintf('REM-%s-%03d', $anio, (int) $stmt->fetchColumn() + 1);

            $total = array_sum(array_map(fn($r) => round((float) $r['importe'], 2), $elegidos));
            $pdo->prepare(
                'INSERT INTO remesas (referencia, banco_id, fecha_cobro, num_recibos, total, creado_por)
                 VALUES (:ref, :banco, :fecha, :n, :total, :u)'
            )->execute(['ref' => $ref, 'banco' => $bancoId, 'fecha' => $fechaCobro, 'n' => count($elegidos), 'total' => number_format($total, 2, '.', ''), 'u' => $usuarioId]);
            $remesaId = (int) $pdo->lastInsertId();

            $upd = $pdo->prepare('UPDATE recibos SET remesa_id = :r WHERE id = :id');
            foreach ($elegidos as $r) {
                $upd->execute(['r' => $remesaId, 'id' => $r['id']]);
            }
            Auditoria::registrar('crear', 'remesa', $remesaId, 'Remesa ' . $ref . ' creada: ' . count($elegidos) . ' recibos por ' . number_format($total, 2, ',', '.') . ' €, cobro el ' . $fechaCobro);
            $pdo->commit();
            return $remesaId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Solo se anula una remesa todavía no cerrada: sus recibos quedan libres. */
    public static function anular(int $id): bool
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE remesas SET estado = 'anulada' WHERE id = :id AND estado = 'generada'");
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare('UPDATE recibos SET remesa_id = NULL WHERE remesa_id = :id')->execute(['id' => $id]);
        $r = self::buscar($id);
        Auditoria::registrar('estado', 'remesa', $id, 'Remesa ' . ($r['referencia'] ?? '#' . $id) . ' anulada');
        $pdo->commit();
        return true;
    }

    /**
     * Cierra la remesa: los recibos devueltos pasan a impagado y el resto se cobra (entrada en Movimientos).
     * @return array ['cobrados' => n, 'devueltos' => n]
     */
    public static function cerrar(int $id, int $cajaId, string $fecha, array $devueltos, int $usuarioId): array
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT estado FROM remesas WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $id]);
            if ($stmt->fetchColumn() !== 'generada') {
                $pdo->rollBack();
                throw new \RuntimeException('La remesa ya no está pendiente de cierre.');
            }
            $devueltos = array_map('intval', $devueltos);
            $cobrar = [];
            $nDev = 0;
            foreach (self::recibos($id) as $r) {
                if (in_array((int) $r['id'], $devueltos, true)) {
                    $pdo->prepare("UPDATE recibos SET estado = 'impagado' WHERE id = :id AND estado IN ('pendiente','enviado','impagado')")
                        ->execute(['id' => $r['id']]);
                    $nDev++;
                } else {
                    $cobrar[] = $r['id'];
                }
            }
            $nCob = $cobrar ? Recibo::cobrar($cobrar, $cajaId, $fecha, $usuarioId) : 0;
            $pdo->prepare("UPDATE remesas SET estado = 'cerrada', cerrada_en = NOW() WHERE id = :id")->execute(['id' => $id]);
            $rem = self::buscar($id);
            Auditoria::registrar('estado', 'remesa', $id, 'Remesa ' . ($rem['referencia'] ?? '#' . $id) . ' cerrada: ' . $nCob . ' cobrados, ' . $nDev . ' devueltos');
            $pdo->commit();
            return ['cobrados' => $nCob, 'devueltos' => $nDev];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** FRST si es la primera vez que se cobra con este mandato (ningún cobro previo de otra remesa cerrada). */
    public static function secuencia(int $socioId, int $remesaId): string
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM recibos r JOIN remesas m ON m.id = r.remesa_id
             WHERE r.socio_id = :s AND r.estado = 'cobrado' AND m.estado = 'cerrada' AND m.id < :rem"
        );
        $stmt->execute(['s' => $socioId, 'rem' => $remesaId]);
        return (int) $stmt->fetchColumn() > 0 ? 'RCUR' : 'FRST';
    }
}
