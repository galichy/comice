<?php

namespace App\Core;

use App\Models\Usuario;

class Auth
{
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
     */
    public static function intentarLogin(string $email, string $password): bool
    {
        $usuario = Usuario::buscarPorEmail($email);

        if (!$usuario || !$usuario['activo']) {
            return false;
        }

        if (!password_verify($password, $usuario['password_hash'])) {
            return false;
        }

        $_SESSION['usuario_id']   = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        $_SESSION['rol_nombre']   = $usuario['rol_nombre'];

        Usuario::actualizarUltimoAcceso($usuario['id']);

        return true;
    }

    public static function cerrarSesion(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /** Devuelve los datos del usuario logueado, o null si no hay sesión activa */
    public static function usuarioActual(): ?array
    {
        if (!isset($_SESSION['usuario_id'])) {
            return null;
        }

        return [
            'id'        => $_SESSION['usuario_id'],
            'nombre'    => $_SESSION['usuario_nombre'],
            'rol_nombre'=> $_SESSION['rol_nombre'],
        ];
    }
}
