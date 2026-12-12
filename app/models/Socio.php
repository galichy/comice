<?php

namespace App\Models;

use App\Core\Database;

class Socio
{
    public static function listarTodos(string $filtroEstado = null): array
    {
        $pdo = Database::getConnection();

        $sql = 'SELECT * FROM socios';
        $params = [];

        if ($filtroEstado !== null) {
            $sql .= ' WHERE estado = :estado';
            $params['estado'] = $filtroEstado;
        }

        $sql .= ' ORDER BY apellidos, nombre';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM socios WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $socio = $stmt->fetch();

        return $socio ?: null;
    }

    public static function crear(array $datos): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO socios
                (nombre, apellidos, dni_nie, direccion, telefono_movil, email,
                 tratamiento, fecha_nacimiento, fecha_alta, estado, observaciones)
             VALUES
                (:nombre, :apellidos, :dni_nie, :direccion, :telefono_movil, :email,
                 :tratamiento, :fecha_nacimiento, :fecha_alta, :estado, :observaciones)'
        );
        $stmt->execute([
            'nombre'           => $datos['nombre'],
            'apellidos'        => $datos['apellidos'],
            'dni_nie'          => $datos['dni_nie'] ?? null,
            'direccion'        => $datos['direccion'] ?? null,
            'telefono_movil'   => $datos['telefono_movil'],
            'email'            => $datos['email'] ?? null,
            'tratamiento'      => $datos['tratamiento'] ?? null,
            'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
            'fecha_alta'       => $datos['fecha_alta'],
            'estado'           => $datos['estado'] ?? 'alta',
            'observaciones'    => $datos['observaciones'] ?? null,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE socios SET
                nombre = :nombre,
                apellidos = :apellidos,
                dni_nie = :dni_nie,
                direccion = :direccion,
                telefono_movil = :telefono_movil,
                email = :email,
                tratamiento = :tratamiento,
                fecha_nacimiento = :fecha_nacimiento,
                estado = :estado,
                observaciones = :observaciones
             WHERE id = :id'
        );
        $stmt->execute([
            'id'               => $id,
            'nombre'           => $datos['nombre'],
            'apellidos'        => $datos['apellidos'],
            'dni_nie'          => $datos['dni_nie'] ?? null,
            'direccion'        => $datos['direccion'] ?? null,
            'telefono_movil'   => $datos['telefono_movil'],
            'email'            => $datos['email'] ?? null,
            'tratamiento'      => $datos['tratamiento'] ?? null,
            'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
            'estado'           => $datos['estado'],
            'observaciones'    => $datos['observaciones'] ?? null,
        ]);
    }

    /** Baja lógica: no se borra el registro, se marca como baja con fecha */
    public static function darDeBaja(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE socios SET estado = "baja", fecha_baja = CURDATE() WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }
}
