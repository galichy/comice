<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;
use PDO;

/**
 * Recibos de cuotas de los socios.
 * Estados: pendiente -> (enviado) -> cobrado | impagado; anulado = dado de baja sin cobrar.
 * Al cobrar se crea la entrada en Movimientos (y se actualiza el saldo de la caja);
 * al deshacer el cobro se elimina ese movimiento y el recibo vuelve a estar pendiente.
 * Un recibo con forma de pago por plazos se cobra plazo a plazo (ver ReciboPlazo).
 */
class Recibo
{
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'enviado'   => 'Enviado',
        'cobrado'   => 'Cobrado',
        'impagado'  => 'Impagado',
        'anulado'   => 'Anulado',
    ];
    /** Estados en los que el recibo se puede cobrar */
    public const COBRABLES = ['pendiente', 'enviado', 'impagado'];
    public const POR_PAGINA = 50;

    private static function select(): string
    {
        return 'SELECT r.*, s.nombre AS socio_nombre, s.apellidos AS socio_apellidos, s.numero_socio, s.telefono_movil, s.email AS socio_email, '
            . ReciboPlazo::sqlColumnas('r') . ' FROM recibos r JOIN socios s ON s.id = r.socio_id';
    }

    // ------------------------------------------------------------------ consultas

    /** Filtros: q (texto), estado, periodo, socio_id */
    public static function listar(array $f, int $pagina): array
    {
        [$where, $params] = self::condiciones($f, true);
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM recibos r JOIN socios s ON s.id = r.socio_id WHERE $where");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $pagina = max(1, $pagina);
        $limite = self::POR_PAGINA;
        $offset = ($pagina - 1) * $limite;
        $stmt = $pdo->prepare(self::select() . " WHERE $where ORDER BY " . self::orden($f) . " LIMIT $limite OFFSET $offset");
        $stmt->execute($params);

        return ['filas' => $stmt->fetchAll(), 'total' => $total, 'paginas' => max(1, (int) ceil($total / $limite))];
    }

    private static function orden(array $f): string
    {
        $d = (($f['dir'] ?? '') === 'asc') ? 'ASC' : 'DESC';
        return match ($f['orden'] ?? '') {
            'numero'   => "r.numero $d, r.id $d",
            'socio'    => "s.apellidos $d, s.nombre $d, r.id DESC",
            'concepto' => "r.concepto $d, r.id DESC",
            'importe'  => "r.importe $d, r.id DESC",
            'estado'   => "r.estado $d, r.fecha_emision DESC, r.id DESC",
            'emision'  => "r.fecha_emision $d, r.id $d",
            default    => 'r.fecha_emision DESC, r.id DESC',
        };
    }

    /**
     * Totales por estado respetando el periodo / texto / socio (no el estado).
     * Lo cobrado en plazos de recibos aún abiertos cuenta como cobrado, no como pendiente.
     */
    public static function resumen(array $f): array
    {
        [$where, $params] = self::condiciones($f, false);
        $stmt = Database::getConnection()->prepare(
            "SELECT r.estado, COUNT(*) AS n, COALESCE(SUM(r.importe), 0) AS total, COALESCE(SUM(" . ReciboPlazo::sqlCobrado('r') . "), 0) AS parcial
             FROM recibos r JOIN socios s ON s.id = r.socio_id WHERE $where GROUP BY r.estado"
        );
        $stmt->execute($params);
        $res = [];
        foreach (array_keys(self::ESTADOS) as $e) {
            $res[$e] = ['n' => 0, 'total' => 0.0];
        }
        foreach ($stmt->fetchAll() as $row) {
            $abierto = in_array($row['estado'], self::COBRABLES, true);
            $res[$row['estado']]['n'] = (int) $row['n'];
            $res[$row['estado']]['total'] += (float) $row['total'] - ($abierto ? (float) $row['parcial'] : 0);
            if ($abierto) {
                $res['cobrado']['total'] += (float) $row['parcial'];
            }
        }
        return $res;
    }

    private static function condiciones(array $f, bool $conEstado): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($conEstado && !empty($f['estado']) && isset(self::ESTADOS[$f['estado']])) {
            if ($f['estado'] === 'por_cobrar') {
                $where[] = "r.estado IN ('pendiente','enviado','impagado')";
            } else {
                $where[] = 'r.estado = :estado';
                $params['estado'] = $f['estado'];
            }
        } elseif ($conEstado && ($f['estado'] ?? '') === 'por_cobrar') {
            $where[] = "r.estado IN ('pendiente','enviado','impagado')";
        }
        if (!empty($f['periodo'])) {
            $where[] = 'r.periodo = :periodo';
            $params['periodo'] = $f['periodo'];
        }
        if (!empty($f['socio_id'])) {
            $where[] = 'r.socio_id = :socio_id';
            $params['socio_id'] = (int) $f['socio_id'];
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $i = 0;
            foreach (preg_split('/\s+/u', $q) as $palabra) {
                if ($palabra === '') {
                    continue;
                }
                $k = 'q' . $i++;
                $where[] = "CONCAT_WS(' ', s.nombre, s.apellidos, s.numero_socio, r.numero, r.concepto) LIKE :$k";
                $params[$k] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $palabra) . '%';
            }
        }
        return [implode(' AND ', $where), $params];
    }

    public static function periodos(): array
    {
        return Database::getConnection()
            ->query('SELECT periodo FROM recibos GROUP BY periodo ORDER BY MAX(fecha_emision) DESC, periodo DESC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function buscarPorId(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(self::select() . ' WHERE r.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function buscarPorIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::getConnection()->prepare(self::select() . " WHERE r.id IN ($marcas) ORDER BY s.apellidos, s.nombre");
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    /** Socios (ids) que ya tienen un recibo vigente (no anulado) con ese periodo y concepto. */
    public static function sociosConReciboEnPeriodo(string $periodo, string $concepto): array
    {
        $stmt = Database::getConnection()->prepare("SELECT socio_id FROM recibos WHERE periodo = :p AND concepto = :c AND estado <> 'anulado'");
        $stmt->execute(['p' => $periodo, 'c' => $concepto]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** ['periodo|concepto' => [socio_id, ...]] de los recibos vigentes (no anulados), para avisar al generar. */
    public static function sociosPorPeriodo(): array
    {
        $res = [];
        $rows = Database::getConnection()->query("SELECT periodo, concepto, socio_id FROM recibos WHERE estado <> 'anulado'")->fetchAll();
        foreach ($rows as $r) {
            $res[$r['periodo'] . '|' . $r['concepto']][] = (int) $r['socio_id'];
        }
        return $res;
    }

    // ------------------------------------------------------------------ generación

    /**
     * Crea un recibo por cada elemento de $items (['socio_id' => ..., 'importe' => ...]).
     * Un socio que ya tiene recibo vigente en ese periodo se omite (no se duplica).
     * @return array ['creados' => int, 'omitidos' => int, 'ultimo_id' => ?int]
     */
    public static function generarLote(array $items, string $periodo, string $concepto, string $fechaEmision): array
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $anio = (int) substr($fechaEmision, 0, 4);
            $ultimo = self::ultimoNumeroDelAnio($pdo, $anio);
            $yaTienen = array_flip(self::sociosConReciboEnPeriodo($periodo, $concepto));

            $ins = $pdo->prepare(
                'INSERT INTO recibos (numero, socio_id, periodo, concepto, importe, estado, fecha_emision)
                 VALUES (:numero, :socio, :periodo, :concepto, :importe, \'pendiente\', :fecha)'
            );
            $creados = 0;
            $ultimoId = null;
            $omitidos = 0;
            foreach ($items as $it) {
                if (isset($yaTienen[(int) $it['socio_id']])) {
                    $omitidos++;
                    continue;
                }
                $ultimo++;
                $ins->execute([
                    'numero'   => sprintf('R-%d-%04d', $anio, $ultimo),
                    'socio'    => (int) $it['socio_id'],
                    'periodo'  => $periodo,
                    'concepto' => $concepto,
                    'importe'  => $it['importe'],
                    'fecha'    => $fechaEmision,
                ]);
                $ultimoId = (int) $pdo->lastInsertId();
                $creados++;
            }
            if ($creados > 0) {
                $nuevos = array_filter($items, fn($i) => !isset($yaTienen[(int) $i['socio_id']]));
                $totalImp = array_sum(array_map(fn($i) => (float) $i['importe'], $nuevos));
                Auditoria::registrar('crear', 'recibo', null, 'Generados ' . $creados . ' recibos del periodo «' . $periodo . '» (' . $concepto . ') por '
                    . number_format($totalImp, 2, ',', '.') . ' €' . ($omitidos ? ' · ' . $omitidos . ' omitidos por duplicado' : ''));
            }
            $pdo->commit();
            return ['creados' => $creados, 'omitidos' => $omitidos, 'ultimo_id' => $ultimoId];
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function ultimoNumeroDelAnio(PDO $pdo, int $anio): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero, '-', -1) AS UNSIGNED)), 0)
             FROM recibos WHERE numero LIKE :p FOR UPDATE"
        );
        $stmt->execute(['p' => 'R-' . $anio . '-%']);
        return (int) $stmt->fetchColumn();
    }

    // ------------------------------------------------------------------ cobro

    public static function cobrableDeUnaVez(array $r): bool
    {
        return in_array($r['estado'], self::COBRABLES, true) && !(int) $r['n_plazos'];
    }

    /**
     * Cobra los recibos indicados: crea una entrada en Movimientos por cada uno (categoría «Cuota socio»),
     * actualiza el saldo de la caja y deja el recibo como cobrado. Todo o nada.
     * Los recibos repartidos en plazos se ignoran: se cobran desde su forma de pago.
     * @return int cuántos se han cobrado (los que no eran cobrables se ignoran)
     */
    public static function cobrar(array $ids, int $cajaId, string $fecha, int $usuarioId): int
    {
        $pdo = Database::getConnection();
        $propia = !$pdo->inTransaction();   // dentro de una remesa se une a su transacción
        if ($propia) {
            $pdo->beginTransaction();
        }
        try {
            $cat = $pdo->query("SELECT id FROM categorias_movimiento WHERE nombre = 'Cuota socio' AND tipo = 'entrada' LIMIT 1")->fetchColumn();
            $sel = $pdo->prepare(self::select() . ' WHERE r.id = :id FOR UPDATE');
            $upd = $pdo->prepare(
                "UPDATE recibos SET estado = 'cobrado', movimiento_id = :mov, fecha_cobro = :fecha WHERE id = :id"
            );
            $n = 0;
            foreach (array_unique(array_map('intval', $ids)) as $id) {
                $sel->execute(['id' => $id]);
                $r = $sel->fetch();
                if (!$r || !self::cobrableDeUnaVez($r)) {
                    continue;
                }
                $concepto = mb_substr('Recibo ' . $r['numero'] . ' · ' . ($r['concepto'] ?: $r['periodo'])
                    . ' · ' . $r['socio_apellidos'] . ', ' . $r['socio_nombre'], 0, 255);
                $movId = Movimiento::crear([
                    'caja_id'      => $cajaId,
                    'tipo'         => 'entrada',
                    'categoria_id' => $cat ?: null,
                    'socio_id'     => $r['socio_id'],
                    'concepto'     => $concepto,
                    'importe'      => $r['importe'],
                    'fecha'        => $fecha,
                ], $usuarioId);
                $upd->execute(['mov' => $movId, 'fecha' => $fecha, 'id' => $id]);
                Auditoria::registrar('cobrar', 'recibo', $id, 'Recibo ' . $r['numero'] . ' cobrado: ' . number_format((float) $r['importe'], 2, ',', '.') . ' € de '
                    . $r['socio_apellidos'] . ', ' . $r['socio_nombre'] . ' (caja nº ' . $cajaId . ', ' . $fecha . ')');
                $n++;
            }
            if ($propia) {
                $pdo->commit();
            }
            return $n;
        } catch (\Throwable $e) {
            if ($propia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Borra el movimiento de cobro (revirtiendo el saldo); el propio Movimiento deja el recibo pendiente. */
    public static function deshacerCobro(int $id): bool
    {
        $r = self::buscarPorId($id);
        if (!$r || $r['estado'] !== 'cobrado') {
            return false;
        }
        $movs = array_filter(array_merge([$r['movimiento_id']], array_column(ReciboPlazo::deRecibo($id), 'movimiento_id')));
        if (!$movs) {
            return false;
        }
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            foreach ($movs as $m) {
                Movimiento::eliminar((int) $m);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        Auditoria::registrar('estado', 'recibo', $id, 'Cobro deshecho del recibo ' . $r['numero'] . ' (' . $r['socio_apellidos'] . ', ' . $r['socio_nombre'] . ')');
        return true;
    }

    // ------------------------------------------------------------------ estados

    /** Cambia el estado solo si el actual está en $desde. Devuelve si hubo cambio. */
    public static function cambiarEstado(int $id, array $desde, string $nuevo): bool
    {
        $marcas = implode(',', array_fill(0, count($desde), '?'));
        $stmt = Database::getConnection()->prepare("UPDATE recibos SET estado = ? WHERE id = ? AND estado IN ($marcas)");
        $stmt->execute(array_merge([$nuevo, $id], $desde));
        $hecho = $stmt->rowCount() > 0;
        if ($hecho) {
            $r = self::buscarPorId($id);
            Auditoria::registrar('estado', 'recibo', $id, 'Recibo ' . ($r['numero'] ?? '#' . $id) . ' → ' . (self::ESTADOS[$nuevo] ?? $nuevo)
                . ($r ? ' (' . $r['socio_apellidos'] . ', ' . $r['socio_nombre'] . ')' : ''));
        }
        return $hecho;
    }

    public static function marcarImpagado(int $id): bool
    {
        return self::cambiarEstado($id, ['pendiente', 'enviado'], 'impagado');
    }

    public static function reabrir(int $id): bool
    {
        return self::cambiarEstado($id, ['impagado', 'anulado'], 'pendiente');
    }

    /** Un recibo cobrado (entero o algún plazo) no se anula: primero hay que deshacer el cobro. */
    public static function anular(int $id): bool
    {
        $r = self::buscarPorId($id);
        if (!$r || (int) $r['n_plazos_cobrados'] > 0) {
            return false;
        }
        return self::cambiarEstado($id, ['pendiente', 'enviado', 'impagado'], 'anulado');
    }
}
