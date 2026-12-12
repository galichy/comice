<?php

namespace App\Models;

use App\Core\Database;

class Festividad
{
    public const TIPOS = [
        'festividad' => 'Festividad',
        'ayuno'      => 'Ayuno',
        'local'      => 'Recordatorio de la comunidad',
    ];

    public const MESES = ['Nisan','Iyar','Sivan','Tamuz','Av','Elul','Tishrei','Jeshvan','Kislev','Tevet','Shevat','Adar','Adar I','Adar II'];

    public static function listarTodas(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT * FROM festividades_config
             ORDER BY FIELD(tipo, 'festividad', 'ayuno', 'local'), es_mensual DESC, nombre"
        );
        return $stmt->fetchAll();
    }

    public static function listarActivas(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM festividades_config WHERE activo = 1');
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM festividades_config WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $f = $stmt->fetch();
        return $f ?: null;
    }

    /** Las predefinidas (con clave de Hebcal) no se pueden borrar ni cambiar de fecha: solo ajustar aviso/mensaje/activación. */
    public static function esPredefinida(array $f): bool
    {
        return !empty($f['hebcal_event_key']);
    }

    public static function crear(array $d): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO festividades_config
                (nombre, tipo, hebcal_event_key, es_mensual, dia_hebreo, mes_hebreo, fecha_unica,
                 dias_antelacion, mensaje_personalizado, activo)
             VALUES
                (:nombre, :tipo, NULL, 0, :dia_hebreo, :mes_hebreo, :fecha_unica,
                 :dias_antelacion, :mensaje_personalizado, :activo)'
        );
        $stmt->execute(self::parametros($d));
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $d): void
    {
        $pdo = Database::getConnection();
        $actual = self::buscarPorId($id);
        if (!$actual) {
            return;
        }

        if (self::esPredefinida($actual)) {
            // Solo se ajusta el aviso, el mensaje y la activación; la fecha la calcula Hebcal
            $stmt = $pdo->prepare(
                'UPDATE festividades_config
                 SET nombre = :nombre, dias_antelacion = :dias_antelacion,
                     mensaje_personalizado = :mensaje_personalizado, activo = :activo
                 WHERE id = :id'
            );
            $p = self::parametros($d);
            $stmt->execute([
                'id'                    => $id,
                'nombre'                => $p['nombre'],
                'dias_antelacion'       => $p['dias_antelacion'],
                'mensaje_personalizado' => $p['mensaje_personalizado'],
                'activo'                => $p['activo'],
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE festividades_config
             SET nombre = :nombre, tipo = :tipo, dia_hebreo = :dia_hebreo, mes_hebreo = :mes_hebreo,
                 fecha_unica = :fecha_unica, dias_antelacion = :dias_antelacion,
                 mensaje_personalizado = :mensaje_personalizado, activo = :activo
             WHERE id = :id'
        );
        $stmt->execute(self::parametros($d) + ['id' => $id]);
    }

    /** Lanza PDOException si ya tiene envíos registrados (entonces conviene desactivarla). */
    public static function eliminar(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM festividades_config WHERE id = :id AND (hebcal_event_key IS NULL OR hebcal_event_key = \'\')');
        $stmt->execute(['id' => $id]);
    }

    private static function parametros(array $d): array
    {
        $modo = $d['modo'] ?? 'hebreo';
        $mensaje = trim((string) ($d['mensaje_personalizado'] ?? ''));
        return [
            'nombre'                => trim((string) ($d['nombre'] ?? '')),
            'tipo'                  => isset(self::TIPOS[$d['tipo'] ?? '']) ? $d['tipo'] : 'local',
            'dia_hebreo'            => $modo === 'hebreo' ? (int) ($d['dia_hebreo'] ?? 0) : null,
            'mes_hebreo'            => $modo === 'hebreo' ? ($d['mes_hebreo'] ?? null) : null,
            'fecha_unica'           => $modo === 'gregoriana' ? ($d['fecha_unica'] ?? null) : null,
            'dias_antelacion'       => max(0, (int) ($d['dias_antelacion'] ?? 3)),
            'mensaje_personalizado' => $mensaje !== '' ? $mensaje : null,
            'activo'                => isset($d['activo']) ? 1 : 0,
        ];
    }
}
