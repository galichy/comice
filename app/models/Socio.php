<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

class Socio
{
    public static function listarTodos(string $filtroEstado = null, string $orden = 'nombre', string $dir = 'asc', string $q = ''): array
    {
        $pdo = Database::getConnection();

        $sql = 'SELECT * FROM socios';
        $params = [];

        if ($filtroEstado !== null) {
            $sql .= ' WHERE estado = :estado';
            $params['estado'] = $filtroEstado;
        }

        if ($q !== '') {
            $sql .= ($filtroEstado !== null ? ' AND' : ' WHERE') . ' (CONCAT_WS(\' \', apellidos, nombre) LIKE :q1 OR CONCAT_WS(\' \', nombre, apellidos) LIKE :q2 OR numero_socio LIKE :n OR telefono_movil LIKE :q3 OR email LIKE :q4)';
            $like = '%' . $q . '%';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'n' => $q . '%'];
        }

        $d = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';
        $criterios = [
            'numero'   => "numero_socio IS NULL, CAST(numero_socio AS UNSIGNED) $d, numero_socio $d, apellidos, nombre",
            'nombre'   => "apellidos $d, nombre $d",
            'telefono' => "telefono_movil = '' , telefono_movil $d, apellidos, nombre",
            'email'    => "email IS NULL OR email = '', email $d, apellidos, nombre",
            'estado'   => "estado $d, apellidos, nombre",
        ];
        $sql .= ' ORDER BY ' . ($criterios[$orden] ?? $criterios['nombre']);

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
                (numero_socio, nombre, apellidos, dni_nie, desgravacion, cuota, direccion, telefono_movil, email,
                 tratamiento, fecha_nacimiento, fecha_alta, estado, observaciones)
             VALUES
                (:numero_socio, :nombre, :apellidos, :dni_nie, :desgravacion, :cuota, :direccion, :telefono_movil, :email,
                 :tratamiento, :fecha_nacimiento, :fecha_alta, :estado, :observaciones)'
        );
        $stmt->execute([
            'numero_socio'     => self::textoONulo($datos['numero_socio'] ?? null),
            'nombre'           => $datos['nombre'],
            'apellidos'        => $datos['apellidos'],
            'dni_nie'          => self::textoONulo($datos['dni_nie'] ?? null),
            'desgravacion'     => empty($datos['desgravacion']) ? 0 : 1,
            'cuota'            => self::importeONulo($datos['cuota'] ?? null),
            'direccion'        => self::textoONulo($datos['direccion'] ?? null),
            'telefono_movil'   => $datos['telefono_movil'],
            'email'            => self::textoONulo($datos['email'] ?? null),
            'tratamiento'      => self::textoONulo($datos['tratamiento'] ?? null),
            'fecha_nacimiento' => self::textoONulo($datos['fecha_nacimiento'] ?? null),
            'fecha_alta'       => $datos['fecha_alta'],
            'estado'           => $datos['estado'] ?? 'alta',
            'observaciones'    => self::textoONulo($datos['observaciones'] ?? null),
        ]);

        $nuevoId = (int) $pdo->lastInsertId();
        Auditoria::registrar('crear', 'socio', $nuevoId, 'Alta de socio: ' . $datos['apellidos'] . ', ' . $datos['nombre']
            . (!empty($datos['numero_socio']) ? ' (nº de orden ' . $datos['numero_socio'] . ')' : ''));
        return $nuevoId;
    }

    /** Campos del socio que se comparan en el historial de cambios. */
    private const CAMPOS_AUDITADOS = [
        'numero_socio' => 'Nº de orden', 'nombre' => 'Nombre', 'apellidos' => 'Apellidos', 'dni_nie' => 'DNI/NIE',
        'desgravacion' => 'Desgravación', 'cuota' => 'Cuota', 'direccion' => 'Dirección', 'telefono_movil' => 'Teléfono',
        'email' => 'Email', 'tratamiento' => 'Tratamiento', 'fecha_nacimiento' => 'Fecha de nacimiento',
        'estado' => 'Estado', 'observaciones' => 'Observaciones',
    ];

    public static function actualizar(int $id, array $datos): void
    {
        $pdo = Database::getConnection();
        $antes = self::buscarPorId($id);
        $stmt = $pdo->prepare(
            'UPDATE socios SET
                numero_socio = :numero_socio,
                nombre = :nombre,
                apellidos = :apellidos,
                dni_nie = :dni_nie,
                desgravacion = :desgravacion,
                cuota = :cuota,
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
            'numero_socio'     => self::textoONulo($datos['numero_socio'] ?? null),
            'nombre'           => $datos['nombre'],
            'apellidos'        => $datos['apellidos'],
            'dni_nie'          => self::textoONulo($datos['dni_nie'] ?? null),
            'desgravacion'     => empty($datos['desgravacion']) ? 0 : 1,
            'cuota'            => self::importeONulo($datos['cuota'] ?? null),
            'direccion'        => self::textoONulo($datos['direccion'] ?? null),
            'telefono_movil'   => $datos['telefono_movil'],
            'email'            => self::textoONulo($datos['email'] ?? null),
            'tratamiento'      => self::textoONulo($datos['tratamiento'] ?? null),
            'fecha_nacimiento' => self::textoONulo($datos['fecha_nacimiento'] ?? null),
            'estado'           => $datos['estado'],
            'observaciones'    => self::textoONulo($datos['observaciones'] ?? null),
        ]);
        if ($antes) {
            [$txt, $a, $d] = Auditoria::diferencias($antes, self::buscarPorId($id) ?? [], self::CAMPOS_AUDITADOS);
            if ($txt !== '') {
                Auditoria::registrar('modificar', 'socio', $id, 'Socio ' . $antes['apellidos'] . ', ' . $antes['nombre'] . ' — ' . $txt, $a, $d);
            }
        }
    }

    /** '120' o '120,50' -> 120.50; vacío -> NULL */
    private static function importeONulo($valor): ?string
    {
        $v = str_replace(',', '.', trim((string) ($valor ?? '')));
        return $v !== '' && is_numeric($v) && (float) $v >= 0 ? number_format((float) $v, 2, '.', '') : null;
    }

    /** Cadena vacía -> NULL (importante para columnas UNIQUE como numero_socio) */
    private static function textoONulo($valor): ?string
    {
        $valor = trim((string) ($valor ?? ''));
        return $valor === '' ? null : $valor;
    }

    /** ¿Ya existe otro socio con ese Nº de orden? (exceptoId = el propio socio al editar) */
    public static function existeNumeroOrden(string $numero, ?int $exceptoId = null): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM socios WHERE numero_socio = :n AND id <> :id');
        $stmt->execute(['n' => $numero, 'id' => $exceptoId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Baja lógica: no se borra el registro, se marca como baja con fecha */
    public static function darDeBaja(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE socios SET estado = "baja", fecha_baja = CURDATE() WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $s = self::buscarPorId($id);
        Auditoria::registrar('baja', 'socio', $id, 'Baja de socio: ' . ($s ? $s['apellidos'] . ', ' . $s['nombre'] : '#' . $id));
    }
}
