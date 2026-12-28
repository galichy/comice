<?php

namespace App\Models;

use App\Core\Database;

/**
 * Todo lo pendiente de cobro con fecha: los plazos sin cobrar de los recibos y los recibos que viajan
 * en una remesa SEPA sin cerrar. Solo consulta; los plazos se cobran con ReciboPlazo::cobrarVarios.
 */
class Vencimiento
{
    public const DOMICILIACION = 'domiciliacion';
    public const AGRUPAR = ['dia' => 'Día', 'semana' => 'Semana', 'mes' => 'Mes'];

    public static function formas(): array
    {
        return ReciboPlazo::FORMAS + [self::DOMICILIACION => 'Domiciliación SEPA'];
    }

    /**
     * Pendientes por orden de vencimiento. Filtros: forma, caja_id, q (socio, nº de recibo o concepto), desde, hasta.
     * Cada fila: plazo_id (null si es domiciliación), recibo_id, numero, concepto, estado, socio, numero_socio,
     * vencimiento, importe, forma, destino (caja o banco), orden, n_plazos, remesa_id, remesa.
     */
    public static function pendientes(array $f = []): array
    {
        $abiertos = "r.estado IN ('" . implode("','", Recibo::COBRABLES) . "')";
        $comun = "r.id AS recibo_id, r.numero, COALESCE(NULLIF(r.concepto, ''), r.periodo) AS concepto, r.estado,
                  CONCAT(s.apellidos, ', ', s.nombre) AS socio, s.numero_socio";
        $sinPlazos = ReciboPlazo::disponible() ? 'AND NOT EXISTS (SELECT 1 FROM recibo_plazos x WHERE x.recibo_id = r.id)' : '';
        $sql = "SELECT NULL AS plazo_id, $comun, m.fecha_cobro AS vencimiento, r.importe, '" . self::DOMICILIACION . "' AS forma,
                       NULL AS caja_id, m.banco_id, b.nombre AS destino, 1 AS orden, 1 AS n_plazos, m.id AS remesa_id, m.referencia AS remesa
                FROM recibos r JOIN socios s ON s.id = r.socio_id
                JOIN remesas m ON m.id = r.remesa_id AND m.estado = 'generada' JOIN bancos b ON b.id = m.banco_id
                WHERE $abiertos $sinPlazos";
        if (ReciboPlazo::disponible()) {
            $sql .= " UNION ALL
                SELECT p.id, $comun, p.vencimiento, p.importe, p.forma_pago,
                       p.caja_id, NULL, c.nombre, p.orden, (SELECT COUNT(*) FROM recibo_plazos y WHERE y.recibo_id = r.id), NULL, NULL
                FROM recibo_plazos p JOIN recibos r ON r.id = p.recibo_id JOIN socios s ON s.id = r.socio_id JOIN cajas c ON c.id = p.caja_id
                WHERE p.fecha_cobro IS NULL AND $abiertos";
        }
        $filas = Database::getConnection()->query("SELECT * FROM ($sql) t ORDER BY vencimiento, forma, socio, recibo_id, orden")->fetchAll();

        // De una domiciliación solo se conoce el banco: se admite en cualquier caja de ese banco
        $caja = !empty($f['caja_id']) ? Caja::buscarPorId((int) $f['caja_id']) : null;
        $palabras = preg_split('/\s+/u', mb_strtolower(trim((string) ($f['q'] ?? ''))), -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_filter($filas, function (array $v) use ($f, $caja, $palabras): bool {
            if (!empty($f['forma']) && $v['forma'] !== $f['forma']) {
                return false;
            }
            if ($caja && ($v['caja_id'] !== null ? (int) $v['caja_id'] !== (int) $caja['id'] : (int) $v['banco_id'] !== (int) $caja['banco_id'])) {
                return false;
            }
            if ((!empty($f['desde']) && $v['vencimiento'] < $f['desde']) || (!empty($f['hasta']) && $v['vencimiento'] > $f['hasta'])) {
                return false;
            }
            $texto = mb_strtolower($v['socio'] . ' ' . $v['numero_socio'] . ' ' . $v['numero'] . ' ' . $v['concepto']);
            foreach ($palabras as $p) {
                if (!str_contains($texto, $p)) {
                    return false;
                }
            }
            return true;
        }));
    }

    /** Recibos por cobrar a los que todavía no se ha puesto vencimiento (ni plazos ni remesa abierta). */
    public static function sinFecha(): array
    {
        $sinPlazos = ReciboPlazo::disponible() ? 'AND NOT EXISTS (SELECT 1 FROM recibo_plazos x WHERE x.recibo_id = r.id)' : '';
        return Database::getConnection()->query(
            "SELECT r.id, r.numero, r.importe, r.estado, r.fecha_emision, COALESCE(NULLIF(r.concepto, ''), r.periodo) AS concepto,
                    CONCAT(s.apellidos, ', ', s.nombre) AS socio
             FROM recibos r JOIN socios s ON s.id = r.socio_id LEFT JOIN remesas m ON m.id = r.remesa_id
             WHERE r.estado IN ('" . implode("','", Recibo::COBRABLES) . "') AND (m.id IS NULL OR m.estado <> 'generada') $sinPlazos
             ORDER BY s.apellidos, s.nombre, r.id"
        )->fetchAll();
    }

    /** Suma en céntimos, para no arrastrar redondeos. */
    public static function total(array $filas): int
    {
        return array_sum(array_map(fn($v) => ReciboPlazo::centimos($v['importe']), $filas));
    }

    /** Agrupa por periodo (día, semana o mes) y forma de pago: [['desde','hasta','forma','filas','total'], ...] */
    public static function agrupar(array $filas, string $por): array
    {
        $grupos = [];
        foreach ($filas as $v) {
            $d = new \DateTimeImmutable($v['vencimiento']);
            [$ini, $fin] = match ($por) {
                'semana' => [$d->modify('monday this week'), $d->modify('sunday this week')],
                'mes'    => [$d->modify('first day of this month'), $d->modify('last day of this month')],
                default  => [$d, $d],
            };
            $k = $ini->format('Y-m-d') . '|' . $v['forma'];
            $grupos[$k] ??= ['desde' => $ini->format('Y-m-d'), 'hasta' => $fin->format('Y-m-d'), 'forma' => $v['forma'], 'filas' => []];
            $grupos[$k]['filas'][] = $v;
        }
        ksort($grupos);
        return array_values(array_map(fn($g) => $g + ['total' => self::total($g['filas'])], $grupos));
    }

    /**
     * Previsión de entradas: lo vencido y cada mes, por forma de pago, en céntimos.
     * @return array ['formas' => [claves con importe], 'filas' => ['vencido'|'AAAA-MM' => [forma => céntimos]]]
     */
    public static function prevision(array $filas, string $hoy): array
    {
        $res = [];
        foreach ($filas as $v) {
            $k = $v['vencimiento'] < $hoy ? 'vencido' : substr($v['vencimiento'], 0, 7);
            $res[$k][$v['forma']] = ($res[$k][$v['forma']] ?? 0) + ReciboPlazo::centimos($v['importe']);
        }
        uksort($res, fn($a, $b) => [$a !== 'vencido', $a] <=> [$b !== 'vencido', $b]);
        $usadas = array_flip(array_column($filas, 'forma'));
        return ['formas' => array_keys(array_intersect_key(self::formas(), $usadas)), 'filas' => $res];
    }
}
