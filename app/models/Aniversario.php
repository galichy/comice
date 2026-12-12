<?php

namespace App\Models;

use App\Core\Database;

class Aniversario
{
    public static function listarTodos(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT a.*,
                    (SELECT COUNT(*) FROM aniversario_destinatarios d WHERE d.aniversario_id = a.id) AS num_destinatarios
             FROM aniversarios_hebreos a
             ORDER BY a.alcance, a.nombre"
        );
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM aniversarios_hebreos WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $a = $stmt->fetch();
        return $a ?: null;
    }

    public static function crear(array $datos): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO aniversarios_hebreos
                (alcance, nombre, tratamiento_familiar, dia_hebreo, mes_hebreo, dias_antelacion, activo, observaciones)
             VALUES
                (:alcance, :nombre, :tratamiento_familiar, :dia_hebreo, :mes_hebreo, :dias_antelacion, 1, :observaciones)'
        );
        $stmt->execute([
            'alcance'              => $datos['alcance'],
            'nombre'               => $datos['nombre'],
            'tratamiento_familiar' => $datos['tratamiento_familiar'] ?: null,
            'dia_hebreo'           => $datos['dia_hebreo'],
            'mes_hebreo'           => $datos['mes_hebreo'],
            'dias_antelacion'      => $datos['dias_antelacion'] ?: 7,
            'observaciones'        => $datos['observaciones'] ?: null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE aniversarios_hebreos SET
                alcance = :alcance, nombre = :nombre, tratamiento_familiar = :tratamiento_familiar,
                dia_hebreo = :dia_hebreo, mes_hebreo = :mes_hebreo, dias_antelacion = :dias_antelacion,
                activo = :activo, observaciones = :observaciones
             WHERE id = :id'
        );
        $stmt->execute([
            'id'                   => $id,
            'alcance'              => $datos['alcance'],
            'nombre'               => $datos['nombre'],
            'tratamiento_familiar' => $datos['tratamiento_familiar'] ?: null,
            'dia_hebreo'           => $datos['dia_hebreo'],
            'mes_hebreo'           => $datos['mes_hebreo'],
            'dias_antelacion'      => $datos['dias_antelacion'] ?: 7,
            'activo'               => isset($datos['activo']) ? 1 : 0,
            'observaciones'        => $datos['observaciones'] ?: null,
        ]);
    }

    public static function eliminar(int $id): void
    {
        $pdo = Database::getConnection();
        // ON DELETE CASCADE en la BD se encarga de borrar destinatarios y ocurrencias asociadas
        $stmt = $pdo->prepare('DELETE FROM aniversarios_hebreos WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    // --- Destinatarios (solo para Najalot personales) ---

    public static function listarDestinatarios(int $aniversarioId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT d.*, s.nombre AS socio_nombre, s.apellidos AS socio_apellidos
             FROM aniversario_destinatarios d
             JOIN socios s ON s.id = d.socio_id
             WHERE d.aniversario_id = :aid
             ORDER BY s.apellidos'
        );
        $stmt->execute(['aid' => $aniversarioId]);
        return $stmt->fetchAll();
    }

    public static function agregarDestinatario(int $aniversarioId, int $socioId, ?string $parentesco): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO aniversario_destinatarios (aniversario_id, socio_id, parentesco)
             VALUES (:aid, :sid, :parentesco)'
        );
        $stmt->execute(['aid' => $aniversarioId, 'sid' => $socioId, 'parentesco' => $parentesco ?: null]);
    }

    public static function quitarDestinatario(int $destinatarioId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM aniversario_destinatarios WHERE id = :id');
        $stmt->execute(['id' => $destinatarioId]);
    }
}
