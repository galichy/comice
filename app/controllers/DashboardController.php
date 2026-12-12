<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;

class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();

        $this->render('dashboard.index', [
            'usuario' => Auth::usuarioActual(),
        ]);
    }
}
