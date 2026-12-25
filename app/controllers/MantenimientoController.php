<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\Migrador;

class MantenimientoController extends Controller
{
    public function index(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('mantenimiento.index', ['migraciones' => Migrador::estado(), 'resultados' => null]);
    }

    public function actualizar(): void
    {
        $this->requerirRol(['administrador']);
        $res = Migrador::aplicarPendientes();
        $this->render('mantenimiento.index', ['migraciones' => Migrador::estado(), 'resultados' => $res]);
    }
}
