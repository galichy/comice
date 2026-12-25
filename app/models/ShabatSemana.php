<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

/** Datos que cambian cada semana en el mensaje de Shabbat: horarios de rezo, seudá shelishit y motivo. */
class ShabatSemana
{
    private const CAMPOS = ['minja_viernes', 'shajrit_sabado', 'seuda_ofrecida_por', 'motivo'];

    public static function obtener(string $sabado): array
    {
        try {
            $st = Database::getConnection()->prepare('SELECT * FROM shabat_semana WHERE fecha_sabado = :f');
            $st->execute(['f' => $sabado]);
            $r = $st->fetch() ?: [];
        } catch (\Throwable $e) {
            $r = []; // migración 015 aún sin aplicar
        }
        $out = [];
        foreach (self::CAMPOS as $c) {
            $out[$c] = trim((string) ($r[$c] ?? ''));
        }
        return $out;
    }

    /** Último valor guardado de minjá/shajrit hasta esa fecha (los horarios de rezo suelen repetirse semana a semana). */
    public static function ultimosHorarios(string $hastaSabado): array
    {
        $out = ['minja_viernes' => '', 'shajrit_sabado' => ''];
        try {
            $pdo = Database::getConnection();
            foreach (array_keys($out) as $c) {
                $st = $pdo->prepare("SELECT $c FROM shabat_semana WHERE fecha_sabado <= :f AND $c IS NOT NULL AND $c <> '' ORDER BY fecha_sabado DESC LIMIT 1");
                $st->execute(['f' => $hastaSabado]);
                $out[$c] = (string) ($st->fetchColumn() ?: '');
            }
        } catch (\Throwable $e) {
        }
        return $out;
    }

    /** Datos para el mensaje: los de esa semana y, si no hay horarios de rezo, los últimos usados. */
    public static function datosParaMensaje(string $sabado): array
    {
        $d = self::obtener($sabado);
        $ult = self::ultimosHorarios($sabado);
        foreach (['minja_viernes', 'shajrit_sabado'] as $c) {
            if ($d[$c] === '') {
                $d[$c] = $ult[$c];
            }
        }
        return $d;
    }

    public static function guardar(string $sabado, array $datos): void
    {
        $nuevo = [];
        foreach (self::CAMPOS as $c) {
            $nuevo[$c] = trim((string) ($datos[$c] ?? ''));
        }
        $antes = self::obtener($sabado);
        if ($antes === $nuevo) {
            return;
        }
        $st = Database::getConnection()->prepare(
            'INSERT INTO shabat_semana (fecha_sabado, minja_viernes, shajrit_sabado, seuda_ofrecida_por, motivo)
             VALUES (:f, :a, :b, :c, :d)
             ON DUPLICATE KEY UPDATE minja_viernes = VALUES(minja_viernes), shajrit_sabado = VALUES(shajrit_sabado),
                 seuda_ofrecida_por = VALUES(seuda_ofrecida_por), motivo = VALUES(motivo)');
        $st->execute(['f' => $sabado, 'a' => $nuevo['minja_viernes'] ?: null, 'b' => $nuevo['shajrit_sabado'] ?: null,
            'c' => $nuevo['seuda_ofrecida_por'] ?: null, 'd' => $nuevo['motivo'] ?: null]);
        Auditoria::registrar('modificar', 'shabat_semana', null, 'Datos del mensaje de Shabbat del ' . $sabado, $antes, $nuevo);
    }
}
