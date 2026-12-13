<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

class Usuario
{
    public const MAX_INTENTOS = 5;
    public const MINUTOS_BLOQUEO = 15;
    public const LONGITUD_MINIMA_PASSWORD = 10;

    private const SELECT = 'SELECT u.*, r.nombre AS rol_nombre, r.descripcion AS rol_descripcion
                            FROM usuarios u JOIN roles r ON r.id = u.rol_id';

    public static function buscarPorEmail(string $email): ?array
    {
        $stmt = Database::getConnection()->prepare(self::SELECT . ' WHERE u.email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public static function buscarPorId(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(self::SELECT . ' WHERE u.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function listarTodos(): array
    {
        return Database::getConnection()
            ->query(self::SELECT . ' ORDER BY u.activo DESC, u.nombre')
            ->fetchAll();
    }

    public static function listarRoles(): array
    {
        return Database::getConnection()->query('SELECT id, nombre, descripcion FROM roles ORDER BY id')->fetchAll();
    }

    public static function existeEmail(string $email, ?int $exceptoId = null): bool
    {
        $stmt = Database::getConnection()->prepare('SELECT COUNT(*) FROM usuarios WHERE email = :e AND id <> :id');
        $stmt->execute(['e' => $email, 'id' => $exceptoId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Administradores activos, sin contar a $exceptoId (para no dejar la aplicación sin administrador). */
    public static function contarAdministradoresActivos(?int $exceptoId = null): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id = u.rol_id
             WHERE r.nombre = 'administrador' AND u.activo = 1 AND u.id <> :id"
        );
        $stmt->execute(['id' => $exceptoId ?? 0]);
        return (int) $stmt->fetchColumn();
    }

    public static function actualizarUltimoAcceso(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function crear(string $nombre, string $email, string $password, int $rolId, bool $debeCambiar = true): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash, rol_id, activo, debe_cambiar_password)
             VALUES (:nombre, :email, :password_hash, :rol_id, 1, :debe)'
        );
        $stmt->execute([
            'nombre'        => $nombre,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'rol_id'        => $rolId,
            'debe'          => $debeCambiar ? 1 : 0,
        ]);
        $nuevo = (int) $pdo->lastInsertId();
        Auditoria::registrar('crear', 'usuario', $nuevo, 'Usuario creado: ' . $nombre . ' <' . $email . '> (rol nº ' . $rolId . ')');
        return $nuevo;
    }

    public static function actualizar(int $id, string $nombre, string $email, int $rolId, bool $activo): void
    {
        $antes = self::buscarPorId($id);
        $stmt = Database::getConnection()->prepare(
            'UPDATE usuarios SET nombre = :n, email = :e, rol_id = :r, activo = :a WHERE id = :id'
        );
        $stmt->execute(['n' => $nombre, 'e' => $email, 'r' => $rolId, 'a' => $activo ? 1 : 0, 'id' => $id]);
        if ($antes) {
            [$txt, $a, $d] = Auditoria::diferencias($antes, ['nombre' => $nombre, 'email' => $email, 'rol_id' => $rolId, 'activo' => $activo ? 1 : 0],
                ['nombre' => 'Nombre', 'email' => 'Email', 'rol_id' => 'Rol (id)', 'activo' => 'Activo']);
            if ($txt !== '') {
                Auditoria::registrar('modificar', 'usuario', $id, 'Usuario ' . $antes['email'] . ' — ' . $txt, $a, $d);
            }
        }
    }

    public static function cambiarEstado(int $id, bool $activo): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE usuarios SET activo = :a WHERE id = :id');
        $stmt->execute(['a' => $activo ? 1 : 0, 'id' => $id]);
        $u = self::buscarPorId($id);
        Auditoria::registrar('estado', 'usuario', $id, 'Usuario ' . ($u['email'] ?? '#' . $id) . ($activo ? ' activado' : ' desactivado'));
    }

    /** Cambia la contraseña y desbloquea la cuenta. $obligarCambio = el usuario deberá elegir otra al entrar. */
    public static function cambiarPassword(int $id, string $password, bool $obligarCambio): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE usuarios SET password_hash = :h, debe_cambiar_password = :d, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = :id'
        );
        $stmt->execute(['h' => password_hash($password, PASSWORD_DEFAULT), 'd' => $obligarCambio ? 1 : 0, 'id' => $id]);
        $u = self::buscarPorId($id);
        Auditoria::registrar('modificar', 'usuario', $id, 'Contraseña cambiada para ' . ($u['email'] ?? '#' . $id) . ($obligarCambio ? ' (deberá cambiarla al entrar)' : ''));
    }

    public static function desbloquear(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Suma un fallo y bloquea la cuenta al llegar al máximo. */
    public static function registrarFallo(int $id): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare(
            // bloqueado_hasta va primero: MySQL evalúa las asignaciones de izquierda a derecha
            'UPDATE usuarios SET
                bloqueado_hasta = IF(intentos_fallidos + 1 >= :max, DATE_ADD(NOW(), INTERVAL :min MINUTE), bloqueado_hasta),
                intentos_fallidos = intentos_fallidos + 1
             WHERE id = :id'
        )->execute(['max' => self::MAX_INTENTOS, 'min' => self::MINUTOS_BLOQUEO, 'id' => $id]);
    }

    public static function estaBloqueado(array $usuario): bool
    {
        if (empty($usuario['bloqueado_hasta'])) {
            return false;
        }
        // Se compara en la base de datos para no depender de que PHP y MySQL tengan la misma zona horaria
        $stmt = Database::getConnection()->prepare('SELECT CAST(:b AS DATETIME) > NOW()');
        $stmt->execute(['b' => $usuario['bloqueado_hasta']]);
        return (bool) $stmt->fetchColumn();
    }

    /** Devuelve los errores de una contraseña nueva (vacío = válida). */
    public static function validarPassword(string $password, string $email = ''): array
    {
        $errores = [];
        if (mb_strlen($password) < self::LONGITUD_MINIMA_PASSWORD) {
            $errores[] = 'La contraseña debe tener al menos ' . self::LONGITUD_MINIMA_PASSWORD . ' caracteres.';
        }
        if ($email !== '' && strcasecmp($password, $email) === 0) {
            $errores[] = 'La contraseña no puede ser igual que el email.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errores[] = 'La contraseña debe combinar letras y números.';
        }
        return $errores;
    }
}
