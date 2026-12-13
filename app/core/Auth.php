<?php

namespace App\Core;

use App\Models\Usuario;

class Auth
{
    /** Motivo del último fallo de login (para mostrarlo en pantalla) */
    public static ?string $mensajeError = null;

    /** Usuario de la petición en curso, ya contrastado con la base de datos */
    private static ?array $cache = null;
    private static bool $cacheCargada = false;

    public static function iniciarSesionPhp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $config = require __DIR__ . '/../config/config.php';
            session_name($config['session']['nombre']);
            session_set_cookie_params([
                'lifetime' => $config['session']['minutos_expiracion'] * 60,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                // 'secure' => true, // activar cuando la web ya esté sirviendo por HTTPS
            ]);
            session_start();
        }
    }

    /**
     * Intenta autenticar. Devuelve true/false. No revela si el fallo fue
     * por email inexistente o password incorrecta (evita enumeración de usuarios).
     * Tras varios fallos seguidos la cuenta se bloquea unos minutos.
     */
    public static function intentarLogin(string $email, string $password): bool
    {
        self::$mensajeError = null;
        $usuario = Usuario::buscarPorEmail($email);

        if (!$usuario || !$usuario['activo']) {
            Auditoria::registrar('acceso', 'sesion', null, 'Intento de acceso fallido: ' . mb_substr($email, 0, 100) . ($usuario ? ' (cuenta desactivada)' : ' (usuario desconocido)'));
            return false;
        }

        if (Usuario::estaBloqueado($usuario)) {
            Auditoria::registrar('acceso', 'sesion', (int) $usuario['id'], 'Intento de acceso con la cuenta bloqueada: ' . $usuario['email'], null, null, ['id' => (int) $usuario['id'], 'nombre' => $usuario['nombre'], 'email' => $usuario['email']]);
            self::$mensajeError = 'Cuenta bloqueada temporalmente por demasiados intentos. Espere '
                . Usuario::MINUTOS_BLOQUEO . ' minutos o pida a un administrador que la desbloquee.';
            return false;
        }
        // Si aún no se ha ejecutado la migración 007 (columnas de bloqueo), el login sigue funcionando sin ellas.
        $conBloqueo = array_key_exists('intentos_fallidos', $usuario);
        if (!empty($usuario['bloqueado_hasta'])) {
            Usuario::desbloquear((int) $usuario['id']); // el bloqueo ya caducó: se parte de cero
        }

        if (!password_verify($password, $usuario['password_hash'])) {
            if ($conBloqueo) {
                Usuario::registrarFallo((int) $usuario['id']);
            }
            Auditoria::registrar('acceso', 'sesion', (int) $usuario['id'], 'Contraseña incorrecta para ' . $usuario['email'], null, null, ['id' => (int) $usuario['id'], 'nombre' => $usuario['nombre'], 'email' => $usuario['email']]);
            return false;
        }

        session_regenerate_id(true); // evita la fijación de sesión
        $_SESSION['usuario_id'] = (int) $usuario['id'];
        if ($conBloqueo && (int) $usuario['intentos_fallidos'] > 0) {
            Usuario::desbloquear((int) $usuario['id']);
        }
        Usuario::actualizarUltimoAcceso((int) $usuario['id']);
        self::$cacheCargada = false;
        Auditoria::registrar('acceso', 'sesion', (int) $usuario['id'], 'Inicio de sesión', null, null, ['id' => (int) $usuario['id'], 'nombre' => $usuario['nombre'], 'email' => $usuario['email']]);

        return true;
    }

    public static function cerrarSesion(): void
    {
        $_SESSION = [];
        session_destroy();
        self::$cache = null;
        self::$cacheCargada = false;
    }

    /**
     * Devuelve los datos del usuario logueado, o null si no hay sesión activa.
     * Se contrastan con la base de datos en cada petición: si un administrador
     * desactiva la cuenta o cambia su rol, el efecto es inmediato.
     */
    public static function usuarioActual(): ?array
    {
        if (self::$cacheCargada) {
            return self::$cache;
        }
        self::$cacheCargada = true;
        self::$cache = null;

        if (!isset($_SESSION['usuario_id'])) {
            return null;
        }

        $u = Usuario::buscarPorId((int) $_SESSION['usuario_id']);
        if (!$u || !$u['activo']) {
            $_SESSION = [];
            return null;
        }

        self::$cache = [
            'id'         => (int) $u['id'],
            'nombre'     => $u['nombre'],
            'email'      => $u['email'],
            'rol_nombre' => $u['rol_nombre'],
            'debe_cambiar_password' => !empty($u['debe_cambiar_password']),
        ];
        return self::$cache;
    }

    /** Fuerza a releer el usuario (tras cambiar su propio nombre, rol o contraseña). */
    public static function refrescar(): void
    {
        self::$cacheCargada = false;
    }
}
