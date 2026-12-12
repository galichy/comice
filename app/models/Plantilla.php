<?php

namespace App\Models;

use App\Core\Database;

class Plantilla
{
    public static function listarTodas(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM plantillas_mensaje ORDER BY tipo');
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM plantillas_mensaje WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $p = $stmt->fetch();
        return $p ?: null;
    }

    /** La plantilla activa más reciente para un tipo dado (ej. 'najala', 'shabat'...) */
    public static function buscarActivaPorTipo(string $tipo): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT * FROM plantillas_mensaje WHERE tipo = :tipo AND activo = 1
             ORDER BY actualizado_en DESC LIMIT 1'
        );
        $stmt->execute(['tipo' => $tipo]);
        $p = $stmt->fetch();
        return $p ?: null;
    }

    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE plantillas_mensaje SET asunto = :asunto, cuerpo = :cuerpo, canal = :canal, activo = :activo
             WHERE id = :id'
        );
        $stmt->execute([
            'id'     => $id,
            'asunto' => $datos['asunto'] ?: null,
            'cuerpo' => $datos['cuerpo'],
            'canal'  => $datos['canal'],
            'activo' => isset($datos['activo']) ? 1 : 0,
        ]);
    }
}
