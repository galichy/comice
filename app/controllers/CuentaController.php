<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Usuario;

/** «Mi cuenta»: cada usuario cambia su propia contraseña. */
class CuentaController extends Controller
{
    public function mostrar(): void
    {
        $this->requerirLogin(true);
        $this->render('cuenta.index', $this->datos([], $_GET['aviso'] ?? ''));
    }

    public function cambiarPassword(): void
    {
        $this->requerirLogin(true);
        $this->exigirCsrf();

        $yo = Usuario::buscarPorId((int) Auth::usuarioActual()['id']);
        $actual = (string) ($_POST['actual'] ?? '');
        $nueva = (string) ($_POST['nueva'] ?? '');
        $repetir = (string) ($_POST['repetir'] ?? '');

        $errores = [];
        if (!password_verify($actual, $yo['password_hash'])) {
            $errores[] = 'La contraseña actual no es correcta.';
        }
        if ($nueva !== $repetir) {
            $errores[] = 'La nueva contraseña y su repetición no coinciden.';
        }
        if ($actual !== '' && hash_equals($actual, $nueva)) {
            $errores[] = 'La nueva contraseña debe ser distinta de la actual.';
        }
        $errores = array_merge($errores, Usuario::validarPassword($nueva, $yo['email']));

        if ($errores) {
            $this->render('cuenta.index', $this->datos($errores, ''));
            return;
        }

        Usuario::cambiarPassword((int) $yo['id'], $nueva, false);
        session_regenerate_id(true);
        Auth::refrescar();
        $this->redirigir('/mi-cuenta?aviso=cambiada');
    }

    private function datos(array $errores, string $aviso): array
    {
        $yo = Usuario::buscarPorId((int) Auth::usuarioActual()['id']);
        return ['errores' => $errores, 'aviso' => $aviso, 'yo' => $yo, 'forzado' => !empty($yo['debe_cambiar_password'])];
    }
}
