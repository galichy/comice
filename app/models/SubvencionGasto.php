<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

/** Gasto justificativo de una subvención: datos + un PDF, archivado por año. Borrado lógico. */
class SubvencionGasto
{
    public static function listar(int $anio): array
    {
        try {
            $st = Database::getConnection()->prepare(
                'SELECT * FROM subvencion_gastos WHERE anio = :a AND eliminado_en IS NULL ORDER BY fecha_gasto, id');
            $st->execute(['a' => $anio]);
            return $st->fetchAll();
        } catch (\Throwable $e) {
            return []; // migración 017 aún sin aplicar
        }
    }

    public static function anios(): array
    {
        try {
            return Database::getConnection()->query(
                'SELECT anio, COUNT(*) n, SUM(importe_gasto) gasto, SUM(importe_subvencionable) subv
                 FROM subvencion_gastos WHERE eliminado_en IS NULL GROUP BY anio ORDER BY anio DESC')->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function partidas(int $anio): array
    {
        try {
            $st = Database::getConnection()->prepare('SELECT DISTINCT partida FROM subvencion_gastos WHERE anio = :a AND eliminado_en IS NULL ORDER BY partida');
            $st->execute(['a' => $anio]);
            return $st->fetchAll(\PDO::FETCH_COLUMN);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function obtener(int $id): ?array
    {
        $st = Database::getConnection()->prepare('SELECT * FROM subvencion_gastos WHERE id = :i AND eliminado_en IS NULL');
        $st->execute(['i' => $id]);
        return $st->fetch() ?: null;
    }

    public static function crear(int $anio, array $d, ?int $usuarioId, string $ruta, array $meta): int
    {
        $pdo = Database::getConnection();
        $pdo->prepare(
            'INSERT INTO subvencion_gastos (anio, partida, explicacion, fecha_gasto, importe_gasto, importe_subvencionable,
                archivo_path, nombre_original, paginas, tamano_bytes, subido_por)
             VALUES (:a, :p, :e, :f, :g, :s, :r, :n, :pg, :t, :u)'
        )->execute([
            'a' => $anio, 'p' => $d['partida'], 'e' => $d['explicacion'] ?: null, 'f' => $d['fecha_gasto'],
            'g' => $d['importe_gasto'], 's' => $d['importe_subvencionable'], 'r' => $ruta,
            'n' => $meta['nombre_original'] ?? null, 'pg' => $meta['paginas'] ?? null, 't' => $meta['tamano_bytes'] ?? null, 'u' => $usuarioId,
        ]);
        $id = (int) $pdo->lastInsertId();
        Auditoria::registrar('crear', 'subvencion_gasto', $id, "Gasto de subvención $anio: {$d['partida']} ({$d['importe_gasto']} €)");
        return $id;
    }

    public static function actualizar(int $id, array $d, ?string $ruta = null, array $meta = []): void
    {
        $antes = self::obtener($id);
        if (!$antes) {
            return;
        }
        $sql = 'UPDATE subvencion_gastos SET partida=:p, explicacion=:e, fecha_gasto=:f, importe_gasto=:g, importe_subvencionable=:s';
        $par = ['p' => $d['partida'], 'e' => $d['explicacion'] ?: null, 'f' => $d['fecha_gasto'],
            'g' => $d['importe_gasto'], 's' => $d['importe_subvencionable'], 'i' => $id];
        if ($ruta !== null) {
            $sql .= ', archivo_path=:r, nombre_original=:n, paginas=:pg, tamano_bytes=:t';
            $par += ['r' => $ruta, 'n' => $meta['nombre_original'] ?? null, 'pg' => $meta['paginas'] ?? null, 't' => $meta['tamano_bytes'] ?? null];
        }
        Database::getConnection()->prepare($sql . ' WHERE id=:i')->execute($par);
        $campos = ['partida', 'explicacion', 'fecha_gasto', 'importe_gasto', 'importe_subvencionable'];
        $a = array_intersect_key($antes, array_flip($campos));
        $n = array_intersect_key($d + ['explicacion' => null], array_flip($campos));
        Auditoria::registrar('modificar', 'subvencion_gasto', $id, "Gasto de subvención {$antes['anio']} modificado: {$d['partida']}" . ($ruta !== null ? ' (justificante sustituido)' : ''), $a, $n);
    }

    public static function eliminar(int $id): ?array
    {
        $g = self::obtener($id);
        if (!$g) {
            return null;
        }
        Database::getConnection()->prepare('UPDATE subvencion_gastos SET eliminado_en = NOW() WHERE id = :i')->execute(['i' => $id]);
        Auditoria::registrar('eliminar', 'subvencion_gasto', $id, "Gasto de subvención {$g['anio']} eliminado: {$g['partida']} ({$g['importe_gasto']} €)");
        return $g;
    }
}
