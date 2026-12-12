<?php

namespace App\Models;

use App\Core\Database;

class Festividad
{
    public static function listarTodas(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM festividades_config ORDER BY es_mensual DESC, nombre');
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

    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE festividades_config SET dias_antelacion = :dias_antelacion, activo = :activo WHERE id = :id'
        );
        $stmt->execute([
            'id'              => $id,
            'dias_antelacion' => $datos['dias_antelacion'],
            'activo'          => isset($datos['activo']) ? 1 : 0,
        ]);
    }
}
