<?php

namespace App\Core;

use App\Core\Auth;

class Controller
{
    /**
     * Renderiza una vista dentro del layout general.
     * $vista usa notación con puntos, ej: 'socios.index' -> app/views/socios/index.php
     */
    protected function render(string $vista, array $datos = []): void
    {
        extract($datos);
        $rutaVista = __DIR__ . '/../views/' . str_replace('.', '/', $vista) . '.php';

        if (!file_exists($rutaVista)) {
            die("Vista no encontrada: {$rutaVista}");
        }

        require __DIR__ . '/../views/layouts/inicio.php';
    }

    /** Renderiza una vista SIN el layout (ej: login) */
    protected function renderSolo(string $vista, array $datos = []): void
    {
        extract($datos);
        $rutaVista = __DIR__ . '/../views/' . str_replace('.', '/', $vista) . '.php';
        require $rutaVista;
    }

    protected function redirigir(string $ruta): void
    {
        header('Location: ' . Url::to($ruta));
        exit;
    }

    protected function requerirLogin(): void
    {
        if (!Auth::usuarioActual()) {
            $this->redirigir('/login');
        }
    }

    protected function requerirRol(array $rolesPermitidos): void
    {
        $this->requerirLogin();
        $usuario = Auth::usuarioActual();
        if (!in_array($usuario['rol_nombre'], $rolesPermitidos, true)) {
            http_response_code(403);
            die('No tiene permisos para acceder a esta sección.');
        }
    }
}
