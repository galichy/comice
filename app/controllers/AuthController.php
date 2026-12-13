<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;

class AuthController extends Controller
{
    public function mostrarLogin(): void
    {
        if (Auth::usuarioActual()) {
            $this->redirigir('/dashboard');
        }

        $this->renderSolo('auth.login', ['error' => null]);
    }

    public function procesarLogin(): void
    {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $this->renderSolo('auth.login', ['error' => 'Introduzca email y contraseña.']);
            return;
        }

        if (Auth::intentarLogin($email, $password)) {
            $this->redirigir('/dashboard');
            return;
        }

        $this->renderSolo('auth.login', ['error' => Auth::$mensajeError ?? 'Email o contraseña incorrectos.']);
    }

    public function logout(): void
    {
        if (Auth::usuarioActual()) {
            \App\Core\Auditoria::registrar('acceso', 'sesion', Auth::usuarioActual()['id'], 'Cierre de sesión');
        }
        Auth::cerrarSesion();
        $this->redirigir('/login');
    }
}
