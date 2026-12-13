<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

/** Certificados anuales de aportaciones (cuotas y donativos) para los socios que piden justificante de desgravación. */
class Certificado
{
    /** Socios que solicitan desgravación, con lo aportado en el año (entradas de Movimientos ligadas al socio). */
    public static function resumenAnual(int $anio): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT s.id, s.nombre, s.apellidos, s.numero_socio, s.dni_nie, s.estado,
                    COALESCE(SUM(m.importe), 0) AS total, COUNT(m.id) AS n,
                    c.numero AS cert_numero, c.importe AS cert_importe, c.emitido_en
             FROM socios s
             LEFT JOIN movimientos m ON m.socio_id = s.id AND m.tipo = 'entrada' AND YEAR(m.fecha) = :anio
             LEFT JOIN certificados c ON c.socio_id = s.id AND c.anio = :anio2
             WHERE s.desgravacion = 1
             GROUP BY s.id, s.nombre, s.apellidos, s.numero_socio, s.dni_nie, s.estado, c.numero, c.importe, c.emitido_en
             HAVING s.estado = 'alta' OR total > 0
             ORDER BY s.apellidos, s.nombre"
        );
        $stmt->execute(['anio' => $anio, 'anio2' => $anio]);
        return $stmt->fetchAll();
    }

    public static function lineas(int $socioId, int $anio): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT m.fecha, m.concepto, m.importe, cat.nombre AS categoria
             FROM movimientos m LEFT JOIN categorias_movimiento cat ON cat.id = m.categoria_id
             WHERE m.socio_id = :s AND m.tipo = 'entrada' AND YEAR(m.fecha) = :a ORDER BY m.fecha, m.id"
        );
        $stmt->execute(['s' => $socioId, 'a' => $anio]);
        return $stmt->fetchAll();
    }

    public static function aniosConAportaciones(): array
    {
        $a = Database::getConnection()->query("SELECT DISTINCT YEAR(fecha) FROM movimientos WHERE socio_id IS NOT NULL AND tipo = 'entrada' ORDER BY 1 DESC")->fetchAll(\PDO::FETCH_COLUMN);
        $a = array_map('intval', $a);
        if (!in_array((int) date('Y'), $a, true)) {
            array_unshift($a, (int) date('Y'));
        }
        return $a;
    }

    /** Asigna (o reutiliza) el número del certificado del socio y año, y guarda el importe certificado. */
    public static function emitir(int $socioId, int $anio, float $importe, ?int $usuarioId): string
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM certificados WHERE socio_id = :s AND anio = :a FOR UPDATE');
            $st->execute(['s' => $socioId, 'a' => $anio]);
            $c = $st->fetch();
            $imp = number_format($importe, 2, '.', '');
            if ($c) {
                $numero = $c['numero'];
                $pdo->prepare('UPDATE certificados SET importe = :i, emitido_por = :u, emitido_en = NOW() WHERE id = :id')
                    ->execute(['i' => $imp, 'u' => $usuarioId, 'id' => $c['id']]);
                $accion = 'Certificado ' . $numero . ' reemitido';
            } else {
                $st = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero, '-', -1) AS UNSIGNED)), 0) FROM certificados WHERE numero LIKE :p FOR UPDATE");
                $st->execute(['p' => "C-$anio-%"]);
                $numero = sprintf('C-%d-%03d', $anio, (int) $st->fetchColumn() + 1);
                $pdo->prepare('INSERT INTO certificados (numero, socio_id, anio, importe, emitido_por) VALUES (:n, :s, :a, :i, :u)')
                    ->execute(['n' => $numero, 's' => $socioId, 'a' => $anio, 'i' => $imp, 'u' => $usuarioId]);
                $accion = 'Certificado ' . $numero . ' emitido';
            }
            Auditoria::registrar('crear', 'certificado', $socioId, $accion . ' · socio nº ' . $socioId . ' · año ' . $anio . ' · ' . number_format($importe, 2, ',', '.') . ' €');
            $pdo->commit();
            return $numero;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
