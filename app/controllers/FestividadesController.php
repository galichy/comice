<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Festividad;

class FestividadesController extends Controller
{
    public function index(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('festividades.index', ['festividades' => Festividad::listarTodas()]);
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador']);
        $festividad = Festividad::buscarPorId((int) $id);
        if (!$festividad) {
            http_response_code(404);
            die('Festividad no encontrada.');
        }
        $this->render('festividades.editar', ['festividad' => $festividad]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador']);
        Festividad::actualizar((int) $id, $_POST);
        $this->redirigir('/festividades');
    }
}
